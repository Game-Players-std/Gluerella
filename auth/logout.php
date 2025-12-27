<?php
require_once __DIR__ . '/../config/config.php';

// Destroy session
session_destroy();

// Clear cookies
if (isset($_COOKIE['remember_token'])) {
    setcookie('remember_token', '', time() - 3600, '/', '', true, true);
}

setFlashMessage('success', 'You have been logged out successfully.');
redirect(url());
