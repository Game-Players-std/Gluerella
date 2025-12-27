<?php
/**
 * Core Utility Functions
 * Security, validation, and helper functions
 */

/**
 * Generate URL with base path
 */
function url($path = '') {
    // Handle potential spaces in APP_URL by encoding them before parsing
    $encodedUrl = str_replace(' ', '%20', APP_URL);
    $basePath = parse_url($encodedUrl, PHP_URL_PATH) ?: '';
    $basePath = rawurldecode($basePath); // Decode back for consistent use in links
    
    $path = ltrim($path, '/');
    return $basePath . ($path ? '/' . $path : '');
}

/**
 * Generate CSRF token
 */
function generateCSRFToken() {
    if (empty($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
        $_SESSION[CSRF_TOKEN_NAME . '_time'] = time();
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

/**
 * Validate CSRF token
 */
function validateCSRFToken($token) {
    if (empty($_SESSION[CSRF_TOKEN_NAME]) || empty($_SESSION[CSRF_TOKEN_NAME . '_time'])) {
        return false;
    }
    
    // Check token age
    if (time() - $_SESSION[CSRF_TOKEN_NAME . '_time'] > CSRF_TOKEN_TIME) {
        unset($_SESSION[CSRF_TOKEN_NAME]);
        unset($_SESSION[CSRF_TOKEN_NAME . '_time']);
        return false;
    }
    
    return hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
}

/**
 * Sanitize input to prevent XSS
 */
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Validate email
 */
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * Validate password strength
 */
function validatePassword($password) {
    // At least 8 characters, 1 uppercase, 1 lowercase, 1 number
    return preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/', $password);
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Get current user ID
 */
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current user role
 */
function getCurrentUserRole() {
    return $_SESSION['user_role'] ?? null;
}

/**
 * Check if user has role
 */
function hasRole($role) {
    return getCurrentUserRole() === $role;
}

/**
 * Check if current user is an instructor
 */
function isInstructor() {
    return hasRole('instructor');
}

/**
 * Check if current user is an approved instructor
 */
function isInstructorApproved() {
    if (!isInstructor()) return false;
    
    $userId = getCurrentUserId();
    $db = getDB();
    $stmt = $db->prepare("SELECT instructor_status FROM users WHERE user_id = ?");
    $stmt->execute([$userId]);
    $status = $stmt->fetchColumn();
    
    return $status === 'approved';
}

/**
 * Get instructor verification status
 */
function getInstructorStatus() {
    if (!isInstructor()) return 'none';
    
    $userId = getCurrentUserId();
    $db = getDB();
    $stmt = $db->prepare("SELECT instructor_status FROM users WHERE user_id = ?");
    $stmt->execute([$userId]);
    return $stmt->fetchColumn();
}

/**
 * Require login
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . url('auth/login.php') . '?redirect=' . urlencode($_SERVER['REQUEST_URI']));
        exit;
    }
}

/**
 * Require specific role
 */
function requireRole($role) {
    requireLogin();
    if (!hasRole($role)) {
        http_response_code(403);
        die('Access denied. Insufficient permissions.');
    }
}

/**
 * Redirect helper
 */
function redirect($url, $statusCode = 302) {
    header('Location: ' . $url, true, $statusCode);
    exit;
}

/**
 * Set flash message
 */
function setFlashMessage($type, $message) {
    $_SESSION['flash_message'] = [
        'type' => $type, // success, error, warning, info
        'message' => $message
    ];
}

/**
 * Get and clear flash message
 */
function getFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $message;
    }
    return null;
}

/**
 * Generate random string
 */
function generateRandomString($length = 32) {
    return bin2hex(random_bytes($length / 2));
}

/**
 * Format currency
 */
function formatCurrency($amount, $currency = 'USD') {
    $symbols = [
        'USD' => '$',
        'EUR' => '€',
        'GBP' => '£',
        'JPY' => '¥'
    ];
    
    $symbol = $symbols[$currency] ?? $currency . ' ';
    return $symbol . number_format($amount, 2);
}

/**
 * Time ago helper
 */
function timeAgo($datetime) {
    $timestamp = strtotime($datetime);
    $diff = time() - $timestamp;
    
    if ($diff < 60) return 'just now';
    if ($diff < 3600) return floor($diff / 60) . ' minutes ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hours ago';
    if ($diff < 604800) return floor($diff / 86400) . ' days ago';
    if ($diff < 2592000) return floor($diff / 604800) . ' weeks ago';
    if ($diff < 31536000) return floor($diff / 2592000) . ' months ago';
    return floor($diff / 31536000) . ' years ago';
}

/**
 * Generate slug from string
 */
function generateSlug($string) {
    $slug = strtolower(trim($string));
    $slug = preg_replace('/[^a-z0-9-]/', '-', $slug);
    $slug = preg_replace('/-+/', '-', $slug);
    return trim($slug, '-');
}

/**
 * Upload file securely
 */
function uploadFile($file, $destination, $allowedTypes = ALLOWED_FILE_TYPES) {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'Upload failed'];
    }
    
    if ($file['size'] > MAX_FILE_SIZE) {
        return ['success' => false, 'error' => 'File too large'];
    }
    
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, $allowedTypes)) {
        return ['success' => false, 'error' => 'File type not allowed'];
    }
    
    $filename = generateRandomString(16) . '.' . $extension;
    $filepath = $destination . '/' . $filename;
    
    if (!move_uploaded_file($file['tmp_name'], $filepath)) {
        return ['success' => false, 'error' => 'Failed to save file'];
    }
    
    return ['success' => true, 'filename' => $filename, 'path' => $filepath];
}

