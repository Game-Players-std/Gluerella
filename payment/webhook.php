require_once __DIR__ . '/../config/config.php';

// This endpoint receives Stripe webhook events
// Set the webhook secret in your Stripe dashboard

$payload = @file_get_contents('php://input');
$sigHeader = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';

\Stripe\Stripe::setApiKey(STRIPE_SECRET_KEY);

try {
    $event = \Stripe\Webhook::constructEvent(
        $payload,
        $sigHeader,
        STRIPE_WEBHOOK_SECRET
    );
} catch (\UnexpectedValueException $e) {
    http_response_code(400);
    exit();
} catch (\Stripe\Exception\SignatureVerificationException $e) {
    http_response_code(400);
    exit();
}

$db = getDB();

// Handle the event
switch ($event->type) {
    case 'checkout.session.completed':
        $session = $event->data->object;
        
        // Get metadata
        $userId = $session->metadata->user_id ?? null;
        $courseId = $session->metadata->course_id ?? null;
        
        if ($userId && $courseId) {
            try {
                // Update transaction
                $stmt = $db->prepare("
                    UPDATE transactions
                    SET payment_status = 'completed', stripe_payment_id = ?
                    WHERE stripe_session_id = ?
                ");
                $stmt->execute([$session->payment_intent, $session->id]);
                
                // Create enrollment
                $stmt = $db->prepare("
                    INSERT INTO enrollments (user_id, course_id, enroll_date, status)
                    VALUES (?, ?, NOW(), 'active')
                    ON DUPLICATE KEY UPDATE status = 'active'
                ");
                $stmt->execute([$userId, $courseId]);
                
                // Get course title for email
                $stmt = $db->prepare("SELECT title FROM courses WHERE course_id = ?");
                $stmt->execute([$courseId]);
                $courseTitle = $stmt->fetchColumn();
                
                // Get user email
                $stmt = $db->prepare("SELECT email, name FROM users WHERE user_id = ?");
                $stmt->execute([$userId]);
                $user = $stmt->fetch();
                
                // Send confirmation email
                $emailBody = "
                    <h2>Payment Successful!</h2>
                    <p>Hi {$user['name']},</p>
                    <p>Thank you for your purchase. You are now enrolled in:</p>
                    <h3>$courseTitle</h3>
                    <p><a href='" . APP_URL . "/student/course-player.php?course=$courseId'>Start Learning Now</a></p>
                ";
                sendEmail($user['email'], 'Enrollment Confirmation', $emailBody);
                
                logActivity("Payment completed and enrollment activated for user $userId, course $courseId");
                
            } catch (PDOException $e) {
                logActivity("Webhook processing error: " . $e->getMessage(), 'ERROR');
            }
        }
        break;
        
    case 'payment_intent.payment_failed':
        $paymentIntent = $event->data->object;
        
        // Update transaction status
        $stmt = $db->prepare("
            UPDATE transactions
            SET payment_status = 'failed'
            WHERE stripe_payment_id = ?
        ");
        $stmt->execute([$paymentIntent->id]);
        
        logActivity("Payment failed: " . $paymentIntent->id, 'WARNING');
        break;
        
    default:
        // Unexpected event type
        logActivity("Unhandled webhook event: " . $event->type);
}

http_response_code(200);
