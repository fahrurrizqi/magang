<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$success = '';
$error = '';

$providers = [
    'Groq' => ['llms' => ['llama3-8b-8192', 'llama3-70b-8192', 'mixtral-8x7b-32768', 'gemma-7b-it', 'gemma2-9b-it']],
    'Gemini' => ['llms' => ['gemini-1.5-flash', 'gemini-1.5-pro', 'gemini-pro']],
    'OpenAI' => ['llms' => ['gpt-3.5-turbo', 'gpt-4', 'gpt-4-turbo', 'gpt-4o', 'gpt-4o-mini']],
    'OpenRouter' => [
        'llms' => [
            'meta-llama/llama-3.1-8b-instruct:free',
            'mistralai/mistral-7b-instruct:free',
            'openai/gpt-4o-mini',
            'openai/gpt-5',
            'google/gemini-3-pro',
            'google/gemini-pro-1.5',
            'anthropic/claude-3.5-sonnet'
        ]
    ],
];

// Create settings table if it doesn't exist
$conn->query("CREATE TABLE IF NOT EXISTS site_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);");

// Handle save
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_api_settings') {
    $active = $_POST['active_api'] ?? '';
    foreach ($providers as $prov => $meta) {
        $key = $_POST[strtolower($prov) . '_key'] ?? '';
        $llm = $_POST[strtolower($prov) . '_llm'] ?? '';
        $setting_key = 'ai_api_' . strtolower($prov);
        $value = json_encode(['provider' => $prov, 'api_key' => $key, 'llm' => $llm]);
        $stmt = $conn->prepare("INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)");
        $stmt->bind_param("ss", $setting_key, $value);
        $stmt->execute();
    }
    // Set active
    $stmt = $conn->prepare("INSERT INTO site_settings (setting_key, setting_value) VALUES ('active_ai_api', ?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)");
    $stmt->bind_param("s", $active);
    $stmt->execute();
    $success = 'Settings saved!';
}

