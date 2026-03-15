<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';

$website_title = getWebsiteTitle();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Function to get setting value
function getSetting($key, $default = '')
{
    global $conn;
    $stmt = $conn->prepare("SELECT setting_value FROM site_settings WHERE setting_key = ?");
    $stmt->bind_param("s", $key);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        return $result->fetch_assoc()['setting_value'];
    }
    return $default;
}

// Function to save setting
function saveSetting($key, $value)
{
    global $conn;
    $stmt = $conn->prepare("INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
    $stmt->bind_param("ss", $key, $value);
    return $stmt->execute();
}

$error = '';
$success = '';

// Default configurations
$defaults = [
    'groq' => ['provider' => 'groq', 'api_key' => '', 'llm' => 'llama-3.3-70b-versatile'],
    'openai' => ['provider' => 'openai', 'api_key' => '', 'llm' => 'gpt-3.5-turbo'],
    'gemini' => ['provider' => 'gemini', 'api_key' => '', 'llm' => 'gemini-pro'],
    'openrouter' => ['provider' => 'openrouter', 'api_key' => '', 'llm' => 'meta-llama/llama-3.1-8b-instruct:free']
];

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $active_provider = $_POST['active_provider'] ?? 'groq';
    
    // Save Active Provider
    if (saveSetting('active_ai_api', 'ai_config_' . $active_provider)) {
        $success = "Settings updated successfully!";
    } else {
        $error = "Failed to update active provider.";
    }

    // Save Groq Config
    $groq_config = [
        'provider' => 'groq',
        'api_key' => trim($_POST['groq_api_key']),
        'llm' => trim($_POST['groq_model'])
    ];
    saveSetting('ai_config_groq', json_encode($groq_config));

    // Save OpenAI Config
    $openai_config = [
        'provider' => 'openai',
        'api_key' => trim($_POST['openai_api_key']),
        'llm' => trim($_POST['openai_model'])
    ];
    saveSetting('ai_config_openai', json_encode($openai_config));

    // Save Gemini Config
    $gemini_config = [
        'provider' => 'gemini',
        'api_key' => trim($_POST['gemini_api_key']),
        'llm' => trim($_POST['gemini_model'])
    ];
    saveSetting('ai_config_gemini', json_encode($gemini_config));

    // Save OpenRouter Config
    $openrouter_config = [
        'provider' => 'openrouter',
        'api_key' => trim($_POST['openrouter_api_key']),
        'llm' => trim($_POST['openrouter_model'])
    ];
    saveSetting('ai_config_openrouter', json_encode($openrouter_config));
}

// Get Current Settings
$active_api_key = getSetting('active_ai_api', 'ai_config_groq');
$active_provider = str_replace('ai_config_', '', $active_api_key);

$configs = [];
foreach (['groq', 'openai', 'gemini', 'openrouter'] as $p) {
    $json = getSetting('ai_config_' . $p);
    $configs[$p] = $json ? json_decode($json, true) : $defaults[$p];
}

