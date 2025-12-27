<?php
require_once __DIR__ . '/config/config.php';

$pageTitle = 'Instructors';

// Get filters
$search = sanitize($_GET['q'] ?? '');
$page = max(1, intval($_GET['page'] ?? 1));

$db = getDB();
$where = ["role = 'instructor'", "instructor_status = 'approved'"];
$params = [];

if ($search) {
    $where[] = "(name LIKE ? OR bio LIKE ? OR primary_skill LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$whereClause = implode(' AND ', $where);

// Count total
$countStmt = $db->prepare("SELECT COUNT(*) FROM users WHERE $whereClause");
$countStmt->execute($params);
$totalInstructors = $countStmt->fetchColumn();

// Pagination
$perPage = 12;
$offset = ($page - 1) * $perPage;
$totalPages = ceil($totalInstructors / $perPage);

// Get instructors
$stmt = $db->prepare("
    SELECT * FROM users 
    WHERE $whereClause
    ORDER BY created_at DESC
    LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$instructors = $stmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<div class="container my-5">
    <div class="row mb-4 align-items-center">
        <div class="col-md-6">
            <h1 class="fw-bold mb-2">Our Instructors</h1>
            <p class="text-muted">Meet the experts behind our courses</p>
        </div>
        <div class="col-md-6">
            <form action="" method="GET" class="d-flex">
                <input type="text" name="q" class="form-control me-2" placeholder="Search instructors..." value="<?php echo $search; ?>">
                <button type="submit" class="btn btn-primary">Search</button>
            </form>
        </div>
    </div>

    <?php if (empty($instructors)): ?>
        <div class="alert alert-info py-5 text-center">
            <i class="fas fa-user-tie fs-1 mb-3 text-info"></i>
            <h4>No instructors found</h4>
            <p>Try adjusting your search criteria.</p>
            <a href="instructors.php" class="btn btn-outline-primary mt-2">View All Instructors</a>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($instructors as $instructor): ?>
            <div class="col-lg-3 col-md-4 col-sm-6">
                <div class="card h-100 border-0 shadow-sm text-center p-4">
                    <div class="reviewer-avatar mx-auto mb-3" style="width: 100px; height: 100px; font-size: 2.5rem; line-height: 100px;">
                        <?php if ($instructor['profile_photo']): ?>
                            <img src="<?php echo url($instructor['profile_photo']); ?>" class="rounded-circle w-100 h-100" style="object-fit: cover;">
                        <?php else: ?>
                            <?php echo strtoupper(substr($instructor['name'], 0, 1)); ?>
                        <?php endif; ?>
                    </div>
                    <h5 class="fw-bold mb-1">
                        <a href="<?php echo url('profile.php?id=' . $instructor['user_id']); ?>" class="text-decoration-none text-dark">
                            <?php echo sanitize($instructor['name']); ?>
                        </a>
                        <?php if ($instructor['is_verified_badge']): ?>
                            <i class="fas fa-check-circle text-primary ms-1" title="Verified Instructor" style="font-size: 0.8em;"></i>
                        <?php endif; ?>
                    </h5>
                    <p class="text-primary small mb-2"><?php echo sanitize($instructor['primary_skill'] ?? 'Instructor'); ?></p>
                    
                    <p class="text-muted small mb-3 text-truncate" style="max-height: 40px; min-height: 20px;">
                        <?php echo sanitize(substr($instructor['bio'] ?? '', 0, 60)) . (strlen($instructor['bio'] ?? '') > 60 ? '...' : ''); ?>
                    </p>
                    
                    <a href="<?php echo url('profile.php?id=' . $instructor['user_id']); ?>" class="btn btn-outline-primary btn-sm w-100">View Profile</a>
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
                    <a class="page-link" href="?page=<?php echo $page - 1; ?>&q=<?php echo urlencode($search); ?>">Previous</a>
                </li>
                <?php endif; ?>
                
                <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                    <a class="page-link" href="?page=<?php echo $i; ?>&q=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
                </li>
                <?php endfor; ?>
                
                <?php if ($page < $totalPages): ?>
                <li class="page-item">
                    <a class="page-link" href="?page=<?php echo $page + 1; ?>&q=<?php echo urlencode($search); ?>">Next</a>
                </li>
                <?php endif; ?>
            </ul>
        </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
