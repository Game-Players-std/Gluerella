<?php
require_once __DIR__ . '/../config/config.php';

requireLogin();
requireRole('instructor');

$userId = getCurrentUserId();
$db = getDB();

$pageTitle = 'Course Announcements';

// Get instructor's courses for selection
$courses = $db->prepare("SELECT course_id, title FROM courses WHERE instructor_id = ?");
$courses->execute([$userId]);
$courses = $courses->fetchAll();

// Get recent announcements
$announcements = $db->prepare("
    SELECT a.*, c.title as course_title
    FROM announcements a
    JOIN courses c ON a.course_id = c.course_id
    WHERE a.instructor_id = ?
    ORDER BY a.created_at DESC
    LIMIT 20
");
$announcements->execute([$userId]);
$announcements = $announcements->fetchAll();

// Handle new announcement
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_announcement'])) {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlashMessage('error', 'Invalid security token');
    } else {
        $courseId = (int)($_POST['course_id'] ?? 0);
        $title = sanitize($_POST['title'] ?? '');
        $message = sanitize($_POST['message'] ?? '');
        
        $stmt = $db->prepare("INSERT INTO announcements (course_id, instructor_id, title, message) VALUES (?, ?, ?, ?)");
        if ($stmt->execute([$courseId, $userId, $title, $message])) {
            setFlashMessage('success', 'Announcement sent to students!');
            header("Location: " . url('instructor/announcements.php'));
            exit;
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="container my-5">
    <div class="row">
        <!-- Sidebar/Form -->
        <div class="col-lg-4 mb-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-4">New Announcement</h5>
                    <form method="POST" action="">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        <input type="hidden" name="send_announcement" value="1">
                        
                        <div class="mb-3">
                            <label class="form-label">Select Course</label>
                            <select class="form-select" name="course_id" required>
                                <option value="">Choose Course...</option>
                                <?php foreach ($courses as $course): ?>
                                    <option value="<?php echo $course['course_id']; ?>"><?php echo sanitize($course['title']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Announcement Title</label>
                            <input type="text" class="form-control" name="title" placeholder="e.g. New bonus lesson added!" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Message</label>
                            <textarea class="form-control" name="message" rows="6" placeholder="Write your message here..." required></textarea>
                            <div class="form-text">All enrolled students will receive this as a notification.</div>
                        </div>
                        
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-paper-plane me-2"></i>Send Announcement
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- List -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-0 p-4">
                    <h5 class="fw-bold mb-0">Previous Announcements</h5>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($announcements)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-bullhorn fs-1 text-muted opacity-25 mb-3 d-block"></i>
                            <p class="text-muted italic">No announcements sent yet.</p>
                        </div>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($announcements as $ann): ?>
                                <div class="list-group-item p-4">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <h6 class="mb-0 fw-bold text-primary"><?php echo sanitize($ann['title']); ?></h6>
                                        <small class="text-muted"><?php echo timeAgo($ann['created_at']); ?></small>
                                    </div>
                                    <p class="mb-2 text-dark small"><?php echo nl2br(sanitize($ann['message'])); ?></p>
                                    <div class="d-flex align-items-center mt-3">
                                        <span class="badge bg-light text-dark border me-2"><?php echo sanitize($ann['course_title']); ?></span>
                                        <a href="#" class="text-muted small text-decoration-none ms-auto"><i class="fas fa-trash me-1"></i>Delete</a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
