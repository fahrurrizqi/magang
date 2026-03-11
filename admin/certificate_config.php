<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';

// Check admin login
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Handle form submission
$message = '';
$msg_type = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $settings = [
        'cert_title' => $_POST['cert_title'],
        'cert_subtitle' => $_POST['cert_subtitle'],
        'cert_body' => $_POST['cert_body'],
        'cert_signature_name' => $_POST['cert_signature_name'],
        'cert_signature_title' => $_POST['cert_signature_title'],
        'cert_primary_color' => $_POST['cert_primary_color'],
        'cert_secondary_color' => $_POST['cert_secondary_color']
    ];

    try {
        $stmt = $conn->prepare("INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        foreach ($settings as $key => $value) {
            $stmt->bind_param("ss", $key, $value);
            $stmt->execute();
        }
        $message = 'Certificate settings updated successfully!';
        $msg_type = 'success';
    } catch (Exception $e) {
        $message = 'Error saving settings: ' . $e->getMessage();
        $msg_type = 'danger';
    }
}

// Fetch current settings
$current_settings = [];
$result = $conn->query("SELECT setting_key, setting_value FROM site_settings WHERE setting_key LIKE 'cert_%'");
while ($row = $result->fetch_assoc()) {
    $current_settings[$row['setting_key']] = $row['setting_value'];
}

