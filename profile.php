<?php
require_once __DIR__ . '/config/config.php';

requireLogin();


$userId = getCurrentUserId();
$db = getDB();

// Determine if viewing own profile or another user
$isOwnProfile = true;
$viewUserId = $userId;

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $requestedId = (int)$_GET['id'];
    if ($requestedId !== $userId) {
        $isOwnProfile = false;
        $viewUserId = $requestedId;
    }
}

if (!$viewUserId) {
    redirect(url('auth/login.php'));
}

// Get user data
$stmt = $db->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->execute([$viewUserId]);
$user = $stmt->fetch();

if (!$user) {
    http_response_code(404);
    die('User not found');
}

$pageTitle = $isOwnProfile ? 'My Profile' : $user['name'];





// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlashMessage('error', 'Invalid security token');
    } else {
        $name = sanitize($_POST['name'] ?? '');
        $phone = sanitize($_POST['phone'] ?? '');
        $country = sanitize($_POST['country'] ?? '');
        $bio = sanitize($_POST['bio'] ?? '');
        $primarySkill = sanitize($_POST['primary_skill'] ?? '');
        
        $profilePhoto = $user['profile_photo'];
        
        // Handle Profile Photo Upload
        if (!empty($_FILES['profile_photo']['name'])) {
            $uploadResult = uploadFile($_FILES['profile_photo'], UPLOAD_PATH . '/profiles');
            if ($uploadResult['success']) {
                $profilePhoto = 'uploads/profiles/' . $uploadResult['filename'];
            } else {
                setFlashMessage('error', 'Photo upload failed: ' . $uploadResult['error']);
                header("Location: " . url('profile.php?tab=edit'));
                exit;
            }
        }
        
        $stmt = $db->prepare("UPDATE users SET name = ?, phone = ?, country = ?, bio = ?, primary_skill = ?, profile_photo = ? WHERE user_id = ?");
        if ($stmt->execute([$name, $phone, $country, $bio, $primarySkill, $profilePhoto, $userId])) {
            $_SESSION['user_name'] = $name; // Update session
            $_SESSION['user_photo'] = $profilePhoto; // Update session photo if stored
            setFlashMessage('success', 'Profile updated successfully');
            header("Location: " . url('profile.php'));
            exit;
        }
    }
}

// Handle password update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_password'])) {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlashMessage('error', 'Invalid security token');
    } else {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        if (!password_verify($currentPassword, $user['password_hash'])) {
            setFlashMessage('error', 'Current password is incorrect');
        } elseif (!validatePassword($newPassword)) {
            setFlashMessage('error', 'New password does not meet requirements');
        } elseif ($newPassword !== $confirmPassword) {
            setFlashMessage('error', 'New passwords do not match');
        } else {
            $newPasswordHash = password_hash($newPassword, PASSWORD_BCRYPT);
            $stmt = $db->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
            if ($stmt->execute([$newPasswordHash, $userId])) {
                setFlashMessage('success', 'Password updated successfully');
                header("Location: " . url('profile.php?tab=security'));
                exit;
            }
        }
    }
}

$activeTab = $_GET['tab'] ?? 'overview';

include __DIR__ . '/includes/header.php';
?>

