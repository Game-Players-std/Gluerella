<?php
require_once __DIR__ . '/../config/config.php';

requireLogin();
requireRole('admin');

$pageTitle = 'Admin Dashboard';

$db = getDB();

// Get statistics
$stats = [
    'total_users' => $db->query("SELECT COUNT(*) FROM users")->fetchColumn(),
    'total_students' => $db->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn(),
    'total_instructors' => $db->query("SELECT COUNT(*) FROM users WHERE role = 'instructor'")->fetchColumn(),
    'total_courses' => $db->query("SELECT COUNT(*) FROM courses")->fetchColumn(),
    'published_courses' => $db->query("SELECT COUNT(*) FROM courses WHERE is_published = TRUE")->fetchColumn(),
    'total_enrollments' => $db->query("SELECT COUNT(*) FROM enrollments")->fetchColumn(),
    'total_revenue' => $db->query("SELECT SUM(amount) FROM transactions WHERE payment_status = 'completed'")->fetchColumn() ?? 0,
    'pending_reviews' => $db->query("SELECT COUNT(*) FROM reviews WHERE is_approved = FALSE")->fetchColumn(),
    'pending_instructors' => $db->query("SELECT COUNT(*) FROM users WHERE role = 'instructor' AND instructor_status = 'pending'")->fetchColumn(),
    'pending_courses' => $db->query("SELECT COUNT(*) FROM courses WHERE status = 'pending_review'")->fetchColumn()
];

