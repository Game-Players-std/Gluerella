<?php
require_once __DIR__ . '/../config/config.php';

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

// Security Check: Login & Role
requireLogin();
if (!isInstructor() || !isInstructorApproved()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Access denied']);
    exit;
}

// Security Check: CSRF
if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Invalid security token']);
    exit;
}

$type = $_POST['type'] ?? 'course'; // course, video, material
$targetDir = UPLOAD_PATH . '/courses';

if ($type === 'video') {
    $targetDir = UPLOAD_PATH . '/videos';
} elseif ($type === 'material') {
    $targetDir = UPLOAD_PATH . '/materials';
}

if (!empty($_FILES['file'])) {
    $result = uploadFile($_FILES['file'], $targetDir);
    
    if ($result['success']) {
        // Return public URL
        $publicUrl = url('uploads/' . ($type === 'video' ? 'videos' : ($type === 'material' ? 'materials' : 'courses')) . '/' . $result['filename']);
        echo json_encode([
            'success' => true, 
            'url' => $publicUrl,
            'filename' => $result['filename']
        ]);
    } else {
        echo json_encode([
            'success' => false, 
            'error' => $result['error']
        ]);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'No file uploaded']);
}
