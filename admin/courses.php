<?php
require_once __DIR__ . '/../config/config.php';

requireLogin();
requireRole('admin');

$db = getDB();
$pageTitle = 'Manage Courses';

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlashMessage('error', 'Invalid security token');
    } else {
        $courseId = (int)$_POST['course_id'];
        $action = $_POST['action'];
        $feedback = sanitize($_POST['feedback'] ?? '');
        
        if ($action === 'approve') {
            $stmt = $db->prepare("UPDATE courses SET status = 'published', is_published = 1, admin_feedback = NULL WHERE course_id = ?");
            if ($stmt->execute([$courseId])) {
                setFlashMessage('success', 'Course approved and published');
            }
        } elseif ($action === 'reject') {
            $stmt = $db->prepare("UPDATE courses SET status = 'rejected', is_published = 0, admin_feedback = ? WHERE course_id = ?");
            if ($stmt->execute([$feedback, $courseId])) {
                setFlashMessage('success', 'Course rejected with feedback');
            }
        } elseif ($action === 'delete') {
            $stmt = $db->prepare("DELETE FROM courses WHERE course_id = ?");
            if ($stmt->execute([$courseId])) {
                setFlashMessage('success', 'Course deleted platform-wide');
            }
        }
        header("Location: " . url('admin/courses.php'));
        exit;
    }
}

// Fetch Categories for Filter
$categories = $db->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();

// Filters
$statusFilter = $_GET['status'] ?? '';
$categoryFilter = $_GET['category'] ?? '';

$sql = "
    SELECT c.*, u.name as instructor_name, cat.name as category_name,
    (SELECT COUNT(*) FROM enrollments WHERE course_id = c.course_id) as student_count
    FROM courses c
    JOIN users u ON c.instructor_id = u.user_id
    JOIN categories cat ON c.category_id = cat.category_id
    WHERE 1=1
";
$params = [];

if ($statusFilter) {
    $sql .= " AND c.status = ?";
    $params[] = $statusFilter;
}
if ($categoryFilter) {
    $sql .= " AND c.category_id = ?";
    $params[] = $categoryFilter;
}

