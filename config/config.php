<?php
/**
 * Application Configuration
 * Security settings, API keys, and global constants
 */

// Start session with secure settings
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    
    // Only set secure cookie if on HTTPS
    $isSecure = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on';
    ini_set('session.cookie_secure', $isSecure ? 1 : 0);
    
    ini_set('session.cookie_samesite', 'Strict');
    session_start();
}

// Error reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/error.log');

// Timezone
date_default_timezone_set('UTC');

// Application settings
define('APP_NAME', 'Gluerella');
define('APP_URL', getenv('APP_URL') ?: 'http://localhost/My first site');
define('BASE_PATH', dirname(__DIR__));
define('UPLOAD_PATH', BASE_PATH . '/uploads');
define('CERTIFICATE_PATH', BASE_PATH . '/certificates');

// Security settings
define('CSRF_TOKEN_NAME', 'csrf_token');
define('CSRF_TOKEN_TIME', 3600); // 1 hour

// Stripe API keys (load from environment)
define('STRIPE_PUBLIC_KEY', getenv('STRIPE_PUBLIC_KEY') ?: '');
define('STRIPE_SECRET_KEY', getenv('STRIPE_SECRET_KEY') ?: '');
define('STRIPE_WEBHOOK_SECRET', getenv('STRIPE_WEBHOOK_SECRET') ?: '');

// AWS S3 Configuration (optional)
define('AWS_ACCESS_KEY', getenv('AWS_ACCESS_KEY') ?: '');
define('AWS_SECRET_KEY', getenv('AWS_SECRET_KEY') ?: '');
define('AWS_REGION', getenv('AWS_REGION') ?: 'us-east-1');
define('AWS_BUCKET', getenv('AWS_BUCKET') ?: '');
define('AWS_CLOUDFRONT_URL', getenv('AWS_CLOUDFRONT_URL') ?: '');

// Email configuration
define('SMTP_HOST', getenv('SMTP_HOST') ?: 'smtp.gmail.com');
define('SMTP_PORT', getenv('SMTP_PORT') ?: 587);
define('SMTP_USER', getenv('SMTP_USER') ?: '');
define('SMTP_PASS', getenv('SMTP_PASS') ?: '');
define('SMTP_FROM', getenv('SMTP_FROM') ?: 'noreply@learningplatform.com');
define('SMTP_FROM_NAME', getenv('SMTP_FROM_NAME') ?: APP_NAME);

// Google reCAPTCHA
define('RECAPTCHA_SITE_KEY', getenv('RECAPTCHA_SITE_KEY') ?: '');
define('RECAPTCHA_SECRET_KEY', getenv('RECAPTCHA_SECRET_KEY') ?: '');

// Pagination
define('COURSES_PER_PAGE', 12);
define('REVIEWS_PER_PAGE', 10);

// File upload limits
define('MAX_FILE_SIZE', 500 * 1024 * 1024); // 500MB
define('ALLOWED_FILE_TYPES', ['pdf', 'doc', 'docx', 'zip', 'rar', 'jpg', 'png', 'jpeg', 'mp4', 'webm', 'mkv']);

// Platform fee (percentage taken from instructor earnings)
define('PLATFORM_FEE_PERCENTAGE', 20);

// Pricing for extra features
define('VERIFIED_BADGE_PRICE', 49.00); // One-time fee for blue tick

// Create necessary directories
$directories = [
    UPLOAD_PATH,
    UPLOAD_PATH . '/courses',
    UPLOAD_PATH . '/materials',
    UPLOAD_PATH . '/videos',
    UPLOAD_PATH . '/profiles',
    CERTIFICATE_PATH,
    BASE_PATH . '/logs'
];

foreach ($directories as $dir) {
    if (!file_exists($dir)) {
        mkdir($dir, 0755, true);
    }
}

// Autoload classes
spl_autoload_register(function ($class) {
    $file = BASE_PATH . '/classes/' . $class . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

// Include core files
if (file_exists(BASE_PATH . '/vendor/autoload.php')) {
    require_once BASE_PATH . '/vendor/autoload.php';
}
require_once __DIR__ . '/database.php';
require_once BASE_PATH . '/includes/functions.php';
