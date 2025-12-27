<?php
require_once __DIR__ . '/config/config.php';

try {
    $db = getDB();
    $sql = file_get_contents(__DIR__ . '/database/migration_settings.sql');
    
    // Split SQL by semicolon and execute each statement
    $statements = array_filter(array_map('trim', explode(';', $sql)));
    
    foreach ($statements as $statement) {
        if (!empty($statement)) {
            $db->exec($statement);
        }
    }
    
    echo "Settings migration successful!\n";
} catch (Exception $e) {
    echo "Settings migration failed: " . $e->getMessage() . "\n";
}
?>
