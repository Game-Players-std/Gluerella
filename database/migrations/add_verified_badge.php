<?php
require_once __DIR__ . '/../../config/config.php';

$db = getDB();

try {
    $db->exec("ALTER TABLE users ADD COLUMN is_verified_badge BOOLEAN DEFAULT FALSE AFTER instructor_status");
    echo "Migration successful: is_verified_badge column added to users table.\n";
} catch (PDOException $e) {
    if ($e->getCode() == '42S21') {
        echo "Migration skipped: is_verified_badge column already exists.\n";
    } else {
        echo "Migration failed: " . $e->getMessage() . "\n";
    }
}