// Provider metadata for display
$provider_meta = [
    'groq' => ['label' => 'Groq', 'desc' => 'Ultra-fast inference', 'icon' => 'fas fa-bolt', 'color' => '#f97316', 'bg' => '#fff7ed', 'badge' => 'Recommended'],
    'openai' => ['label' => 'OpenAI', 'desc' => 'GPT models', 'icon' => 'fas fa-brain', 'color' => '#10b981', 'bg' => '#ecfdf5', 'badge' => ''],
    'gemini' => ['label' => 'Google Gemini', 'desc' => 'Google AI', 'icon' => 'fas fa-gem', 'color' => '#3b82f6', 'bg' => '#eff6ff', 'badge' => ''],
    'openrouter' => ['label' => 'OpenRouter', 'desc' => 'Multi-provider', 'icon' => 'fas fa-route', 'color' => '#8b5cf6', 'bg' => '#f5f3ff', 'badge' => 'Free Tier']
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI API Settings - <?php echo htmlspecialchars($website_title); ?></title>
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

        /* Content Card */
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

        /* Provider Cards */
        .provider-card {
            border: 2px solid #e2e8f0;
            border-radius: 14px;
            padding: 1.25rem;
            cursor: pointer;
            transition: all 0.2s ease;
            background: white;
            position: relative;
        }
        .provider-card:hover {
            border-color: #94a3b8;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }
        .provider-card.active {
            border-color: #2563eb;
            background: #eff6ff;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
        }
        .provider-card .provider-icon {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            margin-bottom: 0.75rem;
        }
        .provider-card .provider-name {
            font-size: 0.9rem;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 0.15rem;
        }
        .provider-card .provider-desc {
            font-size: 0.72rem;
            color: #94a3b8;
        }
        .provider-card .check-icon {
            position: absolute;
            top: 0.75rem;
            right: 0.75rem;
            width: 22px;
            height: 22px;
            border-radius: 50%;
            background: #2563eb;
            color: white;
            display: none;
            align-items: center;
            justify-content: center;
            font-size: 0.65rem;
        }
        .provider-card.active .check-icon {
            display: flex;
        }
        .provider-card .badge-tag {
            font-size: 0.62rem;
            font-weight: 700;
            padding: 0.15rem 0.5rem;
            border-radius: 5px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            display: inline-block;
            margin-top: 0.5rem;
        }

        /* Hidden radio */
        .provider-card input[type="radio"] {
            position: absolute;
            opacity: 0;
            width: 0;
            height: 0;
        }

        /* Tab overrides */
        .config-tabs {
            border-bottom: 2px solid #e2e8f0;
            gap: 0.25rem;
        }
        .config-tabs .nav-link {
            border: none;
            border-bottom: 2px solid transparent;
            color: #64748b;
            font-weight: 600;
            font-size: 0.82rem;
            padding: 0.6rem 1rem;
            border-radius: 0;
            margin-bottom: -2px;
            transition: all 0.2s;
        }
        .config-tabs .nav-link:hover {
            color: #1e293b;
            background: transparent;
        }
        .config-tabs .nav-link.active {
            color: #2563eb;
            border-bottom-color: #2563eb;
            background: transparent;
        }

        /* Config fields */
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

        /* API key field with toggle */
        .api-key-wrapper {
            position: relative;
        }
        .api-key-wrapper .toggle-visibility {
            position: absolute;
            right: 0.75rem;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #94a3b8;
            cursor: pointer;
            padding: 0.25rem;
            font-size: 0.85rem;
            transition: color 0.2s;
        }
        .api-key-wrapper .toggle-visibility:hover {
            color: #475569;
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
                            <i class="fas fa-robot me-2" style="color: #64748b;"></i>AI API Settings
                        </h1>
                        <p class="text-muted mb-0" style="font-size: 0.9rem;">Configure AI providers and API keys for question generation</p>
                    </div>
                    <a href="index.php" class="btn btn-outline-secondary rounded-pill px-3">
                        <i class="fas fa-arrow-left me-2"></i>Dashboard
                    </a>
                </div>

                <?php if ($success): ?>
                    <div class="alert alert-success py-3 rounded-3 border-0 shadow-sm d-flex align-items-center mb-4" role="alert">
                        <i class="fas fa-check-circle fs-4 me-3"></i>
                        <div><?php echo $success; ?></div>
                        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert alert-danger py-3 rounded-3 border-0 shadow-sm d-flex align-items-center mb-4" role="alert">
                        <i class="fas fa-exclamation-triangle fs-4 me-3"></i>
                        <div><?php echo $error; ?></div>
                        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <!-- Active Provider Selection -->
                    <div class="content-card">
                        <div class="section-title">
                            <span class="icon-box" style="background: #dbeafe; color: #2563eb;">
                                <i class="fas fa-check-circle"></i>
                            </span>
                            Active AI Provider
                        </div>
                        <div class="row g-3">
                            <?php foreach ($provider_meta as $key => $meta): ?>
                                <div class="col-md-3 col-sm-6">
                                    <label class="d-block">
                                        <div class="provider-card <?php echo $active_provider === $key ? 'active' : ''; ?>" onclick="selectProvider('<?php echo $key; ?>')">
                                            <div class="check-icon"><i class="fas fa-check"></i></div>
                                            <input class="form-check-input" type="radio" name="active_provider"
                                                id="provider_<?php echo $key; ?>" value="<?php echo $key; ?>"
                                                <?php echo $active_provider === $key ? 'checked' : ''; ?>>
                                            <div class="provider-icon" style="background: <?php echo $meta['bg']; ?>; color: <?php echo $meta['color']; ?>;">
                                                <i class="<?php echo $meta['icon']; ?>"></i>
                                            </div>
                                            <div class="provider-name"><?php echo $meta['label']; ?></div>
                                            <div class="provider-desc"><?php echo $meta['desc']; ?></div>
                                            <?php if ($meta['badge']): ?>
                                                <span class="badge-tag" style="background: <?php echo $meta['bg']; ?>; color: <?php echo $meta['color']; ?>;">
                                                    <?php echo $meta['badge']; ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Provider Configurations -->
                    <div class="content-card">
                        <div class="section-title">
                            <span class="icon-box" style="background: #f1f5f9; color: #475569;">
                                <i class="fas fa-sliders-h"></i>
                            </span>
                            Provider Configuration
                        </div>

                        <ul class="nav config-tabs mb-4" id="configTabs" role="tablist">
                            <?php $first = true; foreach ($provider_meta as $key => $meta): ?>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link <?php echo $first ? 'active' : ''; ?>"
                                        data-bs-toggle="tab" data-bs-target="#tab_<?php echo $key; ?>" type="button">
                                        <i class="<?php echo $meta['icon']; ?> me-1" style="color: <?php echo $meta['color']; ?>;"></i>
                                        <?php echo $meta['label']; ?>
                                        <?php if ($active_provider === $key): ?>
                                            <span class="badge rounded-pill" style="background: #dcfce7; color: #16a34a; font-size: 0.6rem; margin-left: 0.35rem;">ACTIVE</span>
                                        <?php endif; ?>
                                    </button>
                                </li>
                            <?php $first = false; endforeach; ?>
                        </ul>

                        <div class="tab-content">
                            <?php $first = true; foreach ($provider_meta as $key => $meta): ?>
                                <div class="tab-pane fade <?php echo $first ? 'show active' : ''; ?>" id="tab_<?php echo $key; ?>">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="config-field">
                                                <label class="form-label d-flex align-items-center gap-2">
                                                    <i class="fas fa-key" style="color: <?php echo $meta['color']; ?>;"></i>
                                                    API Key
                                                </label>
                                                <div class="api-key-wrapper">
                                                    <input type="password" class="form-control" name="<?php echo $key; ?>_api_key"
                                                        id="<?php echo $key; ?>_api_key"
                                                        value="<?php echo htmlspecialchars($configs[$key]['api_key'] ?? ''); ?>"
                                                        placeholder="Enter your <?php echo $meta['label']; ?> API key...">
                                                    <button type="button" class="toggle-visibility"
                                                        onclick="toggleKey('<?php echo $key; ?>_api_key')">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                </div>
                                                <?php if (!empty($configs[$key]['api_key'])): ?>
                                                    <div class="form-text text-success"><i class="fas fa-check-circle me-1"></i>API key is configured</div>
                                                <?php else: ?>
                                                    <div class="form-text text-warning"><i class="fas fa-exclamation-circle me-1"></i>No API key set</div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="config-field">
                                                <label class="form-label d-flex align-items-center gap-2">
                                                    <i class="fas fa-microchip" style="color: <?php echo $meta['color']; ?>;"></i>
                                                    Model
                                                </label>
                                                <input type="text" class="form-control" name="<?php echo $key; ?>_model"
                                                    value="<?php echo htmlspecialchars($configs[$key]['llm'] ?? $defaults[$key]['llm']); ?>">
                                                <div class="form-text">Default: <?php echo $defaults[$key]['llm']; ?></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php $first = false; endforeach; ?>
                        </div>
                    </div>

                    <!-- Save Button -->
                    <div class="text-end">
                        <button type="submit" class="btn-save">
                            <i class="fas fa-save me-2"></i>Save All Settings
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function selectProvider(key) {
            document.querySelectorAll('.provider-card').forEach(c => c.classList.remove('active'));
            const radio = document.getElementById('provider_' + key);
            radio.checked = true;
            radio.closest('.provider-card').classList.add('active');
        }

        function toggleKey(inputId) {
            const input = document.getElementById(inputId);
            const icon = input.nextElementSibling.querySelector('i');
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }

        // Auto-dismiss alerts
        setTimeout(() => {
            document.querySelectorAll('.alert-dismissible .btn-close').forEach(btn => btn.click());
        }, 5000);
    </script>
</body>
</html>