// Recent users
$recentUsers = $db->query("
    SELECT user_id, name, email, role, created_at
    FROM users
    ORDER BY created_at DESC
    LIMIT 10
")->fetchAll();

// Recent transactions
$recentTransactions = $db->query("
    SELECT t.*, u.name as user_name, c.title as course_title
    FROM transactions t
    JOIN users u ON t.user_id = u.user_id
    LEFT JOIN courses c ON t.course_id = c.course_id
    ORDER BY t.transaction_date DESC
    LIMIT 10
")->fetchAll();

// Top courses by enrollment
$topCourses = $db->query("
    SELECT c.course_id, c.title, u.name as instructor_name,
           COUNT(e.enroll_id) as enrollment_count
    FROM courses c
    JOIN users u ON c.instructor_id = u.user_id
    LEFT JOIN enrollments e ON c.course_id = e.course_id
    WHERE c.is_published = TRUE
    GROUP BY c.course_id
    ORDER BY enrollment_count DESC
    LIMIT 5
")->fetchAll();
?>

<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="container my-5">
    <div class="row mb-4">
        <div class="col-md-8">
            <h1 class="fw-bold mb-2">Admin Dashboard</h1>
            <p class="text-muted">Platform overview and management</p>
        </div>
    </div>
    
    <!-- Stats Grid -->
    <div class="row mb-4">
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="dashboard-stat">
                <div class="dashboard-stat-value"><?php echo number_format($stats['total_users']); ?></div>
                <div class="dashboard-stat-label">Total Users</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="dashboard-stat" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);">
                <div class="dashboard-stat-value"><?php echo number_format($stats['total_courses']); ?></div>
                <div class="dashboard-stat-label">Total Courses</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="dashboard-stat" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">
                <div class="dashboard-stat-value"><?php echo number_format($stats['total_enrollments']); ?></div>
                <div class="dashboard-stat-label">Enrollments</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="dashboard-stat" style="background: linear-gradient(135deg, #ec4899 0%, #db2777 100%);">
                <div class="dashboard-stat-value"><?php echo formatCurrency($stats['total_revenue']); ?></div>
                <div class="dashboard-stat-label">Total Revenue</div>
            </div>
        </div>
    </div>
    
    <!-- Quick Actions -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h5 class="fw-bold mb-3">Quick Actions</h5>
                    <div class="d-flex gap-2 flex-wrap">
                        <a href="<?php echo url('admin/users.php'); ?>" class="btn btn-outline-primary">
                            <i class="fas fa-users me-2"></i>Manage Users
                        </a>
                        <a href="<?php echo url('admin/courses.php'); ?>" class="btn btn-outline-primary">
                            <i class="fas fa-book me-2"></i>Manage Courses
                            <?php if ($stats['pending_courses'] > 0): ?>
                                <span class="badge bg-danger"><?php echo $stats['pending_courses']; ?></span>
                            <?php endif; ?>
                        </a>
                        <a href="<?php echo url('admin/categories.php'); ?>" class="btn btn-outline-primary">
                            <i class="fas fa-tags me-2"></i>Manage Categories
                        </a>
                        <a href="<?php echo url('admin/transactions.php'); ?>" class="btn btn-outline-primary">
                            <i class="fas fa-dollar-sign me-2"></i>View Transactions
                        </a>
                        <a href="<?php echo url('admin/reports.php'); ?>" class="btn btn-outline-primary">
                            <i class="fas fa-chart-line me-2"></i>View Reports
                        </a>
                        <a href="<?php echo url('admin/reviews.php'); ?>" class="btn btn-outline-primary">
                            <i class="fas fa-star me-2"></i>Moderate Reviews
                            <?php if ($stats['pending_reviews'] > 0): ?>
                                <span class="badge bg-danger"><?php echo $stats['pending_reviews']; ?></span>
                            <?php endif; ?>
                        </a>
                        <a href="<?php echo url('admin/settings.php'); ?>" class="btn btn-outline-primary">
                            <i class="fas fa-cog me-2"></i>Site Settings
                        </a>
                        <a href="<?php echo url('admin/users.php'); ?>" class="btn btn-outline-warning">
                            <i class="fas fa-user-check me-2"></i>Instructor Requests
                            <?php if ($stats['pending_instructors'] > 0): ?>
                                <span class="badge bg-danger"><?php echo $stats['pending_instructors']; ?></span>
                            <?php endif; ?>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row">
        <!-- Recent Users -->
        <div class="col-lg-6 mb-4">
            <div class="card">
                <div class="card-header bg-white">
                    <h5 class="fw-bold mb-0">Recent Users</h5>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Joined</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentUsers as $user): ?>
                            <tr>
                                <td><?php echo sanitize($user['name']); ?></td>
                                <td><?php echo sanitize($user['email']); ?></td>
                                <td>
                                    <span class="badge bg-<?php echo $user['role'] === 'instructor' ? 'primary' : 'secondary'; ?>">
                                        <?php echo ucfirst($user['role']); ?>
                                    </span>
                                </td>
                                <td><?php echo timeAgo($user['created_at']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <!-- Recent Transactions -->
        <div class="col-lg-6 mb-4">
            <div class="card">
                <div class="card-header bg-white">
                    <h5 class="fw-bold mb-0">Recent Transactions</h5>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Course</th>
                                <th>Amount</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentTransactions as $tx): ?>
                            <tr>
                                <td><?php echo sanitize($tx['user_name']); ?></td>
                                <td><?php echo sanitize($tx['course_title'] ?? 'N/A'); ?></td>
                                <td><?php echo formatCurrency($tx['amount'], $tx['currency']); ?></td>
                                <td>
                                    <span class="badge bg-<?php echo $tx['payment_status'] === 'completed' ? 'success' : 'warning'; ?>">
                                        <?php echo ucfirst($tx['payment_status']); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Top Courses -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-white">
                    <h5 class="fw-bold mb-0">Top Courses by Enrollment</h5>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Course</th>
                                <th>Instructor</th>
                                <th>Enrollments</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($topCourses as $course): ?>
                            <tr>
                                <td><?php echo sanitize($course['title']); ?></td>
                                <td><?php echo sanitize($course['instructor_name']); ?></td>
                                <td><?php echo number_format($course['enrollment_count']); ?></td>
                                <td>
                                    <a href="<?php echo url('courses/detail.php?id=' . $course['course_id']); ?>" 
                                       class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
