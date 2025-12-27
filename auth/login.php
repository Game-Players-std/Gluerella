<?php
require_once __DIR__ . '/../config/config.php';

$pageTitle = 'Login';
$pageDescription = 'Login to your account';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token. Please try again.';
    } else {
        $email = sanitize($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $remember = isset($_POST['remember']);
        
        if (empty($email) || empty($password)) {
            $errors[] = 'Email and password are required';
        } else {
            try {
                $db = getDB();
                $stmt = $db->prepare("
                    SELECT user_id, name, email, password_hash, role, is_active
                    FROM users
                    WHERE email = ?
                ");
                $stmt->execute([$email]);
                $user = $stmt->fetch();
                
                if ($user && password_verify($password, $user['password_hash'])) {
                    if (!$user['is_active']) {
                        $errors[] = 'Your account has been suspended. Please contact support.';
                    } else {
                        // Successful login
                        $_SESSION['user_id'] = $user['user_id'];
                        $_SESSION['user_name'] = $user['name'];
                        $_SESSION['user_email'] = $user['email'];
                        $_SESSION['user_role'] = $user['role'];
                        
                        // Set remember me cookie (optional)
                        if ($remember) {
                            $token = generateRandomString(32);
                            setcookie('remember_token', $token, time() + (86400 * 30), '/', '', true, true);
                        }
                        
                        logActivity("User logged in: $email");
                        
                        // Redirect to appropriate dashboard
                        $redirect = $_GET['redirect'] ?? null;
                        if ($redirect) {
                            redirect($redirect);
                        } elseif ($user['role'] === 'admin') {
                            redirect(url('admin/dashboard.php'));
                        } elseif ($user['role'] === 'instructor') {
                            redirect(url('instructor/dashboard.php'));
                        } else {
                            redirect(url('student/dashboard.php'));
                        }
                    }
                } else {
                    $errors[] = 'Invalid email or password';
                    logActivity("Failed login attempt for: $email", 'WARNING');
                }
            } catch (PDOException $e) {
                logActivity("Login error: " . $e->getMessage(), 'ERROR');
                $errors[] = 'Login failed. Please try again.';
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
            <h1 class="auth-title">Welcome Back</h1>
            <p class="text-muted">Login to continue your learning journey</p>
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
        
        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
            
            <div class="mb-3">
                <label for="email" class="form-label">Email Address</label>
                <input type="email" class="form-control" id="email" name="email" 
                       value="<?php echo sanitize($_POST['email'] ?? ''); ?>" required autofocus>
            </div>
            
            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <div class="password-toggle-group">
                    <input type="password" class="form-control password-toggle-control" id="password" name="password" required>
                    <i class="fas fa-eye password-toggle-icon" onclick="togglePassword('password', this)"></i>
                </div>
            </div>
            
            <div class="mb-3 d-flex justify-content-between align-items-center">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="remember" name="remember">
                    <label class="form-check-label" for="remember">
                        Remember me
                    </label>
                </div>
                <a href="<?php echo url('auth/forgot-password.php'); ?>" class="text-decoration-none">Forgot password?</a>
            </div>
            
            <div class="mb-3">
                <button type="submit" class="btn btn-primary w-100 py-2">
                    <i class="fas fa-sign-in-alt me-2"></i>Login
                </button>
            </div>
            
            <div class="text-center">
                <p class="text-muted mb-0">Don't have an account? 
                    <a href="<?php echo url('auth/register.php'); ?>" class="text-decoration-none">Sign up</a>
                </p>
            </div>
        </form>
        
        <hr class="my-4">
        
        <div class="text-center">
            <p class="text-muted mb-2">Or continue with</p>
            <button class="btn btn-outline-secondary me-2" disabled>
                <i class="fab fa-google me-2"></i>Google
            </button>
            <button class="btn btn-outline-secondary" disabled>
                <i class="fab fa-facebook me-2"></i>Facebook
            </button>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
