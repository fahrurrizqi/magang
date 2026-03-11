<?php
/**
 * Questions Factory Setup
 *
 * Purpose:
 * - Run the required DB migrations from a web page (Railway-friendly)
 * - Optionally seed minimal reference questions
 *
 * Safe-by-default:
 * - Admin-only
 * - Allowlisted SQL files in /migrations
 */

session_start();

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/settings.php';
require_once __DIR__ . '/includes/admin_config.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$website_title = getWebsiteTitle();

$migrations = [
    'create_ai_question_drafts.sql' => 'Create ai_question_drafts table (required)',
    'create_reference_questions.sql' => 'Create reference_questions table (required)',
    'add_published_at_column.sql' => 'Add published_at column (fix)',
    'add_quality_scores_column.sql' => 'Add quality_scores column (fix)',
    'add_validation_result_column.sql' => 'Add validation_result column (fix)',
    'add_updated_at_column.sql' => 'Add updated_at column (fix)',
    'fix_status_column.sql' => 'Fix status column ENUM (fix)',
    'fix_created_by_column.sql' => 'Fix created_by column (fix)',
];

$messages = [];

function runSqlFile(mysqli $conn, string $filePath): array
{
    $sql = file_get_contents($filePath);
    if ($sql === false) {
        return ['ok' => false, 'success' => 0, 'errors' => 1, 'log' => ['Failed to read SQL file']];
    }

    // Remove line comments that start with --
    $lines = explode("\n", $sql);
    $cleanSql = '';
    foreach ($lines as $line) {
        $trim = trim($line);
        if ($trim !== '' && strpos($trim, '--') !== 0) {
            $cleanSql .= $line . "\n";
        }
    }

    $queries = explode(';', $cleanSql);
    $success = 0;
    $errors = 0;
    $log = [];

    foreach ($queries as $query) {
        $query = trim($query);
        if ($query === '') {
            continue;
        }

        $preview = substr(preg_replace('/\s+/', ' ', $query), 0, 140);
        $ok = $conn->query($query);
        if ($ok === true) {
            $success++;
            $log[] = "[OK] {$preview}";
            continue;
        }

        $err = (string) $conn->error;
        // Treat common idempotent errors as warnings.
        $idempotent = (
            stripos($err, 'Duplicate column') !== false ||
            stripos($err, 'Duplicate key name') !== false ||
            stripos($err, 'already exists') !== false
        );
        if ($idempotent) {
            $log[] = "[SKIP] {$preview} | {$err}";
            continue;
        }

        $errors++;
        $log[] = "[ERR] {$preview} | {$err}";
    }

    return ['ok' => $errors === 0, 'success' => $success, 'errors' => $errors, 'log' => $log];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'run_migration') {
        $file = (string) ($_POST['file'] ?? '');
        if (!array_key_exists($file, $migrations)) {
            $messages[] = ['type' => 'danger', 'text' => 'Invalid migration selection.'];
        } else {
            $path = __DIR__ . '/../migrations/' . basename($file);
            if (!file_exists($path)) {
                $messages[] = ['type' => 'danger', 'text' => 'Migration file missing on disk: ' . htmlspecialchars($file)];
            } else {
                $result = runSqlFile($conn, $path);
                $messages[] = [
                    'type' => $result['ok'] ? 'success' : 'danger',
                    'text' => "Ran {$file}: {$result['success']} queries OK, {$result['errors']} errors.",
                    'log' => $result['log'],
                ];
            }
        }
    }

    if ($action === 'seed_reference_examples') {
        // Do NOT include the seeder here.
        // The seeder intentionally exits and renders its own HTML page.
        // Redirect to it instead (Railway-friendly, avoids partial output issues).
        header('Location: ../migrations/seed_reference_questions.php');
        exit;
    }
}