// Default values if not set
$defaults = [
    'cert_title' => 'Certificate of Achievement',
    'cert_subtitle' => 'Test of English as a Foreign Language<br><strong>Institutional Testing Program (TOEFL ITP)</strong>',
    'cert_body' => 'This is to certify that<br><br><div class="student-name">{name}</div><br><br>has successfully completed the TOEFL Institutional Testing Program<br>and demonstrated English language proficiency at the<br><br><div class="level-badge"><i class="fas fa-award me-2"></i>{level} Level</div>',
    'cert_signature_name' => 'TOEFL ITP Administrator',
    'cert_signature_title' => 'Digital Certificate',
    'cert_primary_color' => '#2859bd',
    'cert_secondary_color' => '#4a7be0'
];
$settings = array_merge($defaults, $current_settings);
$website_title = getWebsiteTitle();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificate Settings - <?php echo htmlspecialchars($website_title); ?></title>
    <?php echo getFaviconHTML(); ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="../includes/tg-theme.css" rel="stylesheet">
    <?php include __DIR__ . "/../includes/theme_loader.php"; ?>
    <style>
        body {
            background-color: #f1f5f9;
            font-family: 'Inter', sans-serif;
        }

        .main-content {
            margin-left: 16.66667%;
            padding: 2rem;
            min-height: 100vh;
        }

        @media (max-width: 768px) {
            .main-content { margin-left: 0; padding: 1rem; padding-top: 5rem; }
        }

        .content-card {
            background: white;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            padding: 2rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }

        .section-title {
            font-size: 1rem;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .section-title .icon-box {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.9rem;
            flex-shrink: 0;
        }

        .config-field {
            margin-bottom: 1.25rem;
        }
        .config-field label {
            font-size: 0.78rem;
            font-weight: 600;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            margin-bottom: 0.4rem;
        }
        .config-field .form-text {
            font-size: 0.72rem;
            color: #94a3b8;
        }

        /* Placeholder tags */
        .placeholder-tag {
            display: inline-block;
            background: #f1f5f9;
            border: 1px solid #e2e8f0;
            color: #475569;
            font-family: 'SF Mono', 'Fira Code', monospace;
            font-size: 0.72rem;
            padding: 0.15rem 0.5rem;
            border-radius: 5px;
            margin: 0.15rem 0.1rem;
        }

        /* Color picker row */
        .color-picker-group {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        .color-picker-group input[type="color"] {
            width: 44px;
            height: 44px;
            border-radius: 10px;
            border: 2px solid #e2e8f0;
            padding: 2px;
            cursor: pointer;
            flex-shrink: 0;
        }
        .color-picker-group input[type="text"] {
            font-family: 'SF Mono', 'Fira Code', monospace;
            font-size: 0.85rem;
            letter-spacing: 0.03em;
        }

        /* Preview frame */
        .preview-frame {
            border: 1px solid #e2e8f0;
            width: 100%;
            height: 580px;
            border-radius: 12px;
            background: white;
        }

        /* Save button */
        .btn-save {
            background: #0f172a;
            color: white;
            border: none;
            padding: 0.75rem 2rem;
            border-radius: 12px;
            font-weight: 600;
            font-size: 0.9rem;
            transition: all 0.2s;
            width: 100%;
        }
        .btn-save:hover {
            background: #1e293b;
            color: white;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.2);
        }
    </style>
</head>
<body>
    <div class="container-fluid p-0">
        <div class="row g-0">
            <?php include 'sidebar.php'; ?>

            <div class="col-md-10 offset-md-2 main-content">

                <!-- Header -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h1 class="fw-bold mb-1" style="color: #0f172a; font-size: 1.6rem;">
                            <i class="fas fa-certificate me-2" style="color: #64748b;"></i>Certificate Configuration
                        </h1>
                        <p class="text-muted mb-0" style="font-size: 0.9rem;">Customize the appearance and content of student certificates</p>
                    </div>
                    <a href="index.php" class="btn btn-outline-secondary rounded-pill px-3">
                        <i class="fas fa-arrow-left me-2"></i>Dashboard
                    </a>
                </div>

                <?php if (!empty($message)): ?>
                    <div class="alert alert-<?php echo $msg_type; ?> py-3 rounded-3 border-0 shadow-sm d-flex align-items-center mb-4" role="alert">
                        <i class="fas fa-<?php echo $msg_type === 'success' ? 'check-circle' : 'exclamation-triangle'; ?> fs-4 me-3"></i>
                        <div><?php echo $message; ?></div>
                        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="row g-4">
                    <!-- Settings Form (Left) -->
                    <div class="col-lg-6">
                        <form method="POST" id="certForm">
                            <!-- Content Settings -->
                            <div class="content-card">
                                <div class="section-title">
                                    <span class="icon-box" style="background: #eff6ff; color: #2563eb;">
                                        <i class="fas fa-file-alt"></i>
                                    </span>
                                    Content Settings
                                </div>

                                <div class="config-field">
                                    <label class="form-label">Certificate Title</label>
                                    <input type="text" class="form-control" name="cert_title"
                                        value="<?php echo htmlspecialchars($settings['cert_title']); ?>" required>
                                </div>

                                <div class="config-field">
                                    <label class="form-label">Subtitle</label>
                                    <textarea class="form-control" name="cert_subtitle"
                                        rows="2"><?php echo htmlspecialchars($settings['cert_subtitle']); ?></textarea>
                                    <div class="form-text">HTML allowed for formatting</div>
                                </div>

                                <div class="config-field">
                                    <label class="form-label">Body Text</label>
                                    <textarea class="form-control" name="cert_body"
                                        rows="6"><?php echo htmlspecialchars($settings['cert_body']); ?></textarea>
                                    <div class="form-text mt-2">
                                        Available placeholders:
                                        <span class="placeholder-tag">{name}</span>
                                        <span class="placeholder-tag">{score}</span>
                                        <span class="placeholder-tag">{level}</span>
                                        <span class="placeholder-tag">{date}</span>
                                        <span class="placeholder-tag">{session}</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Signature & Style -->
                            <div class="content-card">
                                <div class="section-title">
                                    <span class="icon-box" style="background: #faf5ff; color: #7c3aed;">
                                        <i class="fas fa-signature"></i>
                                    </span>
                                    Signature & Style
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="config-field">
                                            <label class="form-label">Signer Name</label>
                                            <input type="text" class="form-control" name="cert_signature_name"
                                                value="<?php echo htmlspecialchars($settings['cert_signature_name']); ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="config-field">
                                            <label class="form-label">Signer Title</label>
                                            <input type="text" class="form-control" name="cert_signature_title"
                                                value="<?php echo htmlspecialchars($settings['cert_signature_title']); ?>">
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="config-field">
                                            <label class="form-label">Primary Color</label>
                                            <div class="color-picker-group">
                                                <input type="color" name="cert_primary_color" id="primaryColor"
                                                    value="<?php echo htmlspecialchars($settings['cert_primary_color']); ?>"
                                                    onchange="document.getElementById('primaryColorText').value = this.value">
                                                <input type="text" class="form-control" id="primaryColorText"
                                                    value="<?php echo htmlspecialchars($settings['cert_primary_color']); ?>" readonly>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="config-field">
                                            <label class="form-label">Secondary Color</label>
                                            <div class="color-picker-group">
                                                <input type="color" name="cert_secondary_color" id="secondaryColor"
                                                    value="<?php echo htmlspecialchars($settings['cert_secondary_color']); ?>"
                                                    onchange="document.getElementById('secondaryColorText').value = this.value">
                                                <input type="text" class="form-control" id="secondaryColorText"
                                                    value="<?php echo htmlspecialchars($settings['cert_secondary_color']); ?>" readonly>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <button type="submit" class="btn-save mt-3">
                                    <i class="fas fa-save me-2"></i>Save Configuration
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Live Preview (Right) -->
                    <div class="col-lg-6">
                        <div class="content-card sticky-top" style="top: 1rem;">
                            <div class="section-title">
                                <span class="icon-box" style="background: #dcfce7; color: #16a34a;">
                                    <i class="fas fa-eye"></i>
                                </span>
                                <span class="flex-grow-1">Live Preview</span>
                                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3"
                                    onclick="updatePreview()">
                                    <i class="fas fa-sync-alt me-1"></i>Refresh
                                </button>
                            </div>
                            <iframe id="previewFrame" class="preview-frame"
                                src="../user/export_pdf.php?session=preview&preview_mode=1"></iframe>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function updatePreview() {
            document.getElementById('previewFrame').contentWindow.location.reload();
        }

        // Auto-dismiss alerts
        setTimeout(() => {
            document.querySelectorAll('.alert-dismissible .btn-close').forEach(btn => btn.click());
        }, 5000);
    </script>
</body>
</html>