<?php
require_once __DIR__ . '/config/config.php';

try {
    $db = getDB();
    $sql = file_get_contents(__DIR__ . '/database/migrations/create_notifications_table.sql');
    $db->exec($sql);
    echo "Migration completed successfully.";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
