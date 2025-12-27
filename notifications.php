<?php
require_once __DIR__ . '/includes/functions.php';

requireLogin();

$pageTitle = 'Notifications';
$userId = getCurrentUserId();
$db = getDB();

// Mark individual notification as read if ID provided
if (isset($_GET['id'])) {
    $notifId = (int)$_GET['id'];
    $stmt = $db->prepare("UPDATE notifications SET is_read = TRUE WHERE notification_id = ? AND user_id = ?");
    $stmt->execute([$notifId, $userId]);
    
    // Check redirection based on type
    $stmt = $db->prepare("SELECT * FROM notifications WHERE notification_id = ?");
    $stmt->execute([$notifId]);
    $notif = $stmt->fetch();
    
    if ($notif) {
        if ($notif['type'] == 'course_update' && $notif['related_id']) {
            redirect(url('courses/detail.php?id=' . $notif['related_id']));
        }
        // Add more redirections here as needed
    }
}

// Mark all as read
if (isset($_POST['mark_all_read'])) {
    if (validateCSRFToken($_POST['csrf_token'])) {
        $stmt = $db->prepare("UPDATE notifications SET is_read = TRUE WHERE user_id = ?");
        $stmt->execute([$userId]);
        setFlashMessage('success', 'All notifications marked as read.');
        redirect(url('notifications.php'));
    }
}

// Pagination
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

$stmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ?");
$stmt->execute([$userId]);
$totalNotifs = $stmt->fetchColumn();
$totalPages = ceil($totalNotifs / $perPage);

$stmt = $db->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ? OFFSET ?");
$stmt->execute([$userId, $perPage, $offset]);
$notifications = $stmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="fw-bold mb-0">Notifications</h2>
                <?php if ($totalNotifs > 0): ?>
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        <input type="hidden" name="mark_all_read" value="1">
                        <button type="submit" class="btn btn-outline-primary btn-sm">
                            <i class="fas fa-check-double me-2"></i>Mark all as read
                        </button>
                    </form>
                <?php endif; ?>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="list-group list-group-flush">
                    <?php if (empty($notifications)): ?>
                        <div class="list-group-item p-5 text-center text-muted">
                            <i class="fas fa-bell-slash fa-3x mb-3"></i>
                            <p class="mb-0">You have no notifications yet.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($notifications as $notif): ?>
                            <div class="list-group-item list-group-item-action p-4 <?php echo !$notif['is_read'] ? 'bg-light' : ''; ?>">
                                <div class="d-flex">
                                    <div class="me-3 mt-1">
                                        <?php if ($notif['type'] == 'course_update'): ?>
                                            <div class="rounded-circle bg-primary-subtle text-primary p-2 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                                <i class="fas fa-book-open"></i>
                                            </div>
                                        <?php elseif ($notif['type'] == 'system'): ?>
                                            <div class="rounded-circle bg-info-subtle text-info p-2 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                                <i class="fas fa-info"></i>
                                            </div>
                                        <?php else: ?>
                                            <div class="rounded-circle bg-secondary-subtle text-secondary p-2 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                                <i class="fas fa-bell"></i>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="flex-grow-1">
                                        <div class="d-flex justify-content-between align-items-start mb-1">
                                            <h6 class="mb-0 fw-bold <?php echo !$notif['is_read'] ? 'text-primary' : ''; ?>">
                                                <?php 
                                                    echo $notif['type'] == 'course_update' ? 'Course Update' : 
                                                         ($notif['type'] == 'system' ? 'System Notification' : 'Notification'); 
                                                ?>
                                            </h6>
                                            <small class="text-muted"><?php echo time_elapsed_string($notif['created_at']); ?></small>
                                        </div>
                                        <p class="mb-1 text-muted"><?php echo sanitize($notif['message']); ?></p>
                                        <?php if ($notif['related_id']): ?>
                                            <a href="<?php echo url('notifications.php?id=' . $notif['notification_id']); ?>" class="btn btn-sm btn-link p-0 text-decoration-none">View Details</a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <nav aria-label="Page navigation" class="mt-4">
                    <ul class="pagination justify-content-center">
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <li class="page-item <?php echo $page == $i ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
