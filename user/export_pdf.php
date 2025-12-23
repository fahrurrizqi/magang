<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';
require_once '../includes/demo_data.php';

// Check if user is logged in and is student or admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || ($_SESSION['role'] !== 'student' && $_SESSION['role'] !== 'admin')) {
    header("Location: ../login.php");
    exit();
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
    'cert_title' => 'Certificate of Achievement',
    'cert_subtitle' => 'Test of English as a Foreign Language<br><strong>Institutional Testing Program (TOEFL ITP)</strong>',
    'cert_body' => 'This is to certify that<br><br><div class="student-name">{name}</div><br><br>has successfully completed the TOEFL Institutional Testing Program<br>and demonstrated English language proficiency at the<br><br><div class="level-badge"><i class="fas fa-award me-2"></i>{level} Level</div>',
    'cert_signature_name' => 'TOEFL ITP Administrator',
    'cert_signature_title' => 'Digital Certificate',
    'cert_primary_color' => '#2859bd',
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
    // Try to get test result from database first
    if ($_SESSION['role'] === 'admin') {
        // Admin can view any certificate
        $stmt = $conn->prepare("
            SELECT tr.*, u.full_name, u.username 
            FROM test_results tr 
            JOIN users u ON tr.id_user = u.id 
            WHERE tr.test_session = ?
        ");
        $stmt->bind_param("s", $test_session);
    } else {
        // Student can only view their own certificate
        $stmt = $conn->prepare("
            SELECT tr.*, u.full_name, u.username 
            FROM test_results tr 
            JOIN users u ON tr.id_user = u.id 
            WHERE tr.test_session = ? AND tr.id_user = ?
        ");
        $stmt->bind_param("si", $test_session, $_SESSION['user_id']);
    }

    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
}

// If no result found, create demo certificate data using shared function
if (!$result) {
    // Get consistent demo data
    $demo_data = getDemoTestData($_SESSION['user_id'], $test_session);

    // Create demo certificate data
    $result = array_merge($demo_data, [
        'full_name' => $_SESSION['full_name'],
        'username' => $_SESSION['username']
    ]);
}

function getScoreLevelSimple($score)
{
    if ($score >= 600)
        return 'Excellent';
    if ($score >= 550)
        return 'Good';
    if ($score >= 500)
        return 'Fair';
    if ($score >= 450)
        return 'Limited';
    return 'Weak';
}

$level = getScoreLevelSimple($result['total_score']);

// Replace placeholders in body text
$body_text = str_replace(
    ['{name}', '{score}', '{level}', '{date}', '{session}'],
    [htmlspecialchars($result['full_name']), $result['total_score'], $level, date('F j, Y', strtotime($result['completed_at'])), $result['test_session']],
    $cert_settings['cert_body']
);

// Set headers for proper display
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($website_title); ?> Certificate -
        <?php echo htmlspecialchars($result['full_name']); ?>
    </title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">

    <style>
        :root {
            --cert-primary:
                <?php echo $cert_settings['cert_primary_color']; ?>
            ;
            --cert-secondary:
                <?php echo $cert_settings['cert_secondary_color']; ?>
            ;
        }

        body {
            font-family: 'Poppins', sans-serif;
            margin: 0;
            padding: 20px;
            background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
            color: #333;
        }

        .certificate {
            max-width: 800px;
            margin: 0 auto;
            background: #ffffff;
            border: 8px solid var(--cert-primary);
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.1);
            position: relative;
        }

        .certificate::before {
            content: '';
            position: absolute;
            top: 15px;
            left: 15px;
            right: 15px;
            bottom: 15px;
            border: 3px solid var(--cert-secondary);
            border-radius: 10px;
        }

        .certificate::after {
            content: '';
            position: absolute;
            top: 25px;
            left: 25px;
            right: 25px;
            bottom: 25px;
            border: 1px solid var(--cert-secondary);
            border-radius: 5px;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
            position: relative;
            z-index: 2;
        }

        .logo {
            font-size: 3rem;
            color: var(--cert-primary);
            margin-bottom: 10px;
        }

        .title {
            font-size: 2.5rem;
            font-weight: 800;
            color: var(--cert-primary);
            margin: 20px 0;
            text-transform: uppercase;
            letter-spacing: 3px;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.1);
        }

        .subtitle {
            font-size: 1.2rem;
            color: #666;
            margin-bottom: 30px;
            font-weight: 500;
        }

        .content {
            text-align: center;
            margin: 40px 0;
            position: relative;
            z-index: 2;
        }

        .student-name {
            font-size: 2.2rem;
            font-weight: 700;
            color: var(--cert-primary);
            border-bottom: 3px solid var(--cert-secondary);
            display: inline-block;
            padding-bottom: 10px;
            margin: 20px 0;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .achievement {
            font-size: 1.3rem;
            margin: 20px 0;
            line-height: 1.6;
            color: #555;
            font-weight: 400;
        }

        .score-section {
            background: linear-gradient(135deg, rgba(0, 0, 0, 0.02), rgba(255, 255, 255, 0.9));
            border: 2px solid var(--cert-primary);
            border-radius: 15px;
            padding: 25px;
            margin: 30px 0;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }

        .total-score {
            font-size: 3.5rem;
            font-weight: 800;
            color: var(--cert-primary);
            margin: 10px 0;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.1);
        }

        .score-label {
            font-size: 1.2rem;
            color: #666;
            font-weight: 500;
        }

        .section-scores {
            display: flex;
            justify-content: space-around;
            margin: 25px 0;
            flex-wrap: wrap;
        }

        .section-score {
            text-align: center;
            padding: 15px;
            background: #ffffff;
            border: 2px solid var(--cert-primary);
            border-radius: 10px;
            margin: 5px;
            flex: 1;
            min-width: 150px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
        }

        .section-score h4 {
            margin: 5px 0 10px 0;
            color: var(--cert-primary);
            font-weight: 600;
            font-size: 1.1rem;
        }

        .section-score .score {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--cert-secondary);
            margin: 5px 0;
        }

        .section-score small {
            color: #666;
            font-size: 0.9rem;
        }

        .footer {
            margin-top: 40px;
            display: flex;
            justify-content: space-between;
            align-items: end;
            position: relative;
            z-index: 2;
        }

        .date {
            text-align: left;
            color: #555;
        }

        .signature {
            text-align: right;
        }

        .signature-line {
            border-top: 3px solid var(--cert-primary);
            width: 200px;
            margin-top: 40px;
            padding-top: 10px;
            color: var(--cert-primary);
            font-weight: 600;
        }

        .level-badge {
            background: linear-gradient(135deg, var(--cert-primary), var(--cert-secondary));
            color: white;
            padding: 12px 25px;
            border-radius: 25px;
            font-weight: 700;
            display: inline-block;
            margin: 15px 0;
            font-size: 1.1rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }

        .actions {
            text-align: center;
            margin: 30px 0;
            position: relative;
            z-index: 2;
        }

        .btn {
            display: inline-block;
            padding: 15px 30px;
            border-radius: 25px;
            font-size: 1.1rem;
            font-weight: 600;
            text-decoration: none;
            margin: 0 10px;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }

        .btn-print {
            background: linear-gradient(135deg, var(--cert-primary), var(--cert-secondary));
            color: white;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }

        .btn-print:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.3);
        }

        .btn-back {
            background: linear-gradient(135deg, #ffffff, #f8f9fa);
            color: var(--cert-primary);
            border: 2px solid var(--cert-primary);
        }

        .btn-back:hover {
            background: linear-gradient(135deg, var(--cert-primary), var(--cert-secondary));
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
        }

        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-45deg);
            font-size: 8rem;
            color: rgba(0, 0, 0, 0.03);
            font-weight: 900;
            z-index: 1;
            pointer-events: none;
        }

        @media print {
            body {
                background: white;
                padding: 0;
            }

            .certificate {
                border: 5px solid var(--cert-primary);
                box-shadow: none;
                margin: 0;
                max-width: none;
            }

            .actions {
                display: none;
            }
        }

        @media (max-width: 768px) {
            .certificate {
                margin: 10px;
                padding: 20px;
            }

            .title {
                font-size: 2rem;
            }

            .student-name {
                font-size: 1.8rem;
            }

            .total-score {
                font-size: 2.5rem;
            }

            .section-scores {
                flex-direction: column;
            }

            .footer {
                flex-direction: column;
                text-align: center;
            }

            .signature {
                margin-top: 20px;
            }
        }
    </style>
