<?php
require_once __DIR__ . '/../config/config.php';

$courseId = intval($_GET['id'] ?? 0);

if (!$courseId) {
    redirect(url('courses/browse.php'));
}

$db = getDB();

// Get course details
$stmt = $db->prepare("
    SELECT c.*, u.user_id as instructor_id, u.name as instructor_name, u.profile_photo as instructor_photo, u.bio as instructor_bio, u.is_verified_badge,
           cat.name as category_name, cat.slug as category_slug,
           (SELECT AVG(rating) FROM reviews WHERE course_id = c.course_id) as avg_rating,
           (SELECT COUNT(*) FROM reviews WHERE course_id = c.course_id) as review_count,
           (SELECT COUNT(*) FROM enrollments WHERE course_id = c.course_id) as student_count
    FROM courses c
    JOIN users u ON c.instructor_id = u.user_id
    JOIN categories cat ON c.category_id = cat.category_id
    WHERE c.course_id = ? AND c.is_published = TRUE
");
$stmt->execute([$courseId]);
$course = $stmt->fetch();

if (!$course) {
    setFlashMessage('error', 'Course not found');
    redirect(url('courses/browse.php'));
}

$pageTitle = $course['title'];
$pageDescription = $course['short_description'] ?: substr($course['description'], 0, 160);

// Check if user is enrolled
$isEnrolled = false;
if (isLoggedIn()) {
    $isEnrolled = isEnrolled(getCurrentUserId(), $courseId);
}

// Get curriculum (sections and lessons)
$curriculumStmt = $db->prepare("SELECT * FROM sections WHERE course_id = ? ORDER BY position ASC");
$curriculumStmt->execute([$courseId]);
$sections = $curriculumStmt->fetchAll();

foreach ($sections as &$section) {
    $lessonStmt = $db->prepare("
        SELECT l.*, 
               (SELECT COUNT(*) FROM quizzes WHERE lesson_id = l.lesson_id) as quiz_count
        FROM lessons l
        WHERE l.section_id = ?
        ORDER BY l.position ASC
    ");
    $lessonStmt->execute([$section['section_id']]);
    $section['lessons'] = $lessonStmt->fetchAll();
}
unset($section);

// Static lessons not in sections
$standaloneLessonsStmt = $db->prepare("
    SELECT l.*, 
           (SELECT COUNT(*) FROM quizzes WHERE lesson_id = l.lesson_id) as quiz_count
    FROM lessons l
    WHERE l.course_id = ? AND l.section_id IS NULL
    ORDER BY l.position ASC
");
$standaloneLessonsStmt->execute([$courseId]);
$standaloneLessons = $standaloneLessonsStmt->fetchAll();

// Get reviews
$reviews = $db->prepare("
    SELECT r.*, u.name as user_name
    FROM reviews r
    JOIN users u ON r.user_id = u.user_id
    WHERE r.course_id = ? AND r.is_approved = TRUE
    ORDER BY r.created_at DESC
    LIMIT 10
");
$reviews->execute([$courseId]);
$reviews = $reviews->fetchAll();

// Calculate rating distribution
$ratingDist = $db->prepare("
    SELECT rating, COUNT(*) as count
    FROM reviews
    WHERE course_id = ? AND is_approved = TRUE
    GROUP BY rating
    ORDER BY rating DESC
");
$ratingDist->execute([$courseId]);
$ratingDistribution = array_column($ratingDist->fetchAll(), 'count', 'rating');
?>

<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="container my-5">
    <div class="row">
        <!-- Main Content -->
        <div class="col-lg-8">
            <!-- Course Header -->
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?php echo url(); ?>">Home</a></li>
                    <li class="breadcrumb-item"><a href="<?php echo url('courses/browse.php'); ?>">Courses</a></li>
                    <li class="breadcrumb-item"><a href="<?php echo url('courses/browse.php?category=' . $course['category_slug']); ?>">
                        <?php echo sanitize($course['category_name']); ?>
                    </a></li>
                    <li class="breadcrumb-item active"><?php echo sanitize($course['title']); ?></li>
                </ol>
            </nav>
            
            <h1 class="fw-bold mb-3"><?php echo sanitize($course['title']); ?></h1>
            
            <p class="lead text-muted"><?php echo sanitize($course['short_description']); ?></p>
            
            <div class="d-flex align-items-center gap-3 mb-4">
                <div class="course-rating">
                    <span class="stars">
                        <?php
                        $rating = round($course['avg_rating'] ?? 0, 1);
                        for ($i = 1; $i <= 5; $i++) {
                            if ($i <= $rating) {
                                echo '<i class="fas fa-star"></i>';
                            } elseif ($i - 0.5 <= $rating) {
                                echo '<i class="fas fa-star-half-alt"></i>';
                            } else {
                                echo '<i class="far fa-star"></i>';
                            }
                        }
                        ?>
                    </span>
                    <strong><?php echo $rating; ?></strong>
                    <span class="text-muted">(<?php echo $course['review_count']; ?> reviews)</span>
                </div>
                <div class="text-muted">
                    <i class="fas fa-users me-1"></i><?php echo number_format($course['student_count']); ?> students
                </div>
                <div class="text-muted">
                    <i class="fas fa-signal me-1"></i><?php echo ucfirst($course['level']); ?>
                </div>
                <div class="text-muted">
                    <i class="fas fa-globe me-1"></i><?php echo $course['language']; ?>
                </div>
            </div>
            
            <!-- Preview Video -->
            <?php if ($course['preview_video']): ?>
            <div class="video-container mb-4">
                <iframe src="<?php echo sanitize($course['preview_video']); ?>" 
                        frameborder="0" allowfullscreen></iframe>
            </div>
            <?php else: ?>
            <img src="<?php echo getCourseThumbnail($course); ?>" 
                 class="img-fluid rounded mb-4" alt="<?php echo sanitize($course['title']); ?>">
            <?php endif; ?>
            
            <!-- What You'll Learn -->
            <?php if ($course['what_you_learn']): ?>
            <div class="card mb-4">
                <div class="card-body">
                    <h4 class="fw-bold mb-3">What you'll learn</h4>
                    <div class="row">
                        <?php
                        $learningPoints = explode("\n", $course['what_you_learn']);
                        foreach ($learningPoints as $point):
                            if (trim($point)):
                        ?>
                        <div class="col-md-6 mb-2">
                            <i class="fas fa-check text-success me-2"></i><?php echo sanitize(trim($point)); ?>
                        </div>
                        <?php endif; endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Description -->
            <div class="mb-4">
                <h4 class="fw-bold mb-3">Description</h4>
                <div class="text-muted">
                    <?php echo nl2br(sanitize($course['description'])); ?>
                </div>
            </div>
            
            <!-- Requirements -->
            <?php if ($course['requirements']): ?>
            <div class="mb-4">
                <h4 class="fw-bold mb-3">Requirements</h4>
                <ul class="text-muted">
                    <?php
                    $requirements = explode("\n", $course['requirements']);
                    foreach ($requirements as $req):
                        if (trim($req)):
                    ?>
                    <li><?php echo sanitize(trim($req)); ?></li>
                    <?php endif; endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>
            
            <!-- Curriculum -->
            <div class="mb-4">
                <h4 class="fw-bold mb-3">Course Curriculum</h4>
                
                <div class="accordion" id="curriculumAccordion">
                    <?php if (empty($sections) && empty($standaloneLessons)): ?>
                        <p class="text-muted">No lessons available yet.</p>
                    <?php endif; ?>

                    <?php foreach ($sections as $sIdx => $section): ?>
                    <div class="accordion-item shadow-sm border-0 mb-3 overflow-hidden rounded">
                        <h2 class="accordion-header">
                            <button class="accordion-button bg-light fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#section<?php echo $section['section_id']; ?>">
                                <?php echo sanitize($section['title']); ?>
                                <span class="ms-auto me-3 small text-muted"><?php echo count($section['lessons']); ?> lessons</span>
                            </button>
                        </h2>
                        <div id="section<?php echo $section['section_id']; ?>" class="accordion-collapse collapse show">
                            <div class="accordion-body p-0">
                                <ul class="list-group list-group-flush">
                                    <?php foreach ($section['lessons'] as $lIdx => $lesson): ?>
                                    <li class="list-group-item d-flex align-items-center py-3">
                                        <div class="me-3">
                                            <?php if ($lesson['content_type'] === 'video'): ?>
                                                <i class="fas fa-play-circle text-primary"></i>
                                            <?php else: ?>
                                                <i class="fas fa-file-alt text-muted"></i>
                                            <?php endif; ?>
                                        </div>
                                        <div class="flex-grow-1">
                                            <span class="text-dark"><?php echo sanitize($lesson['title']); ?></span>
                                            <?php if ($lesson['is_preview']): ?>
                                                <span class="badge bg-success-subtle text-success ms-2">Preview</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="text-muted small">
                                            <?php if ($lesson['video_duration']): ?>
                                                <?php echo gmdate("i:s", $lesson['video_duration']); ?>
                                            <?php endif; ?>
                                            
                                            <?php if ($lesson['is_preview'] || $isEnrolled): ?>
                                                <a href="<?php echo url('student/course-player.php?course=' . $courseId . '&lesson=' . $lesson['lesson_id']); ?>" class="btn btn-sm btn-outline-primary ms-3">
                                                    <i class="fas fa-play"></i>
                                                </a>
                                            <?php else: ?>
                                                <i class="fas fa-lock ms-3"></i>
                                            <?php endif; ?>
                                        </div>
                                    </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>

                    <?php if (!empty($standaloneLessons)): ?>
                    <div class="accordion-item shadow-sm border-0 mb-3 overflow-hidden rounded">
                        <h2 class="accordion-header">
                            <button class="accordion-button bg-light fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#standaloneSection">
                                Other Lessons
                            </button>
                        </h2>
                        <div id="standaloneSection" class="accordion-collapse collapse show">
                            <div class="accordion-body p-0">
                                <ul class="list-group list-group-flush">
                                    <?php foreach ($standaloneLessons as $lesson): ?>
                                    <li class="list-group-item d-flex align-items-center py-3">
                                        <i class="fas <?php echo $lesson['content_type'] === 'video' ? 'fa-play-circle text-primary' : 'fa-file-alt text-muted'; ?> me-3"></i>
                                        <div class="flex-grow-1">
                                            <span><?php echo sanitize($lesson['title']); ?></span>
                                        </div>
                                        <div class="text-muted small">
                                            <?php if ($lesson['is_preview'] || $isEnrolled): ?>
                                                <a href="<?php echo url('student/course-player.php?course=' . $courseId . '&lesson=' . $lesson['lesson_id']); ?>" class="btn btn-sm btn-outline-primary ms-3">
                                                    <i class="fas fa-play"></i>
                                                </a>
                                            <?php else: ?>
                                                <i class="fas fa-lock ms-3"></i>
                                            <?php endif; ?>
                                        </div>
                                    </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Instructor -->
            <div class="card mb-4">
                <div class="card-body">
                    <h4 class="fw-bold mb-3">Instructor</h4>
                    <div class="d-flex align-items-start">
                        <div class="me-3">
                             <?php echo renderInstructorInfo($course, true); ?>
                        </div>
                        <div>
                            <?php if ($course['instructor_bio']): ?>
                                <p class="text-muted mb-0 mt-2"><?php echo sanitize($course['instructor_bio']); ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Reviews -->
            <div class="mb-4">
                <h4 class="fw-bold mb-3">Student Reviews</h4>
                
                <?php if ($course['review_count'] > 0): ?>
                    <div class="row mb-4">
                        <div class="col-md-4 text-center">
                            <div class="display-4 fw-bold text-primary"><?php echo $rating; ?></div>
                            <div class="stars mb-2">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <?php if ($i <= $rating): ?>
                                        <i class="fas fa-star"></i>
                                    <?php elseif ($i - 0.5 <= $rating): ?>
                                        <i class="fas fa-star-half-alt"></i>
                                    <?php else: ?>
                                        <i class="far fa-star"></i>
                                    <?php endif; ?>
                                <?php endfor; ?>
                            </div>
                            <div class="text-muted"><?php echo $course['review_count']; ?> reviews</div>
                        </div>
                        <div class="col-md-8">
                            <?php for ($i = 5; $i >= 1; $i--): ?>
                            <div class="d-flex align-items-center mb-2">
                                <div style="width: 60px;"><?php echo $i; ?> stars</div>
                                <div class="progress flex-grow-1 mx-2" style="height: 8px;">
                                    <?php
                                    $count = $ratingDistribution[$i] ?? 0;
                                    $percentage = $course['review_count'] > 0 ? ($count / $course['review_count']) * 100 : 0;
                                    ?>
                                    <div class="progress-bar bg-warning" style="width: <?php echo $percentage; ?>%"></div>
                                </div>
                                <div style="width: 40px;" class="text-end"><?php echo $count; ?></div>
                            </div>
                            <?php endfor; ?>
                        </div>
                    </div>
                    
                    <?php foreach ($reviews as $review): ?>
                    <div class="review-card">
                        <div class="review-header">
                            <div class="reviewer-info">
                                <div class="reviewer-avatar">
                                    <?php echo strtoupper(substr($review['user_name'], 0, 1)); ?>
                                </div>
                                <div>
                                    <h6 class="mb-0"><?php echo sanitize($review['user_name']); ?></h6>
                                    <div class="stars small">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="fas fa-star <?php echo $i <= $review['rating'] ? '' : 'text-muted'; ?>"></i>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                            </div>
                            <small class="text-muted"><?php echo timeAgo($review['created_at']); ?></small>
                        </div>
                        <?php if ($review['comment']): ?>
                            <p class="mb-0"><?php echo sanitize($review['comment']); ?></p>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-muted">No reviews yet. Be the first to review this course!</p>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Sidebar -->
        <div class="col-lg-4">
            <div class="card sticky-top" style="top: 100px;">
                <div class="card-body">
                    <div class="text-center mb-3">
                        <?php if ($course['price'] > 0): ?>
                            <h2 class="course-price mb-0"><?php echo formatCurrency($course['price'], $course['currency']); ?></h2>
                        <?php else: ?>
                            <h2 class="text-success mb-0">FREE</h2>
                        <?php endif; ?>
                    </div>
                    
                    <?php if ($isEnrolled): ?>
                        <a href="<?php echo url('student/course-player.php?course=' . $courseId); ?>" 
                           class="btn btn-success w-100 mb-3">
                            <i class="fas fa-play me-2"></i>Continue Learning
                        </a>
                    <?php elseif (isLoggedIn()): ?>
                        <a href="<?php echo url('courses/enroll.php?id=' . $courseId); ?>" 
                           class="btn btn-primary w-100 mb-3">
                            <i class="fas fa-shopping-cart me-2"></i>
                            <?php echo $course['price'] > 0 ? 'Buy Now' : 'Enroll Now'; ?>
                        </a>
                    <?php else: ?>
                        <a href="<?php echo url('auth/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI'])); ?>" 
                           class="btn btn-primary w-100 mb-3">
                            <i class="fas fa-sign-in-alt me-2"></i>Login to Enroll
                        </a>
                    <?php endif; ?>
                    
                    <hr>
                    
                    <h6 class="fw-bold mb-3">This course includes:</h6>
                    <ul class="list-unstyled">
                        <li class="mb-2"><i class="fas fa-video text-primary me-2"></i><?php echo count($lessons); ?> lessons</li>
                        <li class="mb-2"><i class="fas fa-infinity text-primary me-2"></i>Lifetime access</li>
                        <li class="mb-2"><i class="fas fa-mobile-alt text-primary me-2"></i>Access on mobile and desktop</li>
                        <li class="mb-2"><i class="fas fa-certificate text-primary me-2"></i>Certificate of completion</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
