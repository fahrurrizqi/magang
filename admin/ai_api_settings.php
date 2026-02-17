<?php
session_start();
require_once '../includes/config.php';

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
    'openrouter' => ['provider' => 'openrouter', 'api_key' => '', 'llm' => 'meta-llama/llama-3.1-8b-instruct:free'],
    'custom' => ['provider' => 'custom', 'api_key' => '', 'llm' => '', 'base_url' => '']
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

    // Save Custom Config
    $custom_config = [
        'provider' => 'custom',
        'api_key' => trim($_POST['custom_api_key']),
        'llm' => trim($_POST['custom_model']),
        'base_url' => trim($_POST['custom_base_url'])
    ];
    saveSetting('ai_config_custom', json_encode($custom_config));
}

// Get Current Settings
$active_api_key = getSetting('active_ai_api', 'ai_config_groq');
$active_provider = str_replace('ai_config_', '', $active_api_key);

$configs = [];
foreach (['groq', 'openai', 'gemini', 'openrouter', 'custom'] as $p) {
    $json = getSetting('ai_config_' . $p);
    $configs[$p] = $json ? json_decode($json, true) : $defaults[$p];
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI API Settings - TOEFL ITP System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../includes/modern-theme.css" rel="stylesheet">
    <style>
        .admin-content {
            background: var(--white);
            min-height: 100vh;
            padding: 2rem;
        }
        .admin-header {
            background: linear-gradient(135deg, var(--maroon-primary) 0%, var(--maroon-secondary) 100%);
            color: white;
            padding: 1.5rem 2rem;
            margin: -2rem -2rem 2rem -2rem;
            border-radius: 13px 13px 0 0;
            border-bottom: 3px solid var(--maroon-dark);
        }
        .content-card {
            background: var(--white);
            border: 2px solid var(--maroon-primary);
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow);
        }
        .provider-card {
            border: 1px solid #ddd;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
        }
        .provider-card.active {
            border-color: var(--maroon-primary);
            background-color: rgba(128, 0, 32, 0.05);
            border-width: 2px;
        }
        .form-label {
            font-weight: 600;
            color: var(--dark-gray);
        }
    </style>
