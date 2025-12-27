<?php
require_once __DIR__ . '/../config/config.php';

header('Content-Type: application/json');

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// Validate CSRF
if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'message' => 'Invalid security token']);
    exit;
}

$quizId = intval($_POST['quiz_id'] ?? 0);
$answers = $_POST['answers'] ?? [];
$userId = getCurrentUserId();

if (!$quizId || empty($answers)) {
    echo json_encode(['success' => false, 'message' => 'Missing required data']);
    exit;
}

$db = getDB();

// Get quiz details
$quiz = $db->prepare("SELECT * FROM quizzes WHERE quiz_id = ?");
$quiz->execute([$quizId]);
$quiz = $quiz->fetch();

if (!$quiz) {
    echo json_encode(['success' => false, 'message' => 'Quiz not found']);
    exit;
}

// Check max attempts
if ($quiz['max_attempts']) {
    $attempts = $db->prepare("SELECT COUNT(*) FROM quiz_attempts WHERE quiz_id = ? AND user_id = ?");
    $attempts->execute([$quizId, $userId]);
    $attemptCount = $attempts->fetchColumn();
    
    if ($attemptCount >= $quiz['max_attempts']) {
        echo json_encode(['success' => false, 'message' => 'Maximum attempts reached']);
        exit;
    }
}

// Get all questions with correct answers
$questions = $db->prepare("
    SELECT q.question_id, q.points, a.answer_id, a.is_correct
    FROM questions q
    JOIN answers a ON q.question_id = a.question_id
    WHERE q.quiz_id = ?
");
$questions->execute([$quizId]);
$correctAnswers = [];
$totalPoints = 0;

while ($row = $questions->fetch()) {
    if ($row['is_correct']) {
        $correctAnswers[$row['question_id']] = $row['answer_id'];
    }
    $totalPoints += $row['points'];
}

// Grade the quiz
$pointsEarned = 0;
foreach ($answers as $questionId => $answerId) {
    if (isset($correctAnswers[$questionId]) && $correctAnswers[$questionId] == $answerId) {
        // Get points for this question
        $stmt = $db->prepare("SELECT points FROM questions WHERE question_id = ?");
        $stmt->execute([$questionId]);
        $pointsEarned += $stmt->fetchColumn();
    }
}

$score = $totalPoints > 0 ? ($pointsEarned / $totalPoints) * 100 : 0;
$passed = $score >= $quiz['passing_score'];

// Record attempt
try {
    $stmt = $db->prepare("
        INSERT INTO quiz_attempts (user_id, quiz_id, score, points_earned, total_points, passed, answers_json, started_at, completed_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
    ");
    $stmt->execute([
        $userId,
        $quizId,
        $score,
        $pointsEarned,
        $totalPoints,
        $passed ? 1 : 0,
        json_encode($answers)
    ]);
    
    // If passed, mark lesson as complete
    if ($passed) {
        $lesson = $db->prepare("SELECT lesson_id, course_id FROM lessons WHERE lesson_id = (SELECT lesson_id FROM quizzes WHERE quiz_id = ?)");
        $lesson->execute([$quizId]);
        $lesson = $lesson->fetch();
        
        if ($lesson) {
            $stmt = $db->prepare("
                INSERT INTO progress (user_id, lesson_id, course_id, completed, completed_at)
                VALUES (?, ?, ?, TRUE, NOW())
                ON DUPLICATE KEY UPDATE completed = TRUE, completed_at = NOW()
            ");
            $stmt->execute([$userId, $lesson['lesson_id'], $lesson['course_id']]);
            
            // Update enrollment progress
            $progress = calculateProgress($userId, $lesson['course_id']);
            $db->prepare("UPDATE enrollments SET progress_percentage = ? WHERE user_id = ? AND course_id = ?")
               ->execute([$progress, $userId, $lesson['course_id']]);
               
            // Check if course is 100% complete
            if ($progress >= 100) {
                // Update enrollment status
                $db->prepare("UPDATE enrollments SET status = 'completed', completed_at = NOW() WHERE user_id = ? AND course_id = ?")
                   ->execute([$userId, $lesson['course_id']]);
                
                // Generate certificate
                $certCode = generateCertificate($userId, $lesson['course_id']);
            }
        }
    }
    
    $attemptsLeft = null;
    if ($quiz['max_attempts']) {
        $attempts = $db->prepare("SELECT COUNT(*) FROM quiz_attempts WHERE quiz_id = ? AND user_id = ?");
        $attempts->execute([$quizId, $userId]);
        $attemptsLeft = $quiz['max_attempts'] - $attempts->fetchColumn();
    }
    
    echo json_encode([
        'success' => true,
        'score' => round($score, 2),
        'points_earned' => $pointsEarned,
        'total_points' => $totalPoints,
        'passed' => $passed,
        'passing_score' => $quiz['passing_score'],
        'passing_score' => $quiz['passing_score'],
        'attempts_left' => $attemptsLeft,
        'completed' => ($progress ?? 0) >= 100,
        'certificate_code' => $certCode ?? null
    ]);
    
} catch (PDOException $e) {
    logActivity("Quiz submission error: " . $e->getMessage(), 'ERROR');
    echo json_encode(['success' => false, 'message' => 'Failed to record quiz attempt']);
}
