<?php
require_once __DIR__ . '/../config/config.php';

$pageTitle = 'Browse Courses';

// Get filters
$category = sanitize($_GET['category'] ?? '');
$search = sanitize($_GET['q'] ?? '');
$level = sanitize($_GET['level'] ?? '');
$instructor = intval($_GET['instructor'] ?? 0);
$sort = sanitize($_GET['sort'] ?? 'newest');
$page = max(1, intval($_GET['page'] ?? 1));

// Build query
$db = getDB();
$where = ["c.is_published = TRUE"];
$params = [];

if ($instructor) {
    $where[] = "c.instructor_id = ?";
    $params[] = $instructor;
}

if ($category) {
    $where[] = "cat.slug = ?";
    $params[] = $category;
}

if ($search) {
    $where[] = "(c.title LIKE ? OR c.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($level && in_array($level, ['beginner', 'intermediate', 'advanced'])) {
    $where[] = "c.level = ?";
    $params[] = $level;
}

$whereClause = implode(' AND ', $where);

// Sorting
$orderBy = match($sort) {
    'popular' => 'student_count DESC',
    'rating' => 'avg_rating DESC',
    'price_low' => 'c.price ASC',
    'price_high' => 'c.price DESC',
    default => 'c.created_at DESC'
};

// Count total
$countStmt = $db->prepare("
    SELECT COUNT(DISTINCT c.course_id)
    FROM courses c
    JOIN categories cat ON c.category_id = cat.category_id
    WHERE $whereClause
");
$countStmt->execute($params);
$totalCourses = $countStmt->fetchColumn();

// Pagination
$offset = ($page - 1) * COURSES_PER_PAGE;
$totalPages = ceil($totalCourses / COURSES_PER_PAGE);

// Get courses
$stmt = $db->prepare("
    SELECT c.*, u.user_id as instructor_id, u.name as instructor_name, u.profile_photo as instructor_photo, u.is_verified_badge, cat.name as category_name, cat.slug as category_slug,
           (SELECT AVG(rating) FROM reviews WHERE course_id = c.course_id) as avg_rating,
           (SELECT COUNT(*) FROM reviews WHERE course_id = c.course_id) as review_count,
           (SELECT COUNT(*) FROM enrollments WHERE course_id = c.course_id) as student_count
    FROM courses c
    JOIN users u ON c.instructor_id = u.user_id
    JOIN categories cat ON c.category_id = cat.category_id
    WHERE $whereClause
    ORDER BY $orderBy
    LIMIT " . COURSES_PER_PAGE . " OFFSET $offset
");
$stmt->execute($params);
$courses = $stmt->fetchAll();

// Get categories for filter
$categories = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();
?>

<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="container my-5">
    <!-- Page Header -->
    <div class="row mb-4">
    <div class="row mb-4">
        <div class="col-lg-8">
            <h1 class="fw-bold mb-2">
                <?php if ($instructor): ?>
                    <?php
                    $instName = $db->prepare("SELECT name FROM users WHERE user_id = ?");
                    $instName->execute([$instructor]);
                    echo sanitize($instName->fetchColumn() ?: 'Instructor'); 
                    ?>'s Courses
                <?php elseif ($category): ?>
                    <?php
                    $catName = $db->prepare("SELECT name FROM categories WHERE slug = ?");
                    $catName->execute([$category]);
                    echo sanitize($catName->fetchColumn());
                    ?> Courses
                <?php elseif ($search): ?>
                    Search Results for "<?php echo sanitize($search); ?>"
                <?php else: ?>
                    All Courses
                <?php endif; ?>
            </h1>
            <p class="text-muted"><?php echo number_format($totalCourses); ?> courses found</p>
        </div>
        <div class="col-lg-4 text-lg-end">
            <select class="form-select d-inline-block w-auto" onchange="window.location.href=updateQueryParam('sort', this.value)">
                <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Newest</option>
                <option value="popular" <?php echo $sort === 'popular' ? 'selected' : ''; ?>>Most Popular</option>
                <option value="rating" <?php echo $sort === 'rating' ? 'selected' : ''; ?>>Highest Rated</option>
                <option value="price_low" <?php echo $sort === 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                <option value="price_high" <?php echo $sort === 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
            </select>
        </div>
    </div>
    
    <div class="row">
        <!-- Filters Sidebar -->
        <div class="col-lg-3 mb-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="fw-bold mb-3">Filters</h5>
                    
                    <!-- Categories -->
                    <div class="mb-4">
                        <h6 class="fw-semibold mb-2">Categories</h6>
                        <div class="list-group list-group-flush">
                            <a href="<?php echo url('courses/browse.php'); ?>" class="list-group-item list-group-item-action border-0 <?php echo !$category ? 'active' : ''; ?>">
                                All Categories
                            </a>
                            <?php foreach ($categories as $cat): ?>
                            <a href="<?php echo url('courses/browse.php?category=' . $cat['slug']); ?>" 
                               class="list-group-item list-group-item-action border-0 <?php echo $category === $cat['slug'] ? 'active' : ''; ?>">
                                <i class="fas <?php echo $cat['icon']; ?> me-2"></i>
                                <?php echo sanitize($cat['name']); ?>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <!-- Level -->
                    <div class="mb-4">
                        <h6 class="fw-semibold mb-2">Level</h6>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="level" id="level_all" 
                                   <?php echo !$level ? 'checked' : ''; ?>
                                   onchange="window.location.href=updateQueryParam('level', '')">
                            <label class="form-check-label" for="level_all">All Levels</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="level" id="level_beginner" 
                                   <?php echo $level === 'beginner' ? 'checked' : ''; ?>
                                   onchange="window.location.href=updateQueryParam('level', 'beginner')">
                            <label class="form-check-label" for="level_beginner">Beginner</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="level" id="level_intermediate" 
                                   <?php echo $level === 'intermediate' ? 'checked' : ''; ?>
                                   onchange="window.location.href=updateQueryParam('level', 'intermediate')">
                            <label class="form-check-label" for="level_intermediate">Intermediate</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="level" id="level_advanced" 
                                   <?php echo $level === 'advanced' ? 'checked' : ''; ?>
                                   onchange="window.location.href=updateQueryParam('level', 'advanced')">
                            <label class="form-check-label" for="level_advanced">Advanced</label>
                        </div>
                    </div>
                    
                    <button class="btn btn-outline-secondary w-100" onclick="window.location.href='/courses/browse.php'">
                        <i class="fas fa-redo me-2"></i>Clear Filters
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Courses Grid -->
        <div class="col-lg-9">
            <?php if (empty($courses)): ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    No courses found matching your criteria. Try adjusting your filters.
                </div>
            <?php else: ?>
                <div class="row g-4">
                    <?php foreach ($courses as $course): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card course-card h-100">
                            <a href="<?php echo url('courses/detail.php?id=' . $course['course_id']); ?>" class="d-block position-relative" style="height: 200px; overflow: hidden; background-color: #e9ecef;">
                                <?php 
                                    // Robust thumbnail logic
                                    $instructorName = $course['instructor_name'] ?? ($course['name'] ?? 'I');
                                    $initial = strtoupper(substr($instructorName, 0, 1));
                                    $thumbUrl = 'https://placehold.co/600x400/e9ecef/6c757d?text=' . $initial;
                                    
                                    if (!empty($course['thumbnail'])) {
                                        // Case 1: Path is relative to project root (e.g. uploads/courses/img.jpg)
                                        if (file_exists(BASE_PATH . '/' . $course['thumbnail'])) {
                                            $thumbUrl = url($course['thumbnail']);
                                        } 
                                        // Case 2: Path is from web root (e.g. /My first site/uploads/courses/img.jpg)
                                        elseif (file_exists($_SERVER['DOCUMENT_ROOT'] . $course['thumbnail'])) {
                                            $thumbUrl = $course['thumbnail'];
                                        }
                                        // Case 3: Just assume it works if we can't verify (e.g. external URL)
                                        elseif (filter_var($course['thumbnail'], FILTER_VALIDATE_URL)) {
                                            $thumbUrl = $course['thumbnail'];
                                        }
                                        // Case 4: It might be relative but stored with leading slash in DB
                                        elseif (file_exists(BASE_PATH . $course['thumbnail'])) {
                                            $thumbUrl = url(ltrim($course['thumbnail'], '/'));
                                        }
                                    }
                                    
                                    // Fallback for empty course thumb -> show initial is already set as default above
                                    if (empty($course['thumbnail'])) {
                                         // Logic remains: $thumbUrl is already set to initial placeholder
                                    }
                                ?>
                                <img src="<?php echo $thumbUrl; ?>" 
                                     class="course-card-img w-100 h-100" 
                                     style="object-fit: cover;"
                                     alt="<?php echo sanitize($course['title']); ?>">
                            </a>
                            <div class="course-card-body">
                                <div class="mb-2">
                                    <span class="badge bg-primary"><?php echo sanitize($course['category_name']); ?></span>
                                    <span class="badge bg-secondary"><?php echo ucfirst($course['level']); ?></span>
                                </div>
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
                </div>
                
                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                <nav class="mt-5">
                    <ul class="pagination justify-content-center">
                        <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="<?php echo updateQueryParam('page', $page - 1); ?>">Previous</a>
                        </li>
                        <?php endif; ?>
                        
                        <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                        <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                            <a class="page-link" href="<?php echo updateQueryParam('page', $i); ?>"><?php echo $i; ?></a>
                        </li>
                        <?php endfor; ?>
                        
                        <?php if ($page < $totalPages): ?>
                        <li class="page-item">
                            <a class="page-link" href="<?php echo updateQueryParam('page', $page + 1); ?>">Next</a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function updateQueryParam(key, value) {
    const url = new URL(window.location);
    if (value) {
        url.searchParams.set(key, value);
    } else {
        url.searchParams.delete(key);
    }
    return url.pathname + url.search;
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
