<?php
require_once __DIR__ . '/../config/config.php';

requireLogin();

$sessionId = $_GET['session_id'] ?? '';

if (!$sessionId) {
    redirect(url('student/dashboard.php'));
}

$db = getDB();
$userId = getCurrentUserId();

try {
    // Initialize Stripe
    \Stripe\Stripe::setApiKey(STRIPE_SECRET_KEY);
    $session = \Stripe\Checkout\Session::retrieve($sessionId);

    if ($session->payment_status === 'paid') {
        $type = $session->metadata->type ?? 'course';
        $payerUserId = $session->metadata->user_id;

        // Security check: match current user
        if ($payerUserId != $userId) {
            die('Unauthorized payment session');
        }

        if ($type === 'verified_badge') {
            // Activate badge
            $stmt = $db->prepare("UPDATE users SET is_verified_badge = TRUE WHERE user_id = ?");
            $stmt->execute([$userId]);
            
            // Update transaction
            $stmt = $db->prepare("
                UPDATE transactions 
                SET payment_status = 'completed', stripe_payment_id = ? 
                WHERE stripe_session_id = ? AND user_id = ?
            ");
            $stmt->execute([$session->payment_intent, $sessionId, $userId]);
            
            logActivity("User $userId purchased verified badge");
            setFlashMessage('success', 'Verification successful! Your blue tick is now active.');
        } else {
            // Course enrollment logic
            $courseId = $session->metadata->course_id;

            // Update transaction
            $stmt = $db->prepare("
                UPDATE transactions 
                SET payment_status = 'completed', stripe_payment_id = ? 
                WHERE stripe_session_id = ? AND user_id = ?
            ");
            $stmt->execute([$session->payment_intent, $sessionId, $userId]);

            // Create enrollment if not exists
            if (!isEnrolled($userId, $courseId)) {
                $stmt = $db->prepare("
                    INSERT INTO enrollments (user_id, course_id, enroll_date, status)
                    VALUES (?, ?, NOW(), 'active')
                ");
                $stmt->execute([$userId, $courseId]);

                // Add initial progress records for all lessons
                $lessons = $db->prepare("SELECT lesson_id FROM lessons WHERE course_id = ?");
                $lessons->execute([$courseId]);
                $lessonList = $lessons->fetchAll();

                foreach ($lessonList as $lesson) {
                    $stmt = $db->prepare("
                        INSERT IGNORE INTO progress (user_id, lesson_id, course_id, completed)
                        VALUES (?, ?, ?, 0)
                    ");
                    $stmt->execute([$userId, $lesson['lesson_id'], $courseId]);
                }

                logActivity("User $userId enrolled in course $courseId after payment");
            }

            setFlashMessage('success', 'Payment successful! You are now enrolled.');
        }
    } else {
        setFlashMessage('warning', 'Payment is still being processed.');
    }
} catch (Exception $e) {
    logActivity("Payment success error: " . $e->getMessage(), 'ERROR');
    setFlashMessage('error', 'An error occurred while verifying your payment. Please contact support.');
}
?>

<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-6 text-center">
            <div class="mb-4">
                <i class="fas fa-check-circle text-success" style="font-size: 5rem;"></i>
            </div>
            <h1 class="fw-bold mb-3">Payment Successful!</h1>
            <p class="lead text-muted mb-4">
                Thank you for your purchase. You are now enrolled in the course.
            </p>
            <div class="d-flex gap-3 justify-content-center">
                <a href="<?php echo url('student/dashboard.php'); ?>" class="btn btn-primary">
                    <i class="fas fa-book-reader me-2"></i>Go to My Courses
                </a>
                <a href="<?php echo url('courses/browse.php'); ?>" class="btn btn-outline-primary">
                    <i class="fas fa-search me-2"></i>Browse More Courses
                </a>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