</head>

<body>
    <div class="certificate">
        <div class="watermark">TOEFL ITP</div>

        <div class="header">
            <div class="logo">
                <i class="fas fa-graduation-cap"></i>
            </div>
            <div class="title"><?php echo $cert_settings['cert_title']; ?></div>
            <div class="subtitle">
                <?php echo $cert_settings['cert_subtitle']; ?>
            </div>
        </div>

        <div class="content">
            <?php echo $body_text; ?>

            <div class="score-section">
                <div class="total-score"><?php echo $result['total_score']; ?></div>
                <div class="score-label">Total Score (out of 677)</div>

                <div class="section-scores">
                    <div class="section-score">
                        <h4><i class="fas fa-headphones me-1"></i>Listening</h4>
                        <div class="score"><?php echo $result['listening_score']; ?></div>
                        <small><?php echo $result['listening_correct']; ?>/48 correct</small>
                    </div>
                    <div class="section-score">
                        <h4><i class="fas fa-spell-check me-1"></i>Structure</h4>
                        <div class="score"><?php echo $result['structure_score']; ?></div>
                        <small><?php echo $result['structure_correct']; ?>/40 correct</small>
                    </div>
                    <div class="section-score">
                        <h4><i class="fas fa-book-open me-1"></i>Reading</h4>
                        <div class="score"><?php echo $result['reading_score']; ?></div>
                        <small><?php echo $result['reading_correct']; ?>/50 correct</small>
                    </div>
                </div>
            </div>

            <div class="achievement" style="font-size: 1rem; color: #666; margin-top: 20px;">
                <strong>Score Interpretation:</strong> <?php
                if ($result['total_score'] >= 600)
                    echo "University level proficiency";
                elseif ($result['total_score'] >= 550)
                    echo "Advanced proficiency";
                elseif ($result['total_score'] >= 500)
                    echo "Intermediate proficiency";
                elseif ($result['total_score'] >= 450)
                    echo "Basic proficiency";
                else
                    echo "Elementary proficiency";
                ?>
            </div>
        </div>

        <div class="footer">
            <div class="date">
                <strong><i class="fas fa-calendar me-1"></i>Test Date:</strong><br>
                <?php echo date('F j, Y', strtotime($result['completed_at'])); ?><br><br>
                <strong><i class="fas fa-id-card me-1"></i>Session ID:</strong><br>
                <code><?php echo $result['test_session']; ?></code><br><br>
                <strong><i class="fas fa-user me-1"></i>Student ID:</strong><br>
                <?php echo htmlspecialchars($result['username']); ?>
            </div>

            <div class="signature">
                <div class="signature-line">
                    <strong><?php echo htmlspecialchars($cert_settings['cert_signature_name']); ?></strong><br>
                    <small><?php echo htmlspecialchars($cert_settings['cert_signature_title']); ?></small><br>
                    <small><?php echo htmlspecialchars($website_title); ?></small>
                </div>
            </div>
        </div>
    </div>

    <?php if (!$preview_mode): ?>
        <div class="actions">
            <button id="downloadBtn" onclick="downloadCertificate()" class="btn btn-print">
                <i class="fas fa-file-pdf me-2"></i>Download Certificate PDF
            </button>
            <a href="index.php" class="btn btn-back">
                <i class="fas fa-home me-2"></i>Back to Dashboard
            </a>
            <a href="result.php?type=exam&session=<?php echo urlencode($result['test_session']); ?>" class="btn btn-back">
                <i class="fas fa-chart-line me-2"></i>View Results
            </a>
        </div>

        <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
        <script>
            function downloadCertificate() {
                const element = document.querySelector('.certificate');
                const btn = document.getElementById('downloadBtn');
                const originalText = btn.innerHTML;

                // Show loading state
                btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Generating PDF...';
                btn.disabled = true;

                const opt = {
                    margin: 0,
                    filename: 'TOEFL_Certificate_<?php echo preg_replace("/[^a-zA-Z0-9]/", "_", $result["full_name"]); ?>.pdf',
                    image: { type: 'jpeg', quality: 0.98 },
                    html2canvas: {
                        scale: 2,
                        useCORS: true,
                        logging: true
                    },
                    jsPDF: { unit: 'mm', format: 'a4', orientation: 'landscape' }
                };

                // Use html2pdf to generate and save
                html2pdf().set(opt).from(element).save().then(function () {
                    // Restore button state
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                }).catch(function (err) {
                    console.error('PDF generation error:', err);
                    alert('Error generating PDF. Please try using the browser print function instead.');
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                });
            }

            // Add some interactive effects
            document.querySelectorAll('.section-score').forEach(card => {
                card.addEventListener('mouseenter', function () {
                    this.style.transform = 'translateY(-3px)';
                    this.style.boxShadow = '0 8px 25px rgba(0, 0, 0, 0.1)';
                });

                card.addEventListener('mouseleave', function () {
                    this.style.transform = 'translateY(0)';
                    this.style.boxShadow = '0 3px 10px rgba(0, 0, 0, 0.05)';
                });
            });
        </script>
    <?php endif; ?>
</body>

</html>