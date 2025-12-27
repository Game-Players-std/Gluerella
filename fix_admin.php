<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';

try {
    $db = getDB();
    $email = 'admin@learningplatform.com';
    $password = 'Admin@123';
    $passwordHash = password_hash($password, PASSWORD_BCRYPT);
    
    $stmt = $db->prepare("SELECT user_id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if ($user) {
        // Update existing admin
        $stmt = $db->prepare("UPDATE users SET password_hash = ?, role = 'admin', is_active = TRUE WHERE email = ?");
        $stmt->execute([$passwordHash, $email]);
        echo "Admin password updated successfully!\n";
    } else {
        // Create new admin
        $stmt = $db->prepare("
            INSERT INTO users (name, email, password_hash, role, is_active, email_verified, created_at)
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute(['Admin User', $email, $passwordHash, 'admin', 1, 1]);
        echo "Admin user created successfully!\n";
    }
} catch (Exception $e) {
    echo "Error fixing admin: " . $e->getMessage() . "\n";
}
?>
