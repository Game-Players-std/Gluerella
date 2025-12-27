<?php
require_once __DIR__ . '/../config/config.php';

requireLogin();
requireRole('admin');

$db = getDB();
$pageTitle = 'Moderate Reviews';

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlashMessage('error', 'Invalid security token');
    } else {
        $reviewId = (int)$_POST['review_id'];
        $action = $_POST['action'];
        
        if ($action === 'approve') {
            $stmt = $db->prepare("UPDATE reviews SET is_approved = TRUE WHERE review_id = ?");
            if ($stmt->execute([$reviewId])) {
                setFlashMessage('success', 'Review approved');
            }
        } elseif ($action === 'delete') {
            $stmt = $db->prepare("DELETE FROM reviews WHERE review_id = ?");
            if ($stmt->execute([$reviewId])) {
                setFlashMessage('success', 'Review deleted');
            }
        }
        header("Location: " . url('admin/reviews.php'));
        exit;
    }
}

// Filters
$status = $_GET['status'] ?? 'pending';

$sql = "
    SELECT r.*, u.name as user_name, c.title as course_title
    FROM reviews r
    JOIN users u ON r.user_id = u.user_id
    JOIN courses c ON r.course_id = c.course_id
    WHERE 1=1
";
$params = [];

if ($status === 'pending') {
    $sql .= " AND r.is_approved = FALSE";
} elseif ($status === 'approved') {
    $sql .= " AND r.is_approved = TRUE";
}

$sql .= " ORDER BY r.created_at DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$reviews = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="container my-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="fw-bold mb-0">Review Moderation</h1>
            <p class="text-muted">Audit student feedback and ratings</p>
        </div>
        <div class="btn-group shadow-sm">
            <a href="?status=pending" class="btn btn-<?php echo $status === 'pending' ? 'primary' : 'outline-primary'; ?>">
                Pending Approval
            </a>
            <a href="?status=approved" class="btn btn-<?php echo $status === 'approved' ? 'primary' : 'outline-primary'; ?>">
                Approved Reviews
            </a>
            <a href="?status=all" class="btn btn-<?php echo $status === 'all' ? 'primary' : 'outline-primary'; ?>">
                All Reviews
            </a>
        </div>
    </div>

    <div class="card border-0 shadow-sm overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-light">
                    <tr>
                        <th class="ps-4">Student</th>
                        <th>Course</th>
                        <th>Rating</th>
                        <th style="max-width: 300px;">Comment</th>
                        <th>Date</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($reviews)): ?>
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">No reviews found matching your criteria.</td>
                    </tr>
                    <?php endif; ?>
                    
                    <?php foreach ($reviews as $r): ?>
                    <tr>
                        <td class="ps-4">
                            <h6 class="mb-0 fw-bold"><?php echo sanitize($r['user_name']); ?></h6>
                        </td>
                        <td>
                            <span class="text-dark small"><?php echo sanitize($r['course_title']); ?></span>
                        </td>
                        <td>
                            <div class="text-warning small">
                                <?php for($i=1; $i<=5; $i++): ?>
                                    <i class="<?php echo $i <= $r['rating'] ? 'fas' : 'far'; ?> fa-star"></i>
                                <?php endfor; ?>
                            </div>
                        </td>
                        <td>
                            <div class="small text-muted text-wrap" style="max-width: 300px;">
                                <?php echo sanitize($r['comment']); ?>
                            </div>
                        </td>
                        <td class="small text-muted">
                            <?php echo date('M d, Y', strtotime($r['created_at'])); ?>
                        </td>
                        <td class="text-end pe-4">
                            <div class="btn-group">
                                <?php if (!$r['is_approved']): ?>
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                    <input type="hidden" name="review_id" value="<?php echo $r['review_id']; ?>">
                                    <input type="hidden" name="action" value="approve">
                                    <button type="submit" class="btn btn-sm btn-success" title="Approve">
                                        <i class="fas fa-check"></i>
                                    </button>
                                </form>
                                <?php endif; ?>
                                <button type="button" class="btn btn-sm btn-outline-danger" 
                                        onclick="confirmDelete(<?php echo $r['review_id']; ?>)" title="Delete">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function confirmDelete(id) {
    if (confirm('Are you sure you want to delete this review? This cannot be undone.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            <input type="hidden" name="review_id" value="${id}">
            <input type="hidden" name="action" value="delete">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
