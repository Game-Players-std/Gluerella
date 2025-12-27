<?php
require_once __DIR__ . '/config/config.php';

$db = getDB();
$courses = $db->query("SELECT course_id, title, thumbnail FROM courses WHERE thumbnail IS NOT NULL LIMIT 5")->fetchAll();

echo "BASE_PATH: " . BASE_PATH . "\n";
echo "UPLOAD_PATH: " . UPLOAD_PATH . "\n";

foreach ($courses as $c) {
    echo "Course: " . $c['title'] . "\n";
    echo "DB Thumbnail: " . $c['thumbnail'] . "\n";
    
    $fullPath = BASE_PATH . '/' . $c['thumbnail'];
    echo "Check Path: " . $fullPath . "\n";
    echo "File Exists: " . (file_exists($fullPath) ? "YES" : "NO") . "\n";
    
    // Check if maybe it needs to be relative to UPLOAD_PATH
    $altPath = BASE_PATH . '/uploads/' . $c['thumbnail'];
    // echo "Check Alt Path: " . $altPath . "\n";
    // echo "File Exists (Alt): " . (file_exists($altPath) ? "YES" : "NO") . "\n";
    echo "------------------\n";
}
