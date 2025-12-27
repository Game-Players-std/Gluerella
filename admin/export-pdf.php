<?php
require_once __DIR__ . '/../config/config.php';

requireLogin();
requireRole('admin');

$db = getDB();
$type = $_GET['type'] ?? 'transactions';
$reportTitle = $type === 'transactions' ? 'Financial Ledger Report' : 'Student Enrollment Report';

// Fetch Data
if ($type === 'transactions') {
    $data = $db->query("
        SELECT t.*, u.name as user_name, u.email as user_email, c.title as course_title
        FROM transactions t
        JOIN users u ON t.user_id = u.user_id
        LEFT JOIN courses c ON t.course_id = c.course_id
        ORDER BY t.transaction_date DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
} else {
    $data = $db->query("
        SELECT e.*, u.name as student_name, u.email as student_email, c.title as course_title
        FROM enrollments e
        JOIN users u ON e.user_id = u.user_id
        JOIN courses c ON e.course_id = c.course_id
        ORDER BY e.enroll_date DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
}

// Summary Stats
$totalCount = count($data);
$totalRevenue = 0;
if ($type === 'transactions') {
    foreach ($data as $row) {
        if ($row['payment_status'] === 'completed') {
            $totalRevenue += $row['amount'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo $reportTitle; ?> - <?php echo date('Y-m-d'); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @media print {
            .no-print { display: none !important; }
            body { padding: 0; margin: 0; background: white; }
            .container { width: 100%; max-width: none; margin: 0; padding: 0; }
        }
        body { font-family: 'Inter', sans-serif; background: #f8fafc; color: #1e293b; }
        .report-header { border-bottom: 2px solid #3b82f6; padding-bottom: 20px; margin-bottom: 40px; }
        .logo { font-size: 24px; font-weight: 800; color: #3b82f6; }
        .stat-card { background: #f1f5f9; border-radius: 12px; padding: 20px; border-left: 4px solid #3b82f6; }
        .table thead th { background: #f8fafc; color: #64748b; text-transform: uppercase; font-size: 11px; letter-spacing: 0.05em; border-bottom: 1px solid #e2e8f0; }
        .table td { border-bottom: 1px solid #f1f5f9; padding: 15px 10px; font-size: 13px; }
        .status-badge { padding: 4px 10px; border-radius: 6px; font-weight: 600; font-size: 11px; text-transform: uppercase; }
        .badge-success { background: #dcfce7; color: #166534; }
        .badge-warning { background: #fef9c3; color: #854d0e; }
        .badge-danger { background: #fee2e2; color: #991b1b; }
    </style>
</head>
<body onload="setTimeout(function(){ window.print(); }, 1000);">

<div class="container my-5">
    <!-- Header -->
    <div class="report-header d-flex justify-content-between align-items-end">
        <div>
            <div class="logo mb-2"><?php echo getSetting('site_name', 'Gluerella'); ?></div>
            <h1 class="fw-bold h3 mb-0"><?php echo $reportTitle; ?></h1>
            <p class="text-muted mb-0 small">Generated on <?php echo date('F d, Y @ H:i'); ?></p>
        </div>
        <div class="text-end no-print">
            <button onclick="window.print()" class="btn btn-primary btn-sm">
                <i class="fas fa-print me-2"></i>Print / Save as PDF
            </button>
            <a href="reports.php" class="btn btn-outline-secondary btn-sm ms-2">Back to Dashboard</a>
        </div>
    </div>

    <!-- Summary -->
    <div class="row mb-5">
        <div class="col-md-4">
            <div class="stat-card">
                <small class="text-muted d-block mb-1">Total Items</small>
                <div class="h4 fw-bold mb-0"><?php echo number_format($totalCount); ?></div>
            </div>
        </div>
        <?php if ($type === 'transactions'): ?>
        <div class="col-md-4">
            <div class="stat-card" style="border-left-color: #10b981;">
                <small class="text-muted d-block mb-1">Total Revenue</small>
                <div class="h4 fw-bold mb-0"><?php echo formatCurrency($totalRevenue); ?></div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Data Table -->
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <?php if ($type === 'transactions'): ?>
                <tr>
                    <th>Date</th>
                    <th>Customer</th>
                    <th>Course</th>
                    <th>Amount</th>
                    <th>Status</th>
                </tr>
                <?php else: ?>
                <tr>
                    <th>Date</th>
                    <th>Student</th>
                    <th>Course</th>
                    <th>Status</th>
                </tr>
                <?php endif; ?>
            </thead>
            <tbody>
                <?php foreach ($data as $row): ?>
                <tr>
                    <?php if ($type === 'transactions'): ?>
                        <td><?php echo date('Y-m-d', strtotime($row['transaction_date'])); ?></td>
                        <td>
                            <div class="fw-bold"><?php echo sanitize($row['user_name']); ?></div>
                            <div class="text-muted small"><?php echo sanitize($row['user_email']); ?></div>
                        </td>
                        <td><?php echo sanitize($row['course_title'] ?: 'Platform Service'); ?></td>
                        <td class="fw-bold"><?php echo formatCurrency($row['amount'], $row['currency']); ?></td>
                        <td>
                            <?php 
                                $statusClass = 'success';
                                if ($row['payment_status'] === 'pending') $statusClass = 'warning';
                                if ($row['payment_status'] === 'refunded') $statusClass = 'danger';
                            ?>
                            <span class="status-badge badge-<?php echo $statusClass; ?>">
                                <?php echo $row['payment_status']; ?>
                            </span>
                        </td>
                    <?php else: ?>
                        <td><?php echo date('Y-m-d', strtotime($row['enroll_date'])); ?></td>
                        <td>
                            <div class="fw-bold"><?php echo sanitize($row['student_name']); ?></div>
                            <div class="text-muted small"><?php echo sanitize($row['student_email']); ?></div>
                        </td>
                        <td><?php echo sanitize($row['course_title']); ?></td>
                        <td>
                            <span class="status-badge badge-<?php echo $row['status'] === 'active' ? 'success' : 'warning'; ?>">
                                <?php echo $row['status']; ?>
                            </span>
                        </td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <footer class="mt-5 pt-4 border-top text-center text-muted small">
        <p>This is a system-generated report. Confidential and internal use only.</p>
        <p>&copy; <?php echo date('Y'); ?> <?php echo getSetting('site_name', 'Gluerella'); ?>. All Rights Reserved.</p>
    </footer>
</div>

</body>
</html>