// Load current settings
$api_settings = [];
foreach ($providers as $prov => $meta) {
    $setting_key = 'ai_api_' . strtolower($prov);
    $row = $conn->query("SELECT setting_value FROM site_settings WHERE setting_key='$setting_key'")->fetch_assoc();
    $data = $row ? json_decode($row['setting_value'], true) : ['provider' => $prov, 'api_key' => '', 'llm' => $meta['llms'][0]];
    $api_settings[$prov] = $data;
}
$active_api = getSiteSetting('active_ai_api', '');
$website_title = getWebsiteTitle();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($website_title); ?> - AI API Settings</title>
    <?php echo getFaviconHTML(); ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../includes/modern-theme.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, var(--light-gray) 0%, var(--white) 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .admin-sidebar {
            background: linear-gradient(135deg, var(--maroon-primary) 0%, var(--maroon-secondary) 100%);
            color: white;
            min-height: 100vh;
            border-right: 3px solid var(--maroon-dark);
            box-shadow: 4px 0 15px rgba(128, 0, 32, 0.2);
        }

        .admin-sidebar .nav-link {
            color: rgba(255, 255, 255, 0.9);
            padding: 1rem 1.5rem;
            border-radius: 12px;
            margin: 0.25rem 0.75rem;
            transition: all 0.3s ease;
            border: 2px solid transparent;
            font-weight: 500;
        }

        .admin-sidebar .nav-link:hover {
            background: rgba(255, 255, 255, 0.15);
            color: white;
            transform: translateX(5px);
            border-color: rgba(255, 255, 255, 0.3);
        }

        .admin-sidebar .nav-link.active {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border-color: rgba(255, 255, 255, 0.5);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }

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

        .admin-header h1 {
            margin: 0;
            font-weight: bold;
            font-size: 2rem;
        }

        .content-card {
            background: var(--white);
            border: 2px solid var(--maroon-primary);
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow);
            transition: all 0.3s ease;
        }

        .content-card:hover {
            box-shadow: var(--shadow-hover);
        }

        .content-card h4 {
            color: var(--maroon-primary);
            font-weight: bold;
            margin-bottom: 1.5rem;
            padding-bottom: 0.75rem;
            border-bottom: 2px solid var(--border-gray);
        }

        .table-container {
            background: var(--white);
            border: 2px solid var(--maroon-primary);
            border-radius: 15px;
            overflow: hidden;
            box-shadow: var(--shadow);
        }

        .table thead th {
            background: linear-gradient(135deg, var(--maroon-primary) 0%, var(--maroon-secondary) 100%);
            color: white;
            border: none;
            padding: 1.25rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .table tbody td {
            padding: 1.25rem;
            border-bottom: 1px solid var(--border-gray);
            vertical-align: middle;
        }

        .table tbody tr:hover {
            background: rgba(128, 0, 32, 0.05);
        }

        .form-switch .form-check-input {
            width: 3em;
            height: 1.5em;
        }

        .btn-test {
            background: linear-gradient(135deg, #28a745, #20c997);
            border: 2px solid #28a745;
            color: white;
            padding: 0.5rem 1rem;
            font-size: 0.875rem;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-test:hover {
            background: linear-gradient(135deg, #218838, #1e7e34);
            border-color: #1e7e34;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(40, 167, 69, 0.3);
        }

        .connection-status {
            font-size: 0.875rem;
            margin-top: 0.5rem;
            max-width: 200px;
            word-wrap: break-word;
            padding: 0.5rem;
            border-radius: 8px;
            font-weight: 500;
        }

        .status-success {
            color: #155724;
            background: rgba(40, 167, 69, 0.1);
            border: 1px solid rgba(40, 167, 69, 0.2);
        }

        .status-error {
            color: var(--maroon-primary);
            background: rgba(128, 0, 32, 0.1);
            border: 1px solid rgba(128, 0, 32, 0.2);
        }

        .status-testing {
            color: #856404;
            background: rgba(255, 193, 7, 0.1);
            border: 1px solid rgba(255, 193, 7, 0.2);
        }

        .api-info {
            font-size: 0.75rem;
            color: #6c757d;
            margin-top: 0.25rem;
            font-style: italic;
        }

        .provider-name {
            color: var(--maroon-primary);
            font-weight: bold;
            font-size: 1.1rem;
        }

        .info-card {
            background: linear-gradient(135deg, rgba(128, 0, 32, 0.05) 0%, rgba(160, 0, 42, 0.05) 100%);
            border: 2px solid var(--maroon-primary);
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .info-card h6 {
            color: var(--maroon-primary);
            font-weight: bold;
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
                        <div class="text-end">
                            <a href="settings.php" class="btn btn-light">
                                <i class="fas fa-arrow-left me-2"></i>Back to Settings
                            </a>
                        </div>
                    </div>
                </div>

                <div class="info-card">
                    <h6><i class="fas fa-info-circle me-2"></i>API Configuration Guide:</h6>
                    <ul class="mb-0">
                        <li><strong>OpenAI:</strong> Get API key from <a href="https://platform.openai.com/api-keys"
                                target="_blank" class="text-maroon">OpenAI Platform</a></li>
                        <li><strong>Gemini:</strong> Get API key from <a href="https://aistudio.google.com/app/apikey"
                                target="_blank" class="text-maroon">Google AI Studio</a></li>
                        <li><strong>Groq:</strong> Get API key from <a href="https://console.groq.com/keys"
                                target="_blank" class="text-maroon">Groq Console</a></li>
                        <li><strong>OpenRouter:</strong> Get API key from <a href="https://openrouter.ai/keys"
                                target="_blank" class="text-maroon">OpenRouter</a></li>
                    </ul>
                </div>

                <?php if ($success): ?>
                    <div class="alert alert-success"> <?php echo $success; ?> </div>
                <?php endif; ?>

                <form method="POST">
                    <input type="hidden" name="action" value="save_api_settings">
                    <div class="content-card mb-4">
                        <h4><i class="fas fa-list me-2"></i>API Providers</h4>
                        <div class="table-container">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th>Provider</th>
                                            <th>API Key</th>
                                            <th>LLM/Model</th>
                                            <th>Test Connection</th>
                                            <th>Active</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($providers as $prov => $meta): ?>
                                            <tr>
                                                <td>
                                                    <div class="provider-name"><?php echo $prov; ?></div>
                                                    <div class="api-info">
                                                        <?php
                                                        switch ($prov) {
                                                            case 'OpenAI':
                                                                echo 'ChatGPT API';
                                                                break;
                                                            case 'Gemini':
                                                                echo 'Google AI';
                                                                break;
                                                            case 'Groq':
                                                                echo 'Fast AI Inference';
                                                                break;
                                                            case 'OpenRouter':
                                                                echo 'Multi-model API';
                                                                break;
                                                        }
                                                        ?>
                                                    </div>
                                                </td>
                                                <td style="min-width:200px;">
                                                    <input type="password" class="form-control"
                                                        name="<?php echo strtolower($prov); ?>_key"
                                                        id="<?php echo strtolower($prov); ?>_key"
                                                        value="<?php echo htmlspecialchars($api_settings[$prov]['api_key']); ?>"
                                                        placeholder="Enter API key...">
                                                </td>
                                                <td style="min-width:180px;">
                                                    <?php if ($prov === 'OpenRouter'): ?>
                                                        <input type="text" class="form-control"
                                                            name="<?php echo strtolower($prov); ?>_llm"
                                                            id="<?php echo strtolower($prov); ?>_llm"
                                                            value="<?php echo htmlspecialchars($api_settings[$prov]['llm']); ?>"
                                                            placeholder="e.g. google/gemini-3-flash-preview">
                                                    <?php else: ?>
                                                        <select class="form-select" name="<?php echo strtolower($prov); ?>_llm"
                                                            id="<?php echo strtolower($prov); ?>_llm">
                                                            <?php foreach ($meta['llms'] as $llm): ?>
                                                                <option value="<?php echo $llm; ?>" <?php if ($api_settings[$prov]['llm'] == $llm)
                                                                       echo 'selected'; ?>>
                                                                    <?php echo $llm; ?>
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    <?php endif; ?>
                                                </td>
                                                <td style="min-width:150px;">
                                                    <button type="button" class="btn btn-test btn-sm"
                                                        onclick="testConnection('<?php echo strtolower($prov); ?>')"
                                                        id="test_<?php echo strtolower($prov); ?>">
                                                        <i class="fas fa-plug me-1"></i>Test
                                                    </button>
                                                    <div class="connection-status"
                                                        id="status_<?php echo strtolower($prov); ?>"></div>
                                                </td>
                                                <td class="text-center">
                                                    <div class="form-check form-switch">
                                                        <input class="form-check-input" type="radio" name="active_api"
                                                            value="ai_api_<?php echo strtolower($prov); ?>"
                                                            id="switch_<?php echo strtolower($prov); ?>" <?php if ($active_api == 'ai_api_' . strtolower($prov))
                                                                   echo 'checked'; ?>
                                                            required>
                                                        <label class="form-check-label"
                                                            for="switch_<?php echo strtolower($prov); ?>">
                                                            <span
                                                                class="ms-1"><?php echo ($active_api == 'ai_api_' . strtolower($prov)) ? 'ON' : 'OFF'; ?></span>
                                                        </label>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="mt-3">
                            <button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Save
                                Settings</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function testConnection(provider) {
            const btn = document.getElementById('test_' + provider);
            const status = document.getElementById('status_' + provider);
            const apiKey = document.getElementById(provider + '_key').value;
            const llm = document.getElementById(provider + '_llm').value;

            if (!apiKey.trim()) {
                status.innerHTML = '<i class="fas fa-exclamation-triangle"></i> API Key required';
                status.className = 'connection-status status-error';
                return;
            }

            // Update button state
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Testing...';
            status.innerHTML = '<i class="fas fa-clock"></i> Testing connection...';
            status.className = 'connection-status status-testing';

            // Make AJAX request to test connection
            fetch('ajax_test_api_connection.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'provider=' + encodeURIComponent(provider) +
                    '&api_key=' + encodeURIComponent(apiKey) +
                    '&llm=' + encodeURIComponent(llm)
            })
                .then(response => response.json())
                .then(data => {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-plug me-1"></i>Test';

                    if (data.success) {
                        status.innerHTML = '<i class="fas fa-check-circle"></i> ' + data.message;
                        status.className = 'connection-status status-success';
                        if (data.response_preview) {
                            status.innerHTML += '<br><small>' + data.response_preview + '</small>';
                        }
                    } else {
                        status.innerHTML = '<i class="fas fa-times-circle"></i> ' + (data.error || 'Connection failed');
                        status.className = 'connection-status status-error';
                    }
                })
                .catch(error => {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-plug me-1"></i>Test';
                    status.innerHTML = '<i class="fas fa-times-circle"></i> Network error: ' + error.message;
                    status.className = 'connection-status status-error';
                });
        }

        // Show/hide API keys
        document.addEventListener('DOMContentLoaded', function () {
            const apiKeyInputs = document.querySelectorAll('input[type="password"]');
            apiKeyInputs.forEach(input => {
                const toggleBtn = document.createElement('button');
                toggleBtn.type = 'button';
                toggleBtn.className = 'btn btn-outline-secondary btn-sm ms-2';
                toggleBtn.innerHTML = '<i class="fas fa-eye"></i>';
                toggleBtn.onclick = function () {
                    if (input.type === 'password') {
                        input.type = 'text';
                        toggleBtn.innerHTML = '<i class="fas fa-eye-slash"></i>';
                    } else {
                        input.type = 'password';
                        toggleBtn.innerHTML = '<i class="fas fa-eye"></i>';
                    }
                };
                input.parentNode.appendChild(toggleBtn);
            });
        });
    </script>
</body>

</html>