<?php
require_once __DIR__ . '/../config/config.php';

requireLogin();
requireRole('student');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
    setFlashMessage('error', 'Invalid security token');
    redirect(url('student/dashboard.php'));
}

$action = $_POST['action'] ?? '';
$courseId = intval($_POST['course_id'] ?? 0);
$userId = getCurrentUserId();
$db = getDB();

if (!$courseId) {
    setFlashMessage('error', 'Invalid course');
    redirect(url('student/dashboard.php'));
}

// Handle Unenrollment
if ($action === 'unenroll') {
    $stmt = $db->prepare("UPDATE enrollments SET status = 'cancelled' WHERE user_id = ? AND course_id = ?");
    if ($stmt->execute([$userId, $courseId])) {
        setFlashMessage('success', 'You have been unenrolled from the course.');
        redirect(url('student/dashboard.php'));
    } else {
        setFlashMessage('error', 'Failed to unenroll.');
        redirect(url('student/course-player.php?course=' . $courseId));
    }
}

// Handle Review Submission
if ($action === 'submit_review') {
    $rating = intval($_POST['rating'] ?? 0);
    $comment = sanitize($_POST['comment'] ?? '');

    if ($rating < 1 || $rating > 5) {
        setFlashMessage('error', 'Please provide a valid rating (1-5 stars).');
        redirect(url('student/course-player.php?course=' . $courseId));
    }

    // Check if review exists
    $check = $db->prepare("SELECT review_id FROM reviews WHERE user_id = ? AND course_id = ?");
    $check->execute([$userId, $courseId]);
    $existing = $check->fetch();

    if ($existing) {
        // Update review
        $stmt = $db->prepare("UPDATE reviews SET rating = ?, comment = ?, updated_at = NOW() WHERE review_id = ?");
        $stmt->execute([$rating, $comment, $existing['review_id']]);
        setFlashMessage('success', 'Review updated successfully.');
    } else {
        // Insert new review
        $stmt = $db->prepare("INSERT INTO reviews (user_id, course_id, rating, comment, is_approved) VALUES (?, ?, ?, ?, TRUE)");
        $stmt->execute([$userId, $courseId, $rating, $comment]);
        setFlashMessage('success', 'Review submitted successfully.');
    }

    redirect(url('student/course-player.php?course=' . $courseId));
}

// Default redirect if action unknown
redirect(url('student/course-player.php?course=' . $courseId));
