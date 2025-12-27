<?php
require_once __DIR__ . '/../config/config.php';

requireLogin();
requireRole('admin');

$db = getDB();
$pageTitle = 'Site Settings';

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlashMessage('error', 'Invalid security token');
    } else {
        $settings = $_POST['settings'] ?? [];
        
        try {
            $db->beginTransaction();
            $stmt = $db->prepare("UPDATE site_settings SET setting_value = ? WHERE setting_key = ?");
            
            foreach ($settings as $key => $value) {
                $stmt->execute([$value, $key]);
            }
            
            $db->commit();
            setFlashMessage('success', 'Settings updated successfully');
        } catch (Exception $e) {
            $db->rollBack();
            setFlashMessage('error', 'Failed to update settings: ' . $e->getMessage());
        }
        
        header("Location: " . url('admin/settings.php'));
        exit;
    }
}

// Fetch Settings Grouped
$allSettings = $db->query("SELECT * FROM site_settings ORDER BY setting_group, setting_label")->fetchAll();
$groupedSettings = [];
foreach ($allSettings as $s) {
    echo "<!-- Setting: " . $s['setting_key'] . " Group: " . $s['setting_group'] . " -->";
    $groupedSettings[$s['setting_group']][] = $s;
}

include __DIR__ . '/../includes/header.php';
?>

<div class="container my-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="fw-bold mb-0">Platform Settings</h1>
            <p class="text-muted">Configure global site properties and identifiers</p>
        </div>
        <button type="submit" form="settingsForm" class="btn btn-primary">
            <i class="fas fa-save me-2"></i>Save All Changes
        </button>
    </div>

    <form id="settingsForm" method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
        
        <div class="row">
            <div class="col-lg-8">
                <?php foreach ($groupedSettings as $group => $items): ?>
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white py-3">
                        <h5 class="fw-bold mb-0 text-capitalize"><?php echo str_replace('_', ' ', $group); ?> Settings</h5>
                    </div>
                    <div class="card-body p-4">
                        <?php foreach ($items as $item): ?>
                        <div class="mb-4 last-child-mb-0">
                            <label class="form-label fw-bold"><?php echo $item['setting_label']; ?></label>
                            <?php if ($item['setting_key'] === 'maintenance_mode'): ?>
                                <div class="form-check form-switch">
                                    <input type="hidden" name="settings[<?php echo $item['setting_key']; ?>]" value="0">
                                    <input class="form-check-input" type="checkbox" name="settings[<?php echo $item['setting_key']; ?>]" value="1" <?php echo $item['setting_value'] == '1' ? 'checked' : ''; ?>>
                                    <small class="text-muted d-block">When active, only admins can access the platform.</small>
                                </div>
                            <?php elseif ($item['setting_key'] === 'site_description'): ?>
                                <textarea name="settings[<?php echo $item['setting_key']; ?>]" class="form-control bg-light" rows="3"><?php echo sanitize($item['setting_value']); ?></textarea>
                            <?php else: ?>
                                <input type="text" name="settings[<?php echo $item['setting_key']; ?>]" class="form-control bg-light" value="<?php echo sanitize($item['setting_value']); ?>">
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm mb-4 bg-primary text-white">
                    <div class="card-body p-4">
                        <h5 class="fw-bold"><i class="fas fa-info-circle me-2"></i>Tip</h5>
                        <p class="mb-0 small opacity-75">
                            These settings update the platform's behavior in real-time. 
                            Changes to the Site Name will reflect immediately in the header, footer, and emails.
                        </p>
                    </div>
                </div>
                
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <h6 class="fw-bold mb-3">System Information</h6>
                        <ul class="list-unstyled mb-0 small text-muted">
                            <li class="mb-2 d-flex justify-content-between">
                                <span>PHP Version:</span>
                                <strong><?php echo PHP_VERSION; ?></strong>
                            </li>
                            <li class="mb-2 d-flex justify-content-between">
                                <span>DB Engine:</span>
                                <strong>MySQL/MariaDB</strong>
                            </li>
                            <li class="d-flex justify-content-between">
                                <span>Last Migration:</span>
                                <strong><?php echo date('Y-m-d'); ?></strong>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<style>
.last-child-mb-0:last-child {
    margin-bottom: 0 !important;
}
</style>

<?php include __DIR__ . '/../includes/footer.php'; ?>
