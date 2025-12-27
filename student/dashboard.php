<?php
require_once __DIR__ . '/../config/config.php';

requireLogin();
requireRole('student');

$pageTitle = 'My Learning';

$db = getDB();
$userId = getCurrentUserId();

// Get enrolled courses with progress
$stmt = $db->prepare("
    SELECT c.*, e.progress_percentage, e.last_accessed, e.status,
           u.name as instructor_name, u.is_verified_badge,
           (SELECT COUNT(*) FROM lessons WHERE course_id = c.course_id) as total_lessons,
           (SELECT COUNT(*) FROM progress WHERE user_id = ? AND course_id = c.course_id AND completed = TRUE) as completed_lessons
    FROM enrollments e
    JOIN courses c ON e.course_id = c.course_id
    JOIN users u ON c.instructor_id = u.user_id
    WHERE e.user_id = ? AND e.status = 'active'
    ORDER BY e.last_accessed DESC, e.enroll_date DESC
");
$stmt->execute([$userId, $userId]);
$enrolledCourses = $stmt->fetchAll();

// Get certificates
$certificates = $db->prepare("
    SELECT cert.*, c.title as course_title
    FROM certificates cert
    JOIN courses c ON cert.course_id = c.course_id
    WHERE cert.user_id = ?
    ORDER BY cert.issued_at DESC
");
$certificates->execute([$userId]);
$certificates = $certificates->fetchAll();

// Get recent activity
$recentActivity = $db->prepare("
    SELECT p.*, l.title as lesson_title, c.title as course_title
    FROM progress p
    JOIN lessons l ON p.lesson_id = l.lesson_id
    JOIN courses c ON p.course_id = c.course_id
    WHERE p.user_id = ?
    ORDER BY p.completed_at DESC
    LIMIT 5
");
$recentActivity->execute([$userId]);
$recentActivity = $recentActivity->fetchAll();
?>

<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="container my-5">
    <div class="row mb-4">
        <div class="col-md-8">
            <h1 class="fw-bold mb-2">My Learning</h1>
            <p class="text-muted">Track your progress and continue learning</p>
        </div>
        <div class="col-md-4 text-md-end">
            <a href="<?php echo url('student/messages.php'); ?>" class="btn btn-outline-primary me-2">
                <i class="fas fa-envelope me-2"></i>My Messages
            </a>
            <a href="<?php echo url('courses/browse.php'); ?>" class="btn btn-primary">
                <i class="fas fa-search me-2"></i>Browse More Courses
            </a>
        </div>
    </div>
    
    <!-- Stats -->
    <div class="row mb-4">
        <div class="col-md-3 col-6 mb-3">
            <div class="dashboard-stat">
                <div class="dashboard-stat-value"><?php echo count($enrolledCourses); ?></div>
                <div class="dashboard-stat-label">Enrolled Courses</div>
            </div>
        </div>
        <div class="col-md-3 col-6 mb-3">
            <div class="dashboard-stat" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);">
                <div class="dashboard-stat-value">
                    <?php
                    $completed = array_filter($enrolledCourses, fn($c) => $c['progress_percentage'] >= 100);
                    echo count($completed);
                    ?>
                </div>
                <div class="dashboard-stat-label">Completed</div>
            </div>
        </div>
        <div class="col-md-3 col-6 mb-3">
            <div class="dashboard-stat" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">
                <div class="dashboard-stat-value">
                    <?php
                    $inProgress = array_filter($enrolledCourses, fn($c) => $c['progress_percentage'] > 0 && $c['progress_percentage'] < 100);
                    echo count($inProgress);
                    ?>
                </div>
                <div class="dashboard-stat-label">In Progress</div>
            </div>
        </div>
        <div class="col-md-3 col-6 mb-3">
            <div class="dashboard-stat" style="background: linear-gradient(135deg, #ec4899 0%, #db2777 100%);">
                <div class="dashboard-stat-value"><?php echo count($certificates); ?></div>
                <div class="dashboard-stat-label">Certificates</div>
            </div>
        </div>
    </div>
    
    <!-- Enrolled Courses -->
    <div class="mb-5">
        <h3 class="fw-bold mb-3">My Courses</h3>
        
        <?php if (empty($enrolledCourses)): ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle me-2"></i>
                You haven't enrolled in any courses yet. 
                <a href="<?php echo url('courses/browse.php'); ?>" class="alert-link">Browse courses</a> to get started!
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($enrolledCourses as $course): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card dashboard-card h-100">
                        <img src="<?php echo getCourseThumbnail($course); ?>" 
                             class="course-card-img" alt="<?php echo sanitize($course['title']); ?>">
                        <div class="card-body">
                            <h5 class="course-title mb-2">
                                <a href="<?php echo url('student/course-player.php?course=' . $course['course_id']); ?>" 
                                   class="text-decoration-none text-dark">
                                    <?php echo sanitize($course['title']); ?>
                                </a>
                            </h5>
                            <p class="course-instructor mb-3">
                                <?php echo renderInstructorInfo($course, false); // Keep simple for card layout ?>
                            </p>
                            
                            <div class="mb-2">
                                <div class="d-flex justify-content-between mb-1">
                                    <small class="text-muted">Progress</small>
                                    <small class="fw-semibold"><?php echo round($course['progress_percentage']); ?>%</small>
                                </div>
                                <div class="progress progress-custom">
                                    <div class="progress-bar progress-bar-custom" 
                                         style="width: <?php echo $course['progress_percentage']; ?>%"
                                         role="progressbar"></div>
                                </div>
                            </div>
                            
                            <div class="d-flex justify-content-between text-muted small mb-3">
                                <span><?php echo $course['completed_lessons']; ?> / <?php echo $course['total_lessons']; ?> lessons</span>
                                <?php if ($course['last_accessed']): ?>
                                    <span>Last: <?php echo timeAgo($course['last_accessed']); ?></span>
                                <?php endif; ?>
                            </div>
                            
                            <?php if ($course['progress_percentage'] >= 100): ?>
                                <a href="<?php echo url('certificates/download.php?course=' . $course['course_id']); ?>" 
                                   class="btn btn-success w-100">
                                    <i class="fas fa-certificate me-2"></i>View Certificate
                                </a>
                            <?php else: ?>
                                <a href="<?php echo url('student/course-player.php?course=' . $course['course_id']); ?>" 
                                   class="btn btn-primary w-100">
                                    <i class="fas fa-play me-2"></i>Continue Learning
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Certificates -->
    <?php if (!empty($certificates)): ?>
    <div class="mb-5">
        <h3 class="fw-bold mb-3">My Certificates</h3>
        <div class="row g-3">
            <?php foreach ($certificates as $cert): ?>
            <div class="col-md-6">
                <div class="card dashboard-card">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="me-3">
                                <i class="fas fa-certificate text-warning" style="font-size: 3rem;"></i>
                            </div>
                            <div class="flex-grow-1">
                                <h6 class="mb-1"><?php echo sanitize($cert['course_title']); ?></h6>
                                <p class="text-muted small mb-2">
                                    Issued: <?php echo date('M d, Y', strtotime($cert['issued_at'])); ?>
                                </p>
                                <p class="text-muted small mb-0">
                                    Code: <?php echo $cert['certificate_code']; ?>
                                </p>
                            </div>
                            <div>
                                <a href="<?php echo url('certificates/download.php?id=' . $cert['certificate_id']); ?>" 
                                   class="btn btn-sm btn-outline-primary" target="_blank">
                                    <i class="fas fa-download"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Recent Activity -->
    <?php if (!empty($recentActivity)): ?>
    <div class="mb-5">
        <h3 class="fw-bold mb-3">Recent Activity</h3>
        <div class="card">
            <div class="list-group list-group-flush">
                <?php foreach ($recentActivity as $activity): ?>
                <div class="list-group-item">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-check-circle text-success me-3"></i>
                        <div class="flex-grow-1">
                            <h6 class="mb-0"><?php echo sanitize($activity['lesson_title']); ?></h6>
                            <small class="text-muted"><?php echo sanitize($activity['course_title']); ?></small>
                        </div>
                        <small class="text-muted"><?php echo timeAgo($activity['completed_at']); ?></small>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
