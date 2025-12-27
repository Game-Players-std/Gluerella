<?php
require_once __DIR__ . '/../config/config.php';

requireLogin();
requireRole('admin');

$db = getDB();
$pageTitle = 'Transactions History';

// Filters
$status = $_GET['status'] ?? '';
$search = sanitize($_GET['search'] ?? '');

$sql = "
    SELECT t.*, u.name as user_name, u.email as user_email, c.title as course_title
    FROM transactions t
    JOIN users u ON t.user_id = u.user_id
    LEFT JOIN courses c ON t.course_id = c.course_id
    WHERE 1=1
";
$params = [];

if ($status) {
    $sql .= " AND t.payment_status = ?";
    $params[] = $status;
}
if ($search) {
    $sql .= " AND (u.name LIKE ? OR u.email LIKE ? OR t.stripe_payment_intent LIKE ?)";
    $searchParam = "%$search%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
}

$sql .= " ORDER BY t.transaction_date DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$transactions = $stmt->fetchAll();

// Total Summary
$summary = $db->query("
    SELECT 
        COUNT(*) as total_count,
        SUM(CASE WHEN payment_status = 'completed' THEN amount ELSE 0 END) as total_revenue,
        SUM(CASE WHEN payment_status = 'refunded' THEN amount ELSE 0 END) as total_refunds
    FROM transactions
")->fetch();

include __DIR__ . '/../includes/header.php';
?>

<div class="container my-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="fw-bold mb-0">Platform Transactions</h1>
            <p class="text-muted">Monitor enrollments, payments, and revenue streams</p>
        </div>
        <div class="text-end d-flex align-items-center gap-3">
            <a href="export-pdf.php?type=transactions" target="_blank" class="btn btn-outline-danger btn-sm">
                <i class="fas fa-file-pdf me-2"></i>Export PDF
            </a>
            <div>
                <h5 class="fw-bold text-success mb-0"><?php echo formatCurrency($summary['total_revenue'] ?? 0); ?></h5>
                <small class="text-muted">Total Successful Revenue</small>
            </div>
        </div>
    </div>

    <!-- Quick Stats & Filters -->
    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm p-3 h-100">
                <small class="text-muted d-block mb-1">Refunded</small>
                <h5 class="fw-bold text-danger mb-0"><?php echo formatCurrency($summary['total_refunds'] ?? 0); ?></h5>
            </div>
        </div>
        <div class="col-md-9">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-5">
                            <input type="text" name="search" class="form-control border-0 bg-light" 
                                   placeholder="Search Customer, Email, or Stripe ID..." value="<?php echo $search; ?>">
                        </div>
                        <div class="col-md-3">
                            <select name="status" class="form-select border-0 bg-light">
                                <option value="">All Statuses</option>
                                <option value="completed" <?php echo $status === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                <option value="pending" <?php echo $status === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="refunded" <?php echo $status === 'refunded' ? 'selected' : ''; ?>>Refunded</option>
                                <option value="failed" <?php echo $status === 'failed' ? 'selected' : ''; ?>>Failed</option>
                            </select>
                        </div>
                        <div class="col-md-4 d-flex gap-2">
                            <button type="submit" class="btn btn-primary flex-grow-1">Filter</button>
                            <a href="<?php echo url('admin/transactions.php'); ?>" class="btn btn-outline-secondary">Reset</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-light">
                    <tr>
                        <th class="ps-4">Transaction Details</th>
                        <th>Customer</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Method</th>
                        <th class="text-end pe-4">Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($transactions)): ?>
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">No transactions found.</td>
                    </tr>
                    <?php endif; ?>

                    <?php foreach ($transactions as $t): ?>
                    <tr>
                        <td class="ps-4">
                            <h6 class="mb-0 fw-bold"><?php echo sanitize($t['course_title'] ?? 'Platform Service'); ?></h6>
                            <small class="text-muted">ID: <code><?php echo $t['stripe_payment_intent'] ?: 'Manual-'.$t['tx_id']; ?></code></small>
                        </td>
                        <td>
                            <div><?php echo sanitize($t['user_name']); ?></div>
                            <small class="text-muted"><?php echo sanitize($t['user_email']); ?></small>
                        </td>
                        <td>
                            <span class="fw-bold text-dark"><?php echo formatCurrency($t['amount'], $t['currency']); ?></span>
                        </td>
                        <td>
                            <?php 
                                $badgeClass = 'secondary';
                                if ($t['payment_status'] === 'completed') $badgeClass = 'success';
                                elseif ($t['payment_status'] === 'refunded') $badgeClass = 'danger';
                                elseif ($t['payment_status'] === 'pending') $badgeClass = 'warning';
                            ?>
                            <span class="badge bg-<?php echo $badgeClass; ?>-subtle text-<?php echo $badgeClass; ?> border border-<?php echo $badgeClass; ?>-subtle">
                                <?php echo ucfirst($t['payment_status']); ?>
                            </span>
                        </td>
                        <td>
                            <span class="text-uppercase small"><?php echo $t['payment_method']; ?></span>
                        </td>
                        <td class="text-end pe-4">
                            <span class="small text-muted"><?php echo date('M d, Y H:i', strtotime($t['transaction_date'])); ?></span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
