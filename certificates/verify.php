<?php
require_once __DIR__ . '/../config/config.php';

$code = $_GET['code'] ?? '';
$certificate = null;

if ($code) {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT cert.*, u.name as student_name, u.profile_photo, u.bio, u.country, u.primary_skill,
               c.title as course_title, c.thumbnail, i.name as instructor_name
        FROM certificates cert
        JOIN users u ON cert.user_id = u.user_id
        JOIN courses c ON cert.course_id = c.course_id
        LEFT JOIN users i ON c.instructor_id = i.user_id
        WHERE cert.certificate_code = ?
    ");
    $stmt->execute([$code]);
    $certificate = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Certificate - <?php echo getSetting('site_name', APP_NAME); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f8fafc; font-family: 'Inter', sans-serif; }
        .verification-card {
            max-width: 600px;
            margin: 50px auto;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.05);
            border: none;
        }
        .status-icon {
            font-size: 64px;
            margin-bottom: 20px;
        }
        .status-valid { color: #10b981; }
        .status-invalid { color: #ef4444; }
        .student-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            margin-right: 15px;
            border: 3px solid #e2e8f0;
            cursor: pointer;
            transition: transform 0.2s;
        }
        .student-avatar:hover { transform: scale(1.05); }
        .modal-fullscreen-img {
            max-width: 100%;
            border-radius: 8px;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="card verification-card">
        <div class="card-body p-5 text-center">
            <?php if ($certificate): ?>
                <i class="fas fa-check-circle status-icon status-valid"></i>
                <h2 class="fw-bold text-success mb-2">Certificate Verified</h2>
                <p class="text-muted mb-4">This certificate is authentic and valid.</p>
                
                <div class="text-start bg-light p-4 rounded-3">
                    <div class="mb-3">
                        <label class="text-xs text-uppercase text-muted fw-bold" style="font-size: 0.75rem;">Student Name</label>
                        <div class="d-flex align-items-center mt-1">
                            <?php 
                            $profilePhoto = $certificate['profile_photo'];
                            $avatarUrl = 'https://ui-avatars.com/api/?name=' . urlencode($certificate['student_name']) . '&background=random&size=128';
                            
                            if (!empty($profilePhoto)) {
                                $fullPath = BASE_PATH . '/' . ltrim($profilePhoto, '/');
                                if (file_exists($fullPath)) {
                                    $avatarUrl = url($profilePhoto);
                                }
                            }
                            ?>
                            <img src="<?php echo $avatarUrl; ?>" alt="Student" class="student-avatar" 
                                 data-bs-toggle="modal" data-bs-target="#photoModal">
                            <div class="fs-5 fw-bold"><?php echo sanitize($certificate['student_name']); ?></div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="text-xs text-uppercase text-muted fw-bold" style="font-size: 0.75rem;">Course Completed</label>
                        <div class="fs-5 text-primary"><?php echo sanitize($certificate['course_title']); ?></div>
                    </div>
                    
                     <div class="mb-3">
                        <label class="text-xs text-uppercase text-muted fw-bold" style="font-size: 0.75rem;">Instructor</label>
                        <div class="fs-5"><?php echo sanitize($certificate['instructor_name'] ?? 'Gluerella Academy'); ?></div>
                    </div>
                    
                    <div class="row">
                        <div class="col-6">
                            <label class="text-xs text-uppercase text-muted fw-bold" style="font-size: 0.75rem;">Issue Date</label>
                            <div><?php echo date('M d, Y', strtotime($certificate['issued_at'])); ?></div>
                        </div>
                        <div class="col-6">
                            <label class="text-xs text-uppercase text-muted fw-bold" style="font-size: 0.75rem;">Certificate Code</label>
                            <div class="font-monospace"><?php echo sanitize($certificate['certificate_code']); ?></div>
                        </div>
                    </div>
                </div>
                
                <div class="mt-4 pt-4 border-top text-start">
                    <h5 class="fw-bold mb-3"><i class="fas fa-user-circle me-2 text-muted"></i>Student Profile</h5>
                    <div class="row g-3">
                        <?php if ($certificate['country']): ?>
                        <div class="col-sm-6">
                            <label class="text-xs text-uppercase text-muted fw-bold d-block" style="font-size: 0.7rem;">Location</label>
                            <span><?php echo sanitize($certificate['country']); ?></span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($certificate['primary_skill']): ?>
                        <div class="col-sm-6">
                            <label class="text-xs text-uppercase text-muted fw-bold d-block" style="font-size: 0.7rem;">Primary Skill</label>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle"><?php echo sanitize($certificate['primary_skill']); ?></span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($certificate['bio']): ?>
                        <div class="col-12">
                            <label class="text-xs text-uppercase text-muted fw-bold d-block" style="font-size: 0.7rem;">Biography</label>
                            <p class="mb-0 text-muted small"><?php echo nl2br(sanitize($certificate['bio'])); ?></p>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (!$certificate['country'] && !$certificate['primary_skill'] && !$certificate['bio']): ?>
                        <div class="col-12 text-center py-2 italic text-muted small">
                            Additional profile information not provided by the student.
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- External links removed for private verification view -->
                
            <?php elseif ($code): ?>
                <i class="fas fa-times-circle status-icon status-invalid"></i>
                <h2 class="fw-bold text-danger mb-2">Invalid Certificate</h2>
                <p class="text-muted">We could not verify the certificate with code: <strong><?php echo sanitize($code); ?></strong></p>
                <p class="small text-muted">The code may be incorrect or the certificate has been revoked.</p>
            <?php else: ?>
                <div class="py-4">
                    <i class="fas fa-barcode text-primary mb-3" style="font-size: 64px; opacity: 0.8;"></i>
                    <h2 class="fw-bold mb-3">Verify a Certificate</h2>
                    <p class="text-muted mb-4">Enter the certificate code or scan the barcode to verify authenticity.</p>
                    
                    <form action="" method="GET" class="text-start">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Certificate Code</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white"><i class="fas fa-tag text-muted"></i></span>
                                <input type="text" name="code" class="form-control form-control-lg" placeholder="e.g. CERT-XXXX-2025" required>
                                <button class="btn btn-primary px-4" type="submit">Verify Now</button>
                            </div>
                        </div>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($certificate): ?>
<!-- Profile Photo Modal -->
<div class="modal fade" id="photoModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-transparent border-0">
            <div class="modal-body p-0 text-center">
                <img src="<?php echo $avatarUrl; ?>" class="modal-fullscreen-img shadow-lg" alt="Full Profile">
                <button type="button" class="btn btn-light mt-3" data-bs-dismiss="modal">Close View</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
