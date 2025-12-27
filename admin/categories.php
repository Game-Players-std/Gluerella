<?php
require_once __DIR__ . '/../config/config.php';

requireLogin();
requireRole('admin');

$db = getDB();
$pageTitle = 'Manage Categories';

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlashMessage('error', 'Invalid security token');
    } else {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'add' || $action === 'edit') {
            $name = sanitize($_POST['name'] ?? '');
            $description = sanitize($_POST['description'] ?? '');
            $icon = sanitize($_POST['icon'] ?? 'fas fa-folder');
            $slug = generateSlug($name);
            
            if (empty($name)) {
                setFlashMessage('error', 'Category name is required');
            } else {
                if ($action === 'add') {
                    $stmt = $db->prepare("INSERT INTO categories (name, slug, description, icon) VALUES (?, ?, ?, ?)");
                    if ($stmt->execute([$name, $slug, $description, $icon])) {
                        setFlashMessage('success', 'Category added successfully');
                    }
                } else {
                    $id = (int)$_POST['category_id'];
                    $stmt = $db->prepare("UPDATE categories SET name = ?, slug = ?, description = ?, icon = ? WHERE category_id = ?");
                    if ($stmt->execute([$name, $slug, $description, $icon, $id])) {
                        setFlashMessage('success', 'Category updated successfully');
                    }
                }
            }
        } elseif ($action === 'delete') {
            $id = (int)$_POST['category_id'];
            // Check if category has courses
            $stmt = $db->prepare("SELECT COUNT(*) FROM courses WHERE category_id = ?");
            $stmt->execute([$id]);
            if ($stmt->fetchColumn() > 0) {
                setFlashMessage('error', 'Cannot delete category that contains courses. Reassign courses first.');
            } else {
                $stmt = $db->prepare("DELETE FROM categories WHERE category_id = ?");
                if ($stmt->execute([$id])) {
                    setFlashMessage('success', 'Category deleted successfully');
                }
            }
        }
        header("Location: " . url('admin/categories.php'));
        exit;
    }
}

// Fetch Categories
$categories = $db->query("
    SELECT c.*, (SELECT COUNT(*) FROM courses WHERE category_id = c.category_id) as course_count
    FROM categories c
    ORDER BY c.name ASC
")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="container my-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="fw-bold mb-0">Course Categories</h1>
            <p class="text-muted">Manage platform taxonomy and navigation</p>
        </div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
            <i class="fas fa-plus me-2"></i>Add New Category
        </button>
    </div>

    <div class="row">
        <?php foreach ($categories as $cat): ?>
        <div class="col-md-4 mb-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div class="bg-primary bg-opacity-10 p-3 rounded-circle">
                            <i class="<?php echo $cat['icon'] ?: 'fas fa-folder'; ?> fa-2x text-primary"></i>
                        </div>
                        <div class="dropdown">
                            <button class="btn btn-link text-muted p-0" data-bs-toggle="dropdown">
                                <i class="fas fa-ellipsis-v"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end border-0 shadow-sm">
                                <li>
                                    <button class="dropdown-item" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#editCategoryModal<?php echo $cat['category_id']; ?>">
                                        <i class="fas fa-edit me-2"></i>Edit
                                    </button>
                                </li>
                                <li>
                                    <button class="dropdown-item text-danger" 
                                            onclick="confirmDelete(<?php echo $cat['category_id']; ?>)">
                                        <i class="fas fa-trash-alt me-2"></i>Delete
                                    </button>
                                </li>
                            </ul>
                        </div>
                    </div>
                    <h5 class="fw-bold mb-1"><?php echo sanitize($cat['name']); ?></h5>
                    <p class="text-muted small mb-3"><?php echo sanitize($cat['description']); ?></p>
                    <div class="mt-auto d-flex justify-content-between align-items-center pt-2 border-top">
                        <span class="badge bg-light text-dark border"><?php echo $cat['course_count']; ?> Courses</span>
                        <small class="text-muted">Slug: <code><?php echo $cat['slug']; ?></code></small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Edit Category Modal -->
        <div class="modal fade" id="editCategoryModal<?php echo $cat['category_id']; ?>" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header border-0 pb-0">
                        <h5 class="modal-title fw-bold">Edit Category</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form method="POST">
                        <div class="modal-body p-4">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                            <input type="hidden" name="category_id" value="<?php echo $cat['category_id']; ?>">
                            <input type="hidden" name="action" value="edit">
                            
                            <div class="mb-3">
                                <label class="form-label fw-bold">Name</label>
                                <input type="text" name="name" class="form-control bg-light" value="<?php echo sanitize($cat['name']); ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-bold">Icon Class (FontAwesome)</label>
                                <input type="text" name="icon" class="form-control bg-light" value="<?php echo sanitize($cat['icon']); ?>" placeholder="e.g., fas fa-code">
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-bold">Description</label>
                                <textarea name="description" class="form-control bg-light" rows="3"><?php echo sanitize($cat['description']); ?></textarea>
                            </div>
                        </div>
                        <div class="modal-footer border-0 pt-0">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">Update Category</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Add Category Modal -->
<div class="modal fade" id="addCategoryModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Add New Category</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body p-4">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="action" value="add">
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold">Name</label>
                        <input type="text" name="name" class="form-control bg-light" placeholder="e.g., Web Development" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Icon Class (FontAwesome)</label>
                        <input type="text" name="icon" class="form-control bg-light" placeholder="e.g., fas fa-code" value="fas fa-folder">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Description</label>
                        <textarea name="description" class="form-control bg-light" rows="3" placeholder="Brief overview of this category..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Category</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function confirmDelete(id) {
    if (confirm('Are you sure you want to delete this category? All associations must be cleared first.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            <input type="hidden" name="category_id" value="${id}">
            <input type="hidden" name="action" value="delete">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
