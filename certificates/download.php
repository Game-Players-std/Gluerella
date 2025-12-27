<?php
require_once __DIR__ . '/../config/config.php';

// Check login
requireLogin();

$userId = getCurrentUserId();
$courseId = intval($_GET['course'] ?? 0);
$certCode = $_GET['code'] ?? null;

$db = getDB();

// Fetch certificate details
if ($certCode) {
    $stmt = $db->prepare("
        SELECT cert.*, u.name as student_name, c.title as course_title, c.thumbnail, i.name as instructor_name
        FROM certificates cert
        JOIN users u ON cert.user_id = u.user_id
        JOIN courses c ON cert.course_id = c.course_id
        LEFT JOIN users i ON c.instructor_id = i.user_id
        WHERE cert.certificate_code = ? AND cert.user_id = ?
    ");
    $stmt->execute([$certCode, $userId]);
} elseif ($courseId) {
    $stmt = $db->prepare("
        SELECT cert.*, u.name as student_name, c.title as course_title, c.thumbnail, i.name as instructor_name
        FROM certificates cert
        JOIN users u ON cert.user_id = u.user_id
        JOIN courses c ON cert.course_id = c.course_id
        LEFT JOIN users i ON c.instructor_id = i.user_id
        WHERE cert.course_id = ? AND cert.user_id = ?
    ");
    $stmt->execute([$courseId, $userId]);
} else {
    redirect(url('student/dashboard.php'));
}

$certificate = $stmt->fetch();

if (!$certificate) {
    // Check if eligible (retroactive generation)
    if ($courseId) {
        $check = $db->prepare("SELECT progress_percentage FROM enrollments WHERE user_id = ? AND course_id = ?");
        $check->execute([$userId, $courseId]);
        $prog = $check->fetchColumn();
        
        if ($prog >= 100) {
            $newCode = generateCertificate($userId, $courseId);
            if ($newCode) {
                // Re-fetch
                $stmt = $db->prepare("
                    SELECT cert.*, u.name as student_name, c.title as course_title, c.thumbnail, i.name as instructor_name
                    FROM certificates cert
                    JOIN users u ON cert.user_id = u.user_id
                    JOIN courses c ON cert.course_id = c.course_id
                    LEFT JOIN users i ON c.instructor_id = i.user_id
                    WHERE cert.certificate_code = ?
                ");
                $stmt->execute([$newCode]);
                $certificate = $stmt->fetch();
            }
        }
    }
}

if (!$certificate) {
    setFlashMessage('error', 'Certificate not found. Ensure you have completed the course.');
    redirect(url('student/dashboard.php'));
}

// Format date
$issueDate = date('F d, Y', strtotime($certificate['issued_at']));

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificate - <?php echo sanitize($certificate['course_title']); ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=Roboto:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        body {
            background-color: #f0f2f5;
            margin: 0;
            padding: 20px;
            font-family: 'Roboto', sans-serif;
            display: flex;
            flex-direction: column;
            align-items: center;
            min-height: 100vh;
        }
        
        .no-print {
            margin-bottom: 20px;
            text-align: center;
        }
        
        .btn {
            background-color: #4f46e5;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            font-size: 16px;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: background 0.3s;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }
        
        .btn:hover {
            background-color: #4338ca;
        }
        
        .certificate-container {
            width: 297mm; /* A4 Landscape */
            height: 210mm;
            background-color: white;
            position: relative;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            padding: 20px;
            box-sizing: border-box;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        
        .certificate-border {
            border: 10px solid #4f46e5;
            width: 100%;
            height: 100%;
            position: relative;
            padding: 40px;
            box-sizing: border-box;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            background: linear-gradient(to bottom right, #ffffff, #f8fafc);
        }
        
        .corner-decoration {
            position: absolute;
            width: 100px;
            height: 100px;
            border: 2px solid #c7d2fe;
        }
        
        .top-left { top: 20px; left: 20px; border-right: none; border-bottom: none; }
        .top-right { top: 20px; right: 20px; border-left: none; border-bottom: none; }
        .bottom-left { bottom: 20px; left: 20px; border-right: none; border-top: none; }
        .bottom-right { bottom: 20px; right: 20px; border-left: none; border-top: none; }
        
        .logo {
            font-size: 40px;
            color: #4f46e5;
            margin-bottom: 20px;
        }
        
        .header-text {
            font-family: 'Playfair Display', serif;
            font-size: 50px;
            color: #1e293b;
            margin: 0;
            text-transform: uppercase;
            letter-spacing: 2px;
            margin-bottom: 10px;
        }
        
        .sub-header {
            font-size: 18px;
            color: #64748b;
            margin-bottom: 40px;
        }
        
        .presented-to {
            font-size: 20px;
            color: #475569;
            margin-bottom: 15px;
            font-style: italic;
        }
        
        .student-name {
            font-family: 'Playfair Display', serif;
            font-size: 48px;
            color: #0f172a;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 10px;
            margin-bottom: 30px;
            min-width: 400px;
            display: inline-block;
        }
        
        .course-text {
            font-size: 20px;
            color: #475569;
            margin-bottom: 15px;
        }
        
        .course-title {
            font-size: 32px;
            font-weight: bold;
            color: #4f46e5;
            margin-bottom: 50px;
        }
        
        .footer {
            display: flex;
            justify-content: space-between;
            width: 80%;
            margin-top: auto;
            padding-top: 30px;
        }
        
        .signature-block {
            text-align: center;
        }
        
        .signature-line {
            width: 200px;
            border-top: 1px solid #94a3b8;
            margin-bottom: 10px;
        }
        
        .signature-text {
            font-size: 14px;
            color: #64748b;
        }
        
        .cert-id {
            position: absolute;
            bottom: 20px;
            font-size: 12px;
            color: #cbd5e1;
        }

        .barcode-container {
            position: absolute;
            left: 80px;
            top: 300px;
            text-align: left;
        }
        
        @media print {
            body { 
                background: none; 
                margin: 0; 
                padding: 0; 
            }
            .no-print { display: none; }
            .certificate-container {
                box-shadow: none;
                margin: 0;
                width: 100%;
                height: 100vh;
                page-break-after: always;
            }
            @page {
                size: landscape;
                margin: 0;
            }
        }
    </style>
</head>
<body>

    <div class="no-print">
        <a href="<?php echo url('student/dashboard.php'); ?>" class="btn" style="background-color: #64748b; margin-right: 10px;">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
        <button onclick="window.print()" class="btn">
            <i class="fas fa-print"></i> Print / Download PDF
        </button>
    </div>

    <div class="certificate-container">
        <div class="certificate-border">
            <div class="corner-decoration top-left"></div>
            <div class="corner-decoration top-right"></div>
            <div class="corner-decoration bottom-left"></div>
            <div class="corner-decoration bottom-right"></div>
            
            <div class="logo">
                <i class="fas fa-graduation-cap"></i>
            </div>
            
            <div style="font-size: 28px; font-weight: bold; color: #4f46e5; margin-bottom: 30px; letter-spacing: 1px;">
                <?php echo strtoupper(getSetting('site_name', APP_NAME)); ?>
            </div>
            
            <h1 class="header-text">Certificate of Completion</h1>
            <p class="sub-header">PROUDLY PRESENTED TO</p>
            
            <h2 class="student-name"><?php echo sanitize($certificate['student_name']); ?></h2>
            
            <p class="course-text">For successfully completing the course</p>
            <h3 class="course-title"><?php echo sanitize($certificate['course_title']); ?></h3>
            
            <div class="barcode-container" style="left: 100px; top: 320px;">
                <?php 
                // Reduced size as requested
                $barcodeUrl = "https://bwipjs-api.metafloor.com/?bcid=code128&text=" . urlencode($certificate['certificate_code']) . "&scale=1.5&height=8&incltext=1&textxalign=center";
                ?>
                <img src="<?php echo $barcodeUrl; ?>" alt="Barcode">
            </div>

            <div class="footer">
                <div class="signature-block">
                    <div style="font-family: 'Playfair Display', cursive; font-size: 24px; color: #1e293b; margin-bottom: 5px;">
                        <?php echo date('F d, Y', strtotime($certificate['issued_at'])); ?>
                    </div>
                    <div class="signature-line"></div>
                    <div class="signature-text">Date Issued</div>
                </div>
                
                <div class="signature-block">
                    <div style="font-family: 'Playfair Display', cursive; font-size: 24px; color: #1e293b; margin-bottom: 5px;">
                        <?php echo sanitize($certificate['instructor_name'] ?? 'Gluerella Academy'); ?>
                    </div>
                    <div class="signature-line"></div>
                    <div class="signature-text">Instructor Name</div>
                </div>
            </div>
            
            <div style="position: absolute; bottom: 15px; font-size: 10px; color: #cbd5e1;">
                Powered by <?php echo APP_NAME; ?> LMS
            </div>
        </div>
    </div>

</body>
</html>
