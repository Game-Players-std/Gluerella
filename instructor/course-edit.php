<?php
require_once __DIR__ . '/../config/config.php';

requireLogin();
requireRole('instructor');

$userId = getCurrentUserId();
$db = getDB();

$courseId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Verify course ownership
$stmt = $db->prepare("SELECT * FROM courses WHERE course_id = ? AND instructor_id = ?");
$stmt->execute([$courseId, $userId]);
$course = $stmt->fetch();

if (!$course) {
    setFlashMessage('error', 'Course not found or access denied.');
    redirect(url('instructor/dashboard.php'));
}

$pageTitle = 'Edit Course - ' . $course['title'];

// Get categories
$categories = $db->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();

// Handle update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_course'])) {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlashMessage('error', 'Invalid security token');
    } else {
        $title = sanitize($_POST['title'] ?? '');
        $description = sanitize($_POST['description'] ?? '');
        $shortDescription = sanitize($_POST['short_description'] ?? '');
        $price = (float)($_POST['price'] ?? 0);
        $categoryId = (int)$_POST['category_id'];
        $level = sanitize($_POST['level'] ?? 'beginner');
        $isPublished = isset($_POST['is_published']) ? 1 : 0;
        
        $stmt = $db->prepare("
            UPDATE courses 
            SET title = ?, description = ?, short_description = ?, price = ?, category_id = ?, level = ?, is_published = ?
            WHERE course_id = ? AND instructor_id = ?
        ");
        
        // Handle thumbnail upload if present
        if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] === UPLOAD_ERR_OK) {
            $uploadResult = uploadFile($_FILES['thumbnail'], 'courses');
            if ($uploadResult['success']) {
                $stmtThumb = $db->prepare("UPDATE courses SET thumbnail = ? WHERE course_id = ?");
                $stmtThumb->execute([$uploadResult['path'], $courseId]);
            } else {
                setFlashMessage('error', 'Thumbnail upload failed: ' . $uploadResult['message']);
            }
        }
        
        if ($stmt->execute([$title, $description, $shortDescription, $price, $categoryId, $level, $isPublished, $courseId, $userId])) {
            
            // Notify enrolled students about the update
            $enrolled = $db->prepare("SELECT user_id FROM enrollments WHERE course_id = ? AND status = 'active'");
            $enrolled->execute([$courseId]);
            $students = $enrolled->fetchAll(PDO::FETCH_COLUMN);
            
            foreach ($students as $studentId) {
                createNotification(
                    $studentId,
                    'course_update',
                    "The course '{$title}' has been updated by the instructor.",
                    $courseId,
                    'courses'
                );
            }
            
            setFlashMessage('success', 'Course updated successfully');
            header("Location: " . url('instructor/course-edit.php?id=' . $courseId));
            exit;
        }
    }
}

// Handle Submission for Review
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlashMessage('error', 'Invalid security token');
    } else {
        $stmt = $db->prepare("UPDATE courses SET status = 'pending_review' WHERE course_id = ? AND instructor_id = ?");
        if ($stmt->execute([$courseId, $userId])) {
            setFlashMessage('success', 'Course submitted for review.');
            header("Location: " . url('instructor/dashboard.php'));
            exit;
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="container my-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-2">
                    <li class="breadcrumb-item"><a href="<?php echo url('instructor/dashboard.php'); ?>" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item active">Edit Course</li>
                </ol>
            </nav>
            <h1 class="fw-bold mb-0">Edit Course</h1>
        </div>
        <?php if ($course['status'] === 'rejected' && $course['admin_feedback']): ?>
            <div class="alert alert-danger mb-4 w-100 mt-4">
                <h6 class="fw-bold"><i class="fas fa-exclamation-triangle me-2"></i>Admin Feedback:</h6>
                <p class="mb-0"><?php echo nl2br(sanitize($course['admin_feedback'])); ?></p>
            </div>
        <?php endif; ?>
        <div>
            <a href="<?php echo url('courses/detail.php?id=' . $courseId); ?>" class="btn btn-outline-primary" target="_blank">
                <i class="fas fa-eye me-2"></i>Preview Course
            </a>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm p-4">
                <form method="POST" action="" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="update_course" value="1">
                    
                    <div class="mb-4">
                        <label class="form-label fw-bold">Course Title</label>
                        <input type="text" class="form-control" name="title" value="<?php echo sanitize($course['title']); ?>" required>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold">Short Description (Cards)</label>
                        <textarea class="form-control" name="short_description" rows="2" required><?php echo sanitize($course['short_description']); ?></textarea>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold">Full Description</label>
                        <textarea class="form-control" name="description" rows="10" required><?php echo sanitize($course['description']); ?></textarea>
                    </div>

                    <div class="row mb-4">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Category</label>
                            <select class="form-select" name="category_id" required>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['category_id']; ?>" <?php echo $cat['category_id'] == $course['category_id'] ? 'selected' : ''; ?>>
                                        <?php echo sanitize($cat['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Skill Level</label>
                            <select class="form-select" name="level">
                                <option value="beginner" <?php echo $course['level'] === 'beginner' ? 'selected' : ''; ?>>Beginner</option>
                                <option value="intermediate" <?php echo $course['level'] === 'intermediate' ? 'selected' : ''; ?>>Intermediate</option>
                                <option value="advanced" <?php echo $course['level'] === 'advanced' ? 'selected' : ''; ?>>Advanced</option>
                                <option value="all" <?php echo $course['level'] === 'all' ? 'selected' : ''; ?>>All Levels</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold">Price (USD)</label>
                        <div class="input-group">
                            <span class="input-group-text">$</span>
                            <input type="number" step="0.01" class="form-control" name="price" value="<?php echo $course['price']; ?>">
                        </div>
                    </div>

                    <div class="mb-4">
                        <div class="form-check form-switch p-0 ps-5 mt-4">
                            <input class="form-check-input" type="checkbox" name="is_published" id="is_published" <?php echo $course['is_published'] ? 'checked' : ''; ?>>
                            <label class="form-check-label fw-bold" for="is_published">Publish this course</label>
                            <div class="form-text">Course will be visible to students only when published.</div>
                        </div>
                    </div>

                    <hr class="my-5">

                    <div class="d-flex gap-3 pt-2">
                        <button type="submit" class="btn btn-primary btn-lg px-5">Save Changes</button>
                        <?php if ($course['status'] === 'draft' || $course['status'] === 'rejected'): ?>
                            <form method="POST" class="d-inline">
                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                <input type="hidden" name="submit_review" value="1">
                                <button type="submit" class="btn btn-warning btn-lg px-5">Submit for Review</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-lg-4">
            <!-- Sidebar Widgets -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4 text-center">
                    <img src="<?php echo $course['thumbnail'] ? url($course['thumbnail']) : url('assets/images/course-placeholder.jpg'); ?>" class="img-fluid rounded mb-3 shadow-sm border" onerror="this.src='<?php echo url('assets/images/course-placeholder.jpg'); ?>'">
                    <div class="mb-3 text-start">
                        <label for="thumbnail" class="form-label small fw-bold">Update Thumbnail</label>
                        <input type="file" class="form-control form-control-sm" name="thumbnail" id="thumbnail" accept="image/*">
                        <div class="form-text small">Recommended size: 1280x720 (JPG/PNG)</div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">Course Curriculum</h5>
                    <p class="text-muted small">Manage your sections and lessons here.</p>
                    <a href="<?php echo url('instructor/course-create.php?step=2&id=' . $courseId); ?>" class="btn btn-outline-primary btn-sm w-100">
                        Edit Curriculum &raquo;
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
