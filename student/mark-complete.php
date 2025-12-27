<?php
require_once __DIR__ . '/../config/config.php';

header('Content-Type: application/json');

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false]);
    exit;
}

$lessonId = intval($_POST['lesson_id'] ?? 0);
$courseId = intval($_POST['course_id'] ?? 0);
$userId = getCurrentUserId();

if (!$lessonId || !$courseId) {
    echo json_encode(['success' => false]);
    exit;
}

$db = getDB();

try {
    // Mark lesson as complete
    $stmt = $db->prepare("
        INSERT INTO progress (user_id, lesson_id, course_id, completed, completed_at)
        VALUES (?, ?, ?, TRUE, NOW())
        ON DUPLICATE KEY UPDATE completed = TRUE, completed_at = NOW()
    ");
    $stmt->execute([$userId, $lessonId, $courseId]);
    
    // Update enrollment progress
    $progress = calculateProgress($userId, $courseId);
    $db->prepare("UPDATE enrollments SET progress_percentage = ? WHERE user_id = ? AND course_id = ?")
       ->execute([$progress, $userId, $courseId]);
    
    // Check if course is 100% complete
    if ($progress >= 100) {
        // Update enrollment status
        $db->prepare("UPDATE enrollments SET status = 'completed', completed_at = NOW() WHERE user_id = ? AND course_id = ?")
           ->execute([$userId, $courseId]);
        
        // Generate certificate
        $certCode = generateCertificate($userId, $courseId);
    }
    
    echo json_encode([
        'success' => true,
        'progress' => $progress,
        'completed' => ($progress >= 100),
        'certificate_code' => $certCode ?? null
    ]);
    
} catch (PDOException $e) {
    logActivity("Mark complete error: " . $e->getMessage(), 'ERROR');
    echo json_encode(['success' => false]);
}
