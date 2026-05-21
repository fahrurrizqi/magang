<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';
require_once '../includes/test_helper.php';
require_once '../includes/demo_data.php';

$public_access = false;
$is_logged_in = isset($_SESSION['user_id']) && isset($_SESSION['role']) && ($_SESSION['role'] === 'student' || $_SESSION['role'] === 'admin');

if (!$is_logged_in) {
    $test_session = $_GET['session'] ?? '';
    if ($test_session) {
        $stmt = $conn->prepare("SELECT id FROM test_results WHERE test_session = ?");
        $stmt->bind_param("s", $test_session);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $public_access = true;
        }
    }
    if (!$public_access) {
        header("Location: ../login.php");
        exit();
    }
}

// Fetch dynamic website settings
$website_title = getWebsiteTitle();
$website_logo = getWebsiteLogo();

// Fetch certificate settings
$cert_settings = [];
$result = $conn->query("SELECT setting_key, setting_value FROM site_settings WHERE setting_key LIKE 'cert_%'");
while ($row = $result->fetch_assoc()) {
    $cert_settings[$row['setting_key']] = $row['setting_value'];
}

// Defaults
$defaults = [
    'cert_title' => 'Practice Completion Certificate',
    'cert_subtitle' => 'English Language Practice Assessment<br><strong>Simulation Result</strong>',
    'cert_body' => 'This acknowledges that<br><br><div class="student-name">{name}</div><br><br>has completed an English language practice assessment<br>and achieved a practice metric of {score}/90 at the<br><br><div class="level-badge"><i class="fas fa-award me-2"></i>{level} Level</div>',
    'cert_signature_name' => 'Practice Platform',
    'cert_signature_title' => 'Simulated Assessment',
    'cert_institution' => 'Practice Assessment Center',
    'cert_location' => 'Indonesia',
    'cert_primary_color' => '#1a2a4a',
    'cert_secondary_color' => '#4a7be0'
];
$cert_settings = array_merge($defaults, $cert_settings);

$test_session = $_GET['session'] ?? '';
$preview_mode = $_GET['preview_mode'] ?? 0;