/**
 * Verify reCAPTCHA
 */
function verifyRecaptcha($response) {
    if (empty(RECAPTCHA_SECRET_KEY)) {
        return true; // Skip if not configured
    }
    
    $url = 'https://www.google.com/recaptcha/api/siteverify';
    $data = [
        'secret' => RECAPTCHA_SECRET_KEY,
        'response' => $response,
        'remoteip' => $_SERVER['REMOTE_ADDR']
    ];
    
    $options = [
        'http' => [
            'method' => 'POST',
            'header' => 'Content-Type: application/x-www-form-urlencoded',
            'content' => http_build_query($data)
        ]
    ];
    
    $context = stream_context_create($options);
    $result = file_get_contents($url, false, $context);
    $resultJson = json_decode($result, true);
    
    return isset($resultJson['success']) && $resultJson['success'] === true;
}

/**
 * Calculate course rating
 */
function calculateCourseRating($courseId) {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT AVG(rating) as avg_rating, COUNT(*) as total_reviews
        FROM reviews
        WHERE course_id = ? AND is_approved = TRUE
    ");
    $stmt->execute([$courseId]);
    $result = $stmt->fetch();
    
    return [
        'average' => round($result['avg_rating'] ?? 0, 1),
        'total' => $result['total_reviews'] ?? 0
    ];
}

/**
 * Check if user is enrolled in course
 */
function isEnrolled($userId, $courseId) {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT enroll_id FROM enrollments
        WHERE user_id = ? AND course_id = ? AND status IN ('active', 'completed')
    ");
    $stmt->execute([$userId, $courseId]);
    return $stmt->fetch() !== false;
}

/**
 * Calculate course progress
 */
