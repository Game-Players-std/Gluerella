<?php
require_once __DIR__ . '/../config/config.php';

requireLogin();
requireRole('instructor');

$pageTitle = 'Instructor Dashboard';

$db = getDB();
$instructorId = getCurrentUserId();

// Get instructor details
$instructor = $db->prepare("SELECT is_verified_badge FROM users WHERE user_id = ?");
$instructor->execute([$instructorId]);
$instructor = $instructor->fetch();

// Get instructor's courses
$courses = $db->prepare("
    SELECT c.*,
           (SELECT COUNT(*) FROM enrollments WHERE course_id = c.course_id) as student_count,
           (SELECT AVG(rating) FROM reviews WHERE course_id = c.course_id) as avg_rating,
           (SELECT COUNT(*) FROM reviews WHERE course_id = c.course_id) as review_count
    FROM courses c
    WHERE c.instructor_id = ?
    ORDER BY c.created_at DESC
");
$courses->execute([$instructorId]);
$courses = $courses->fetchAll();

// Calculate total earnings
$earnings = $db->prepare("
    SELECT SUM(t.amount) as total_earnings, COUNT(*) as total_sales
    FROM transactions t
    JOIN courses c ON t.course_id = c.course_id
    WHERE c.instructor_id = ? AND t.payment_status = 'completed'
");
$earnings->execute([$instructorId]);
$earnings = $earnings->fetch();

// Calculate instructor share (after platform fee)
$platformFee = PLATFORM_FEE_PERCENTAGE / 100;
$instructorEarnings = ($earnings['total_earnings'] ?? 0) * (1 - $platformFee);

// Get total students
$totalStudents = $db->prepare("
    SELECT COUNT(DISTINCT e.user_id) as total
    FROM enrollments e
    JOIN courses c ON e.course_id = c.course_id
    WHERE c.instructor_id = ?
");
$totalStudents->execute([$instructorId]);
$totalStudents = $totalStudents->fetchColumn();

// Recent enrollments
$recentEnrollments = $db->prepare("
    SELECT e.*, c.title as course_title, u.name as student_name
    FROM enrollments e
    JOIN courses c ON e.course_id = c.course_id
    JOIN users u ON e.user_id = u.user_id
    WHERE c.instructor_id = ?
    ORDER BY e.enroll_date DESC
    LIMIT 10
");
$recentEnrollments->execute([$instructorId]);
$recentEnrollments = $recentEnrollments->fetchAll();
?>

<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="container my-5">
    <div class="row mb-4">
        <div class="col-md-8">
            <h1 class="fw-bold mb-2">
                Instructor Dashboard
                <?php if ($instructor['is_verified_badge']): ?>
                    <i class="fas fa-check-circle text-primary ms-1" title="Verified Instructor" style="font-size: 0.6em; vertical-align: middle;"></i>
                <?php endif; ?>
            </h1>
            <p class="text-muted">Manage your courses and track your performance</p>
        </div>
        <div class="col-md-4 text-md-end">
            <?php if (isInstructorApproved()): ?>
                <a href="<?php echo url('instructor/course-create.php'); ?>" class="btn btn-primary">
                    <i class="fas fa-plus me-2"></i>Create New Course
                </a>
            <?php else: ?>
                <button class="btn btn-primary" disabled title="Awaiting Verification">
                    <i class="fas fa-plus me-2"></i>Create New Course
                </button>
            <?php endif; ?>
        </div>
    </div>

    <?php 
    $instructorStatus = getInstructorStatus();
    if ($instructorStatus !== 'approved'): 
    ?>
    <div class="alert alert-warning mb-4 py-3">
        <div class="d-flex align-items-center">
            <i class="fas fa-exclamation-circle fs-3 me-3"></i>
            <div>
                <h5 class="alert-heading mb-1">Action Required: Verification Pending</h5>
                <p class="mb-0">You must be verified before you can publish courses. 
                    <a href="<?php echo url('instructor/verify-instructor.php'); ?>" class="alert-link fw-bold">Complete your profile and check status &raquo;</a>
                </p>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if (!$instructor['is_verified_badge']): ?>
    <div class="card border-0 shadow-sm mb-4" style="background: linear-gradient(90deg, #eff6ff 0%, #ffffff 100%); border-left: 4px solid #3b82f6 !important;">
        <div class="card-body py-3 d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center">
                <div class="bg-primary bg-opacity-10 p-2 rounded-circle me-3">
                    <i class="fas fa-certificate text-primary"></i>
                </div>
                <div>
                    <h6 class="mb-0 fw-bold">Get Your Blue Tick!</h6>
                    <small class="text-muted">Boost your credibility and increase sales with the Verified Badge.</small>
                </div>
            </div>
            <a href="<?php echo url('instructor/get-verified.php'); ?>" class="btn btn-primary btn-sm px-4">Get Verified</a>
        </div>
    </div>
    <?php endif; ?>

    <?php if (isset($_GET['feedback_id'])): 
        $feedbackCourse = $db->prepare("SELECT title, admin_feedback FROM courses WHERE course_id = ? AND instructor_id = ?");
        $feedbackCourse->execute([(int)$_GET['feedback_id'], $instructorId]);
        $fCourse = $feedbackCourse->fetch();
        if ($fCourse && $fCourse['admin_feedback']):
    ?>
    <div class="alert alert-danger mb-4 py-3 shadow-sm border-start border-4 border-danger">
        <div class="d-flex align-items-center">
            <i class="fas fa-comment-dots fs-3 me-3"></i>
            <div>
                <h5 class="alert-heading mb-1 text-danger fw-bold">Feedback for: <?php echo sanitize($fCourse['title']); ?></h5>
                <p class="mb-0"><?php echo nl2br(sanitize($fCourse['admin_feedback'])); ?></p>
            </div>
        </div>
    </div>
    <?php endif; endif; ?>
    
    <!-- Stats -->
    <div class="row mb-4">
        <div class="col-md-3 col-6 mb-3">
            <div class="dashboard-stat shadow-sm">
                <div class="dashboard-stat-value"><?php echo count($courses); ?></div>
                <div class="dashboard-stat-label">Total Courses</div>
            </div>
        </div>
        <div class="col-md-3 col-6 mb-3">
            <div class="dashboard-stat shadow-sm" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);">
                <div class="dashboard-stat-value"><?php echo number_format($totalStudents); ?></div>
                <div class="dashboard-stat-label">Total Students</div>
            </div>
        </div>
        <div class="col-md-3 col-6 mb-3">
            <div class="dashboard-stat shadow-sm" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">
                <div class="dashboard-stat-value"><?php echo $earnings['total_sales'] ?? 0; ?></div>
                <div class="dashboard-stat-label">Total Enrollments</div>
            </div>
        </div>
        <div class="col-md-3 col-6 mb-3">
            <div class="dashboard-stat shadow-sm" style="background: linear-gradient(135deg, #ec4899 0%, #db2777 100%);">
                <div class="dashboard-stat-value"><?php echo formatCurrency($instructorEarnings); ?></div>
                <div class="dashboard-stat-label">Net Earnings</div>
            </div>
        </div>
    </div>

    <!-- Quick Management -->
    <div class="row mb-5">
        <div class="col-md-4 mb-3">
            <a href="<?php echo url('instructor/earnings.php'); ?>" class="card border-0 shadow-sm text-decoration-none h-100 p-3">
                <div class="d-flex align-items-center">
                    <div class="bg-primary-subtle text-primary p-3 rounded-circle me-3">
                        <i class="fas fa-wallet fs-4"></i>
                    </div>
                    <div>
                        <h6 class="text-dark mb-0 fw-bold">Earnings & Payouts</h6>
                        <small class="text-muted">Track your income</small>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-4 mb-3">
            <a href="<?php echo url('instructor/payout-settings.php'); ?>" class="card border-0 shadow-sm text-decoration-none h-100 p-3">
                <div class="d-flex align-items-center">
                    <div class="bg-success-subtle text-success p-3 rounded-circle me-3">
                        <i class="fas fa-university fs-4"></i>
                    </div>
                    <div>
                        <h6 class="text-dark mb-0 fw-bold">Payment Methods</h6>
                        <small class="text-muted">Configure withdrawals</small>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-4 mb-3">
            <a href="<?php echo url('instructor/announcements.php'); ?>" class="card border-0 shadow-sm text-decoration-none h-100 p-3">
                <div class="d-flex align-items-center">
                    <div class="bg-info-subtle text-info p-3 rounded-circle me-3">
                        <i class="fas fa-bullhorn fs-4"></i>
                    </div>
                    <div>
                        <h6 class="text-dark mb-0 fw-bold">Announcements</h6>
                        <small class="text-muted">Message your students</small>
                    </div>
                </div>
            </a>
        </div>
    </div>
    
    <!-- My Courses -->
    <div class="mb-5">
        <h3 class="fw-bold mb-3">My Courses</h3>
        
        <?php if (empty($courses)): ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle me-2"></i>
                You haven't created any courses yet. 
                <a href="<?php echo url('instructor/course-create.php'); ?>" class="alert-link">Create your first course</a> to get started!
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Course</th>
                            <th>Status</th>
                            <th>Students</th>
                            <th>Rating</th>
                            <th>Price</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($courses as $course): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center">
                                    <img src="<?php echo getCourseThumbnail($course); ?>" 
                                         class="rounded me-3" style="width: 60px; height: 40px; object-fit: cover;">
                                    <div>
                                        <h6 class="mb-0"><?php echo sanitize($course['title']); ?></h6>
                                        <small class="text-muted"><?php echo count(explode("\n", $course['description'] ?? '')); ?> lessons</small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <?php if ($course['status'] === 'published'): ?>
                                    <span class="badge bg-success">Published</span>
                                <?php elseif ($course['status'] === 'pending_review'): ?>
                                    <span class="badge bg-info">Pending Review</span>
                                <?php elseif ($course['status'] === 'rejected'): ?>
                                    <span class="badge bg-danger">Rejected</span>
                                    <?php if ($course['admin_feedback']): ?>
                                        <a href="?feedback_id=<?php echo $course['course_id']; ?>" class="d-block small text-danger mt-1">View Feedback</a>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="badge bg-warning">Draft</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo number_format($course['student_count']); ?></td>
                            <td>
                                <?php if ($course['review_count'] > 0): ?>
                                    <span class="text-warning">
                                        <i class="fas fa-star"></i>
                                        <?php echo round($course['avg_rating'], 1); ?>
                                    </span>
                                    <small class="text-muted">(<?php echo $course['review_count']; ?>)</small>
                                <?php else: ?>
                                    <span class="text-muted">No reviews</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo formatCurrency($course['price'], $course['currency']); ?></td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <a href="<?php echo url('courses/detail.php?id=' . $course['course_id']); ?>" 
                                       class="btn btn-outline-primary" title="View">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="<?php echo url('instructor/course-students.php?course_id=' . $course['course_id']); ?>" 
                                       class="btn btn-outline-info" title="Students">
                                        <i class="fas fa-users"></i>
                                    </a>
                                    <a href="<?php echo url('instructor/course-edit.php?id=' . $course['course_id']); ?>" 
                                       class="btn btn-outline-secondary" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Recent Enrollments -->
    <?php if (!empty($recentEnrollments)): ?>
    <div class="mb-5">
        <h3 class="fw-bold mb-3">Recent Enrollments</h3>
        <div class="card">
            <div class="list-group list-group-flush">
                <?php foreach ($recentEnrollments as $enrollment): ?>
                <div class="list-group-item">
                    <div class="d-flex align-items-center">
                        <div class="reviewer-avatar me-3">
                            <?php echo strtoupper(substr($enrollment['student_name'], 0, 1)); ?>
                        </div>
                        <div class="flex-grow-1">
                            <h6 class="mb-0"><?php echo sanitize($enrollment['student_name']); ?></h6>
                            <small class="text-muted">enrolled in <?php echo sanitize($enrollment['course_title']); ?></small>
                        </div>
                        <small class="text-muted"><?php echo timeAgo($enrollment['enroll_date']); ?></small>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
