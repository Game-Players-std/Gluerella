<?php
require_once __DIR__ . '/../config/config.php';

requireLogin();
requireRole('admin');

$db = getDB();

$pageTitle = 'Manage Users';

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlashMessage('error', 'Invalid security token');
    } else {
        $userId = (int)$_POST['user_id'];
        $action = $_POST['action'] ?? '';
        
        if ($action === 'update_instructor_status') {
            $newStatus = sanitize($_POST['instructor_status']);
            $stmt = $db->prepare("UPDATE users SET instructor_status = ? WHERE user_id = ?");
            if ($stmt->execute([$newStatus, $userId])) {
                setFlashMessage('success', 'User instructor status updated');
            }
        } elseif ($action === 'toggle_active') {
            $stmt = $db->prepare("UPDATE users SET is_active = NOT is_active WHERE user_id = ?");
            if ($stmt->execute([$userId])) {
                setFlashMessage('success', 'User access status toggled');
            }
        } elseif ($action === 'toggle_badge') {
            $stmt = $db->prepare("UPDATE users SET is_verified_badge = NOT is_verified_badge WHERE user_id = ?");
            if ($stmt->execute([$userId])) {
                setFlashMessage('success', 'Instructor verification status updated');
            }
        }
        header("Location: " . url('admin/users.php'));
        exit;
    }
}

// Get pending instructors first
$pendingInstructors = $db->query("
    SELECT * FROM users 
    WHERE role = 'instructor' AND instructor_status = 'pending'
    ORDER BY created_at ASC
")->fetchAll();

// Get all users with pagination (simplified)
$allUsers = $db->query("
    SELECT * FROM users 
    ORDER BY created_at DESC 
    LIMIT 50
")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="container my-5">
    <h1 class="fw-bold mb-4">User Management</h1>

    <?php if (!empty($pendingInstructors)): ?>
    <!-- Pending Verifications -->
    <div class="card border-0 shadow-sm mb-5 overflow-hidden">
        <div class="card-header bg-warning text-dark p-3">
            <h5 class="fw-bold mb-0"><i class="fas fa-user-clock me-2"></i>Pending Instructor Verifications</h5>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-light">
                    <tr>
                        <th class="ps-4">Name</th>
                        <th>Joined</th>
                        <th>Category</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pendingInstructors as $user): ?>
                    <tr>
                        <td class="ps-4">
                            <div class="d-flex align-items-center">
                                <div class="reviewer-avatar me-3" style="width: 35px; height: 35px; font-size: 0.9rem; line-height: 35px;">
                                    <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                                </div>
                                <div>
                                    <h6 class="mb-0 fw-bold"><?php echo sanitize($user['name']); ?></h6>
                                    <small class="text-muted"><?php echo sanitize($user['email']); ?></small>
                                </div>
                            </div>
                        </td>
                        <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                        <td><span class="badge bg-info text-dark"><?php echo sanitize($user['primary_skill'] ?: 'N/A'); ?></span></td>
                        <td class="text-end pe-4">
                            <form method="POST" action="" class="d-inline">
                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                <input type="hidden" name="action" value="update_instructor_status">
                                <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                <input type="hidden" name="instructor_status" value="approved">
                                <button type="submit" class="btn btn-sm btn-success px-3">Approve</button>
                            </form>
                            <form method="POST" action="" class="d-inline">
                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                <input type="hidden" name="action" value="update_instructor_status">
                                <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                <input type="hidden" name="instructor_status" value="suspended">
                                <button type="submit" class="btn btn-sm btn-danger px-3">Reject</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <!-- All Users -->
    <div class="card border-0 shadow-sm overflow-hidden">
        <div class="card-header bg-white p-3 border-0">
            <h5 class="fw-bold mb-0">Platform Users</h5>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-light">
                    <tr>
                        <th class="ps-4 py-3">User</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Joined</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($allUsers as $user): ?>
                    <tr>
                        <td class="ps-4">
                            <div class="d-flex align-items-center">
                                <div class="reviewer-avatar me-3" style="width: 35px; height: 35px; font-size: 0.9rem; line-height: 35px;">
                                    <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                                </div>
                                <div class="text-truncate" style="max-width: 200px;">
                                    <h6 class="mb-0 fw-bold">
                                        <?php echo sanitize($user['name']); ?>
                                        <?php if ($user['is_verified_badge']): ?>
                                            <i class="fas fa-check-circle text-primary ms-1" title="Verified Instructor"></i>
                                        <?php endif; ?>
                                    </h6>
                                    <small class="text-muted"><?php echo sanitize($user['email']); ?></small>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge bg-<?php echo $user['role'] === 'admin' ? 'danger' : ($user['role'] === 'instructor' ? 'primary' : 'secondary'); ?>">
                                <?php echo ucfirst($user['role']); ?>
                            </span>
                        </td>
                        <td>
                            <?php if (!$user['is_active']): ?>
                                <span class="badge bg-danger">Deactivated</span>
                            <?php elseif ($user['role'] === 'instructor'): ?>
                                <?php if ($user['instructor_status'] === 'approved'): ?>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">Approved</span>
                                <?php elseif ($user['instructor_status'] === 'pending'): ?>
                                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle">Pending</span>
                                <?php elseif ($user['instructor_status'] === 'suspended'): ?>
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Suspended</span>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="badge bg-light text-success border">Active</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                        <td class="text-end pe-4">
                            <div class="dropdown">
                                <button class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">Manage</button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li><a class="dropdown-item" href="<?php echo url('profile.php?id=' . $user['user_id']); ?>">View Profile</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                <li>
                                    <form method="POST">
                                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                        <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                        <input type="hidden" name="action" value="toggle_active">
                                        <button type="submit" class="dropdown-item <?php echo $user['is_active'] ? 'text-danger' : 'text-success'; ?>">
                                            <?php echo $user['is_active'] ? 'Deactivate User' : 'Activate User'; ?>
                                        </button>
                                    </form>
                                </li>
                                <li>
                                    <form method="POST">
                                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                        <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                        <input type="hidden" name="action" value="change_role">
                                        <div class="px-3 py-1">
                                            <select name="role" class="form-select form-select-sm" onchange="this.form.submit()">
                                                <option value="student" <?php echo $user['role'] === 'student' ? 'selected' : ''; ?>>Student</option>
                                                <option value="instructor" <?php echo $user['role'] === 'instructor' ? 'selected' : ''; ?>>Instructor</option>
                                                <option value="admin" <?php echo $user['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                            </select>
                                        </div>
                                    </form>
                                </li>
                                <?php if ($user['role'] === 'instructor'): ?>
                                <li>
                                    <form method="POST">
                                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                        <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                        <input type="hidden" name="action" value="toggle_badge">
                                        <button type="submit" class="dropdown-item">
                                            <?php echo $user['is_verified_badge'] ? 'Remove Badge' : 'Grant Verified Badge'; ?>
                                        </button>
                                    </form>
                                </li>
                                <?php endif; ?>
                                    <?php if ($user['role'] === 'instructor'): ?>
                                    <li>
                                        <form method="POST">
                                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                            <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                            <input type="hidden" name="action" value="toggle_badge">
                                            <button type="submit" class="dropdown-item">
                                                <i class="fas fa-certificate <?php echo $user['is_verified_badge'] ? 'text-danger' : 'text-primary'; ?> me-2"></i>
                                                <?php echo $user['is_verified_badge'] ? 'Remove Badge' : 'Grant Badge'; ?>
                                            </button>
                                        </form>
                                    </li>
                                    <?php endif; ?>
                                </ul>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
