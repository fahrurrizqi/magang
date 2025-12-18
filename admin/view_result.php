<?php
// Debugging: Enable error reporting (move to top)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';
require_once '../includes/demo_data.php';

// Get website settings
$website_title = getWebsiteTitle();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$result_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if (!$result_id) {
    header("Location: test_results.php");
    exit();
}

// Get test result details
$result_query = $conn->prepare("
    SELECT tr.*, u.full_name, u.username 
    FROM test_results tr 
    JOIN users u ON tr.id_user = u.id 
    WHERE tr.id = ?
");
$result_query->bind_param("i", $result_id);
$result_query->execute();
$result = $result_query->get_result()->fetch_assoc();

if (!$result) {
    header("Location: test_results.php");
    exit();
}

// Check if syllabus exists (with auto-create table)
try {
    $syllabus_check = $conn->prepare("SELECT id FROM user_syllabus WHERE test_session = ?");
    $syllabus_check->bind_param("s", $result['test_session']);
    $syllabus_check->execute();
    $syllabus_exists = $syllabus_check->get_result()->fetch_assoc();
} catch (Exception $e) {
    // Check for "Table doesn't exist" error (1146)
    if ($conn->errno == 1146 || strpos($e->getMessage(), "doesn't exist") !== false) {
        // Auto-create table
        $conn->query("
            CREATE TABLE IF NOT EXISTS user_syllabus (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                test_session VARCHAR(100) NOT NULL,
                syllabus_content TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                KEY idx_user_session (user_id, test_session)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // Retry query
        $syllabus_check = $conn->prepare("SELECT id FROM user_syllabus WHERE test_session = ?");
        $syllabus_check->bind_param("s", $result['test_session']);
        $syllabus_check->execute();
        $syllabus_exists = $syllabus_check->get_result()->fetch_assoc();
    } else {
        throw $e;
    }
}

// Debugging: Enable error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

function safeQuery($conn, $sql)
{
    $result = $conn->query($sql);
    if (!$result) {
        die("SQL Error: " . $conn->error . "<br>Query: " . $sql);
    }
    return $result;
}

// Get detailed answers for each section
$listening_answers = safeQuery($conn, "
    SELECT ju.*, sl.pertanyaan, sl.opsi_a, sl.opsi_b, sl.opsi_c, sl.opsi_d, sl.jawaban_benar, sl.id_soal,
           COALESCE(al.judul, 'Unknown Audio') as audio_title
    FROM jawaban_user ju
    JOIN soal_listening sl ON ju.id_soal = sl.id_soal
    LEFT JOIN audio_listening al ON sl.id_audio = al.id_audio
    WHERE ju.test_session = '{$result['test_session']}' AND ju.section = 'listening'
    ORDER BY sl.id_soal
");

$structure_answers = safeQuery($conn, "
    SELECT ju.*, ss.pertanyaan, ss.opsi_a, ss.opsi_b, ss.opsi_c, ss.opsi_d, ss.jawaban_benar, ss.nomor_soal, ss.part
    FROM jawaban_user ju
    JOIN soal_structure ss ON ju.id_soal = ss.id_soal
    WHERE ju.test_session = '{$result['test_session']}' AND ju.section = 'structure'
    ORDER BY ss.nomor_soal
");

$reading_answers = safeQuery($conn, "
    SELECT ju.*, sr.pertanyaan, sr.opsi_a, sr.opsi_b, sr.opsi_c, sr.opsi_d, sr.jawaban_benar, sr.id_soal,
           COALESCE(tb.judul, 'Unknown Passage') as passage_title
    FROM jawaban_user ju
    JOIN soal_reading sr ON ju.id_soal = sr.id_soal
    LEFT JOIN teks_bacaan tb ON sr.id_teks = tb.id_teks
    WHERE ju.test_session = '{$result['test_session']}' AND ju.section = 'reading'
    ORDER BY sr.id_soal
");


$level = getScoreLevel($result['total_score']);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($website_title); ?> - Test Result Details</title>
    <?php echo getFaviconHTML(); ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../includes/maroon-theme.css" rel="stylesheet">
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

        .score-card {
            background: linear-gradient(135deg, var(--maroon-primary) 0%, var(--maroon-secondary) 100%);
            color: white;
            border-radius: 15px;
            padding: 2rem;
            text-align: center;
            box-shadow: var(--shadow);
            border: 2px solid var(--maroon-dark);
        }

        .score-card h2 {
            font-size: 3rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }

        .section-card {
            border-left: 6px solid var(--maroon-primary);
            background: linear-gradient(135deg, rgba(128, 0, 32, 0.05) 0%, rgba(160, 0, 42, 0.05) 100%);
            border: 2px solid var(--maroon-primary);
            border-left: 6px solid var(--maroon-secondary);
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
        }

        .section-card:hover {
            box-shadow: var(--shadow);
            transform: translateY(-2px);
        }

        .section-card h5 {
            color: var(--maroon-primary);
            font-weight: bold;
            margin-bottom: 1rem;
        }

        .table-container {
            background: var(--white);
            border: 2px solid var(--maroon-primary);
            border-radius: 15px;
            overflow: hidden;
            box-shadow: var(--shadow);
            margin-bottom: 2rem;
        }

        .table thead th {
            background: linear-gradient(135deg, var(--maroon-primary) 0%, var(--maroon-secondary) 100%);
            color: white;
            border: none;
            padding: 1rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .table tbody td {
            padding: 1rem;
            border-bottom: 1px solid var(--border-gray);
            vertical-align: middle;
        }

        .answer-correct {
            background: linear-gradient(135deg, rgba(40, 167, 69, 0.1) 0%, rgba(32, 201, 151, 0.1) 100%);
            border-left: 4px solid #28a745;
        }

        .answer-incorrect {
            background: linear-gradient(135deg, rgba(220, 53, 69, 0.1) 0%, rgba(220, 53, 69, 0.1) 100%);
            border-left: 4px solid #dc3545;
        }

        .answer-unanswered {
            background: linear-gradient(135deg, rgba(255, 193, 7, 0.1) 0%, rgba(255, 193, 7, 0.1) 100%);
            border-left: 4px solid #ffc107;
        }

        .progress {
            height: 8px;
            border-radius: 10px;
            background: rgba(128, 0, 32, 0.1);
        }

        .progress-bar {
            border-radius: 10px;
        }

        .badge-maroon {
            background: linear-gradient(135deg, var(--maroon-primary), var(--maroon-secondary));
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 600;
        }
    </style>
</head>

<body>
    <div class="container-fluid p-0">
        <div class="row g-0">
            <?php include 'sidebar.php'; ?>

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 admin-content">
                <div class="admin-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h1><i class="fas fa-chart-line me-3"></i>Test Result Details</h1>
                        <div class="text-end">
                            <a href="test_results.php" class="btn btn-light">
                                <i class="fas fa-arrow-left me-2"></i>Back to Results
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Student Info and Score -->
                <div class="row mb-4">
                    <div class="col-md-8">
                        <div class="content-card">
                            <h4><i class="fas fa-user me-2"></i>Student Information</h4>
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Name:</strong> <?php echo htmlspecialchars($result['full_name']); ?></p>
                                    <p><strong>Username:</strong> <?php echo htmlspecialchars($result['username']); ?>
                                    </p>
                                    <p><strong>Test Date:</strong>
                                        <?php echo date('F j, Y g:i A', strtotime($result['completed_at'])); ?></p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Session ID:</strong> <code><?php echo $result['test_session']; ?></code>
                                    </p>
                                    <p><strong>Duration:</strong>
                                        <?php echo gmdate('H:i:s', $result['duration_seconds']); ?></p>
                                    <p><strong>Level:</strong> <span
                                            class="badge bg-<?php echo $level[1]; ?>"><?php echo $level[0]; ?></span>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="score-card">
                            <h2><?php echo $result['total_score']; ?></h2>
                            <h5>Total Score</h5>
                            <small>Range: 310-677</small>
                            <div class="mt-3">
                                <a href="../user/export_pdf.php?session=<?php echo $result['test_session']; ?>"
                                    target="_blank" class="btn btn-light text-maroon btn-sm">
                                    <i class="fas fa-print me-1"></i>Print Certificate
                                </a>
                            </div>
                            <?php if ($syllabus_exists): ?>
                                <div class="mt-2">
                                    <a href="view_syllabus.php?id=<?php echo $syllabus_exists['id']; ?>"
                                        class="btn btn-light text-maroon btn-sm">
                                        <i class="fas fa-book-reader me-1"></i>View Study Plan
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Section Scores -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="section-card">
                            <h5><i class="fas fa-headphones me-2"></i>Listening</h5>
                            <div class="d-flex justify-content-between">
                                <span>Score: <strong><?php echo $result['listening_score']; ?></strong></span>
                                <span>Correct: <strong><?php echo $result['listening_correct']; ?>/48</strong></span>
                            </div>
                            <div class="progress mt-2">
                                <div class="progress-bar bg-primary"
                                    style="width: <?php echo ($result['listening_correct'] / 48) * 100; ?>%"></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="section-card">
                            <h5><i class="fas fa-spell-check me-2"></i>Structure</h5>
                            <div class="d-flex justify-content-between">
                                <span>Score: <strong><?php echo $result['structure_score']; ?></strong></span>
                                <span>Correct: <strong><?php echo $result['structure_correct']; ?>/40</strong></span>
                            </div>
                            <div class="progress mt-2">
                                <div class="progress-bar bg-success"
                                    style="width: <?php echo ($result['structure_correct'] / 40) * 100; ?>%"></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="section-card">
                            <h5><i class="fas fa-book-open me-2"></i>Reading</h5>
                            <div class="d-flex justify-content-between">
                                <span>Score: <strong><?php echo $result['reading_score']; ?></strong></span>
                                <span>Correct: <strong><?php echo $result['reading_correct']; ?>/50</strong></span>
                            </div>
                            <div class="progress mt-2">
                                <div class="progress-bar bg-warning"
                                    style="width: <?php echo ($result['reading_correct'] / 50) * 100; ?>%"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Detailed Answers -->
                <div class="content-card">
                    <h4><i class="fas fa-list-alt me-2"></i>Detailed Answers</h4>

                    <!-- Listening Answers -->
                    <h5 class="mt-4"><i class="fas fa-headphones me-2"></i>Listening Comprehension</h5>
                    <div class="table-container">
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead>
                                    <tr>
                                        <th>Q#</th>
                                        <th>Audio</th>
                                        <th>Question</th>
                                        <th>Your Answer</th>
                                        <th>Correct Answer</th>
                                        <th>Result</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $i = 1;
                                    while ($answer = $listening_answers->fetch_assoc()):
                                        $is_correct = $answer['jawaban'] == $answer['jawaban_benar'];
                                        $is_answered = !empty($answer['jawaban']);
                                        $row_class = $is_answered ? ($is_correct ? 'answer-correct' : 'answer-incorrect') : 'answer-unanswered';
                                        ?>
                                        <tr class="<?php echo $row_class; ?>">
                                            <td><?php echo $i++; ?></td>
                                            <td><small><?php echo htmlspecialchars($answer['audio_title']); ?></small></td>
                                            <td><small><?php echo $answer['pertanyaan']; ?></small></td>
                                            <td>
                                                <?php if ($is_answered): ?>
                                                    <strong><?php echo $answer['jawaban']; ?></strong>
                                                <?php else: ?>
                                                    <span class="text-muted">No answer</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><strong><?php echo $answer['jawaban_benar']; ?></strong></td>
                                            <td>
                                                <?php if (!$is_answered): ?>
                                                    <i class="fas fa-minus text-warning"></i>
                                                <?php elseif ($is_correct): ?>
                                                    <i class="fas fa-check text-success"></i>
                                                <?php else: ?>
                                                    <i class="fas fa-times text-danger"></i>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Structure Answers -->
                    <h5 class="mt-4"><i class="fas fa-spell-check me-2"></i>Structure & Written Expression</h5>
                    <div class="table-container">
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead>
                                    <tr>
                                        <th>Q#</th>
                                        <th>Part</th>
                                        <th>Question</th>
                                        <th>Your Answer</th>
                                        <th>Correct Answer</th>
                                        <th>Result</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($answer = $structure_answers->fetch_assoc()):
                                        $is_correct = $answer['jawaban'] == $answer['jawaban_benar'];
                                        $is_answered = !empty($answer['jawaban']);
                                        $row_class = $is_answered ? ($is_correct ? 'answer-correct' : 'answer-incorrect') : 'answer-unanswered';
                                        ?>
                                        <tr class="<?php echo $row_class; ?>">
                                            <td><?php echo $answer['nomor_soal']; ?></td>
                                            <td><span class="badge-maroon">Part <?php echo $answer['part']; ?></span></td>
                                            <td><small><?php echo $answer['pertanyaan']; ?></small></td>
                                            <td>
                                                <?php if ($is_answered): ?>
                                                    <strong><?php echo $answer['jawaban']; ?></strong>
                                                <?php else: ?>
                                                    <span class="text-muted">No answer</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><strong><?php echo $answer['jawaban_benar']; ?></strong></td>
                                            <td>
                                                <?php if (!$is_answered): ?>
                                                    <i class="fas fa-minus text-warning"></i>
                                                <?php elseif ($is_correct): ?>
                                                    <i class="fas fa-check text-success"></i>
                                                <?php else: ?>
                                                    <i class="fas fa-times text-danger"></i>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Reading Answers -->
                    <h5 class="mt-4"><i class="fas fa-book-open me-2"></i>Reading Comprehension</h5>
                    <div class="table-container">
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead>
                                    <tr>
                                        <th>Q#</th>
                                        <th>Passage</th>
                                        <th>Question</th>
                                        <th>Your Answer</th>
                                        <th>Correct Answer</th>
                                        <th>Result</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $i = 1;
                                    while ($answer = $reading_answers->fetch_assoc()):
                                        $is_correct = $answer['jawaban'] == $answer['jawaban_benar'];
                                        $is_answered = !empty($answer['jawaban']);
                                        $row_class = $is_answered ? ($is_correct ? 'answer-correct' : 'answer-incorrect') : 'answer-unanswered';
                                        ?>
                                        <tr class="<?php echo $row_class; ?>">
                                            <td><?php echo $i++; ?></td>
                                            <td><small><?php echo htmlspecialchars($answer['passage_title']); ?></small>
                                            </td>
                                            <td><small><?php echo $answer['pertanyaan']; ?></small></td>
                                            <td>
                                                <?php if ($is_answered): ?>
                                                    <strong><?php echo $answer['jawaban']; ?></strong>
                                                <?php else: ?>
                                                    <span class="text-muted">No answer</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><strong><?php echo $answer['jawaban_benar']; ?></strong></td>
                                            <td>
                                                <?php if (!$is_answered): ?>
                                                    <i class="fas fa-minus text-warning"></i>
                                                <?php elseif ($is_correct): ?>
                                                    <i class="fas fa-check text-success"></i>
                                                <?php else: ?>
                                                    <i class="fas fa-times text-danger"></i>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>