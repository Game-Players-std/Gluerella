<?php
require_once __DIR__ . '/../config/config.php';

requireLogin();
requireRole('student');

$courseId = intval($_GET['course'] ?? 0);
$lessonId = intval($_GET['lesson'] ?? 0);

if (!$courseId) {
    redirect(url('student/dashboard.php'));
}

$db = getDB();
$userId = getCurrentUserId();

// Verify enrollment
if (!isEnrolled($userId, $courseId)) {
    setFlashMessage('error', 'You must enroll in this course first');
    redirect(url('courses/detail.php?id=' . $courseId));
}

// Get course details
$course = $db->prepare("SELECT * FROM courses WHERE course_id = ?");
$course->execute([$courseId]);
$course = $course->fetch();

if (!$course) {
    redirect(url('student/dashboard.php'));
}

$pageTitle = $course['title'];

// Get all lessons
$lessons = $db->prepare("
    SELECT l.*,
           p.completed as is_completed,
           (SELECT COUNT(*) FROM quizzes WHERE lesson_id = l.lesson_id) as quiz_count
    FROM lessons l
    LEFT JOIN progress p ON l.lesson_id = p.lesson_id AND p.user_id = ?
    WHERE l.course_id = ?
    ORDER BY l.position ASC
");
$lessons->execute([$userId, $courseId]);
$lessons = $lessons->fetchAll();

// If no specific lesson, find the first incomplete lesson to resume
if (!$lessonId && !empty($lessons)) {
    foreach ($lessons as $lesson) {
        if (!$lesson['is_completed']) {
            $lessonId = $lesson['lesson_id'];
            break;
        }
    }
    
    // If all lessons are completed (or loop didn't find any), default to the first lesson
    if (!$lessonId) {
        $lessonId = $lessons[0]['lesson_id'];
    }
}

// Get current lesson
$currentLesson = null;
foreach ($lessons as $lesson) {
    if ($lesson['lesson_id'] == $lessonId) {
        $currentLesson = $lesson;
        break;
    }
}

if (!$currentLesson) {
    if (empty($lessons)) {
        $currentLesson = [
            'title' => 'No Content Available',
            'content_type' => 'text',
            'text_content' => 'This course does not have any lessons yet. Please check back later.',
            'video_url' => '',
            'video_duration' => 0,
            'is_completed' => false,
            'quiz_count' => 0
        ];
    } else {
        redirect(url('student/dashboard.php'));
    }
}

// Get quiz if exists
$quiz = null;
if ($currentLesson['quiz_count'] > 0) {
    $quizStmt = $db->prepare("
        SELECT q.*, 
               (SELECT COUNT(*) FROM quiz_attempts WHERE quiz_id = q.quiz_id AND user_id = ?) as attempt_count
        FROM quizzes q
        WHERE q.lesson_id = ?
    ");
    $quizStmt->execute([$userId, $lessonId]);
    $quiz = $quizStmt->fetch();
    
    if ($quiz) {
        // Get questions and answers
        $questions = $db->prepare("
            SELECT q.*, GROUP_CONCAT(
                CONCAT(a.answer_id, ':', a.answer_text, ':', a.is_correct) 
                ORDER BY a.position SEPARATOR '||'
            ) as answers
            FROM questions q
            LEFT JOIN answers a ON q.question_id = a.question_id
            WHERE q.quiz_id = ?
            GROUP BY q.question_id
            ORDER BY q.position
        ");
        $questions->execute([$quiz['quiz_id']]);
        $quiz['questions'] = $questions->fetchAll();
    }
}

// Get downloadable materials
$materials = $db->prepare("SELECT * FROM materials WHERE lesson_id = ?");
$materials->execute([$lessonId]);
$materials = $materials->fetchAll();

// Calculate progress
$progress = calculateProgress($userId, $courseId);

// Update last accessed
$db->prepare("UPDATE enrollments SET last_accessed = NOW() WHERE user_id = ? AND course_id = ?")
   ->execute([$userId, $courseId]);

// Get course announcements
$announcements = $db->prepare("SELECT * FROM announcements WHERE course_id = ? ORDER BY created_at DESC");
$announcements->execute([$courseId]);
$announcements = $announcements->fetchAll();
// Get user's review for this course
$userReview = $db->prepare("SELECT * FROM reviews WHERE user_id = ? AND course_id = ?");
$userReview->execute([$userId, $courseId]);
$userReview = $userReview->fetch();
?>

<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="container-fluid my-4">
    <div class="row">
        <!-- Lesson Sidebar -->
        <div class="col-lg-3">
            <div class="lesson-sidebar">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0 text-truncate me-2" title="<?php echo sanitize($course['title']); ?>"><?php echo sanitize($course['title']); ?></h5>
                    <div class="dropdown">
                        <button class="btn btn-sm btn-light border" type="button" data-bs-toggle="dropdown">
                            <i class="fas fa-ellipsis-v"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="<?php echo url('student/dashboard.php'); ?>"><i class="fas fa-sign-out-alt me-2"></i>Exit Course</a></li>
                            <?php if ($progress >= 100): ?>
                                <li>
                                    <a class="dropdown-item text-success" href="<?php echo url('certificates/download.php?course=' . $courseId); ?>">
                                        <i class="fas fa-certificate me-2"></i>Download Certificate
                                    </a>
                                </li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <button class="dropdown-item text-danger" data-bs-toggle="modal" data-bs-target="#unenrollModal">
                                    <i class="fas fa-times-circle me-2"></i>End Course
                                </button>
                            </li>
                        </ul>
                    </div>
                </div>
                
                <div class="mb-3">
                    <div class="progress progress-custom">
                        <div class="progress-bar progress-bar-custom" 
                             style="width: <?php echo $progress; ?>%"></div>
                    </div>
                    <small class="text-muted progress-text"><?php echo round($progress); ?>% Complete</small>
                </div>
                
                <div class="list-group">
                    <?php foreach ($lessons as $index => $lesson): ?>
                    <a href="?course=<?php echo $courseId; ?>&lesson=<?php echo $lesson['lesson_id']; ?>" 
                       class="lesson-item <?php echo $lesson['lesson_id'] == $lessonId ? 'active' : ''; ?> <?php echo $lesson['is_completed'] ? 'completed' : ''; ?>">
                        <div class="d-flex align-items-start">
                            <div class="me-2">
                                <?php if ($lesson['content_type'] === 'video'): ?>
                                    <i class="fas fa-play-circle"></i>
                                <?php else: ?>
                                    <i class="fas fa-file-alt"></i>
                                <?php endif; ?>
                            </div>
                            <div class="flex-grow-1">
                                <div class="fw-semibold"><?php echo $index + 1; ?>. <?php echo sanitize($lesson['title']); ?></div>
                                <?php if ($lesson['video_duration']): ?>
                                    <small class="text-muted"><?php echo gmdate("i:s", $lesson['video_duration']); ?></small>
                                <?php endif; ?>
                            </div>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="col-lg-9">
            <div class="card mb-4 border-0 shadow-sm overflow-hidden">
                <div class="card-header bg-white p-0">
                    <ul class="nav nav-tabs border-0" id="courseTab" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active py-3 px-4 border-0 rounded-0 fw-bold" id="content-tab" data-bs-toggle="tab" data-bs-target="#content-pane" type="button" role="tab">
                                <i class="fas fa-play-circle me-2"></i>Lesson Content
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link py-3 px-4 border-0 rounded-0 fw-bold position-relative" id="announcements-tab" data-bs-toggle="tab" data-bs-target="#announcements-pane" type="button" role="tab">
                                <i class="fas fa-bullhorn me-2"></i>Announcements
                                <?php if (!empty($announcements)): ?>
                                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="margin-top: 15px; margin-left: -20px;">
                                        <?php echo count($announcements); ?>
                                    </span>
                                <?php endif; ?>
                            </button>
                        </li>
                    </ul>
                </div>
                <div class="card-body p-4 tab-content">
                    <!-- Lesson Content Pane -->
                    <div class="tab-pane fade show active" id="content-pane" role="tabpanel">
                        <h2 class="fw-bold mb-4"><?php echo sanitize($currentLesson['title']); ?></h2>
                    
                    <!-- Video Content -->
                    <?php if ($currentLesson['content_type'] === 'video' && $currentLesson['video_url']): ?>
                    <div class="video-container mb-4">
                        <video id="lesson-video" controls controlsList="nodownload">
                            <source src="<?php echo sanitize($currentLesson['video_url']); ?>" type="video/mp4">
                            Your browser does not support the video tag.
                        </video>
                    </div>
                    <script>
                        const video = document.getElementById('lesson-video');
                        if (video) {
                            trackVideoProgress(video, <?php echo $lessonId; ?>, <?php echo $courseId; ?>);
                        }
                    </script>
                    <?php endif; ?>
                    
                    <!-- Text Content -->
                    <?php if ($currentLesson['text_content']): ?>
                    <div class="lesson-content mb-4">
                        <?php echo nl2br(sanitize($currentLesson['text_content'])); ?>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Downloadable Materials -->
                    <?php if (!empty($materials)): ?>
                    <div class="mb-4">
                        <h5 class="fw-bold mb-3">Downloadable Resources</h5>
                        <div class="list-group">
                            <?php foreach ($materials as $material): ?>
                            <a href="<?php echo sanitize($material['file_path']); ?>" 
                               class="list-group-item list-group-item-action" download>
                                <i class="fas fa-download me-2"></i>
                                <?php echo sanitize($material['filename']); ?>
                                <?php if ($material['description']): ?>
                                    <small class="text-muted d-block"><?php echo sanitize($material['description']); ?></small>
                                <?php endif; ?>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Mark Complete Button -->
                    <?php if (!$currentLesson['is_completed']): ?>
                    <button id="mark-complete-btn" class="btn btn-primary" 
                            onclick="markLessonComplete(<?php echo $lessonId; ?>, <?php echo $courseId; ?>)">
                        <i class="fas fa-check me-2"></i>Mark as Complete
                    </button>
                    <?php else: ?>
                    <button class="btn btn-success" disabled>
                        <i class="fas fa-check me-2"></i>Completed
                    </button>
                    <?php endif; ?>
                    </div>

                    <!-- Announcements Pane -->
                    <div class="tab-pane fade" id="announcements-pane" role="tabpanel">
                        <h3 class="fw-bold mb-4">Course Announcements</h3>
                        <?php if (empty($announcements)): ?>
                            <div class="text-center py-5">
                                <div class="bg-light p-4 rounded-circle d-inline-block mb-3">
                                    <i class="fas fa-bullhorn fs-1 text-muted opacity-50"></i>
                                </div>
                                <p class="text-muted">No announcements for this course yet.</p>
                            </div>
                        <?php else: ?>
                            <div class="announcement-list">
                                <?php foreach ($announcements as $ann): ?>
                                    <div class="card mb-3 border-0 bg-light rounded-4">
                                        <div class="card-body p-4">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <h5 class="fw-bold mb-0 text-primary"><?php echo sanitize($ann['title']); ?></h5>
                                                <small class="text-muted"><?php echo date('M d, Y', strtotime($ann['created_at'])); ?></small>
                                            </div>
                                            <div class="text-dark">
                                                <?php echo nl2br(sanitize($ann['message'])); ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Reviews Pane -->
                    <div class="tab-pane fade" id="reviews-pane" role="tabpanel">
                        <h3 class="fw-bold mb-4">Course Review</h3>
                        <div class="card bg-light border-0 rounded-4">
                            <div class="card-body p-4">
                                <form action="course-actions.php" method="POST">
                                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                    <input type="hidden" name="action" value="submit_review">
                                    <input type="hidden" name="course_id" value="<?php echo $courseId; ?>">
                                    
                                    <div class="mb-4 text-center">
                                        <label class="form-label fw-bold d-block mb-3">Rate this course</label>
                                        <div class="rating-input">
                                            <?php $currentRating = $userReview['rating'] ?? 0; ?>
                                            <?php for ($i = 5; $i >= 1; $i--): ?>
                                                <input type="radio" name="rating" value="<?php echo $i; ?>" id="rating-<?php echo $i; ?>" <?php echo $currentRating == $i ? 'checked' : ''; ?> required>
                                                <label for="rating-<?php echo $i; ?>"><i class="fas fa-star"></i></label>
                                            <?php endfor; ?>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label fw-bold">Your Feedback</label>
                                        <textarea name="comment" class="form-control" rows="4" placeholder="Share your experience..."><?php echo sanitize($userReview['comment'] ?? ''); ?></textarea>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary px-4">
                                        <?php echo $userReview ? 'Update Review' : 'Submit Review'; ?>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Unenroll Confirmation Modal -->
            <div class="modal fade" id="unenrollModal" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title fw-bold text-danger">End Course?</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <p>Are you sure you want to end this course? You will lose your progress and assume "Dropped" status.</p>
                            <p class="small text-muted mb-0">You can always re-enroll later, but you'll have to start over.</p>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                            <form action="course-actions.php" method="POST">
                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                <input type="hidden" name="action" value="unenroll">
                                <input type="hidden" name="course_id" value="<?php echo $courseId; ?>">
                                <button type="submit" class="btn btn-danger">Yes, End Course</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <style>
                .rating-input {
                    display: flex;
                    flex-direction: row-reverse;
                    justify-content: center;
                    gap: 0.5rem;
                }
                .rating-input input { display: none; }
                .rating-input label {
                    font-size: 2rem;
                    color: #ddd;
                    cursor: pointer;
                    transition: color 0.2s;
                }
                .rating-input input:checked ~ label,
                .rating-input label:hover,
                .rating-input label:hover ~ label {
                    color: #ffc107;
                }
            </style>
            
            <!-- Quiz Section -->
            <?php if ($quiz): ?>
            <div class="card">
                <div class="card-body">
                    <h4 class="fw-bold mb-3">
                        <i class="fas fa-question-circle me-2"></i><?php echo sanitize($quiz['title']); ?>
                    </h4>
                    
                    <?php if ($quiz['description']): ?>
                        <p class="text-muted"><?php echo sanitize($quiz['description']); ?></p>
                    <?php endif; ?>
                    
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        Passing score: <?php echo $quiz['passing_score']; ?>%
                        <?php if ($quiz['max_attempts']): ?>
                            | Maximum attempts: <?php echo $quiz['max_attempts']; ?>
                            (Used: <?php echo $quiz['attempt_count']; ?>)
                        <?php endif; ?>
                    </div>
                    
                    <?php if ($quiz['max_attempts'] && $quiz['attempt_count'] >= $quiz['max_attempts']): ?>
                        <div class="alert alert-warning">
                            You have used all your attempts for this quiz.
                        </div>
                    <?php else: ?>
                        <form id="quiz-form" onsubmit="event.preventDefault(); submitQuizForm();">
                            <input type="hidden" name="quiz_id" value="<?php echo $quiz['quiz_id']; ?>">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                            
                            <div class="quiz-container">
                                <?php foreach ($quiz['questions'] as $qIndex => $question): ?>
                                <div class="quiz-question">
                                    <h6 class="fw-semibold mb-3">
                                        Question <?php echo $qIndex + 1; ?>: <?php echo sanitize($question['question_text']); ?>
                                    </h6>
                                    
                                    <?php
                                    $answers = [];
                                    if ($question['answers']) {
                                        foreach (explode('||', $question['answers']) as $answerData) {
                                            list($id, $text, $isCorrect) = explode(':', $answerData);
                                            $answers[] = ['id' => $id, 'text' => $text, 'is_correct' => $isCorrect];
                                        }
                                    }
                                    ?>
                                    
                                    <?php foreach ($answers as $aIndex => $answer): ?>
                                    <div class="quiz-option">
                                        <input type="radio" 
                                               name="answers[<?php echo $question['question_id']; ?>]" 
                                               value="<?php echo $answer['id']; ?>" 
                                               id="q<?php echo $question['question_id']; ?>_a<?php echo $aIndex; ?>"
                                               required>
                                        <label for="q<?php echo $question['question_id']; ?>_a<?php echo $aIndex; ?>">
                                            <?php echo sanitize($answer['text']); ?>
                                        </label>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <?php endforeach; ?>
                                
                                <button type="submit" id="submit-quiz-btn" class="btn btn-primary">
                                    <i class="fas fa-paper-plane me-2"></i>Submit Quiz
                                </button>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
            
            <script>
            function submitQuizForm() {
                const form = document.getElementById('quiz-form');
                const formData = new FormData(form);
                submitQuiz(<?php echo $quiz['quiz_id']; ?>, formData);
            }
            </script>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
