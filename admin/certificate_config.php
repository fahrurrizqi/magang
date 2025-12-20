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
        $message = '<div class="alert alert-success">Certificate settings updated successfully!</div>';
    } catch (Exception $e) {
        $message = '<div class="alert alert-danger">Error saving settings: ' . $e->getMessage() . '</div>';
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
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../includes/maroon-theme.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
        }

        .admin-sidebar {
            background: linear-gradient(135deg, var(--maroon-primary) 0%, var(--maroon-secondary) 100%);
            color: white;
            min-height: 100vh;
        }

        .content-card {
            background: white;
            border-radius: 10px;
            padding: 2rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
        }

        .preview-frame {
            border: 1px solid #ddd;
            width: 100%;
            height: 600px;
            border-radius: 8px;
        }

        .color-preview {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: inline-block;
            vertical-align: middle;
            margin-left: 10px;
            border: 2px solid #ddd;
        }
    </style>
</head>

<body>
    <div class="container-fluid">
        <div class="row">
            <?php include 'sidebar.php'; ?>

            <div class="col-md-9 col-lg-10 p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="fas fa-certificate me-2"></i>Certificate Configuration</h2>
                </div>

                <?php echo $message; ?>

                <div class="row">
                    <!-- Settings Form -->
                    <div class="col-lg-6">
                        <div class="content-card">
                            <form method="POST" id="certForm">
                                <h4 class="mb-3">Content Settings</h4>

                                <div class="mb-3">
                                    <label class="form-label">Certificate Title</label>
                                    <input type="text" class="form-control" name="cert_title"
                                        value="<?php echo htmlspecialchars($settings['cert_title']); ?>" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Subtitle (HTML allowed)</label>
                                    <textarea class="form-control" name="cert_subtitle"
                                        rows="2"><?php echo htmlspecialchars($settings['cert_subtitle']); ?></textarea>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Body Text (HTML allowed)</label>
                                    <textarea class="form-control" name="cert_body"
                                        rows="6"><?php echo htmlspecialchars($settings['cert_body']); ?></textarea>
                                    <div class="form-text">
                                        Available placeholders: <code>{name}</code>, <code>{score}</code>,
                                        <code>{level}</code>, <code>{date}</code>, <code>{session}</code>
                                    </div>
                                </div>

                                <h4 class="mb-3 mt-4">Signature & Style</h4>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Signer Name</label>
                                        <input type="text" class="form-control" name="cert_signature_name"
                                            value="<?php echo htmlspecialchars($settings['cert_signature_name']); ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Signer Title</label>
                                        <input type="text" class="form-control" name="cert_signature_title"
                                            value="<?php echo htmlspecialchars($settings['cert_signature_title']); ?>">
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Primary Color</label>
                                        <div class="input-group">
                                            <input type="color" class="form-control form-control-color"
                                                name="cert_primary_color"
                                                value="<?php echo htmlspecialchars($settings['cert_primary_color']); ?>"
                                                title="Choose your color">
                                            <input type="text" class="form-control"
                                                value="<?php echo htmlspecialchars($settings['cert_primary_color']); ?>"
                                                readonly>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Secondary Color</label>
                                        <div class="input-group">
                                            <input type="color" class="form-control form-control-color"
                                                name="cert_secondary_color"
                                                value="<?php echo htmlspecialchars($settings['cert_secondary_color']); ?>"
                                                title="Choose your color">
                                            <input type="text" class="form-control"
                                                value="<?php echo htmlspecialchars($settings['cert_secondary_color']); ?>"
                                                readonly>
                                        </div>
                                    </div>
                                </div>

                                <div class="d-grid mt-4">
                                    <button type="submit" class="btn btn-primary btn-lg">
                                        <i class="fas fa-save me-2"></i>Save Configuration
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Live Preview -->
                    <div class="col-lg-6">
                        <div class="content-card sticky-top" style="top: 20px;">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h4 class="mb-0">Live Preview</h4>
                                <button type="button" class="btn btn-sm btn-outline-secondary"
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
            // In a real app, we might POST the current form data to a preview endpoint.
            // For simplicity, we'll reload the iframe which pulls saved settings,
            // or we could use JS to inject values into the iframe if it's same-origin.
            // Since we save on submit, the user needs to save to see changes permanently,
            // but we can try to simulate it or just ask them to save.

            // To make it truly "live" without saving, we'd need to POST to the iframe.
            const form = document.getElementById('certForm');
            const formData = new FormData(form);

            // Construct a query string for preview (limited length, so POST is better but iframe src is GET)
            // Let's just rely on "Save" for now or use a simple refresh.
            document.getElementById('previewFrame').contentWindow.location.reload();
        }
    </script>
</body>

</html>