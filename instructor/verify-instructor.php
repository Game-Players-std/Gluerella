<?php
require_once __DIR__ . '/../config/config.php';

requireLogin();
requireRole('instructor');

$userId = getCurrentUserId();
$db = getDB();

// Get instructor data
$stmt = $db->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

$status = $user['instructor_status'];

$pageTitle = 'Instructor Verification';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlashMessage('error', 'Invalid security token');
    } else {
        $bio = sanitize($_POST['bio'] ?? '');
        $primarySkill = sanitize($_POST['primary_skill'] ?? '');
        $country = sanitize($_POST['country'] ?? '');
        
        $stmt = $db->prepare("UPDATE users SET bio = ?, primary_skill = ?, country = ? WHERE user_id = ?");
        if ($stmt->execute([$bio, $primarySkill, $country, $userId])) {
            setFlashMessage('success', 'Profile updated successfully');
            header("Location: " . url('instructor/verify-instructor.php'));
            exit;
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-body p-4">
                    <h2 class="fw-bold mb-4">Instructor Verification</h2>
                    
                    <?php if ($status === 'approved'): ?>
                        <div class="alert alert-success d-flex align-items-center">
                            <i class="fas fa-check-circle fs-4 me-3"></i>
                            <div>
                                <h5 class="alert-heading mb-1">Account Verified!</h5>
                                <p class="mb-0">You are an approved instructor. You can now create and publish courses.</p>
                            </div>
                        </div>
                    <?php elseif ($status === 'suspended'): ?>
                        <div class="alert alert-danger d-flex align-items-center">
                            <i class="fas fa-exclamation-triangle fs-4 me-3"></i>
                            <div>
                                <h5 class="alert-heading mb-1">Account Suspended</h5>
                                <p class="mb-0">Your instructor account has been suspended. Please contact support for more information.</p>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-warning d-flex align-items-center">
                            <i class="fas fa-clock fs-4 me-3"></i>
                            <div>
                                <h5 class="alert-heading mb-1">Verification Pending</h5>
                                <p class="mb-0">Our team is reviewing your application. This usually takes 1-2 business days.</p>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="mt-4">
                        <h4 class="fw-bold mb-3">Complete Your Profile</h4>
                        <p class="text-muted mb-4">A complete profile helps students trust you and increases your verification speed.</p>
                        
                        <form method="POST" action="">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                            <input type="hidden" name="update_profile" value="1">
                            
                            <div class="mb-3">
                                <label for="primary_skill" class="form-label">Primary Teaching Category</label>
                                <select class="form-select" id="primary_skill" name="primary_skill" required>
                                    <option value="">Select Category</option>
                                    <option value="Programming" <?php echo $user['primary_skill'] === 'Programming' ? 'selected' : ''; ?>>Programming</option>
                                    <option value="Business" <?php echo $user['primary_skill'] === 'Business' ? 'selected' : ''; ?>>Business</option>
                                    <option value="Design" <?php echo $user['primary_skill'] === 'Design' ? 'selected' : ''; ?>>Design</option>
                                    <option value="Marketing" <?php echo $user['primary_skill'] === 'Marketing' ? 'selected' : ''; ?>>Marketing</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="country" class="form-label">Country</label>
                                <input type="text" class="form-control" id="country" name="country" value="<?php echo sanitize($user['country'] ?? ''); ?>" placeholder="e.g. United States" required>
                            </div>

                            <div class="mb-3">
                                <label for="bio" class="form-label">Instructor Bio</label>
                                <textarea class="form-control" id="bio" name="bio" rows="5" placeholder="Share your experience and teaching style..." required><?php echo sanitize($user['bio'] ?? ''); ?></textarea>
                                <div class="form-text">Students will see this bio on your course pages.</div>
                            </div>

                            <div class="d-grid mt-4">
                                <button type="submit" class="btn btn-primary btn-lg">Update Profile</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            
            <?php if ($status !== 'approved'): ?>
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">Why verify?</h5>
                    <ul class="text-muted">
                        <li>Publish and sell your courses on the platform.</li>
                        <li>Appear in student search results.</li>
                        <li>Enable secure payouts to your bank account.</li>
                        <li>Access advanced teaching tools and analytics.</li>
                    </ul>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