// Check current DB readiness
$checks = [
    'ai_question_drafts' => $conn->query("SHOW TABLES LIKE 'ai_question_drafts'")?->num_rows > 0,
    'reference_questions' => $conn->query("SHOW TABLES LIKE 'reference_questions'")?->num_rows > 0,
];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Factory Setup - <?php echo htmlspecialchars($website_title); ?></title>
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
            .main-content {
                margin-left: 0;
                padding: 1rem;
                padding-top: 5rem;
            }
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

        .status-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.85rem 1rem;
            border-radius: 10px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            margin-bottom: 0.5rem;
            transition: all 0.2s;
        }
        .status-item:hover {
            border-color: #cbd5e1;
        }
        .status-item .table-name {
            font-family: 'SF Mono', 'Fira Code', monospace;
            font-size: 0.85rem;
            font-weight: 600;
            color: #334155;
        }
        .status-badge {
            font-size: 0.75rem;
            font-weight: 700;
            padding: 0.3rem 0.8rem;
            border-radius: 999px;
            letter-spacing: 0.03em;
        }
        .status-badge.ok {
            background: #dcfce7;
            color: #16a34a;
        }
        .status-badge.missing {
            background: #fee2e2;
            color: #dc2626;
        }

        .info-banner {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            color: #94a3b8;
            border-radius: 12px;
            padding: 1.25rem 1.5rem;
            margin-bottom: 1.5rem;
            font-size: 0.85rem;
            line-height: 1.6;
            border: 1px solid #334155;
        }
        .info-banner strong {
            color: #e2e8f0;
        }
        .info-banner i {
            color: #60a5fa;
        }

        .migration-item {
            padding: 0.75rem 1rem;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            transition: all 0.2s;
        }
        .migration-item:hover {
            border-color: #93c5fd;
            background: #eff6ff;
        }
        .migration-item .migration-name {
            font-family: 'SF Mono', 'Fira Code', monospace;
            font-size: 0.8rem;
            color: #2563eb;
            font-weight: 600;
        }
        .migration-item .migration-desc {
            font-size: 0.8rem;
            color: #64748b;
        }

        .log-output {
            background: #0f172a;
            color: #94a3b8;
            padding: 1rem 1.25rem;
            border-radius: 10px;
            font-family: 'SF Mono', 'Fira Code', monospace;
            font-size: 0.78rem;
            line-height: 1.7;
            white-space: pre-wrap;
            max-height: 300px;
            overflow-y: auto;
            margin-top: 0.75rem;
        }
        .log-output .log-ok { color: #4ade80; }
        .log-output .log-skip { color: #facc15; }
        .log-output .log-err { color: #f87171; }

        .btn-run {
            background: linear-gradient(135deg, #2563eb, #3b82f6);
            color: white;
            border: none;
            padding: 0.5rem 1.25rem;
            border-radius: 999px;
            font-weight: 600;
            font-size: 0.85rem;
            transition: all 0.2s;
            box-shadow: 0 2px 8px rgba(37,99,235,0.25);
        }
        .btn-run:hover {
            background: linear-gradient(135deg, #1d4ed8, #2563eb);
            color: white;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(37,99,235,0.35);
        }

        .btn-seed {
            background: linear-gradient(135deg, #059669, #10b981);
            color: white;
            border: none;
            padding: 0.5rem 1.25rem;
            border-radius: 999px;
            font-weight: 600;
            font-size: 0.85rem;
            transition: all 0.2s;
            box-shadow: 0 2px 8px rgba(5,150,105,0.25);
        }
        .btn-seed:hover {
            background: linear-gradient(135deg, #047857, #059669);
            color: white;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(5,150,105,0.35);
        }

        .tip-text {
            color: #94a3b8;
            font-size: 0.78rem;
            margin-top: 0.75rem;
        }
        .tip-text code {
            background: #f1f5f9;
            color: #2563eb;
            padding: 0.15rem 0.4rem;
            border-radius: 4px;
            font-size: 0.78rem;
        }
    </style>
</head>
<body>
    <div class="container-fluid p-0">
        <div class="row g-0">
            <!-- Sidebar -->
            <?php include 'sidebar.php'; ?>

            <!-- Main Content -->
            <div class="col-md-10 offset-md-2 main-content">

                <!-- Header -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h1 class="fw-bold mb-1" style="color: #0f172a; font-size: 1.6rem;">
                            <i class="fas fa-cogs me-2 text-primary"></i>Factory Setup
                        </h1>
                        <p class="text-muted mb-0" style="font-size: 0.9rem;">Run database migrations and seed reference data</p>
                    </div>
                    <a href="questions_factory.php" class="btn btn-outline-secondary rounded-pill px-3">
                        <i class="fas fa-flask me-2"></i>Back to Factory
                    </a>
                </div>

                <!-- Info Banner -->
                <div class="info-banner">
                    <i class="fas fa-info-circle me-2"></i>
                    <strong>Why this page exists:</strong> Because on Railway you can't use a MySQL shell directly, this page lets you run migrations and seed data from the web interface.
                </div>

                <!-- Messages -->
                <?php foreach ($messages as $m): ?>
                    <div class="alert alert-<?php echo htmlspecialchars($m['type']); ?> py-3 rounded-3 border-0 shadow-sm d-flex align-items-start mb-3" role="alert">
                        <i class="fas fa-<?php echo $m['type'] === 'success' ? 'check-circle text-success' : 'exclamation-triangle text-danger'; ?> fs-5 me-3 mt-1"></i>
                        <div class="flex-grow-1">
                            <div class="fw-semibold"><?php echo htmlspecialchars($m['text']); ?></div>

                            <?php if (!empty($m['log']) && is_array($m['log'])): ?>
                                <details class="mt-2">
                                    <summary class="small fw-bold" style="cursor:pointer; color: #64748b;">Show execution log</summary>
                                    <div class="log-output"><?php
                                        foreach ($m['log'] as $logLine) {
                                            $escaped = htmlspecialchars($logLine);
                                            if (str_starts_with($logLine, '[OK]')) {
                                                echo '<span class="log-ok">' . $escaped . '</span>' . "\n";
                                            } elseif (str_starts_with($logLine, '[SKIP]')) {
                                                echo '<span class="log-skip">' . $escaped . '</span>' . "\n";
                                            } elseif (str_starts_with($logLine, '[ERR]')) {
                                                echo '<span class="log-err">' . $escaped . '</span>' . "\n";
                                            } else {
                                                echo $escaped . "\n";
                                            }
                                        }
                                    ?></div>
                                </details>
                            <?php endif; ?>
                        </div>
                        <button type="button" class="btn-close ms-2" data-bs-dismiss="alert"></button>
                    </div>
                <?php endforeach; ?>

                <div class="row g-4">
                    <!-- Left Column: Status + Migrations -->
                    <div class="col-lg-7">
                        <!-- Current Status -->
                        <div class="content-card">
                            <div class="section-title">
                                <i class="fas fa-heartbeat text-primary"></i>
                                Database Status
                            </div>

                            <div class="status-item">
                                <span class="table-name">ai_question_drafts</span>
                                <?php if ($checks['ai_question_drafts']): ?>
                                    <span class="status-badge ok"><i class="fas fa-check me-1"></i>Ready</span>
                                <?php else: ?>
                                    <span class="status-badge missing"><i class="fas fa-times me-1"></i>Missing</span>
                                <?php endif; ?>
                            </div>

                            <div class="status-item">
                                <span class="table-name">reference_questions</span>
                                <?php if ($checks['reference_questions']): ?>
                                    <span class="status-badge ok"><i class="fas fa-check me-1"></i>Ready</span>
                                <?php else: ?>
                                    <span class="status-badge missing"><i class="fas fa-times me-1"></i>Missing</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Run Migrations -->
                        <div class="content-card">
                            <div class="section-title">
                                <i class="fas fa-database text-warning"></i>
                                Run Migrations
                            </div>

                            <form method="post">
                                <input type="hidden" name="action" value="run_migration" />

                                <div class="mb-3">
                                    <label class="form-label small fw-bold text-muted">Select Migration</label>
                                    <select class="form-select" name="file" required>
                                        <?php foreach ($migrations as $file => $label): ?>
                                            <option value="<?php echo htmlspecialchars($file); ?>"><?php echo htmlspecialchars($label); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="d-flex gap-2 align-items-center">
                                    <button class="btn-run" type="submit">
                                        <i class="fas fa-play me-2"></i>Run Migration
                                    </button>
                                    <a class="btn btn-outline-secondary btn-sm rounded-pill px-3" href="run_migration.php?file=create_ai_question_drafts.sql">
                                        <i class="fas fa-external-link-alt me-1"></i>Run via runner
                                    </a>
                                </div>
                            </form>

                            <div class="tip-text">
                                <i class="fas fa-lightbulb me-1" style="color: #facc15;"></i>
                                Run <code>create_ai_question_drafts.sql</code> first, then <code>create_reference_questions.sql</code>.
                            </div>
                        </div>
                    </div>

                    <!-- Right Column: Seed + Available Migrations -->
                    <div class="col-lg-5">
                        <!-- Seed Section -->
                        <div class="content-card">
                            <div class="section-title">
                                <i class="fas fa-seedling text-success"></i>
                                Seed Reference Data
                            </div>
                            <p class="text-muted small mb-3">Seed original example questions (safe). This does not import PDF-imported content.</p>

                            <form method="post" target="_blank" class="d-flex flex-column gap-2">
                                <input type="hidden" name="action" value="seed_reference_examples" />
                                <button class="btn-seed w-100" type="submit">
                                    <i class="fas fa-seedling me-2"></i>Seed Examples
                                </button>
                                <a class="btn btn-outline-secondary btn-sm rounded-pill text-center" href="../migrations/seed_reference_questions.php" target="_blank" rel="noopener noreferrer">
                                    <i class="fas fa-external-link-alt me-1"></i>Open Seeder Page
                                </a>
                            </form>
                        </div>

                        <!-- Available Migrations List -->
                        <div class="content-card">
                            <div class="section-title">
                                <i class="fas fa-list-check text-info"></i>
                                Available Migrations
                            </div>

                            <?php foreach ($migrations as $file => $label): ?>
                                <div class="migration-item">
                                    <div>
                                        <div class="migration-name"><?php echo htmlspecialchars($file); ?></div>
                                        <div class="migration-desc"><?php echo htmlspecialchars($label); ?></div>
                                    </div>
                                    <?php
                                        $filePath = __DIR__ . '/../migrations/' . basename($file);
                                        $exists = file_exists($filePath);
                                    ?>
                                    <span class="status-badge <?php echo $exists ? 'ok' : 'missing'; ?>" style="white-space: nowrap;">
                                        <i class="fas fa-<?php echo $exists ? 'file-code' : 'exclamation-triangle'; ?> me-1"></i>
                                        <?php echo $exists ? 'Found' : 'Missing'; ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
