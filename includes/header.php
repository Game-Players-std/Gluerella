<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?php echo isset($pageDescription) ? sanitize($pageDescription) : 'Global Online Learning Platform - Learn from expert instructors worldwide'; ?>">
    <title><?php echo isset($pageTitle) ? sanitize($pageTitle) . ' - ' : ''; ?><?php echo getSetting('site_name', APP_NAME); ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo url('assets/css/style.css'); ?>">
    <!-- Tom Select for Searchable Dropdowns -->
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
    
    <script>
        const BASE_URL = '<?php echo rtrim(url(), '/'); ?>';
    </script>
    <?php if (isset($extraHead)) echo $extraHead; ?>
</head>
<body>
    <?php
    // Maintenance Mode Check
    if (getSetting('maintenance_mode') == '1' && !hasRole('admin') && !str_contains($_SERVER['REQUEST_URI'], 'auth/login.php')) {
        die('<div style="text-align:center; padding:50px; font-family:sans-serif;"><h1>Under Maintenance</h1><p>We will be back shortly.</p></div>');
    }
    ?>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary sticky-top">
        <div class="container">
            <a class="navbar-brand fw-bold" href="<?php echo url(); ?>">
                <i class="fas fa-graduation-cap me-2"></i><?php echo getSetting('site_name', APP_NAME); ?>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                    <a class="nav-link" href="<?php echo url('courses/browse.php'); ?>">Courses</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo url('instructors.php'); ?>">Instructors</a>
                </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                            Categories
                        </a>
                        <ul class="dropdown-menu">
                            <?php
                            $db = getDB();
                            $stmt = $db->query("SELECT * FROM categories ORDER BY name");
                            while ($cat = $stmt->fetch()): ?>
                                <li><a class="dropdown-item" href="<?php echo url('courses/browse.php?category=' . $cat['slug']); ?>">
                                    <i class="fas <?php echo $cat['icon']; ?> me-2"></i><?php echo sanitize($cat['name']); ?>
                                </a></li>
                            <?php endwhile; ?>
                        </ul>
                    </li>
                </ul>
                
                <form class="d-flex me-3" action="<?php echo url('courses/browse.php'); ?>" method="GET">
                    <input class="form-control me-2" type="search" name="q" placeholder="Search courses..." style="min-width: 250px;">
                    <button class="btn btn-outline-light" type="submit"><i class="fas fa-search"></i></button>
                </form>
                
                <ul class="navbar-nav">
                    <?php if (isLoggedIn()): 
                        $headerUserId = getCurrentUserId();
                        $headerUser = $db->prepare("SELECT is_verified_badge FROM users WHERE user_id = ?");
                        $headerUser->execute([$headerUserId]);
                        $headerUser = $headerUser->fetch();

                        // Get unread messages count
                        $unreadStmt = $db->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = FALSE");
                        $unreadStmt->execute([$headerUserId]);
                        $unreadCount = $unreadStmt->fetchColumn();
                    ?>
                        <?php if (hasRole('instructor')): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="<?php echo url('instructor/dashboard.php'); ?>">
                                    <i class="fas fa-chalkboard-teacher me-1"></i>Instructor
                                </a>
                            </li>
                        <?php endif; ?>
                        
                        <?php if (hasRole('admin')): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="<?php echo url('admin/dashboard.php'); ?>">
                                    <i class="fas fa-cog me-1"></i>Admin
                                </a>
                            </li>
                        <?php endif; ?>
                        
                        <?php if (hasRole('student')): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="<?php echo url('student/dashboard.php'); ?>">
                                    <i class="fas fa-book-reader me-1"></i>My Learning
                                </a>
                            </li>
                        <?php endif; ?>

                        <!-- Notifications Dropdown -->
                        <?php 
                            $notifications = [];
                            $unreadNotifCount = 0;
                            try {
                                // Fetch Notifications
                                $notifStmt = $db->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
                                $notifStmt->execute([$headerUserId]);
                                $notifications = $notifStmt->fetchAll();
                                
                                // Count unread notifications
                                $unreadNotifStmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = FALSE");
                                $unreadNotifStmt->execute([$headerUserId]);
                                $unreadNotifCount = $unreadNotifStmt->fetchColumn();
                            } catch (Exception $e) {
                                // Table might not exist yet or other error
                                // Silently fail to keep site running
                                error_log("Notification error: " . $e->getMessage());
                            }
                        ?>
                        <li class="nav-item dropdown me-2">
                            <a class="nav-link dropdown-toggle position-relative" href="#" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-bell fa-lg"></i>
                                <?php if ($unreadNotifCount > 0): ?>
                                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.6rem;">
                                        <?php echo $unreadNotifCount; ?>
                                        <span class="visually-hidden">unread notifications</span>
                                    </span>
                                <?php endif; ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end shadow" style="width: 300px; max-height: 400px; overflow-y: auto;">
                                <li><h6 class="dropdown-header">Notifications</h6></li>
                                <?php if (empty($notifications)): ?>
                                    <li><span class="dropdown-item text-muted text-center small">No notifications</span></li>
                                <?php else: ?>
                                    <?php foreach ($notifications as $notif): ?>
                                        <li>
                                            <a class="dropdown-item d-flex align-items-start gap-2 py-2 <?php echo !$notif['is_read'] ? 'bg-light' : ''; ?>" href="<?php echo url('notifications.php?id=' . $notif['notification_id']); ?>">
                                                <div class="mt-1">
                                                    <?php if ($notif['type'] == 'course_update'): ?>
                                                        <i class="fas fa-book-open text-primary"></i>
                                                    <?php elseif ($notif['type'] == 'system'): ?>
                                                        <i class="fas fa-info-circle text-info"></i>
                                                    <?php else: ?>
                                                        <i class="fas fa-bell text-secondary"></i>
                                                    <?php endif; ?>
                                                </div>
                                                <div>
                                                    <p class="mb-0 small text-wrap"><?php echo sanitize($notif['message']); ?></p>
                                                    <small class="text-muted" style="font-size: 0.75rem;"><?php echo time_elapsed_string($notif['created_at']); ?></small>
                                                </div>
                                            </a>
                                        </li>
                                    <?php endforeach; ?>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item text-center small text-primary" href="<?php echo url('notifications.php'); ?>">View All</a></li>
                                <?php endif; ?>
                            </ul>
                        </li>

                        <!-- Message Icon -->
                        <li class="nav-item me-2">
                            <a class="nav-link position-relative" href="<?php echo url(hasRole('instructor') ? 'instructor/messages.php' : 'student/messages.php'); ?>">
                                <i class="fas fa-envelope fa-lg"></i>
                                <?php if ($unreadCount > 0): ?>
                                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.6rem;">
                                        <?php echo $unreadCount; ?>
                                        <span class="visually-hidden">unread messages</span>
                                    </span>
                                <?php endif; ?>
                            </a>
                        </li>
                        
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-user-circle me-1"></i><?php echo sanitize($_SESSION['user_name']); ?>
                                <?php if ($headerUser['is_verified_badge']): ?>
                                    <i class="fas fa-check-circle text-white ms-1" style="font-size: 0.8em;" title="Verified Instructor"></i>
                                <?php endif; ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="<?php echo url('profile.php'); ?>">Profile</a></li>
                                <li>
                                    <a class="dropdown-item d-flex justify-content-between align-items-center" href="<?php echo url(hasRole('instructor') ? 'instructor/messages.php' : 'student/messages.php'); ?>">
                                        Messages
                                        <?php if ($unreadCount > 0): ?>
                                            <span class="badge bg-danger rounded-pill"><?php echo $unreadCount; ?></span>
                                        <?php endif; ?>
                                    </a>
                                </li>
                                <li><a class="dropdown-item" href="<?php echo url('settings.php'); ?>">Settings</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="<?php echo url('auth/logout.php'); ?>">Logout</a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo url('auth/login.php'); ?>">Login</a>
                        </li>
                        <li class="nav-item">
                            <a class="btn btn-light ms-2" href="<?php echo url('auth/register.php'); ?>">Sign Up</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
    
    <!-- Flash Messages -->
    <?php
    $flash = getFlashMessage();
    if ($flash):
    ?>
    <div class="container mt-3">
        <div class="alert alert-<?php echo $flash['type'] === 'error' ? 'danger' : $flash['type']; ?> alert-dismissible fade show" role="alert">
            <?php echo sanitize($flash['message']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Main Content -->
    <main>
