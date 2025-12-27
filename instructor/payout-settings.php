<?php
require_once __DIR__ . '/../config/config.php';

requireLogin();
requireRole('instructor');

$userId = getCurrentUserId();
$db = getDB();

$pageTitle = 'Payout Settings';

// Get current payout methods
$methods = $db->prepare("SELECT * FROM payout_methods WHERE instructor_id = ?");
$methods->execute([$userId]);
$methods = $methods->fetchAll();

// Handle new method submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_method'])) {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlashMessage('error', 'Invalid security token');
    } else {
        $type = sanitize($_POST['type'] ?? '');
        $details = json_encode($_POST['details'] ?? []);
        $isDefault = isset($_POST['is_default']) ? 1 : 0;
        
        if ($isDefault) {
            $db->prepare("UPDATE payout_methods SET is_default = 0 WHERE instructor_id = ?")->execute([$userId]);
        }
        
        $stmt = $db->prepare("INSERT INTO payout_methods (instructor_id, type, details, is_default) VALUES (?, ?, ?, ?)");
        if ($stmt->execute([$userId, $type, $details, $isDefault])) {
            setFlashMessage('success', 'Payout method added successfully');
            header("Location: " . url('instructor/payout-settings.php'));
            exit;
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="container my-5">
    <div class="row">
        <div class="col-lg-8 mx-auto">
            <h1 class="fw-bold mb-4">Payout Settings</h1>
            
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-4">Your Payment Methods</h5>
                    
                    <?php if (empty($methods)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-credit-card fs-1 text-muted opacity-25 mb-3 d-block"></i>
                            <p class="text-muted">You haven't added any payout methods yet.</p>
                        </div>
                    <?php else: ?>
                        <div class="list-group list-group-flush mb-4">
                            <?php foreach ($methods as $method): 
                                $details = json_decode($method['details'], true);
                            ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center py-3 px-0">
                                <div>
                                    <h6 class="mb-1 fw-bold">
                                        <?php echo ucfirst(str_replace('_', ' ', $method['type'])); ?>
                                        <?php if ($method['is_default']): ?>
                                            <span class="badge bg-primary ms-2 small">Default</span>
                                        <?php endif; ?>
                                    </h6>
                                    <small class="text-muted"><?php echo $details['email'] ?? $details['account_number'] ?? 'Account configured'; ?></small>
                                </div>
                                <div class="dropdown">
                                    <button class="btn btn-link text-muted" data-bs-toggle="dropdown"><i class="fas fa-ellipsis-v"></i></button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li><a class="dropdown-item" href="#">Set as Default</a></li>
                                        <li><a class="dropdown-item text-danger" href="#">Remove</a></li>
                                    </ul>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addMethodModal">
                        <i class="fas fa-plus me-2"></i>Add Payment Method
                    </button>
                </div>
            </div>

            <!-- Payout Policy -->
            <div class="card border-0 shadow-sm bg-light">
                <div class="card-body p-4">
                    <h6 class="fw-bold mb-3"><i class="fas fa-info-circle me-2 text-primary"></i>Payout Policy</h6>
                    <ul class="text-muted small mb-0">
                        <li>Payouts are processed weekly on Mondays.</li>
                        <li>Minimum payout threshold is $50.00.</li>
                        <li>Platform takes a 20% commission on each sale.</li>
                        <li>Funds are held for 7 days to account for potential refunds.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Method Modal -->
<div class="modal fade" id="addMethodModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0">
            <div class="modal-header border-0 pb-0">
                <h5 class="fw-bold">Add Payout Method</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body p-4">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="add_method" value="1">
                    
                    <div class="mb-3">
                        <label class="form-label">Payment Type</label>
                        <select class="form-select" name="type" required onchange="toggleDetails(this.value)">
                            <option value="paypal">PayPal</option>
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="mobile_money">Mobile Money</option>
                        </select>
                    </div>
                    
                    <div id="paypal-details" class="method-details">
                        <div class="mb-3">
                            <label class="form-label">PayPal Email</label>
                            <input type="email" class="form-control" name="details[email]" placeholder="yourname@example.com">
                        </div>
                    </div>
                    
                    <div id="bank-details" class="method-details" style="display:none">
                        <div class="mb-3">
                            <label class="form-label">Account Holder Name</label>
                            <input type="text" class="form-control" name="details[account_name]">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Bank Name</label>
                            <input type="text" class="form-control" name="details[bank_name]">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Account Number (IBAN/SWIFT)</label>
                            <input type="text" class="form-control" name="details[account_number]">
                        </div>
                    </div>

                    <div class="form-check mt-4">
                        <input class="form-check-input" type="checkbox" name="is_default" id="is_default" checked>
                        <label class="form-check-label" for="is_default">Set as default payout method</label>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0 p-4">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Method</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function toggleDetails(type) {
    document.querySelectorAll('.method-details').forEach(el => el.style.display = 'none');
    if (type === 'paypal') document.getElementById('paypal-details').style.display = 'block';
    if (type === 'bank_transfer') document.getElementById('bank-details').style.display = 'block';
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
