<?php
require_once __DIR__ . '/../config/config.php';

requireLogin();
requireRole('instructor');

$userId = getCurrentUserId();
$db = getDB();

$pageTitle = 'Earnings & Payouts';

// Get instructor balance
$balance = $db->prepare("SELECT * FROM instructor_balances WHERE instructor_id = ?");
$balance->execute([$userId]);
$balance = $balance->fetch() ?: ['available_balance' => 0, 'pending_balance' => 0, 'paid_balance' => 0];

// Get earnings history
$earnings = $db->prepare("
    SELECT e.*, c.title as course_title, t.transaction_date, t.payment_method
    FROM instructor_earnings e
    JOIN courses c ON e.course_id = c.course_id
    JOIN transactions t ON e.transaction_id = t.tx_id
    WHERE e.instructor_id = ?
    ORDER BY t.transaction_date DESC
    LIMIT 20
");
$earnings->execute([$userId]);
$earnings = $earnings->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="container my-5">
    <div class="row mb-4">
        <div class="col-md-8">
            <h1 class="fw-bold mb-2">Earnings & Payouts</h1>
            <p class="text-muted">Track your income and manage your withdrawals</p>
        </div>
        <div class="col-md-4 text-md-end">
            <a href="<?php echo url('instructor/payout-settings.php'); ?>" class="btn btn-outline-primary">
                <i class="fas fa-cog me-2"></i>Payout Settings
            </a>
        </div>
    </div>

    <!-- Balance Cards -->
    <div class="row mb-5">
        <div class="col-md-4 mb-3">
            <div class="card border-0 shadow-sm bg-primary text-white p-4 h-100">
                <small class="opacity-75 text-uppercase fw-bold">Available for Payout</small>
                <h2 class="display-5 fw-bold mt-2 mb-0"><?php echo formatCurrency($balance['available_balance']); ?></h2>
                <div class="mt-4">
                    <button class="btn btn-light w-100 fw-bold <?php echo $balance['available_balance'] <= 0 ? 'disabled' : ''; ?>" onclick="alert('Withdrawal requested! Processing takes 3-5 days.')">Request Payout</button>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="card border-0 shadow-sm p-4 h-100 bg-light">
                <small class="text-muted text-uppercase fw-bold">Pending Balance</small>
                <h2 class="display-5 fw-bold mt-2 mb-0"><?php echo formatCurrency($balance['pending_balance']); ?></h2>
                <p class="text-muted mt-3 small mb-0"><i class="fas fa-info-circle me-1"></i> Held for 7 days during refund period.</p>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="card border-0 shadow-sm p-4 h-100 bg-light">
                <small class="text-muted text-uppercase fw-bold">Total Paid Out</small>
                <h2 class="display-5 fw-bold mt-2 mb-0"><?php echo formatCurrency($balance['paid_balance']); ?></h2>
                <p class="text-success mt-3 small mb-0"><i class="fas fa-check-circle me-1"></i> Lifetime earnings transferred.</p>
            </div>
        </div>
    </div>

    <!-- Earnings Breakdown -->
    <div class="card border-0 shadow-sm mb-5">
        <div class="card-header bg-white border-0 p-4">
            <h5 class="fw-bold mb-0">Recent Earnings</h5>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-light">
                    <tr>
                        <th class="ps-4">Course</th>
                        <th>Date</th>
                        <th>Sale Price</th>
                        <th>Commission</th>
                        <th class="text-primary">Your Net</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($earnings)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted italic">
                                <i class="fas fa-receipt mb-3 fs-1 d-block opacity-25"></i>
                                No earnings recorded yet.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($earnings as $item): ?>
                            <tr>
                                <td class="ps-4 fw-bold"><?php echo sanitize($item['course_title']); ?></td>
                                <td><?php echo date('M d, Y', strtotime($item['transaction_date'])); ?></td>
                                <td><?php echo formatCurrency($item['amount']); ?></td>
                                <td class="text-danger">-<?php echo formatCurrency($item['commission_amount']); ?></td>
                                <td class="text-primary fw-bold"><?php echo formatCurrency($item['net_amount']); ?></td>
                                <td>
                                    <?php if ($item['status'] === 'available'): ?>
                                        <span class="badge bg-success">Available</span>
                                    <?php elseif ($item['status'] === 'paid'): ?>
                                        <span class="badge bg-primary">Paid</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning">Pending</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