</head>
<body>
    <div class="container-fluid p-0">
        <div class="row g-0">
            <?php include 'sidebar.php'; ?>

            <div class="col-md-9 col-lg-10 admin-content">
                <div class="admin-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h1><i class="fas fa-robot me-3"></i>AI API Settings</h1>
                        <a href="index.php" class="btn btn-light">
                            <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                        </a>
                    </div>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="row">
                        <!-- Active Provider Selection -->
                        <div class="col-12 mb-4">
                            <div class="content-card">
                                <h4 class="mb-4 text-maroon"><i class="fas fa-check-circle me-2"></i>Active AI Provider</h4>
                                <div class="row">
                                    <?php 
                                    $providers = [
                                        'groq' => 'Groq (Recommended)',
                                        'openai' => 'OpenAI',
                                        'gemini' => 'Google Gemini',
                                        'openrouter' => 'OpenRouter',
                                        'custom' => 'Custom / Local LLM'
                                    ];
                                    foreach ($providers as $key => $label): 
                                    ?>
                                    <div class="col-md-4 col-sm-6 mb-3">
                                        <div class="form-check provider-card <?php echo $active_provider === $key ? 'active' : ''; ?>">
                                            <input class="form-check-input" type="radio" name="active_provider" 
                                                id="provider_<?php echo $key; ?>" value="<?php echo $key; ?>" 
                                                <?php echo $active_provider === $key ? 'checked' : ''; ?>
                                                onchange="highlightActive(this)">
                                            <label class="form-check-label w-100 stretched-link" for="provider_<?php echo $key; ?>">
                                                <strong><?php echo $label; ?></strong>
                                            </label>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Provider Configurations -->
                        <div class="col-12">
                            <div class="content-card">
                                <h4 class="mb-4 text-maroon"><i class="fas fa-sliders-h me-2"></i>Provider Configuration</h4>
                                
                                <ul class="nav nav-tabs mb-4" id="configTabs" role="tablist">
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#groq" type="button">Groq</button>
                                    </li>
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#openai" type="button">OpenAI</button>
                                    </li>
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#gemini" type="button">Gemini</button>
                                    </li>
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#openrouter" type="button">OpenRouter</button>
                                    </li>
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#custom" type="button">Custom</button>
                                    </li>
                                </ul>

                                <div class="tab-content">
                                    <!-- Groq -->
                                    <div class="tab-pane fade show active" id="groq">
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">API Key</label>
                                                <input type="password" class="form-control" name="groq_api_key" value="<?php echo htmlspecialchars($configs['groq']['api_key'] ?? ''); ?>">
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Model</label>
                                                <input type="text" class="form-control" name="groq_model" value="<?php echo htmlspecialchars($configs['groq']['llm'] ?? 'llama-3.3-70b-versatile'); ?>">
                                                <div class="form-text">e.g., llama-3.3-70b-versatile</div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- OpenAI -->
                                    <div class="tab-pane fade" id="openai">
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">API Key</label>
                                                <input type="password" class="form-control" name="openai_api_key" value="<?php echo htmlspecialchars($configs['openai']['api_key'] ?? ''); ?>">
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Model</label>
                                                <input type="text" class="form-control" name="openai_model" value="<?php echo htmlspecialchars($configs['openai']['llm'] ?? 'gpt-3.5-turbo'); ?>">
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Gemini -->
                                    <div class="tab-pane fade" id="gemini">
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">API Key</label>
                                                <input type="password" class="form-control" name="gemini_api_key" value="<?php echo htmlspecialchars($configs['gemini']['api_key'] ?? ''); ?>">
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Model</label>
                                                <input type="text" class="form-control" name="gemini_model" value="<?php echo htmlspecialchars($configs['gemini']['llm'] ?? 'gemini-pro'); ?>">
                                            </div>
                                        </div>
                                    </div>

                                    <!-- OpenRouter -->
                                    <div class="tab-pane fade" id="openrouter">
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">API Key</label>
                                                <input type="password" class="form-control" name="openrouter_api_key" value="<?php echo htmlspecialchars($configs['openrouter']['api_key'] ?? ''); ?>">
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Model</label>
                                                <input type="text" class="form-control" name="openrouter_model" value="<?php echo htmlspecialchars($configs['openrouter']['llm'] ?? 'meta-llama/llama-3.1-8b-instruct:free'); ?>">
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Custom -->
                                    <div class="tab-pane fade" id="custom">
                                        <div class="alert alert-info">
                                            <i class="fas fa-info-circle me-2"></i> Use this for local LLMs (LM Studio, Ollama) or other OpenAI-compatible APIs.
                                        </div>
                                        <div class="row">
                                            <div class="col-md-12 mb-3">
                                                <label class="form-label">Base URL</label>
                                                <input type="text" class="form-control" name="custom_base_url" placeholder="http://localhost:1234/v1" value="<?php echo htmlspecialchars($configs['custom']['base_url'] ?? ''); ?>">
                                                <div class="form-text">e.g., http://localhost:1234/v1 or https://api.deepseek.com/v1</div>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">API Key</label>
                                                <input type="password" class="form-control" name="custom_api_key" value="<?php echo htmlspecialchars($configs['custom']['api_key'] ?? ''); ?>" placeholder="Optional for some local LLMs">
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Model Name</label>
                                                <input type="text" class="form-control" name="custom_model" value="<?php echo htmlspecialchars($configs['custom']['llm'] ?? ''); ?>" placeholder="e.g., local-model">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary btn-lg w-100">
                                <i class="fas fa-save me-2"></i>Save All Settings
                            </button>
                        </div>
                    </div>
                </form>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function highlightActive(radio) {
            document.querySelectorAll('.provider-card').forEach(c => c.classList.remove('active'));
            if (radio.checked) {
                radio.closest('.provider-card').classList.add('active');
            }
        }
    </script>
</body>
</html>
