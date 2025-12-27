<?php
require_once __DIR__ . '/config/database.php';

try {
    $db = getDB();
    $email = 'admin@learningplatform.com';
    $password = 'Admin@123';
    
    $stmt = $db->prepare("SELECT password_hash FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if ($user) {
        $hash = $user['password_hash'];
        echo "Email: $email<br>";
        echo "Hash from DB: $hash<br>";
        if (password_verify($password, $hash)) {
            echo "<strong>Password Verify: SUCCESS!</strong><br>";
        } else {
            echo "<strong>Password Verify: FAILED!</strong><br>";
            echo "Recalculated Hash: " . password_hash($password, PASSWORD_BCRYPT) . "<br>";
        }
    } else {
        echo "User not found!";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
