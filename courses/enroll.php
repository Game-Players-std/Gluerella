<?php
require_once __DIR__ . '/../config/config.php';

requireLogin();

$courseId = intval($_GET['id'] ?? 0);

if (!$courseId) {
    setFlashMessage('error', 'Invalid course');
    redirect(url('courses/browse.php'));
}

$db = getDB();
$userId = getCurrentUserId();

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

// Free course - instant enrollment
if ($course['price'] == 0) {
    try {
        $stmt = $db->prepare("
            INSERT INTO enrollments (user_id, course_id, enroll_date, status)
            VALUES (?, ?, NOW(), 'active')
            ON DUPLICATE KEY UPDATE status = 'active'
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
        
        logActivity("User enrolled in free course: {$course['title']}");
        setFlashMessage('success', 'Successfully enrolled in course!');
        redirect(url('student/course-player.php?course=' . $courseId));
        
    } catch (PDOException $e) {
        logActivity("Enrollment error: " . $e->getMessage(), 'ERROR');
        setFlashMessage('error', 'Enrollment failed. Please try again.');
        redirect(url('courses/detail.php?id=' . $courseId));
    }
}

// Paid course - redirect to payment
$checkoutUrl = url('payment/checkout.php?course=' . $courseId);
redirect($checkoutUrl);
