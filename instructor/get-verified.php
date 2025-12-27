<?php
require_once __DIR__ . '/../config/config.php';

requireLogin();
requireRole('instructor');

$db = getDB();
$userId = getCurrentUserId();

// Check if already verified
$stmt = $db->prepare("SELECT is_verified_badge FROM users WHERE user_id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if ($user['is_verified_badge']) {
    setFlashMessage('info', 'You already have the verified badge!');
    redirect(url('instructor/dashboard.php'));
}

$pageTitle = 'Get Verified Badge';
include __DIR__ . '/../includes/header.php';
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card border-0 shadow-lg overflow-hidden">
                <div class="bg-primary p-5 text-center text-white">
                    <div class="mb-4">
                        <i class="fas fa-check-circle fa-5x text-white opacity-75"></i>
                    </div>
                    <h1 class="fw-bold mb-3">Get the Blue Tick</h1>
                    <p class="lead mb-0">Join the elite instructors and boost your credibility on Gluerella.</p>
                </div>
                
                <div class="card-body p-5">
                    <div class="row mb-5">
                        <div class="col-md-6 mb-4">
                            <div class="d-flex align-items-start">
                                <div class="bg-primary bg-opacity-10 p-3 rounded me-3">
                                    <i class="fas fa-shield-alt text-primary"></i>
                                </div>
                                <div>
                                    <h5 class="fw-bold">Build Trust</h5>
                                    <p class="text-muted small">Show students that you are a verified professional instructor.</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 mb-4">
                            <div class="d-flex align-items-start">
                                <div class="bg-primary bg-opacity-10 p-3 rounded me-3">
                                    <i class="fas fa-chart-line text-primary"></i>
                                </div>
                                <div>
                                    <h5 class="fw-bold">Increase Sales</h5>
                                    <p class="text-muted small">Verified instructors often see higher enrollment rates.</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 mb-4">
                            <div class="d-flex align-items-start">
                                <div class="bg-primary bg-opacity-10 p-3 rounded me-3">
                                    <i class="fas fa-star text-primary"></i>
                                </div>
                                <div>
                                    <h5 class="fw-bold">Premium Status</h5>
                                    <p class="text-muted small">Stand out in search results and course browse pages.</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 mb-4">
                            <div class="d-flex align-items-start">
                                <div class="bg-primary bg-opacity-10 p-3 rounded me-3">
                                    <i class="fas fa-headset text-primary"></i>
                                </div>
                                <div>
                                    <h5 class="fw-bold">Priority Support</h5>
                                    <p class="text-muted small">Verified instructors get faster response times from us.</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="text-center bg-light p-4 rounded-4 py-5">
                        <h3 class="fw-bold mb-2">One-time Investment</h3>
                        <div class="display-4 fw-bold text-primary mb-2">$<?php echo number_format(VERIFIED_BADGE_PRICE, 2); ?></div>
                        <p class="text-muted mb-4 small">LIFETIME ACCESS • NO MONTHLY FEES</p>
                        
                        <form action="<?php echo url('payment/checkout.php'); ?>" method="POST">
                            <input type="hidden" name="type" value="verified_badge">
                            <button type="submit" class="btn btn-primary btn-lg px-5 py-3 rounded-pill fw-bold shadow-sm">
                                <i class="fas fa-shopping-cart me-2"></i>Apply for Verification
                            </button>
                        </form>
                        <p class="mt-4 text-muted small">By continuing, you agree to our Terms of Service for Instructors.</p>
                    </div>
                </div>
            </div>
            
            <div class="text-center mt-5">
                <a href="<?php echo url('instructor/dashboard.php'); ?>" class="text-decoration-none text-muted">
                    <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                </a>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/header.php'; ?>