<div class="container my-5">
    <div class="row">
        <!-- Sidebar -->
        <div class="col-lg-3">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body text-center p-4">
                    <div class="reviewer-avatar mx-auto mb-3" style="width: 100px; height: 100px; font-size: 2.5rem; line-height: 100px;">
                        <?php if ($user['profile_photo']): ?>
                            <img src="<?php echo url($user['profile_photo']); ?>" class="rounded-circle w-100 h-100" style="object-fit: cover;">
                        <?php else: ?>
                            <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                        <?php endif; ?>
                    </div>
                    <h5 class="fw-bold mb-1">
                        <?php echo sanitize($user['name']); ?>
                        <?php if (!empty($user['is_verified_badge'])): ?>
                            <i class="fas fa-check-circle text-primary ms-1" title="Verified Instructor" style="font-size: 0.8em;"></i>
                        <?php endif; ?>
                    </h5>
                    <p class="text-muted mb-3"><?php echo ucfirst($user['role']); ?></p>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2">
                        Member since <?php echo date('M Y', strtotime($user['created_at'])); ?>
                    </span>
                </div>
                <div class="list-group list-group-flush">
                    <a href="?<?php echo $isOwnProfile ? '' : 'id=' . $user['user_id'] . '&'; ?>tab=overview" class="list-group-item list-group-item-action <?php echo $activeTab === 'overview' ? 'active' : ''; ?>">
                        <i class="fas fa-user me-2"></i>Overview
                    </a>
                    
                    <?php if ($isOwnProfile): ?>
                        <a href="?tab=edit" class="list-group-item list-group-item-action <?php echo $activeTab === 'edit' ? 'active' : ''; ?>">
                            <i class="fas fa-user-edit me-2"></i>Edit Profile
                        </a>
                        <a href="?tab=security" class="list-group-item list-group-item-action <?php echo $activeTab === 'security' ? 'active' : ''; ?>">
                            <i class="fas fa-shield-alt me-2"></i>Security
                        </a>
                        <?php if ($user['role'] === 'student'): ?>
                        <a href="<?php echo url('student/dashboard.php'); ?>" class="list-group-item list-group-item-action">
                            <i class="fas fa-graduation-cap me-2"></i>My Learning
                        </a>
                        <?php elseif ($user['role'] === 'instructor'): ?>
                        <a href="<?php echo url('instructor/dashboard.php'); ?>" class="list-group-item list-group-item-action">
                            <i class="fas fa-chalkboard-teacher me-2"></i>Instructor Panel
                        </a>
                        <?php elseif ($user['role'] === 'admin'): ?>
                        <a href="<?php echo url('admin/dashboard.php'); ?>" class="list-group-item list-group-item-action">
                            <i class="fas fa-cog me-2"></i>Admin Panel
                        </a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Content -->
        <div class="col-lg-9">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    
                    <?php if ($activeTab === 'overview'): ?>
                    <div class="tab-pane">
                        <h4 class="fw-bold mb-4">Account Overview</h4>
                        <div class="row mb-4">
                            <div class="col-sm-4 text-muted">Full Name</div>
                            <div class="col-sm-8 fw-bold">
                                <?php echo sanitize($user['name']); ?>
                                <?php if (!empty($user['is_verified_badge'])): ?>
                                    <i class="fas fa-check-circle text-primary ms-1" title="Verified Instructor"></i>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="row mb-4">
                            <div class="col-sm-4 text-muted">Email Address</div>
                            <div class="col-sm-8 fw-bold">
                                <?php echo sanitize($user['email']); ?>
                                <?php if ($user['email_verified']): ?>
                                    <i class="fas fa-check-circle text-success ms-2" title="Verified Email"></i>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="row mb-4">
                            <div class="col-sm-4 text-muted">Phone Number</div>
                            <div class="col-sm-8"><?php echo sanitize($user['phone'] ?: 'Not provided'); ?></div>
                        </div>
                        <div class="row mb-4">
                            <div class="col-sm-4 text-muted">Country</div>
                            <div class="col-sm-8"><?php echo sanitize($user['country'] ?: 'Not provided'); ?></div>
                        </div>
                        
                        <?php if ($user['role'] === 'instructor'): ?>
                        <div class="row mb-4">
                            <div class="col-sm-4 text-muted">Primary Skill</div>
                            <div class="col-sm-8"><?php echo sanitize($user['primary_skill'] ?: 'Not provided'); ?></div>
                        </div>
                        <div class="row mb-4">
                            <div class="col-sm-4 text-muted">Courses Published</div>
                            <div class="col-sm-8 fw-bold">
                                <?php 
                                    $courseCount = $db->prepare("SELECT COUNT(*) FROM courses WHERE instructor_id = ? AND is_published = TRUE");
                                    $courseCount->execute([$user['user_id']]);
                                    $count = $courseCount->fetchColumn();
                                    echo $count;
                                ?>
                                <?php if ($count > 0): ?>
                                    <a href="<?php echo url('courses/browse.php?instructor=' . $user['user_id']); ?>" class="btn btn-sm btn-outline-primary ms-3">
                                        See Courses
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="row mb-4">
                            <div class="col-sm-4 text-muted">Bio</div>
                            <div class="col-sm-8"><?php echo nl2br(sanitize($user['bio'] ?: 'No bio added yet.')); ?></div>
                        </div>
                        <?php endif; ?>

                        <div class="mt-4 pt-4 border-top">
                            <?php if ($isOwnProfile): ?>
                                <h5 class="fw-bold mb-3">Quick Actions</h5>
                                <div class="d-flex gap-2">
                                    <a href="?tab=edit" class="btn btn-outline-primary btn-sm">Edit Profile</a>
                                    <a href="?tab=security" class="btn btn-outline-secondary btn-sm">Change Password</a>
                                </div>
                            <?php else: ?>
                                <div class="d-flex gap-2">
                                    <?php if ($user['role'] === 'instructor'): ?>
                                        <a href="<?php echo url('student/messages.php?instructor_id=' . $user['user_id']); ?>" class="btn btn-primary">
                                            <i class="fas fa-envelope me-2"></i>Message Instructor
                                        </a>
                                    <?php endif; ?>
                                    
                                    <?php if (hasRole('admin') && $user['role'] === 'instructor'): ?>
                                        <form method="POST" action="<?php echo url('admin/users.php'); ?>" class="d-inline">
                                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                            <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                            <input type="hidden" name="action" value="toggle_badge">
                                            <button type="submit" class="btn <?php echo $user['is_verified_badge'] ? 'btn-outline-danger' : 'btn-outline-success'; ?>">
                                                <i class="fas <?php echo $user['is_verified_badge'] ? 'fa-times-circle' : 'fa-check-circle'; ?> me-2"></i>
                                                <?php echo $user['is_verified_badge'] ? 'Remove Badge' : 'Grant Badge'; ?>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php elseif ($activeTab === 'edit'): ?>
                    <div class="tab-pane">
                        <h4 class="fw-bold mb-4">Edit Profile</h4>
                        <form method="POST" action="" enctype="multipart/form-data">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                            <input type="hidden" name="update_profile" value="1">
                            
                            <div class="row mb-4 align-items-center">
                                <div class="col-auto">
                                    <div class="reviewer-avatar" style="width: 80px; height: 80px; font-size: 2rem; line-height: 80px;">
                                        <?php if ($user['profile_photo']): ?>
                                            <img src="<?php echo url($user['profile_photo']); ?>" class="rounded-circle w-100 h-100" style="object-fit: cover;">
                                        <?php else: ?>
                                            <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="col">
                                    <label class="form-label fw-bold">Profile Photo</label>
                                    <input type="file" class="form-control" name="profile_photo" accept="image/*">
                                    <div class="form-text">Allowed formats: JPG, PNG. Max size: 2MB.</div>
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Full Name</label>
                                    <input type="text" class="form-control" name="name" value="<?php echo sanitize($user['name']); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Phone Number</label>
                                    <input type="tel" class="form-control" name="phone" value="<?php echo sanitize($user['phone']); ?>">
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Country</label>
                                <select class="form-select" name="country" id="country-select">
                                    <option value="">Select Country</option>
                                    <?php 
                                    $currentCountry = $user['country'];
                                    foreach (getCountries() as $country): ?>
                                        <option value="<?php echo $country; ?>" <?php echo $currentCountry === $country ? 'selected' : ''; ?>>
                                            <?php echo $country; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <?php if ($user['role'] === 'instructor'): ?>
                            <div class="mb-3">
                                <label class="form-label">Primary Skill</label>
                                <input type="text" class="form-control" name="primary_skill" value="<?php echo sanitize($user['primary_skill']); ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Bio (Publicly visible)</label>
                                <textarea class="form-control" name="bio" rows="4"><?php echo sanitize($user['bio']); ?></textarea>
                            </div>
                            <?php endif; ?>
                            
                            <div class="mt-4">
                                <button type="submit" class="btn btn-primary">Save Changes</button>
                            </div>
                        </form>
                    </div>

                    <?php elseif ($activeTab === 'security'): ?>
                    <div class="tab-pane">
                        <h4 class="fw-bold mb-4">Security Settings</h4>
                        
                        <div class="mb-5">
                            <h5 class="fw-bold mb-3">Change Password</h5>
                            <form method="POST" action="">
                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                <input type="hidden" name="update_password" value="1">
                                
                                <div class="mb-3">
                                    <label class="form-label">Current Password</label>
                                    <div class="password-toggle-group">
                                        <input type="password" class="form-control password-toggle-control" id="current_password" name="current_password" required>
                                        <i class="fas fa-eye password-toggle-icon" onclick="togglePassword('current_password', this)"></i>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">New Password</label>
                                    <div class="password-toggle-group">
                                        <input type="password" class="form-control password-toggle-control" id="new_password" name="new_password" required>
                                        <i class="fas fa-eye password-toggle-icon" onclick="togglePassword('new_password', this)"></i>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Confirm New Password</label>
                                    <div class="password-toggle-group">
                                        <input type="password" class="form-control password-toggle-control" id="confirm_password" name="confirm_password" required>
                                        <i class="fas fa-eye password-toggle-icon" onclick="togglePassword('confirm_password', this)"></i>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-primary">Update Password</button>
                            </form>
                        </div>
                        
                        <hr>
                        
                        <div class="mt-4">
                            <h5 class="fw-bold mb-3 text-danger">Danger Zone</h5>
                            <p class="text-muted small">Once you delete your account, there is no going back. Please be certain.</p>
                            <button class="btn btn-outline-danger btn-sm" onclick="alert('Account deletion requires admin approval. Please contact support.')">Delete Account</button>
                        </div>
                    </div>
                    <?php endif; ?>

                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        if(document.getElementById('country-select')) {
            new TomSelect('#country-select', {
                create: false,
                sortField: {
                    field: 'text',
                    direction: 'asc'
                }
            });
        }
    });
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
