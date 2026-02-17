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
    <title><?php echo htmlspecialchars($website_title); ?> - Questions Factory Setup</title>
    <?php echo getFaviconHTML(); ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../includes/modern-theme.css" rel="stylesheet">
</head>
<body>
    <div class="container-fluid">
        <div class="row g-0">
            <?php include __DIR__ . '/includes/admin_sidebar.php'; ?>

            <div class="col-md-10 p-4">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h1 class="h3 mb-0">Questions Factory Setup</h1>
                    <a class="btn btn-outline-secondary btn-sm" href="questions_factory.php">
                        <i class="fa-solid fa-flask"></i> Back to Questions Factory
                    </a>
                </div>

                <div class="alert alert-info">
                    <div class="fw-semibold mb-1">Why this page exists</div>
                    <div class="small">Because on Railway you said you can’t use a MySQL shell, so we run migrations from a web page.</div>
                </div>

                <div class="card mb-3">
                    <div class="card-header">Current status</div>
                    <div class="card-body">
                        <ul class="mb-0">
                            <li>
                                ai_question_drafts: 
                                <?php echo $checks['ai_question_drafts'] ? '<span class="text-success fw-semibold">OK</span>' : '<span class="text-danger fw-semibold">Missing</span>'; ?>
                            </li>
                            <li>
                                reference_questions: 
                                <?php echo $checks['reference_questions'] ? '<span class="text-success fw-semibold">OK</span>' : '<span class="text-danger fw-semibold">Missing</span>'; ?>
                            </li>
                        </ul>
                    </div>
                </div>

                <?php foreach ($messages as $m): ?>
                    <div class="alert alert-<?php echo htmlspecialchars($m['type']); ?>">
                        <div><?php echo htmlspecialchars($m['text']); ?></div>

                        <?php if (!empty($m['log']) && is_array($m['log'])): ?>
                            <details class="mt-2">
                                <summary>Show log</summary>
                                <pre class="mt-2 mb-0" style="white-space: pre-wrap;"><?php echo htmlspecialchars(implode("\n", $m['log'])); ?></pre>
                            </details>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>

                <div class="card mb-3">
                    <div class="card-header">Run required migrations</div>
                    <div class="card-body">
                        <form method="post" class="row g-2 align-items-end">
                            <input type="hidden" name="action" value="run_migration" />
                            <div class="col-md-6">
                                <label class="form-label">Migration</label>
                                <select class="form-select" name="file" required>
                                    <?php foreach ($migrations as $file => $label): ?>
                                        <option value="<?php echo htmlspecialchars($file); ?>"><?php echo htmlspecialchars($label); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <button class="btn btn-primary" type="submit">
                                    <i class="fa-solid fa-play"></i> Run
                                </button>
                                <a class="btn btn-outline-secondary" href="run_migration.php?file=create_ai_question_drafts.sql">Run via runner</a>
                            </div>
                        </form>
                        <div class="text-muted small mt-2">Tip: run <code>create_ai_question_drafts.sql</code> then <code>create_reference_questions.sql</code>.</div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">Seed minimal reference questions</div>
                    <div class="card-body">
                        <form method="post" target="_blank" class="d-flex gap-2 flex-wrap">
                            <input type="hidden" name="action" value="seed_reference_examples" />
                            <button class="btn btn-outline-success" type="submit">
                                <i class="fa-solid fa-seedling"></i> Seed examples
                            </button>
                            <a class="btn btn-outline-secondary" href="../migrations/seed_reference_questions.php" target="_blank" rel="noopener noreferrer">
                                Open seeder page
                            </a>
                        </form>
                        <div class="text-muted small mt-2">This seeds original example questions (safe), not PDF-imported content.</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
