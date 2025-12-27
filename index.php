<?php
require_once __DIR__ . '/config/config.php';

$pageTitle = 'Home';
$pageDescription = 'Learn from expert instructors worldwide';

// Get featured courses
$db = getDB();
$featuredCourses = $db->query("
    SELECT c.*, u.user_id as instructor_id, u.name as instructor_name, u.profile_photo as instructor_photo, u.is_verified_badge,
           (SELECT AVG(rating) FROM reviews WHERE course_id = c.course_id) as avg_rating,
           (SELECT COUNT(*) FROM reviews WHERE course_id = c.course_id) as review_count,
           (SELECT COUNT(*) FROM enrollments WHERE course_id = c.course_id) as student_count
    FROM courses c
    JOIN users u ON c.instructor_id = u.user_id
    WHERE c.is_published = TRUE AND c.is_featured = TRUE
    ORDER BY c.created_at DESC
    LIMIT 8
")->fetchAll();

// Get categories
$categories = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();

// Get stats
$stats = [
    'students' => $db->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn(),
    'instructors' => $db->query("SELECT COUNT(*) FROM users WHERE role = 'instructor'")->fetchColumn(),
    'courses' => $db->query("SELECT COUNT(*) FROM courses WHERE is_published = TRUE")->fetchColumn(),
    'enrollments' => $db->query("SELECT COUNT(*) FROM enrollments")->fetchColumn()
];
?>

<?php include __DIR__ . '/includes/header.php'; ?>

<!-- Hero Section -->
<section class="hero-section">
    <div class="container">
        <div class="row align-items-center hero-content">
            <div class="col-lg-6">
                <h1 class="hero-title">Learn Without Limits</h1>
                <p class="hero-subtitle">
                    Access thousands of courses from expert instructors around the world. 
                    Start learning today and transform your career.
                </p>
                <div class="d-flex gap-3 flex-wrap">
                    <a href="<?php echo url('courses/browse.php'); ?>" class="btn btn-light btn-lg px-4">
                        <i class="fas fa-search me-2"></i>Explore Courses
                    </a>
                    <?php if (!isLoggedIn()): ?>
                    <a href="<?php echo url('auth/register.php'); ?>" class="btn btn-outline-light btn-lg px-4">
                        <i class="fas fa-user-plus me-2"></i>Sign Up Free
                    </a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-lg-6 d-none d-lg-block">
                <div class="text-center">
                    <i class="fas fa-graduation-cap" style="font-size: 15rem; opacity: 0.2;"></i>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Stats Section -->
<section class="stats-section">
    <div class="container">
        <div class="row">
            <div class="col-md-3 col-6">
                <div class="stat-card">
                    <div class="stat-number"><?php echo number_format($stats['students']); ?>+</div>
                    <div class="stat-label">Students</div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="stat-card">
                    <div class="stat-number"><?php echo number_format($stats['instructors']); ?>+</div>
                    <div class="stat-label">Instructors</div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="stat-card">
                    <div class="stat-number"><?php echo number_format($stats['courses']); ?>+</div>
                    <div class="stat-label">Courses</div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="stat-card">
                    <div class="stat-number"><?php echo number_format($stats['enrollments']); ?>+</div>
                    <div class="stat-label">Enrollments</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Categories Section -->
<section class="py-5">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="fw-bold mb-3">Explore Top Categories</h2>
            <p class="text-muted">Find the perfect course for your learning goals</p>
        </div>
        
        <div class="text-center">
            <?php foreach ($categories as $category): ?>
                <a href="<?php echo url('courses/browse.php?category=' . $category['slug']); ?>" class="category-pill">
                    <i class="fas <?php echo $category['icon']; ?> me-2"></i>
                    <?php echo sanitize($category['name']); ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Featured Courses -->
<section class="py-5 bg-light">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold mb-2">Featured Courses</h2>
                <p class="text-muted mb-0">Hand-picked courses by our team</p>
            </div>
            <a href="<?php echo url('courses/browse.php'); ?>" class="btn btn-outline-primary">
                View All <i class="fas fa-arrow-right ms-2"></i>
            </a>
        </div>
        
        <div class="row g-4">
            <?php if (empty($featuredCourses)): ?>
                <div class="col-12">
                    <div class="alert alert-info text-center">
                        <i class="fas fa-info-circle me-2"></i>
                        No featured courses available yet. Check back soon!
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($featuredCourses as $course): ?>
                <div class="col-lg-3 col-md-4 col-sm-6">
                    <div class="card course-card">
                        <img src="<?php echo getCourseThumbnail($course); ?>" 
                             class="course-card-img" alt="<?php echo sanitize($course['title']); ?>">
                        <div class="course-card-body">
                            <h5 class="course-title">
                                <a href="<?php echo url('courses/detail.php?id=' . $course['course_id']); ?>" 
                                   class="text-decoration-none text-dark">
                                    <?php echo sanitize($course['title']); ?>
                                </a>
                            </h5>
                            <p class="course-instructor small mb-2">
                                <?php echo renderInstructorInfo($course); ?>
                            </p>
                            <div class="course-rating">
                                <span class="stars">
                                    <?php
                                    $rating = round($course['avg_rating'] ?? 0, 1);
                                    for ($i = 1; $i <= 5; $i++) {
                                        if ($i <= $rating) {
                                            echo '<i class="fas fa-star"></i>';
                                        } elseif ($i - 0.5 <= $rating) {
                                            echo '<i class="fas fa-star-half-alt"></i>';
                                        } else {
                                            echo '<i class="far fa-star"></i>';
                                        }
                                    }
                                    ?>
                                </span>
                                <span class="text-muted small">
                                    <?php echo $rating; ?> (<?php echo $course['review_count']; ?>)
                                </span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-3">
                                <div>
                                    <?php if ($course['price'] > 0): ?>
                                        <span class="course-price"><?php echo formatCurrency($course['price'], $course['currency']); ?></span>
                                    <?php else: ?>
                                        <span class="badge bg-success">FREE</span>
                                    <?php endif; ?>
                                </div>
                                <small class="text-muted">
                                    <i class="fas fa-users me-1"></i><?php echo number_format($course['student_count']); ?>
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section class="py-5">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6 mb-4 mb-lg-0">
                <h2 class="fw-bold mb-3">Become an Instructor</h2>
                <p class="text-muted mb-4">
                    Share your knowledge with students around the world. Create engaging courses, 
                    build your audience, and earn money doing what you love.
                </p>
                <ul class="list-unstyled">
                    <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>Create unlimited courses</li>
                    <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>Reach global audience</li>
                    <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>Earn passive income</li>
                    <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>Full analytics dashboard</li>
                </ul>
                <a href="<?php echo url('auth/register.php'); ?>" class="btn btn-primary btn-lg mt-3">
                    <i class="fas fa-chalkboard-teacher me-2"></i>Start Teaching Today
                </a>
            </div>
            <div class="col-lg-6">
                <div class="text-center">
                    <i class="fas fa-chalkboard-teacher text-primary" style="font-size: 12rem; opacity: 0.1;"></i>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