if ($preview_mode) {
    // Dummy data for preview
    $result = [
        'full_name' => 'John Doe',
        'username' => 'johndoe',
        'total_score' => 550,
        'listening_score' => 55,
        'listening_correct' => 38,
        'structure_score' => 55,
        'structure_correct' => 32,
        'reading_score' => 55,
        'reading_correct' => 40,
        'test_session' => 'PREVIEW_SESSION',
        'completed_at' => date('Y-m-d H:i:s')
    ];
} else if (empty($test_session)) {
    header("Location: index.php");
    exit();
} else {
    if ($public_access) {
        $stmt = $conn->prepare("
            SELECT tr.*, u.full_name, u.username
            FROM test_results tr
            JOIN users u ON tr.id_user = u.id_user
            WHERE tr.test_session = ?
        ");
        $stmt->bind_param("s", $test_session);
    } else if ($_SESSION['role'] === 'admin') {
        $stmt = $conn->prepare("
            SELECT tr.*, u.full_name, u.username
            FROM test_results tr
            JOIN users u ON tr.id_user = u.id_user
            WHERE tr.test_session = ?
        ");
        $stmt->bind_param("s", $test_session);
    } else {
        // Student can only view their own certificate
        $stmt = $conn->prepare("
            SELECT tr.*, u.full_name, u.username
            FROM test_results tr
            JOIN users u ON tr.id_user = u.id_user
            WHERE tr.test_session = ? AND tr.id_user = ?
        ");
        $stmt->bind_param("si", $test_session, $_SESSION['user_id']);
    }

    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
}

// If no result found, create demo certificate data using shared function
if (!$result) {
    if ($public_access) {
        die('Certificate not found. The test session may be invalid.');
    }
    $demo_data = getDemoTestData($_SESSION['user_id'], $test_session);
    $result = array_merge($demo_data, [
        'full_name' => $_SESSION['full_name'],
        'username' => $_SESSION['username']
    ]);
}

function getScoreLevelSimple($score)
{
    if ($score >= 600)
        return 'Advanced';
    if ($score >= 550)
        return 'Good';
    if ($score >= 500)
        return 'Fair';
    if ($score >= 450)
        return 'Limited';
    return 'Weak';
}

function getScoreLevelLabel($score)
{
    if ($score >= 627)
        return 'Gold';
    if ($score >= 543)
        return 'Silver';
    if ($score >= 460)
        return 'Bronze';
    return 'Participant';
}

$level = getScoreLevelSimple($result['total_score']);
$level_label = getScoreLevelLabel($result['total_score']);
$practice_metric = calculatePracticeMetric($result['total_score']);
$cert_date = date('j M Y', strtotime($result['completed_at']));

$verify_url = rtrim(((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost')) . '/verify.php?session=' . urlencode($result['test_session']);
$qr_url = 'https://api.qrserver.com/v1/create-qr-code/?size=80x80&data=' . urlencode($verify_url);

// Set headers for proper display
// Set headers but buffering starts first
header('Content-Type: text/html; charset=utf-8');
ob_start();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($website_title); ?> Certificate -
        <?php echo htmlspecialchars($result['full_name']); ?>
    </title>
    <link
        href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700;800;900&family=Inter:wght@300;400;500;600;700&family=Lora:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500&display=swap"
        rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">

    <style>
        /* ===== TOEFL ITP Professional Certificate ===== */
        :root {
            --cert-navy: #1a2a4a;
            --cert-dark-navy: #0d1b33;
            --cert-blue: #2859bd;
            --cert-teal: #5bc5c2;
            --cert-teal-light: rgba(91, 197, 194, 0.12);
            --cert-gold: #c9a84c;
            --cert-gray: #666;
            --cert-border: #8a8a8a;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #e8e8e8;
            padding: 30px 20px;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* === Certificate Container === */
        .certificate-page {
            width: 297mm;
            min-height: 210mm;
            max-width: 100%;
            margin: 0 auto;
            background: #fff;
            position: relative;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
            aspect-ratio: 297 / 210;
        }

        /* === Ornamental Border === */
        .cert-border-outer {
            position: absolute;
            inset: 0;
            border: 12px solid transparent;
            background: repeating-linear-gradient(0deg,
                    #b8b8b8 0px, #d0d0d0 2px, #a0a0a0 4px, #c8c8c8 6px) border-box;
            -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
            -webkit-mask-composite: xor;
            mask-composite: exclude;
            pointer-events: none;
            z-index: 2;
        }

        .cert-border-inner {
            position: absolute;
            top: 18px;
            left: 18px;
            right: 18px;
            bottom: 18px;
            border: 2px solid #999;
            pointer-events: none;
            z-index: 2;
        }

        .cert-border-inner::before {
            content: '';
            position: absolute;
            top: 4px;
            left: 4px;
            right: 4px;
            bottom: 4px;
            border: 1px solid #bbb;
        }

        /* === Main Content Area === */
        .cert-content {
            position: relative;
            z-index: 3;
            padding: 40px 60px 35px;
            display: flex;
            flex-direction: column;
            height: 100%;
        }

        /* === Header: Logo + Title === */
        .cert-header {
            text-align: center;
            margin-bottom: 8px;
        }

        .cert-logo-row {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 14px;
            margin-bottom: 12px;
        }

        .cert-logo-shield {
            width: 52px;
            height: 52px;
            background: var(--cert-navy);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-weight: 800;
            font-size: 20px;
            letter-spacing: 0px;
            font-family: 'Inter', sans-serif;
            border: 3px solid var(--cert-navy);
            box-shadow: 0 0 0 2px #fff, 0 0 0 4px var(--cert-navy);
            flex-shrink: 0;
        }

        .cert-logo-text {
            font-family: 'Playfair Display', serif;
            font-size: 28px;
            font-weight: 800;
            color: var(--cert-navy);
            letter-spacing: 2px;
            line-height: 1;
        }

        .cert-logo-text span {
            color: var(--cert-blue);
        }

        .cert-title {
            font-family: 'Playfair Display', serif;
            font-size: 32px;
            font-weight: 800;
            color: var(--cert-navy);
            text-transform: uppercase;
            letter-spacing: 5px;
            margin: 6px 0 4px;
            line-height: 1.2;
        }

        .cert-certify-text {
            font-family: 'Lora', serif;
            font-size: 14px;
            color: var(--cert-gray);
            font-style: italic;
            margin: 10px 0 2px;
        }

        /* === Student Name === */
        .cert-student-name {
            font-family: 'Playfair Display', serif;
            font-size: 42px;
            font-weight: 900;
            color: var(--cert-dark-navy);
            text-align: center;
            margin: 4px 0;
            letter-spacing: 1px;
            line-height: 1.2;
        }

        .cert-achieved-text {
            font-family: 'Lora', serif;
            font-size: 13px;
            color: var(--cert-gray);
            text-align: center;
            font-style: italic;
            margin: 4px 0 6px;
        }

        /* === Test Type Label === */
        .cert-test-label {
            text-align: center;
            margin: 4px 0 12px;
        }

        .cert-test-label h2 {
            font-family: 'Playfair Display', serif;
            font-size: 22px;
            font-weight: 700;
            color: var(--cert-navy);
            letter-spacing: 1.5px;
        }

        .cert-test-label h2 sup {
            font-size: 10px;
            vertical-align: super;
        }

        /* === Score + Watermark Area === */
        .cert-body {
            display: flex;
            align-items: flex-start;
            justify-content: center;
            gap: 0;
            flex: 1;
            position: relative;
        }

        /* Large "T" watermark on left */
        .cert-watermark-t {
            position: absolute;
            left: -10px;
            top: -20px;
            font-family: 'Playfair Display', serif;
            font-size: 320px;
            font-weight: 900;
            color: var(--cert-teal-light);
            line-height: 1;
            pointer-events: none;
            user-select: none;
            z-index: 1;
        }

        /* Score Table */
        .cert-score-area {
            position: relative;
            z-index: 2;
            margin-left: 200px;
        }

        .cert-score-table {
            border-collapse: collapse;
            min-width: 340px;
        }

        .cert-score-table tr td {
            padding: 5px 0;
            font-size: 14px;
            line-height: 1.6;
        }

        .cert-score-table tr td:first-child {
            font-family: 'Inter', sans-serif;
            color: var(--cert-navy);
            padding-right: 40px;
        }

        .cert-score-table tr td:first-child .label-bold {
            font-weight: 700;
            font-size: 13px;
        }

        .cert-score-table tr td:first-child .label-light {
            font-weight: 400;
            font-size: 13px;
            color: var(--cert-gray);
        }

        .cert-score-table tr td:last-child {
            font-family: 'Inter', sans-serif;
            font-weight: 700;
            font-size: 16px;
            color: var(--cert-navy);
            text-align: right;
            min-width: 50px;
        }

        .cert-score-table tr.total-row td {
            border-top: 2px solid var(--cert-navy);
            padding-top: 8px;
            margin-top: 4px;
        }

        .cert-score-table tr.total-row td:first-child .label-bold {
            font-weight: 800;
            font-size: 14px;
        }

        .cert-score-table tr.total-row td:last-child {
            font-size: 22px;
            font-weight: 800;
            color: var(--cert-navy);
        }

        /* === Footer === */
        .cert-footer {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            margin-top: auto;
            position: relative;
            z-index: 3;
        }

        .cert-footer-left {
            font-family: 'Inter', sans-serif;
            font-size: 11px;
            color: #444;
            line-height: 1.7;
        }

        .cert-footer-left .footer-label {
            font-size: 10px;
            color: #888;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .cert-footer-left .footer-value {
            font-weight: 600;
            color: var(--cert-navy);
            font-size: 12px;
        }

        .cert-footer-left .footer-institution {
            text-transform: uppercase;
            font-weight: 700;
            font-size: 11px;
            color: var(--cert-navy);
        }

        .cert-footer-left .footer-level {
            display: inline-block;
            margin-top: 4px;
            padding: 2px 12px;
            background: var(--cert-teal);
            color: #fff;
            font-weight: 700;
            font-size: 11px;
            border-radius: 3px;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .cert-footer-right {
            text-align: right;
        }

        .cert-footer-program {
            font-family: 'Lora', serif;
            font-size: 18px;
            font-weight: 600;
            font-style: italic;
            color: var(--cert-navy);
            letter-spacing: 0.5px;
        }

        .cert-footer-program sup {
            font-size: 8px;
        }

        .cert-footer-disclaimer {
            font-size: 8px;
            color: #999;
            margin-top: 6px;
            max-width: 220px;
            line-height: 1.4;
            text-align: right;
        }

        /* === Disclaimer Banner === */
        .cert-practice-notice {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: rgba(245, 245, 245, 0.95);
            padding: 5px 30px;
            text-align: center;
            font-size: 8px;
            color: #999;
            z-index: 10;
            border-top: 1px solid #eee;
            line-height: 1.5;
        }

        /* === Action Buttons (outside cert) === */
        .actions {
            text-align: center;
            margin: 30px auto;
            max-width: 297mm;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 14px 32px;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 600;
            text-decoration: none;
            margin: 0 8px;
            transition: all 0.25s ease;
            border: none;
            cursor: pointer;
            font-family: 'Inter', sans-serif;
        }

        .btn-print {
            background: linear-gradient(135deg, var(--cert-navy), var(--cert-blue));
            color: white;
            box-shadow: 0 6px 20px rgba(26, 42, 74, 0.3);
        }

        .btn-print:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 28px rgba(26, 42, 74, 0.4);
        }

        .btn-back {
            background: #fff;
            color: var(--cert-navy);
            border: 2px solid #ddd;
        }

        .btn-back:hover {
            border-color: var(--cert-navy);
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.08);
        }

        /* === Print Styles === */
        @media print {
            body {
                background: white;
                padding: 0;
                margin: 0;
            }

            .certificate-page {
                box-shadow: none;
                width: 100%;
                height: 100vh;
                page-break-after: always;
            }

            .actions {
                display: none !important;
            }

            .cert-practice-notice {
                display: block !important;
            }
        }

        /* === Responsive for Screens === */
        @media (max-width: 900px) {
            body {
                padding: 10px;
            }

            .certificate-page {
                width: 100%;
                min-height: auto;
                aspect-ratio: auto;
                padding-bottom: 30px;
            }

            .cert-content {
                padding: 25px 25px 20px;
            }

            .cert-title {
                font-size: 20px;
                letter-spacing: 2px;
            }

            .cert-student-name {
                font-size: 28px;
            }

            .cert-watermark-t {
                font-size: 180px;
                left: -15px;
                top: -10px;
            }

            .cert-score-area {
                margin-left: 100px;
            }

            .cert-logo-text {
                font-size: 20px;
            }

            .cert-logo-shield {
                width: 40px;
                height: 40px;
                font-size: 11px;
            }

            .cert-footer {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }

            .cert-footer-right {
                text-align: left;
            }

            .cert-footer-disclaimer {
                text-align: left;
            }

            .btn {
                padding: 12px 22px;
                font-size: 14px;
                margin: 5px;
            }
        }

        @media (max-width: 500px) {
            .cert-score-area {
                margin-left: 30px;
            }

            .cert-watermark-t {
                font-size: 140px;
            }

            .cert-student-name {
                font-size: 22px;
            }

            .cert-score-table {
                min-width: auto;
            }

            .cert-score-table tr td:first-child {
                padding-right: 20px;
            }
        }

        /* === Landscape Print Setup === */
        @page {
            size: A4 landscape;
            margin: 0;
        }
    </style>
</head>

<body>
    <div class="certificate-page">
        <!-- Ornamental Borders -->
        <div class="cert-border-outer"></div>
        <div class="cert-border-inner"></div>

        <!-- Main Content -->
        <div class="cert-content">
            <!-- Header: Logo Area -->
            <div class="cert-header">
                <div class="cert-logo-row">
                    <div class="cert-logo-shield"><i class="fas fa-graduation-cap"></i></div>
                    <div class="cert-logo-text"><?php echo htmlspecialchars($website_title); ?></div>
                </div>

                <div class="cert-title">Practice Score Report</div>

                <div class="cert-certify-text">This is to acknowledge that</div>
            </div>

            <!-- Student Name -->
            <div class="cert-student-name"><?php echo htmlspecialchars($result['full_name']); ?></div>

            <div class="cert-achieved-text">has completed a practice assessment with the following result</div>

            <!-- Test Type -->
            <div class="cert-test-label">
                <h2>ITP-Style Practice Test</h2>
            </div>

            <!-- Body: Watermark + Metric -->
            <div class="cert-body">
                <!-- Large T watermark -->
                <div class="cert-watermark-t">T</div>

                <!-- Practice Metric Display -->
                <div class="cert-score-area">
                    <table class="cert-score-table">
                        <tr>
                            <td>
                                <span class="label-bold">Practice Metric</span>
                            </td>
                            <td><?php echo $practice_metric; ?><span style="font-size:13px;font-weight:400;color:#666;">
                                    / 90</span></td>
                        </tr>
                        <tr>
                            <td>
                                <span class="label-light">Level</span>
                            </td>
                            <td><?php echo $level; ?></td>
                        </tr>
                    </table>
                </div>
            </div>

            <!-- Footer -->
            <div class="cert-footer">
                <div class="cert-footer-left">
                    <div class="footer-label">Issued by:</div>
                    <div class="footer-institution">
                        <?php echo htmlspecialchars($cert_settings['cert_institution'] ?? $cert_settings['cert_signature_name']); ?>
                    </div>
                    <div><span class="footer-label">Location: </span><span
                            class="footer-value"><?php echo htmlspecialchars($cert_settings['cert_location'] ?? 'Indonesia'); ?></span>
                    </div>
                    <div><span class="footer-label">Date: </span><span
                            class="footer-value"><?php echo $cert_date; ?></span></div>
                    <div class="footer-level"><?php echo $level_label; ?></div>
                </div>

                <div class="cert-footer-right">
                    <div style="display:flex;align-items:center;gap:10px;justify-content:flex-end;">
                        <img src="<?php echo $qr_url; ?>" alt="Verify" width="70" height="70"
                            style="border-radius:4px;border:1px solid #e2e8f0;">
                        <div>
                            <div class="cert-footer-program"><?php echo htmlspecialchars($website_title); ?></div>
                            <div style="font-size:8px;color:#94a3b8;margin-top:2px;">Scan to verify</div>
                        </div>
                    </div>
                    <div class="cert-footer-disclaimer">
                        Practice assessment — for self-evaluation only.<br>
                        This is not an official score report from ETS.
                    </div>
                </div>
            </div>

            <!-- Practice Notice -->
            <div class="cert-practice-notice">
                <i class="fas fa-info-circle"></i>
                This is a <strong>practice/simulation</strong> score report for self-evaluation purposes only.
                It is <strong>not</strong> an official TOEFL&reg; ITP score report and is not issued, endorsed, or
                approved by ETS.
                TOEFL&reg; is a registered trademark of Educational Testing Service (ETS). All content is original
                practice material.
            </div>
        </div>

        <?php if (!$preview_mode && !$public_access): ?>
            <div class="actions">
                <button onclick="window.print()" class="btn btn-print">
                    <i class="fas fa-print"></i> Print Certificate
                </button>
                <!-- <a href="index.php" class="btn btn-back">
                <i class="fas fa-home"></i> Dashboard
            </a>
            <a href="result.php?type=exam&session=<?php echo urlencode($result['test_session']); ?>" class="btn btn-back">
                <i class="fas fa-chart-line"></i> View Results
            </a> -->
            </div>

            <script>
                // Auto-print functionality (optional)
                document.addEventListener('DOMContentLoaded', function() {
                    // Uncomment the line below if you want auto-print
                    window.print();
                });
            </script>
        <?php endif; ?>

</body>

</html>
<?php
$html = ob_get_clean();

// Only generate PDF if not in preview mode, or if preview requested explicit PDF
if (!$preview_mode) {
    // Temporary: Use HTML download instead of PDF
    $filename = 'Certificate_' . preg_replace('/[^a-zA-Z0-9]/', '_', $result['full_name']) . '.html';

    header('Content-Description: File Transfer');
    header('Content-Type: text/html');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Transfer-Encoding: binary');
    header('Expires: 0');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');

    echo $html;
    exit;
    /*
    require_once '../includes/PdfHelper.php';
    $filename = 'Certificate_' . preg_replace('/[^a-zA-Z0-9]/', '_', $result['full_name']) . '.pdf';
    attemptPdfGeneration($html, $filename, 'L'); // Landscape for certificate
    */
} else {
    echo $html;
}
?>