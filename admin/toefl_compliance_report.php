<?php
/**
 * TOEFL ITP Admin - Question Validator & Report
 * Shows compliance status and helps identify non-compliant questions
 */

session_start();
require_once '../includes/config.php';
require_once '../includes/toefl_question_templates.php';

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Get compliance statistics
function getComplianceStats($conn)
{
    $stats = [];

    // Listening compliance
    $result = $conn->query("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN toefl_compliant = 1 THEN 1 ELSE 0 END) as compliant,
            SUM(CASE WHEN toefl_compliant = 0 OR toefl_compliant IS NULL THEN 1 ELSE 0 END) as non_compliant
        FROM soal_listening
    ");
    $stats['listening'] = $result->fetch_assoc();
    $stats['listening']['percentage'] = $stats['listening']['total'] > 0
        ? round(($stats['listening']['compliant'] / $stats['listening']['total']) * 100, 1)
        : 0;

    // Structure compliance
    $result = $conn->query("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN toefl_compliant = 1 THEN 1 ELSE 0 END) as compliant,
            SUM(CASE WHEN toefl_compliant = 0 OR toefl_compliant IS NULL THEN 1 ELSE 0 END) as non_compliant
        FROM soal_structure
    ");
    $stats['structure'] = $result->fetch_assoc();
    $stats['structure']['percentage'] = $stats['structure']['total'] > 0
        ? round(($stats['structure']['compliant'] / $stats['structure']['total']) * 100, 1)
        : 0;

    // Reading compliance
    $result = $conn->query("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN toefl_compliant = 1 THEN 1 ELSE 0 END) as compliant,
            SUM(CASE WHEN toefl_compliant = 0 OR toefl_compliant IS NULL THEN 1 ELSE 0 END) as non_compliant
        FROM soal_reading
    ");
    $stats['reading'] = $result->fetch_assoc();
    $stats['reading']['percentage'] = $stats['reading']['total'] > 0
        ? round(($stats['reading']['compliant'] / $stats['reading']['total']) * 100, 1)
        : 0;

    // Audio statistics
    $result = $conn->query("
        SELECT 
            part_type,
            COUNT(*) as count,
            CASE 
                WHEN part_type = 'A' THEN 30
                WHEN part_type = 'B' THEN 3
                WHEN part_type = 'C' THEN 4
            END as required
        FROM audio_listening
        GROUP BY part_type
    ");
    $stats['audio'] = [];
    while ($row = $result->fetch_assoc()) {
        $stats['audio'][$row['part_type']] = $row;
        $stats['audio'][$row['part_type']]['needed'] = $row['required'] - $row['count'];
    }

    return $stats;
}

// Get problematic Part A questions
function getProblematicPartA($conn)
{
    $result = $conn->query("
        SELECT 
            al.id_audio,
            al.judul,
            COUNT(sl.id_soal) as question_count,
            GROUP_CONCAT(sl.id_soal) as question_ids
        FROM audio_listening al
        JOIN soal_listening sl ON al.id_audio = sl.id_audio
        WHERE al.part_type = 'A' OR al.tipe_part = 'A'
        GROUP BY al.id_audio
        HAVING question_count > 1
    ");

    $issues = [];
    while ($row = $result->fetch_assoc()) {
        $issues[] = $row;
    }

    return $issues;
}

// Get non-compliant questions
function getNonCompliantQuestions($conn, $section, $limit = 10)
{
    $table = "soal_" . $section;

    $result = $conn->query("
        SELECT * FROM {$table}
        WHERE toefl_compliant = 0 OR toefl_compliant IS NULL
        LIMIT {$limit}
    ");

    $questions = [];
    while ($row = $result->fetch_assoc()) {
        $questions[] = $row;
    }

    return $questions;
}

$stats = getComplianceStats($conn);
$part_a_issues = getProblematicPartA($conn);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TOEFL ITP Compliance Report</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .compliance-high {
            color: #28a745;
        }

        .compliance-medium {
            color: #ffc107;
        }

        .compliance-low {
            color: #dc3545;
        }

        .stat-card {
            border-left: 4px solid #007bff;
            transition: transform 0.2s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .issue-card {
            border-left: 4px solid #dc3545;
        }

        .progress-bar-animated {
            animation: progress-bar-stripes 1s linear infinite;
        }
    </style>
</head>

<body>
    <nav class="navbar navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-arrow-left me-2"></i> Back to Admin Dashboard
            </a>
            <span class="navbar-text text-white">
                TOEFL ITP Compliance Report
            </span>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row mb-4">
            <div class="col-12">
                <div class="alert alert-info">
                    <h5><i class="fas fa-info-circle"></i> TOEFL ITP Standard Requirements</h5>
                    <ul class="mb-0">
                        <li><strong>Listening Part A:</strong> 1 audio = 1 question (30 total)</li>
                        <li><strong>Listening Part B:</strong> 2-3 conversations, 3-4 questions each</li>
                        <li><strong>Listening Part C:</strong> 3-4 talks, 3-4 questions each</li>
                        <li><strong>Total Questions:</strong> 48 Listening + 40 Structure + 50 Reading = 138</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Compliance Overview -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card stat-card">
                    <div class="card-body">
                        <h5 class="card-title">
                            <i class="fas fa-headphones"></i> Listening Section
                        </h5>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span>Compliance:</span>
                            <span class="fs-4 <?php
                            echo $stats['listening']['percentage'] >= 80 ? 'compliance-high' :
                                ($stats['listening']['percentage'] >= 50 ? 'compliance-medium' : 'compliance-low');
                            ?>">
                                <?php echo $stats['listening']['percentage']; ?>%
                            </span>
                        </div>
                        <div class="progress mb-2">
                            <div class="progress-bar <?php echo $stats['listening']['percentage'] >= 80 ? 'bg-success' : 'bg-warning'; ?>"
                                style="width: <?php echo $stats['listening']['percentage']; ?>%"></div>
                        </div>
                        <small class="text-muted">
                            <?php echo $stats['listening']['compliant']; ?> compliant /
                            <?php echo $stats['listening']['total']; ?> total
                        </small>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card stat-card">
                    <div class="card-body">
                        <h5 class="card-title">
                            <i class="fas fa-spell-check"></i> Structure Section
                        </h5>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span>Compliance:</span>
                            <span class="fs-4 <?php
                            echo $stats['structure']['percentage'] >= 80 ? 'compliance-high' :
                                ($stats['structure']['percentage'] >= 50 ? 'compliance-medium' : 'compliance-low');
                            ?>">
                                <?php echo $stats['structure']['percentage']; ?>%
                            </span>
                        </div>
                        <div class="progress mb-2">
                            <div class="progress-bar <?php echo $stats['structure']['percentage'] >= 80 ? 'bg-success' : 'bg-warning'; ?>"
                                style="width: <?php echo $stats['structure']['percentage']; ?>%"></div>
                        </div>
                        <small class="text-muted">
                            <?php echo $stats['structure']['compliant']; ?> compliant /
                            <?php echo $stats['structure']['total']; ?> total
                        </small>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card stat-card">
                    <div class="card-body">
                        <h5 class="card-title">
                            <i class="fas fa-book-open"></i> Reading Section
                        </h5>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span>Compliance:</span>
                            <span class="fs-4 <?php
                            echo $stats['reading']['percentage'] >= 80 ? 'compliance-high' :
                                ($stats['reading']['percentage'] >= 50 ? 'compliance-medium' : 'compliance-low');
                            ?>">
                                <?php echo $stats['reading']['percentage']; ?>%
                            </span>
                        </div>
                        <div class="progress mb-2">
                            <div class="progress-bar <?php echo $stats['reading']['percentage'] >= 80 ? 'bg-success' : 'bg-warning'; ?>"
                                style="width: <?php echo $stats['reading']['percentage']; ?>%"></div>
                        </div>
                        <small class="text-muted">
                            <?php echo $stats['reading']['compliant']; ?> compliant /
                            <?php echo $stats['reading']['total']; ?> total
                        </small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Audio Requirements -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-volume-up"></i> Audio File Requirements</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Part</th>
                                    <th>Current Count</th>
                                    <th>Required</th>
                                    <th>Still Needed</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (['A', 'B', 'C'] as $part): ?>
                                    <?php
                                    $current = $stats['audio'][$part]['count'] ?? 0;
                                    $required = $stats['audio'][$part]['required'] ?? 0;
                                    $needed = $required - $current;
                                    ?>
                                    <tr>
                                        <td><strong>Part <?php echo $part; ?></strong></td>
                                        <td><?php echo $current; ?></td>
                                        <td><?php echo $required; ?></td>
                                        <td>
                                            <?php if ($needed > 0): ?>
                                                <span class="badge bg-warning"><?php echo $needed; ?> more needed</span>
                                            <?php else: ?>
                                                <span class="badge bg-success">Complete!</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="progress" style="height: 20px;">
                                                <div class="progress-bar <?php echo $current >= $required ? 'bg-success' : 'bg-info'; ?>"
                                                    style="width: <?php echo min(100, ($current / $required) * 100); ?>%">
                                                    <?php echo round(($current / $required) * 100); ?>%
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Critical Issues -->
        <?php if (!empty($part_a_issues)): ?>
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card issue-card">
                        <div class="card-header bg-danger text-white">
                            <h5 class="mb-0">
                                <i class="fas fa-exclamation-triangle"></i>
                                Critical Issue: Part A Violation (<?php echo count($part_a_issues); ?> audio files)
                            </h5>
                        </div>
                        <div class="card-body">
                            <p><strong>Problem:</strong> The following Part A audio files have MORE THAN 1 question. TOEFL
                                ITP requires exactly 1 question per Part A audio.</p>
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Audio ID</th>
                                        <th>Title</th>
                                        <th>Question Count</th>
                                        <th>Question IDs</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($part_a_issues as $issue): ?>
                                        <tr>
                                            <td><?php echo $issue['id_audio']; ?></td>
                                            <td><?php echo htmlspecialchars($issue['judul']); ?></td>
                                            <td><span class="badge bg-danger"><?php echo $issue['question_count']; ?>
                                                    questions</span></td>
                                            <td><small><?php echo $issue['question_ids']; ?></small></td>
                                            <td>
                                                <a href="fix_part_a.php?audio_id=<?php echo $issue['id_audio']; ?>"
                                                    class="btn btn-sm btn-warning">
                                                    <i class="fas fa-tools"></i> Fix
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            <div class="alert alert-warning mt-3">
                                <strong>Recommended Action:</strong> Run the database migration script or use the "Fix"
                                button to keep only the first question for each audio.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Action Buttons -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-tools"></i> Actions</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <a href="run_migration.php" class="btn btn-primary btn-lg w-100">
                                    <i class="fas fa-database"></i> Run Database Migration
                                </a>
                                <small class="text-muted">Update database schema and cleanup non-compliant data</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <a href="upload_toefl_content.php" class="btn btn-success btn-lg w-100">
                                    <i class="fas fa-upload"></i> Upload TOEFL Content
                                </a>
                                <small class="text-muted">Add new TOEFL-compliant questions and audio</small>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <a href="validate_questions.php" class="btn btn-info btn-lg w-100">
                                    <i class="fas fa-check-circle"></i> Validate All Questions
                                </a>
                                <small class="text-muted">Check all questions against TOEFL ITP standards</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <a href="export_compliance_report.php" class="btn btn-secondary btn-lg w-100">
                                    <i class="fas fa-file-export"></i> Export Report
                                </a>
                                <small class="text-muted">Download compliance report as PDF/Excel</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- TOEFL ITP Question Examples -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="fas fa-lightbulb"></i> TOEFL ITP Question Examples</h5>
                    </div>
                    <div class="card-body">
                        <div class="accordion" id="examplesAccordion">
                            <!-- Listening Example -->
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button" type="button" data-bs-toggle="collapse"
                                        data-bs-target="#listeningExample">
                                        Listening Part A - Correct Format
                                    </button>
                                </h2>
                                <div id="listeningExample" class="accordion-collapse collapse show"
                                    data-bs-parent="#examplesAccordion">
                                    <div class="accordion-body">
                                        <p><strong>Audio Transcript:</strong></p>
                                        <blockquote class="border-start border-5 border-primary ps-3">
                                            Man: Did you hear they're increasing parking fees next semester?<br>
                                            Woman: Yeah, I guess I'll just start taking the bus.
                                        </blockquote>

                                        <p class="mt-3"><strong>Question:</strong> What will the woman probably do?</p>
                                        <ul>
                                            <li>(A) Buy a parking permit</li>
                                            <li>(B) Drive less frequently</li>
                                            <li>(C) <strong>Take public transportation ✓</strong></li>
                                            <li>(D) Walk to campus</li>
                                        </ul>

                                        <div class="alert alert-success">
                                            <strong>✓ Correct Format:</strong>
                                            <ul class="mb-0">
                                                <li>Question is concise and inference-based</li>
                                                <li>Options are SHORT (max 4-5 words)</li>
                                                <li>One clearly correct answer</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Structure Example -->
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                        data-bs-target="#structureExample">
                                        Structure Part B - Error Identification
                                    </button>
                                </h2>
                                <div id="structureExample" class="accordion-collapse collapse"
                                    data-bs-parent="#examplesAccordion">
                                    <div class="accordion-body">
                                        <p><strong>Sentence:</strong></p>
                                        <p>Dreams are commonly made up of <u>either</u> visual <u>and</u> verbal
                                            <u>images</u>.</p>
                                        <p style="padding-left: 40px;">A
                                            &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                                            B &nbsp;&nbsp;&nbsp;&nbsp; C &nbsp;&nbsp;&nbsp;&nbsp; D</p>

                                        <div class="alert alert-danger">
                                            <strong>✗ Error:</strong> Answer is B - should be "or" not "and"
                                            (either...or construction)
                                        </div>

                                        <div class="alert alert-success mt-2">
                                            <strong>✓ Correct Format:</strong>
                                            <ul class="mb-0">
                                                <li>Sentence has exactly 4 underlined portions</li>
                                                <li>Only ONE portion is incorrect</li>
                                                <li>Error is clear and unambiguous</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>