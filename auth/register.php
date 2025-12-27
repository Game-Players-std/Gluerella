<?php
require_once __DIR__ . '/../config/config.php';

$pageTitle = 'Register';
$pageDescription = 'Create your account and start learning today';

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token. Please try again.';
    } else {
        // Sanitize inputs
        $name = sanitize($_POST['name'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        $role = sanitize($_POST['role'] ?? 'student');
        $country = sanitize($_POST['country'] ?? '');
        $primarySkill = sanitize($_POST['primary_skill'] ?? '');
        $bio = sanitize($_POST['bio'] ?? '');
        $termsAccepted = isset($_POST['instructor_terms']);
        $recaptchaResponse = $_POST['g-recaptcha-response'] ?? '';
        
        // Validate inputs
        if (empty($name)) {
            $errors[] = 'Name is required';
        }
        
        if (!validateEmail($email)) {
            $errors[] = 'Valid email is required';
        }
        
        if (!validatePassword($password)) {
            $errors[] = 'Password must be at least 8 characters with uppercase, lowercase, and number';
        }
        
        if ($password !== $confirmPassword) {
            $errors[] = 'Passwords do not match';
        }
        
        if (!in_array($role, ['student', 'instructor'])) {
            $errors[] = 'Invalid role selected';
        }
        
        if ($role === 'instructor') {
            if (empty($country)) $errors[] = 'Country is required for instructors';
            if (empty($primarySkill)) $errors[] = 'Primary skill category is required for instructors';
            if (empty($bio)) $errors[] = 'Short bio is required for instructors';
            if (!$termsAccepted) $errors[] = 'You must agree to the instructor terms';
        }
        
        // Profile Photo Validation
        if (!isset($_FILES['profile_photo']) || $_FILES['profile_photo']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Profile photo is required';
        } else {
            $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
            if (!in_array($_FILES['profile_photo']['type'], $allowedTypes)) {
                $errors[] = 'Invalid photo format. Use JPG, PNG or WEBP.';
            }
        }

        // Verify reCAPTCHA
        if (!verifyRecaptcha($recaptchaResponse)) {
            $errors[] = 'Please complete the reCAPTCHA verification';
        }
        
        // Check if email already exists
        if (empty($errors)) {
            $db = getDB();
            $stmt = $db->prepare("SELECT user_id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            
            if ($stmt->fetch()) {
                $errors[] = 'Email already registered';
            }
        }
        
        // Create user
        if (empty($errors)) {
            try {
                $passwordHash = password_hash($password, PASSWORD_BCRYPT);
                $verificationToken = generateRandomString(32);
                
                $instructorStatus = ($role === 'instructor') ? 'pending' : 'none';
                
                // Handle Profile Photo Upload
                $photoPath = '';
                if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
                    $ext = pathinfo($_FILES['profile_photo']['name'], PATHINFO_EXTENSION);
                    $filename = bin2hex(random_bytes(8)) . '.' . $ext;
                    $uploadDir = BASE_PATH . '/uploads/profiles/';
                    
                    if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
                    
                    if (move_uploaded_file($_FILES['profile_photo']['tmp_name'], $uploadDir . $filename)) {
                        $photoPath = 'uploads/profiles/' . $filename;
                    }
                }

                $finalCountry = $country;
                $finalSkill = ($role === 'instructor') ? $primarySkill : '';
                $finalBio = ($role === 'instructor') ? $bio : '';

                $stmt = $db->prepare("
                    INSERT INTO users (name, email, password_hash, role, instructor_status, country, primary_skill, bio, profile_photo, verification_token, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
                ");
                
                $stmt->execute([$name, $email, $passwordHash, $role, $instructorStatus, $finalCountry, $finalSkill, $finalBio, $photoPath, $verificationToken]);
                
                // Send verification email (optional)
                $verificationLink = APP_URL . "/auth/verify.php?token=" . $verificationToken;
                $emailBody = "
                    <h2>Welcome to " . APP_NAME . "!</h2>
                    <p>Thank you for registering. Please verify your email by clicking the link below:</p>
                    <p><a href='$verificationLink'>Verify Email</a></p>
                ";
                sendEmail($email, 'Verify Your Email', $emailBody);
                
                logActivity("New user registered: $email with role: $role");
                
                $success = true;
                setFlashMessage('success', 'Registration successful! Please check your email to verify your account.');
                
                // Auto-login (optional)
                $_SESSION['user_id'] = $db->lastInsertId();
                $_SESSION['user_name'] = $name;
                $_SESSION['user_email'] = $email;
                $_SESSION['user_role'] = $role;
                
                // Redirect based on role
                if ($role === 'instructor') {
                    redirect(url('instructor/dashboard.php'));
                } else {
                    redirect(url('student/dashboard.php'));
                }
                
            } catch (PDOException $e) {
                logActivity("Registration error: " . $e->getMessage(), 'ERROR');
                $errors[] = 'Registration failed. Please try again.';
            }
        }
    }
}

$csrfToken = generateCSRFToken();
?>

<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="container">
    <div class="auth-card">
        <div class="auth-header">
            <h1 class="auth-title">Create Account</h1>
            <p class="text-muted">Join thousands of learners worldwide</p>
        </div>
        
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul class="mb-0">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo sanitize($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
            
            <div class="mb-3">
                <label for="name" class="form-label">Full Name</label>
                <input type="text" class="form-control" id="name" name="name" 
                       value="<?php echo sanitize($_POST['name'] ?? ''); ?>" required>
            </div>
            
            <div class="mb-3">
                <label for="email" class="form-label">Email Address</label>
                <input type="email" class="form-control" id="email" name="email" 
                       value="<?php echo sanitize($_POST['email'] ?? ''); ?>" required>
            </div>
            
            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <div class="password-toggle-group">
                    <input type="password" class="form-control password-toggle-control" id="password" name="password" required>
                    <i class="fas fa-eye password-toggle-icon" onclick="togglePassword('password', this)"></i>
                </div>
                <small class="text-muted">At least 8 characters with uppercase, lowercase, and number</small>
            </div>
            
            <div class="mb-3">
                <label for="confirm_password" class="form-label">Confirm Password</label>
                <div class="password-toggle-group">
                    <input type="password" class="form-control password-toggle-control" id="confirm_password" name="confirm_password" required>
                    <i class="fas fa-eye password-toggle-icon" onclick="togglePassword('confirm_password', this)"></i>
                </div>
            </div>
            
            <div class="mb-3">
                <label for="profile_photo" class="form-label">Profile Photo <span class="text-danger">*</span></label>
                <input type="file" class="form-control" id="profile_photo" name="profile_photo" accept="image/*" required>
                <small class="text-muted">Required for certificate verification</small>
            </div>
            
            <div class="mb-3">
                <label for="country" class="form-label">Country</label>
                <select class="form-select" id="country" name="country" required>
                    <option value="">Select Country</option>
                    <?php 
                    $selectedCountry = $_POST['country'] ?? '';
                    foreach (getCountries() as $country): ?>
                        <option value="<?php echo $country; ?>" <?php echo $selectedCountry === $country ? 'selected' : ''; ?>>
                            <?php echo $country; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="mb-3">
                <label class="form-label">I want to:</label>
                <div class="form-check">
                    <input class="form-check-input" type="radio" name="role" id="role_student" 
                           value="student" <?php echo (!isset($_POST['role']) || $_POST['role'] === 'student') ? 'checked' : ''; ?>>
                    <label class="form-check-label" for="role_student">
                        <strong>Learn</strong> - Enroll in courses
                    </label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="radio" name="role" id="role_instructor" 
                           value="instructor" <?php echo (isset($_POST['role']) && $_POST['role'] === 'instructor') ? 'checked' : ''; ?>>
                    <label class="form-check-label" for="role_instructor">
                        <strong>Teach</strong> - Create and sell courses
                    </label>
                </div>
            </div>
            
            <!-- Instructor Only Fields -->
            <div id="instructor-fields" style="display: <?php echo (isset($_POST['role']) && $_POST['role'] === 'instructor') ? 'block' : 'none'; ?>;">
                
                <div class="mb-3">
                    <label for="primary_skill" class="form-label">Primary Teaching Category</label>
                    <select class="form-select" id="primary_skill" name="primary_skill">
                        <option value="">Select Category</option>
                        <option value="programming" <?php echo ($_POST['primary_skill'] ?? '') === 'programming' ? 'selected' : ''; ?>>Programming</option>
                        <option value="business" <?php echo ($_POST['primary_skill'] ?? '') === 'business' ? 'selected' : ''; ?>>Business</option>
                        <option value="design" <?php echo ($_POST['primary_skill'] ?? '') === 'design' ? 'selected' : ''; ?>>Design</option>
                    </select>
                </div>
                
                <div class="mb-3">
                    <label for="bio" class="form-label">Short Bio</label>
                    <textarea class="form-control" id="bio" name="bio" rows="3" placeholder="Tell students about your experience..."><?php echo sanitize($_POST['bio'] ?? ''); ?></textarea>
                </div>
                
                <div class="mb-3">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="instructor_terms" id="instructor_terms" <?php echo isset($_POST['instructor_terms']) ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="instructor_terms">
                            I agree to the <a href="#">Instructor Terms & Conditions</a>
                        </label>
                    </div>
                </div>
            </div>
            
            <?php if (!empty(RECAPTCHA_SITE_KEY)): ?>
            <div class="mb-3">
                <div class="g-recaptcha" data-sitekey="<?php echo RECAPTCHA_SITE_KEY; ?>"></div>
            </div>
            <?php endif; ?>
            
            <div class="mb-3">
                <button type="submit" class="btn btn-primary w-100 py-2">
                    <i class="fas fa-user-plus me-2"></i>Create Account
                </button>
            </div>
            
            <div class="text-center">
                <p class="text-muted mb-0">Already have an account? 
                    <a href="<?php echo url('auth/login.php'); ?>" class="text-decoration-none">Login</a>
                </p>
            </div>
        </form>
    </div>
</div>

<?php
$extraScripts = '';
if (!empty(RECAPTCHA_SITE_KEY)) {
    $extraScripts = '<script src="https://www.google.com/recaptcha/api.js" async defer></script>';
}
$extraScripts .= '
<script>
    document.querySelectorAll(\'input[name="role"]\').forEach(radio => {
        radio.addEventListener(\'change\', function() {
            const instructorFields = document.getElementById(\'instructor-fields\');
            if (this.value === \'instructor\') {
                instructorFields.style.display = \'block\';
                instructorFields.querySelectorAll(\'input, select, textarea\').forEach(el => {
                    if (el.type !== \'checkbox\') el.required = true;
                });
            } else {
                instructorFields.style.display = \'none\';
                instructorFields.querySelectorAll(\'input, select, textarea\').forEach(el => el.required = false);
            }
        });
    });
</script>
';
include __DIR__ . '/../includes/footer.php';
?>
