<?php
require_once __DIR__ . '/../config/config.php';

requireLogin();
requireRole('instructor');

$userId = getCurrentUserId();
$db = getDB();

$courseId = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;

// Verify course ownership
$stmt = $db->prepare("SELECT title FROM courses WHERE course_id = ? AND instructor_id = ?");
$stmt->execute([$courseId, $userId]);
$course = $stmt->fetch();

if (!$course) {
    setFlashMessage('error', 'Course not found or access denied.');
    redirect(url('instructor/dashboard.php'));
}

$pageTitle = 'Manage Students - ' . $course['title'];

// Get students enrolled in this course
$students = $db->prepare("
    SELECT e.*, u.name as student_name, u.email as student_email, u.profile_photo
    FROM enrollments e
    JOIN users u ON e.user_id = u.user_id
    WHERE e.course_id = ?
    ORDER BY e.enroll_date DESC
");
$students->execute([$courseId]);
$students = $students->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="container my-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-2">
                    <li class="breadcrumb-item"><a href="<?php echo url('instructor/dashboard.php'); ?>" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item active">Students</li>
                </ol>
            </nav>
            <h1 class="fw-bold mb-0"><?php echo sanitize($course['title']); ?></h1>
            <p class="text-muted mb-0">Manage enrolled students and track their progress</p>
        </div>
        <div class="text-md-end">
            <span class="badge bg-primary px-3 py-2 fs-6"><?php echo count($students); ?> Enrolled Students</span>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-light">
                    <tr>
                        <th class="ps-4 py-3">Student</th>
                        <th>Enrolled Date</th>
                        <th>Progress</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($students)): ?>
                        <tr>
                            <td colspan="5" class="text-center py-5">
                                <i class="fas fa-users mb-3 fs-1 text-muted opacity-25 d-block"></i>
                                <p class="text-muted">No students enrolled in this course yet.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($students as $row): ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="d-flex align-items-center">
                                        <div class="reviewer-avatar me-3" style="width: 40px; height: 40px; font-size: 1rem; line-height: 40px;">
                                            <?php if ($row['profile_photo']): ?>
                                                <img src="<?php echo url($row['profile_photo']); ?>" class="rounded-circle w-100 h-100" style="object-fit:cover">
                                            <?php else: ?>
                                                <?php echo strtoupper(substr($row['student_name'], 0, 1)); ?>
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <h6 class="mb-0 fw-bold"><?php echo sanitize($row['student_name']); ?></h6>
                                            <small class="text-muted"><?php echo sanitize($row['student_email']); ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($row['enroll_date'])); ?></td>
                                <td style="width: 200px;">
                                    <div class="d-flex align-items-center">
                                        <div class="progress flex-grow-1 me-2" style="height: 6px;">
                                            <div class="progress-bar bg-success" style="width: <?php echo $row['progress_percentage']; ?>%"></div>
                                        </div>
                                        <small class="fw-bold"><?php echo round($row['progress_percentage']); ?>%</small>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($row['status'] === 'completed'): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">Completed</span>
                                    <?php else: ?>
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle">In Progress</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end pe-4">
                                    <a href="<?php echo url('instructor/messages.php?student_id=' . $row['user_id'] . '&course_id=' . $courseId); ?>" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-envelope me-1"></i>Message
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
