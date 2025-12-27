<?php
require_once __DIR__ . '/../config/config.php';

requireLogin();

$courseId = intval($_REQUEST['course'] ?? 0);
$type = $_POST['type'] ?? ($_GET['type'] ?? 'course');

$db = getDB();
$userId = getCurrentUserId();

if ($type === 'verified_badge') {
    $itemTitle = "Instructor Verified Badge (Blue Tick)";
    $itemPrice = VERIFIED_BADGE_PRICE;
    $itemDesc = "Verified badge for your instructor profile on Gluerella.";
    $itemThumbnail = null;
    $metadata = [
        'type' => 'verified_badge',
        'user_id' => $userId
    ];
} else {
    if (!$courseId) {
        setFlashMessage('error', 'Invalid course');
        redirect(url('courses/browse.php'));
    }

    // Get course details
    $stmt = $db->prepare("SELECT * FROM courses WHERE course_id = ? AND is_published = TRUE");
    $stmt->execute([$courseId]);
    $course = $stmt->fetch();

    if (!$course) {
        setFlashMessage('error', 'Course not found');
        redirect(url('courses/browse.php'));
    }

    // Check if already enrolled
    if (isEnrolled($userId, $courseId)) {
        setFlashMessage('info', 'You are already enrolled in this course');
        redirect(url('student/course-player.php?course=' . $courseId));
    }
    
    $itemTitle = $course['title'];
    $itemPrice = $course['price'];
    $itemDesc = $course['short_description'] ?: substr($course['description'], 0, 200);
    $itemThumbnail = $course['thumbnail'] ? [APP_URL . $course['thumbnail']] : [];
    $metadata = [
        'type' => 'course',
        'course_id' => $courseId,
        'user_id' => $userId,
    ];
}

// Initialize Stripe
if (!class_exists('\Stripe\Stripe')) {
    // Fallback or Error if Composer install hasn't been run
    logActivity("Stripe library not found. Please run 'composer install'.", 'ERROR');
    setFlashMessage('error', 'Payment system is currently unavailable. Please contact support.');
    redirect(url('courses/detail.php?id=' . $courseId));
}

\Stripe\Stripe::setApiKey(STRIPE_SECRET_KEY);

try {
    // Create Stripe Checkout Session
    $session = \Stripe\Checkout\Session::create([
        'payment_method_types' => ['card'],
        'line_items' => [[
            'price_data' => [
                'currency' => 'usd',
                'product_data' => [
                    'name' => $itemTitle,
                    'description' => $itemDesc,
                    'images' => $itemThumbnail ?: [],
                ],
                'unit_amount' => $itemPrice * 100, // Convert to cents
            ],
            'quantity' => 1,
        ]],
        'mode' => 'payment',
        'success_url' => APP_URL . '/payment/success.php?session_id={CHECKOUT_SESSION_ID}',
        'cancel_url' => $_SERVER['HTTP_REFERER'] ?: APP_URL,
        'client_reference_id' => $userId,
        'metadata' => $metadata,
    ]);
    
    // Store pending transaction
    $stmt = $db->prepare("
        INSERT INTO transactions (user_id, course_id, amount, currency, payment_status, stripe_session_id, transaction_date)
        VALUES (?, ?, ?, ?, 'pending', ?, NOW())
    ");
    $stmt->execute([$userId, $courseId ?: null, $itemPrice, 'USD', $session->id]);
    
    logActivity("Payment session created for: {$itemTitle}");
    
    // Redirect to Stripe Checkout
    header('Location: ' . $session->url);
    exit;
    
} catch (\Stripe\Exception\ApiErrorException $e) {
    logActivity("Stripe error: " . $e->getMessage(), 'ERROR');
    setFlashMessage('error', 'Payment processing error. Please try again.');
    redirect(url('courses/detail.php?id=' . $courseId));
}