$sql .= " ORDER BY c.created_at DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$courses = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="container my-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="fw-bold mb-0">Course Moderation</h1>
        <div>
            <span class="badge bg-primary px-3 py-2"><?php echo count($courses); ?> Total Courses</span>
        </div>
    </div>

    <!-- Filters -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-4">
                    <label class="form-label small fw-bold">Status</label>
                    <select name="status" class="form-select border-0 bg-light" onchange="this.form.submit()">
                        <option value="">All Statuses</option>
                        <option value="draft" <?php echo $statusFilter === 'draft' ? 'selected' : ''; ?>>Draft</option>
                        <option value="pending_review" <?php echo $statusFilter === 'pending_review' ? 'selected' : ''; ?>>Pending Review</option>
                        <option value="published" <?php echo $statusFilter === 'published' ? 'selected' : ''; ?>>Published</option>
                        <option value="rejected" <?php echo $statusFilter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-bold">Category</label>
                    <select name="category" class="form-select border-0 bg-light" onchange="this.form.submit()">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['category_id']; ?>" <?php echo $categoryFilter == $cat['category_id'] ? 'selected' : ''; ?>>
                                <?php echo sanitize($cat['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <a href="<?php echo url('admin/courses.php'); ?>" class="btn btn-outline-secondary w-100">Reset Filters</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-light">
                    <tr>
                        <th class="ps-4">Course Details</th>
                        <th>Instructor</th>
                        <th>Students</th>
                        <th>Price</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($courses as $c): ?>
                    <tr>
                        <td class="ps-4">
                            <div class="d-flex align-items-center py-2">
                                <img src="<?php echo $c['thumbnail'] ?: url('assets/images/course-placeholder.jpg'); ?>" 
                                     style="width: 50px; height: 35px; object-fit: cover; border-radius: 4px;"
                                     class="me-3 border shadow-sm"
                                     onerror="this.src='<?php echo url('assets/images/course-placeholder.jpg'); ?>'">
                                <div>
                                    <h6 class="mb-0 fw-bold"><?php echo sanitize($c['title']); ?></h6>
                                    <small class="text-muted"><?php echo sanitize($c['category_name']); ?></small>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="text-dark small fw-bold"><?php echo sanitize($c['instructor_name']); ?></span>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border"><?php echo $c['student_count']; ?></span>
                        </td>
                        <td>
                            <span class="fw-bold text-primary"><?php echo formatCurrency($c['price']); ?></span>
                        </td>
                        <td>
                            <?php if ($c['status'] === 'published'): ?>
                                <span class="badge bg-success-subtle text-success border border-success-subtle">Published</span>
                            <?php elseif ($c['status'] === 'pending_review'): ?>
                                <span class="badge bg-warning-subtle text-warning border border-warning-subtle pulse-warning">Pending Review</span>
                            <?php elseif ($c['status'] === 'rejected'): ?>
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Rejected</span>
                            <?php else: ?>
                                <span class="badge bg-secondary-subtle text-secondary border border-light">Draft</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end pe-4">
                            <div class="btn-group">
                                <a href="<?php echo url('courses/detail.php?id=' . $c['course_id']); ?>" class="btn btn-sm btn-outline-secondary" target="_blank" title="View">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <?php if ($c['status'] === 'pending_review'): ?>
                                    <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#approveModal<?php echo $c['course_id']; ?>">Approve</button>
                                    <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#rejectModal<?php echo $c['course_id']; ?>">Reject</button>
                                <?php endif; ?>
                                <button class="btn btn-sm btn-outline-danger" onclick="confirmDelete(<?php echo $c['course_id']; ?>)" title="Delete">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </div>
                        </td>
                    </tr>

                    <!-- Approve Modal -->
                    <div class="modal fade" id="approveModal<?php echo $c['course_id']; ?>" tabindex="-1">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content border-0 shadow">
                                <div class="modal-header bg-success text-white border-0">
                                    <h5 class="modal-title fw-bold">Approve Course</h5>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body p-4 text-center">
                                    <i class="fas fa-check-circle fa-4x text-success mb-3"></i>
                                    <p>Are you sure you want to approve <strong><?php echo sanitize($c['title']); ?></strong>? This will make it live for students.</p>
                                    <form method="POST">
                                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                        <input type="hidden" name="course_id" value="<?php echo $c['course_id']; ?>">
                                        <input type="hidden" name="action" value="approve">
                                        <div class="d-grid gap-2">
                                            <button type="submit" class="btn btn-success">Yes, Approve & Publish</button>
                                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Reject Modal -->
                    <div class="modal fade" id="rejectModal<?php echo $c['course_id']; ?>" tabindex="-1">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content border-0 shadow">
                                <div class="modal-header bg-danger text-white border-0">
                                    <h5 class="modal-title fw-bold">Reject Course</h5>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body p-4">
                                    <form method="POST">
                                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                        <input type="hidden" name="course_id" value="<?php echo $c['course_id']; ?>">
                                        <input type="hidden" name="action" value="reject">
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">Reason for Rejection</label>
                                            <textarea class="form-control bg-light" name="feedback" rows="4" placeholder="Explain what needs to be fixed..." required></textarea>
                                        </div>
                                        <div class="d-grid gap-2">
                                            <button type="submit" class="btn btn-danger">Submit Rejection</button>
                                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function confirmDelete(id) {
    if (confirm('Are you sure you want to PERMANENTLY delete this course? This cannot be undone.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            <input type="hidden" name="course_id" value="${id}">
            <input type="hidden" name="action" value="delete">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}
</script>

<style>
.pulse-warning {
    animation: pulse-warning 2s infinite;
}
@keyframes pulse-warning {
    0% { opacity: 1; }
    50% { opacity: 0.6; }
    100% { opacity: 1; }
}
</style>

<?php include __DIR__ . '/../includes/footer.php'; ?>
