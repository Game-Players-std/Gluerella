<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';

try {
    $db = getDB();
    $sql = file_get_contents(__DIR__ . '/database/migration_instructor_features.sql');
    
    // Split SQL by semicolon and execute each statement
    // Simple split might fail on triggers/procedures but good for this migration
    $statements = array_filter(array_map('trim', explode(';', $sql)));
    
    foreach ($statements as $statement) {
        if (!empty($statement)) {
            $db->exec($statement);
        }
    }
    
    echo "Migration successful!\n";
} catch (Exception $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
}
?>
