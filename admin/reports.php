<?php
require_once __DIR__ . '/../config/config.php';

requireLogin();
requireRole('admin');

$db = getDB();
$pageTitle = 'Platform Reports & Analytics';

// Handle Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $type = $_GET['type'] ?? 'transactions';
    
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $type . '_report_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    if ($type === 'transactions') {
        fputcsv($output, ['TX ID', 'Customer', 'Course', 'Amount', 'Currency', 'Status', 'Date']);
        $data = $db->query("
            SELECT t.tx_id, u.name, c.title, t.amount, t.currency, t.payment_status, t.transaction_date 
            FROM transactions t 
            JOIN users u ON t.user_id = u.user_id 
            LEFT JOIN courses c ON t.course_id = c.course_id 
            ORDER BY t.transaction_date DESC
        ")->fetchAll(PDO::FETCH_ASSOC);
    } elseif ($type === 'enrollments') {
        fputcsv($output, ['Enroll ID', 'Student', 'Course', 'Status', 'Enroll Date']);
        $data = $db->query("
            SELECT e.enroll_id, u.name, c.title, e.status, e.enroll_date 
            FROM enrollments e 
            JOIN users u ON e.user_id = u.user_id 
            JOIN courses c ON e.course_id = c.course_id 
            ORDER BY e.enroll_date DESC
        ")->fetchAll(PDO::FETCH_ASSOC);
    }
    
    foreach ($data as $row) {
        fputcsv($output, $row);
    }
    fclose($output);
    exit;
}

// Analytics Data
$enrollmentsByMonth = $db->query("
    SELECT DATE_FORMAT(enroll_date, '%M %Y') as month, COUNT(*) as count 
    FROM enrollments 
    GROUP BY month 
    ORDER BY enroll_date ASC 
    LIMIT 12
")->fetchAll();

$revenueByDay = $db->query("
    SELECT DATE(transaction_date) as date, SUM(amount) as total 
    FROM transactions 
    WHERE payment_status = 'completed' 
    GROUP BY date 
    ORDER BY date ASC 
    LIMIT 30
")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="container my-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="fw-bold mb-0">Platform Reports</h1>
            <p class="text-muted">Data-driven insights and exportable ledger</p>
        </div>
        <div class="dropdown">
            <button class="btn btn-primary dropdown-toggle" data-bs-toggle="dropdown">
                <i class="fas fa-download me-2"></i>Export Data
            </button>
            <ul class="dropdown-menu dropdown-menu-end border-0 shadow-sm">
                <li><a class="dropdown-item" href="?export=csv&type=transactions"><i class="fas fa-file-csv me-2"></i>Transactions (CSV)</a></li>
                <li><a class="dropdown-item" href="export-pdf.php?type=transactions" target="_blank"><i class="fas fa-file-pdf me-2 text-danger"></i>Transactions (PDF)</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="?export=csv&type=enrollments"><i class="fas fa-file-csv me-2"></i>Enrollments (CSV)</a></li>
                <li><a class="dropdown-item" href="export-pdf.php?type=enrollments" target="_blank"><i class="fas fa-file-pdf me-2 text-danger"></i>Enrollments (PDF)</a></li>
            </ul>
        </div>
    </div>

    <div class="row mb-5">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3 border-0">
                    <h5 class="fw-bold mb-0">Enrollment Growth (Last 12 Months)</h5>
                </div>
                <div class="card-body">
                    <canvas id="enrollmentChart" height="300"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3 border-0">
                    <h5 class="fw-bold mb-0">Revenue Trends</h5>
                </div>
                <div class="card-body">
                    <canvas id="revenueChart" height="300"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4 text-center">
                    <div class="bg-primary bg-opacity-10 p-4 rounded-circle d-inline-block mb-3">
                        <i class="fas fa-user-graduate fa-3x text-primary"></i>
                    </div>
                    <h4 class="fw-bold">Student Reports</h4>
                    <p class="text-muted small">Engagement, completion rates, and demographic breakdown.</p>
                    <div class="d-flex gap-2">
                        <a href="?export=csv&type=enrollments" class="btn btn-outline-primary flex-grow-1">Download CSV</a>
                        <a href="export-pdf.php?type=enrollments" target="_blank" class="btn btn-outline-danger flex-grow-1">Download PDF</a>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4 text-center">
                    <div class="bg-success bg-opacity-10 p-4 rounded-circle d-inline-block mb-3">
                        <i class="fas fa-cash-register fa-3x text-success"></i>
                    </div>
                    <h4 class="fw-bold">Financial Audits</h4>
                    <p class="text-muted small">Transactional history, tax data, and instructor payouts.</p>
                    <div class="d-flex gap-2">
                        <a href="?export=csv&type=transactions" class="btn btn-outline-success flex-grow-1">Download CSV</a>
                        <a href="export-pdf.php?type=transactions" target="_blank" class="btn btn-outline-danger flex-grow-1">Download PDF</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const enrollmentCtx = document.getElementById('enrollmentChart').getContext('2d');
new Chart(enrollmentCtx, {
    type: 'line',
    data: {
        labels: <?php echo json_encode(array_column($enrollmentsByMonth, 'month')); ?>,
        datasets: [{
            label: 'New Enrollments',
            data: <?php echo json_encode(array_column($enrollmentsByMonth, 'count')); ?>,
            borderColor: '#3b82f6',
            backgroundColor: 'rgba(59, 130, 246, 0.1)',
            fill: true,
            tension: 0.4
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true } }
    }
});

const revenueCtx = document.getElementById('revenueChart').getContext('2d');
new Chart(revenueCtx, {
    type: 'bar',
    data: {
        labels: <?php echo json_encode(array_column($revenueByDay, 'date')); ?>,
        datasets: [{
            label: 'Daily Revenue',
            data: <?php echo json_encode(array_column($revenueByDay, 'total')); ?>,
            backgroundColor: '#10b981'
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true } }
    }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