function calculateProgress($userId, $courseId) {
    $db = getDB();
    
    // Get total lessons
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM lessons WHERE course_id = ?");
    $stmt->execute([$courseId]);
    $total = $stmt->fetch()['total'];
    
    if ($total == 0) return 0;
    
    // Get completed lessons
    $stmt = $db->prepare("
        SELECT COUNT(*) as completed FROM progress
        WHERE user_id = ? AND course_id = ? AND completed = TRUE
    ");
    $stmt->execute([$userId, $courseId]);
    $completed = $stmt->fetch()['completed'];
    
    return round(($completed / $total) * 100, 2);
}

/**
 * Send email using PHPMailer
 */
function sendEmail($to, $subject, $body, $isHTML = true) {
    // This is a placeholder - implement with PHPMailer
    // For now, use PHP's mail() function
    $headers = "From: " . SMTP_FROM_NAME . " <" . SMTP_FROM . ">\r\n";
    if ($isHTML) {
        $headers .= "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    }
    
    return mail($to, $subject, $body, $headers);
}

/**
 * Log activity
 */
function logActivity($message, $level = 'INFO') {
    $logFile = BASE_PATH . '/logs/activity.log';
    $timestamp = date('Y-m-d H:i:s');
    $userId = getCurrentUserId() ?? 'guest';
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    
    $logMessage = "[$timestamp] [$level] [User: $userId] [IP: $ip] $message\n";
    file_put_contents($logFile, $logMessage, FILE_APPEND);
}

/**
 * Get dynamic site setting
 */
function getSetting($key, $default = '') {
    static $settings = null;
    
    if ($settings === null) {
        try {
            $db = getDB();
            $stmt = $db->query("SELECT setting_key, setting_value FROM site_settings");
            $settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];
        } catch (Exception $e) {
            $settings = [];
        }
    }
    
    return $settings[$key] ?? $default;
}

/**
 * Render instructor info with avatar, badge, and link
 */
function renderInstructorInfo($user, $showAvatar = true) {
    if (!$user) return '';
    
    // Normalize keys (handle db variations)
    $id = $user['instructor_id'] ?? ($user['user_id'] ?? 0);
    $name = $user['instructor_name'] ?? ($user['name'] ?? 'Instructor');
    $photo = $user['instructor_photo'] ?? ($user['profile_photo'] ?? null);
    $badge = $user['is_verified_badge'] ?? false;
    
    $html = '<a href="' . url('profile.php?id=' . $id) . '" class="text-decoration-none text-dark d-inline-flex align-items-center instructor-link">';
    
    if ($showAvatar) {
        $html .= '<div class="reviewer-avatar me-2" style="width: 30px; height: 30px; font-size: 0.8rem; line-height: 30px;">';
        if ($photo) {
            $html .= '<img src="' . url($photo) . '" class="rounded-circle w-100 h-100" style="object-fit: cover;">';
        } else {
            $html .= strtoupper(substr($name, 0, 1));
        }
        $html .= '</div>';
    }
    
    $html .= '<span class="fw-medium">' . sanitize($name) . '</span>';
    
    if ($badge) {
        $html .= '<i class="fas fa-check-circle text-primary ms-1" title="Verified Instructor" style="font-size: 0.9em;"></i>';
    }
    
    $html .= '</a>';
    
    return $html;
}
/**
 * Get generic course thumbnail URL with robust fallback
 */
function getCourseThumbnail($course) {
    // If course has an uploaded thumbnail, check where it exists
    if (!empty($course['thumbnail'])) {
        // Case 1: Path is relative to project root (most common)
        if (file_exists(BASE_PATH . '/' . $course['thumbnail'])) {
            return url($course['thumbnail']);
        }
        // Case 2: Path is from web root
        elseif (file_exists($_SERVER['DOCUMENT_ROOT'] . $course['thumbnail'])) {
            return $course['thumbnail']; // Already a web path
        }
        // Case 3: External URL
        elseif (filter_var($course['thumbnail'], FILTER_VALIDATE_URL)) {
            return $course['thumbnail'];
        }
        // Case 4: Stored with leading slash in DB, need to resolve via URL
        elseif (file_exists(BASE_PATH . $course['thumbnail'])) {
            return url(ltrim($course['thumbnail'], '/'));
        }
    }

    // Fallback: Generate placeholder based on instructor name or course title
    // Priority: Instructor Name -> Course Title -> "C"
    $instructorName = $course['instructor_name'] ?? ($course['name'] ?? null);
    
    // If instructor name is not directly in course array, try to find it via user relationship if joined
    // But usually the calling query should join it. If not, fallback to title.
    $seed = $instructorName ?? ($course['title'] ?? 'C');
    $initial = strtoupper(substr($seed, 0, 1));
    
    return 'https://placehold.co/600x400/e9ecef/6c757d?text=' . $initial;
}

/**
 * Get list of all countries
 */
function getCountries() {
    return [
        "Afghanistan", "Albania", "Algeria", "Andorra", "Angola", "Antigua and Barbuda", "Argentina", "Armenia", "Australia", "Austria", "Azerbaijan",
        "Bahamas", "Bahrain", "Bangladesh", "Barbados", "Belarus", "Belgium", "Belize", "Benin", "Bhutan", "Bolivia", "Bosnia and Herzegovina", "Botswana", "Brazil", "Brunei", "Bulgaria", "Burkina Faso", "Burundi",
        "Cabo Verde", "Cambodia", "Cameroon", "Canada", "Central African Republic", "Chad", "Chile", "China", "Colombia", "Comoros", "Congo (Congo-Brazzaville)", "Costa Rica", "Croatia", "Cuba", "Cyprus", "Czechia (Czech Republic)",
        "Democratic Republic of the Congo", "Denmark", "Djibouti", "Dominica", "Dominican Republic",
        "Ecuador", "Egypt", "El Salvador", "Equatorial Guinea", "Eritrea", "Estonia", "Eswatini (fmr. Swaziland)", "Ethiopia",
        "Fiji", "Finland", "France",
        "Gabon", "Gambia", "Georgia", "Germany", "Ghana", "Greece", "Grenada", "Guatemala", "Guinea", "Guinea-Bissau", "Guyana",
        "Haiti", "Holy See", "Honduras", "Hungary",
        "Iceland", "India", "Indonesia", "Iran", "Iraq", "Ireland", "Israel", "Italy",
        "Jamaica", "Japan", "Jordan",
        "Kazakhstan", "Kenya", "Kiribati", "Kuwait", "Kyrgyzstan",
        "Laos", "Latvia", "Lebanon", "Lesotho", "Liberia", "Libya", "Liechtenstein", "Lithuania", "Luxembourg",
        "Madagascar", "Malawi", "Malaysia", "Maldives", "Mali", "Malta", "Marshall Islands", "Mauritania", "Mauritius", "Mexico", "Micronesia", "Moldova", "Monaco", "Mongolia", "Montenegro", "Morocco", "Mozambique", "Myanmar (formerly Burma)",
        "Namibia", "Nauru", "Nepal", "Netherlands", "New Zealand", "Nicaragua", "Niger", "Nigeria", "North Korea", "North Macedonia", "Norway",
        "Oman",
        "Pakistan", "Palau", "Palestine State", "Panama", "Papua New Guinea", "Paraguay", "Peru", "Philippines", "Poland", "Portugal",
        "Qatar",
        "Romania", "Russia", "Rwanda",
        "Saint Kitts and Nevis", "Saint Lucia", "Saint Vincent and the Grenadines", "Samoa", "San Marino", "Sao Tome and Principe", "Saudi Arabia", "Senegal", "Serbia", "Seychelles", "Sierra Leone", "Singapore", "Slovakia", "Slovenia", "Solomon Islands", "Somalia", "South Africa", "South Korea", "South Sudan", "Spain", "Sri Lanka", "Sudan", "Suriname", "Sweden", "Switzerland", "Syria",
        "Tajikistan", "Tanzania", "Thailand", "Timor-Leste", "Togo", "Tonga", "Trinidad and Tobago", "Tunisia", "Turkey", "Turkmenistan", "Tuvalu",
        "Uganda", "Ukraine", "United Arab Emirates", "United Kingdom", "United States of America", "Uruguay", "Uzbekistan",
        "Vanuatu", "Venezuela", "Vietnam",
        "Yemen",
    ];
}

/**
 * Generate (or retrieve) a certificate for a completed course
 * @return string|false Certificate code or false on failure
 */
function generateCertificate($userId, $courseId) {
    try {
        $db = getDB();
        
        // 1. Double check completion
        // Get enrollment
        $stmt = $db->prepare("SELECT status, progress_percentage FROM enrollments WHERE user_id = ? AND course_id = ?");
        $stmt->execute([$userId, $courseId]);
        $enrollment = $stmt->fetch();
        
        if (!$enrollment || $enrollment['progress_percentage'] < 100) {
            return false; // Not eligible
        }
        
        // 2. Check existing certificate
        $stmt = $db->prepare("SELECT certificate_code FROM certificates WHERE user_id = ? AND course_id = ?");
        $stmt->execute([$userId, $courseId]);
        $existing = $stmt->fetchColumn();
        
        if ($existing) {
            return $existing; // Already has one
        }
        
        // 3. Generate new certificate
        $code = 'CERT-' . strtoupper(bin2hex(random_bytes(3))) . '-' . date('Y');
        // Simple static path for now or dynamic generator link
        $path = 'certificates/view.php?code=' . $code; 
        
        $stmt = $db->prepare("
            INSERT INTO certificates (user_id, course_id, certificate_code, cert_path, issued_at)
            VALUES (?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$userId, $courseId, $code, $path]);
        
        // Log it
        if (function_exists('logActivity')) {
            logActivity("Certificate generated for User $userId in Course $courseId: $code");
        }
        
        return $code;
        
    } catch (Exception $e) {
        if (function_exists('logActivity')) {
            logActivity("Certificate generation error: " . $e->getMessage(), 'ERROR');
        }
        return false;
    }
}

