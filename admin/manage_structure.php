<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';

// Get website settings
$website_title = getWebsiteTitle();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$error = '';
$success = '';


// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] == 'add_question') {
            $sub_type = $_POST['sub_type'] ?? 'structure';
            $pertanyaan = trim($_POST['pertanyaan']);
            $opsi_a = trim($_POST['opsi_a']);
            $opsi_b = trim($_POST['opsi_b']);
            $opsi_c = trim($_POST['opsi_c']);
            $opsi_d = trim($_POST['opsi_d']);
            $jawaban_benar = $_POST['jawaban_benar'];
            $penjelasan = trim($_POST['penjelasan']);
            $difficulty = $_POST['difficulty'] ?? 'medium';
            
            // Auto-generate question number (get next available number)
            $max_query = $conn->query("SELECT MAX(id_soal) as max_id, MAX(nomor_soal) as max_nomor FROM soal_structure");
            $max_result = $max_query->fetch_assoc();
            $id_soal = ($max_result['max_id'] ?? 0) + 1;
            $nomor_soal = ($max_result['max_nomor'] ?? 0) + 1;
            
            $stmt = $conn->prepare("INSERT INTO soal_structure (id_soal, sub_type, nomor_soal, pertanyaan, opsi_a, opsi_b, opsi_c, opsi_d, jawaban_benar, penjelasan, difficulty) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("isissssssss", $id_soal, $sub_type, $nomor_soal, $pertanyaan, $opsi_a, $opsi_b, $opsi_c, $opsi_d, $jawaban_benar, $penjelasan, $difficulty);
            
            if ($stmt->execute()) {
                $success = "Question added successfully with number: " . $id_soal;
            } else {
                $error = "Failed to add question: " . $conn->error;
            }
        }
        
        elseif ($_POST['action'] == 'edit_question') {
            $id_soal = $_POST['id_soal'];
            $sub_type = $_POST['sub_type'] ?? 'structure';
            $pertanyaan = trim($_POST['pertanyaan']);
            $opsi_a = trim($_POST['opsi_a']);
            $opsi_b = trim($_POST['opsi_b']);
            $opsi_c = trim($_POST['opsi_c']);
            $opsi_d = trim($_POST['opsi_d']);
            $jawaban_benar = $_POST['jawaban_benar'];
            $penjelasan = trim($_POST['penjelasan']);
            $difficulty = $_POST['difficulty'] ?? 'medium';
            
            $stmt = $conn->prepare("UPDATE soal_structure SET sub_type = ?, pertanyaan = ?, opsi_a = ?, opsi_b = ?, opsi_c = ?, opsi_d = ?, jawaban_benar = ?, penjelasan = ?, difficulty = ? WHERE id_soal = ?");
            $stmt->bind_param("sssssssssi", $sub_type, $pertanyaan, $opsi_a, $opsi_b, $opsi_c, $opsi_d, $jawaban_benar, $penjelasan, $difficulty, $id_soal);
            
            if ($stmt->execute()) {
                $success = "Question updated successfully!";
            } else {
                $error = "Failed to update question: " . $conn->error;
            }
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    if ($conn->query("DELETE FROM soal_structure WHERE id_soal = $id")) {
        $success = "Question deleted successfully!";
    } else {
        $error = "Failed to delete question: " . $conn->error;
    }
}

// Get data for editing
$edit_question = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $edit_stmt = $conn->prepare("SELECT * FROM soal_structure WHERE id_soal = ?");
    $edit_stmt->bind_param("i", $edit_id);
    $edit_stmt->execute();
    $edit_question = $edit_stmt->get_result()->fetch_assoc();
}


// Handle sub_type filter
$sub_type_filter = isset($_GET['sub_type']) ? $_GET['sub_type'] : '';
$where_clause = '';
if ($sub_type_filter && in_array($sub_type_filter, ['structure', 'written_expression'])) {
    $where_clause = " WHERE sub_type = '" . $conn->real_escape_string($sub_type_filter) . "'";
}

// Pagination
$per_page = 10;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $per_page;

// Count filtered questions
$count_query = $conn->query("SELECT COUNT(*) as total FROM soal_structure" . $where_clause);
$filtered_total = $count_query->fetch_assoc()['total'];
$total_pages = ceil($filtered_total / $per_page);
if ($page > $total_pages && $total_pages > 0) $page = $total_pages;

// Get questions with pagination
$questions = $conn->query("SELECT * FROM soal_structure" . $where_clause . " ORDER BY id_soal DESC LIMIT $per_page OFFSET $offset");
$total_questions_query = $conn->query("SELECT COUNT(*) as total FROM soal_structure");
$total_questions = $total_questions_query->fetch_assoc()['total'];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Structure - <?php echo htmlspecialchars($website_title); ?></title>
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
            margin-left: 16.66667%; /* 2/12 columns */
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

        /* Stats Badge */
        .stats-badge {
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 9999px;
            padding: 0.5rem 1rem;
            font-size: 0.85rem;
            font-weight: 600;
            color: #64748b;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            box-shadow: 0 1px 2px rgba(0,0,0,0.05);
        }

        /* Content Card */
        .content-card {
            background: white;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }

        .section-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #e2e8f0;
        }

        /* Table */
        .table-custom {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }
        .table-custom th {
            background: #f8fafc;
            color: #64748b;
            font-weight: 600;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 1rem;
            border-bottom: 1px solid #e2e8f0;
        }
        .table-custom td {
            padding: 1rem;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
            color: #334155;
            font-size: 0.9rem;
        }
        .table-custom tr:last-child td {
            border-bottom: none;
        }
        .table-custom tr:hover td {
            background-color: #f8fafc;
        }

        .badge-part {
            padding: 0.25rem 0.6rem;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .badge-part-a { background: #eff6ff; color: #2563eb; } /* Blue for Structure */
        .badge-part-b { background: #fff7ed; color: #d97706; } /* Orange for Written Exp */

        .badge-difficulty {
            padding: 0.25rem 0.6rem;
            border-radius: 9999px;
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        .badge-easy { background: #ecfdf5; color: #059669; }
        .badge-medium { background: #fefce8; color: #ca8a04; }
        .badge-hard { background: #fef2f2; color: #dc2626; }

        .btn-icon {
            width: 32px;
            height: 32px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            transition: all 0.2s;
            color: #64748b;
            background: #f1f5f9;
            border: none;
        }
        .btn-icon:hover {
            color: white;
            background: #2563eb;
        }
        .btn-icon.delete:hover {
            background: #ef4444;
        }
        
        /* Form Specifics */
        .option-group {
            background: #f8fafc;
            padding: 1rem;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
        }

        /* Pagination */
        .pagination .page-link {
            border: 1px solid #e2e8f0;
            color: #475569;
            font-size: 0.82rem;
            font-weight: 500;
            padding: 0.35rem 0.7rem;
            border-radius: 8px !important;
            margin: 0 2px;
        }
        .pagination .page-item.active .page-link {
            background: #0f172a;
            border-color: #0f172a;
            color: white;
        }
        .pagination .page-link:hover {
            background: #f1f5f9;
            border-color: #cbd5e1;
        }
        .pagination .page-item.disabled .page-link {
            color: #cbd5e1;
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
                <div class="d-flex justify-content-between align-items-center mb-5">
                    <div>
                        <h1 class="fw-bold mb-1" style="color: #0f172a;">Structure Management</h1>
                        <p class="text-muted mb-0">Manage Structure & Written Expression questions</p>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="ai_generator_structure.php" class="btn btn-primary rounded-pill px-4 shadow-sm">
                            <i class="fas fa-magic me-2"></i>AI Generator
                        </a>
                        <div class="stats-badge">
                            <i class="fas fa-layer-group text-primary"></i>
                            <span><?php echo $total_questions; ?> Questions</span>
                        </div>
                    </div>
                </div>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger py-3 rounded-3 border-0 shadow-sm d-flex align-items-center mb-4" role="alert">
                        <i class="fas fa-exclamation-circle fs-4 me-3"></i>
                        <div><?php echo $error; ?></div>
                        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (!empty($success)): ?>
                    <div class="alert alert-success py-3 rounded-3 border-0 shadow-sm d-flex align-items-center mb-4" role="alert">
                        <i class="fas fa-check-circle fs-4 me-3"></i>
                        <div><?php echo $success; ?></div>
                        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Edit Form -->
                <?php if ($edit_question): ?>
                    <div class="content-card">
                        <div class="section-title text-primary"><i class="fas fa-edit me-2"></i>Edit Question</div>
                        <form method="POST">
                            <input type="hidden" name="action" value="edit_question">
                            <input type="hidden" name="id_soal" value="<?php echo $edit_question['id_soal']; ?>">
                            
                            <div class="row g-4">
                                <div class="col-md-8">
                                    <div class="mb-3">
                                        <label class="form-label fw-medium text-secondary">Question Text</label>
                                        <textarea name="pertanyaan" class="form-control" rows="3" required><?php echo htmlspecialchars($edit_question['pertanyaan']); ?></textarea>
                                        <div class="form-text">For Part A, use underscores (_____) for blanks.</div>
                                    </div>
                                    
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <div class="option-group">
                                                <label class="form-label small fw-bold text-muted mb-1">Option A</label>
                                                <input type="text" name="opsi_a" class="form-control" value="<?php echo htmlspecialchars($edit_question['opsi_a']); ?>" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="option-group">
                                                <label class="form-label small fw-bold text-muted mb-1">Option B</label>
                                                <input type="text" name="opsi_b" class="form-control" value="<?php echo htmlspecialchars($edit_question['opsi_b']); ?>" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="option-group">
                                                <label class="form-label small fw-bold text-muted mb-1">Option C</label>
                                                <input type="text" name="opsi_c" class="form-control" value="<?php echo htmlspecialchars($edit_question['opsi_c']); ?>" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="option-group">
                                                <label class="form-label small fw-bold text-muted mb-1">Option D</label>
                                                <input type="text" name="opsi_d" class="form-control" value="<?php echo htmlspecialchars($edit_question['opsi_d']); ?>" required>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-4">
                                    <div class="bg-light p-4 rounded-3 h-100 border">
                                        <div class="mb-3">
                                            <label class="form-label fw-medium text-secondary">Correct Answer</label>
                                            <select name="jawaban_benar" class="form-select border-success" required>
                                                <option value="A" <?php echo $edit_question['jawaban_benar'] == 'A' ? 'selected' : ''; ?>>A</option>
                                                <option value="B" <?php echo $edit_question['jawaban_benar'] == 'B' ? 'selected' : ''; ?>>B</option>
                                                <option value="C" <?php echo $edit_question['jawaban_benar'] == 'C' ? 'selected' : ''; ?>>C</option>
                                                <option value="D" <?php echo $edit_question['jawaban_benar'] == 'D' ? 'selected' : ''; ?>>D</option>
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-medium text-secondary">Part</label>
                                            <select name="sub_type" class="form-select" required>
                                                <option value="structure" <?php echo ($edit_question['sub_type'] ?? 'structure') == 'structure' ? 'selected' : ''; ?>>Part A - Structure</option>
                                                <option value="written_expression" <?php echo ($edit_question['sub_type'] ?? '') == 'written_expression' ? 'selected' : ''; ?>>Part B - Written Exp</option>
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-medium text-secondary">Difficulty</label>
                                            <select name="difficulty" class="form-select" required>
                                                <option value="easy" <?php echo ($edit_question['difficulty'] ?? 'medium') == 'easy' ? 'selected' : ''; ?>>Easy</option>
                                                <option value="medium" <?php echo ($edit_question['difficulty'] ?? 'medium') == 'medium' ? 'selected' : ''; ?>>Medium</option>
                                                <option value="hard" <?php echo ($edit_question['difficulty'] ?? 'medium') == 'hard' ? 'selected' : ''; ?>>Hard</option>
                                            </select>
                                        </div>
                                        <div class="mb-4">
                                            <label class="form-label fw-medium text-secondary">Explanation (Optional)</label>
                                            <textarea name="penjelasan" class="form-control" rows="3"><?php echo htmlspecialchars($edit_question['penjelasan'] ?? ''); ?></textarea>
                                        </div>
                                        <div class="d-grid gap-2">
                                            <button type="submit" class="btn btn-primary rounded-pill"><i class="fas fa-save me-2"></i>Update</button>
                                            <a href="manage_structure.php" class="btn btn-light rounded-pill border">Cancel</a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>

                <!-- Add New Question Form -->
                <?php if (!$edit_question): ?>
                    <div class="content-card">
                        <div class="section-title"><i class="fas fa-plus-circle me-2 text-success"></i>Add New Question</div>
                        <form method="POST" id="addQuestionForm">
                            <input type="hidden" name="action" value="add_question">
                            
                            <div class="row g-4">
                                <div class="col-lg-8">
                                    <div class="mb-3">
                                        <label class="form-label fw-medium text-secondary">Question Text</label>
                                        <textarea name="pertanyaan" class="form-control" rows="3" placeholder="Enter the question here..." required></textarea>
                                        <div class="form-text text-muted">Use 5 underscores (_____) for blanks in Part A.</div>
                                    </div>
                                    
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label small fw-bold text-muted">Option A</label>
                                            <input type="text" name="opsi_a" class="form-control" placeholder="Answer A" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-bold text-muted">Option B</label>
                                            <input type="text" name="opsi_b" class="form-control" placeholder="Answer B" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-bold text-muted">Option C</label>
                                            <input type="text" name="opsi_c" class="form-control" placeholder="Answer C" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-bold text-muted">Option D</label>
                                            <input type="text" name="opsi_d" class="form-control" placeholder="Answer D" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-4">
                                    <div class="bg-light p-4 rounded-3 h-100 border">
                                        <h6 class="mb-3 fw-bold text-dark">Settings</h6>
                                        <div class="mb-3">
                                            <label class="form-label small fw-bold text-secondary">Part Type</label>
                                            <select name="sub_type" class="form-select form-select-sm" required>
                                                <option value="structure">Part A - Structure</option>
                                                <option value="written_expression">Part B - Written Expression</option>
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label small fw-bold text-secondary">Difficulty</label>
                                            <select name="difficulty" class="form-select form-select-sm" required>
                                                <option value="easy">Easy</option>
                                                <option value="medium" selected>Medium</option>
                                                <option value="hard">Hard</option>
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label small fw-bold text-secondary">Correct Answer</label>
                                            <select name="jawaban_benar" class="form-select form-select-sm border-success" required>
                                                <option value="">Select Correct Answer...</option>
                                                <option value="A">A</option>
                                                <option value="B">B</option>
                                                <option value="C">C</option>
                                                <option value="D">D</option>
                                            </select>
                                        </div>
                                        <div class="mb-4">
                                            <label class="form-label small fw-bold text-secondary">Explanation</label>
                                            <textarea name="penjelasan" class="form-control form-control-sm" rows="2" placeholder="Optional explanation..."></textarea>
                                        </div>
                                        <div class="d-grid">
                                            <button type="submit" class="btn btn-success rounded-pill shadow-sm">
                                                <i class="fas fa-plus me-2"></i>Add Question
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>

                    <div class="content-card p-0 overflow-hidden">
                        <div class="p-4 border-bottom d-flex justify-content-between align-items-center">
                            <div>
                                <h5 class="mb-0 fw-bold">Structure Questions</h5>
                                <small class="text-muted">Showing <?php echo min($offset + 1, $filtered_total); ?>–<?php echo min($offset + $per_page, $filtered_total); ?> of <?php echo $filtered_total; ?> questions</small>
                            </div>
                            <div class="btn-group">
                                <a href="manage_structure.php" class="btn btn-outline-secondary btn-sm <?php echo $sub_type_filter == '' ? 'active' : ''; ?>">All</a>
                                <a href="?sub_type=structure" class="btn btn-outline-secondary btn-sm <?php echo $sub_type_filter == 'structure' ? 'active' : ''; ?>">Part A</a>
                                <a href="?sub_type=written_expression" class="btn btn-outline-secondary btn-sm <?php echo $sub_type_filter == 'written_expression' ? 'active' : ''; ?>">Part B</a>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table-custom">
                                <thead>
                                    <tr>
                                        <th style="width: 50px;">ID</th>
                                        <th style="width: 100px;">Part</th>
                                        <th>Question</th>
                                        <th>Correct</th>
                                        <th>Difficulty</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($questions->num_rows > 0): ?>
                                        <?php while($question = $questions->fetch_assoc()): ?>
                                            <tr>
                                                <td><span class="text-muted small">#<?php echo $question['id_soal']; ?></span></td>
                                                <td>
                                                    <?php 
                                                    $st = $question['sub_type'] ?? 'structure';
                                                    $stClass = $st == 'structure' ? 'badge-part-a' : 'badge-part-b';
                                                    $stLabel = $st == 'structure' ? 'Struct' : 'Written';
                                                    ?>
                                                    <span class="badge-part <?php echo $stClass; ?>"><?php echo $stLabel; ?></span>
                                                </td>
                                                <td>
                                                    <div class="text-dark mb-1 text-truncate" style="max-width: 400px;"><?php echo htmlspecialchars($question['pertanyaan']); ?></div>
                                                    <div class="small text-muted">
                                                        <span class="me-2">A: <?php echo htmlspecialchars($question['opsi_a']); ?></span>
                                                        <span class="me-2">B: <?php echo htmlspecialchars($question['opsi_b']); ?></span>
                                                        <span class="me-2">C: <?php echo htmlspecialchars($question['opsi_c']); ?></span>
                                                        <span>D: <?php echo htmlspecialchars($question['opsi_d']); ?></span>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="fw-bold text-success"><?php echo $question['jawaban_benar']; ?></span>
                                                </td>
                                                <td>
                                                    <?php 
                                                    $diff = $question['difficulty'] ?? 'medium';
                                                    ?>
                                                    <span class="badge-difficulty badge-<?php echo strtolower($diff); ?>"><?php echo ucfirst($diff); ?></span>
                                                </td>
                                                <td class="text-end">
                                                    <a href="?edit=<?php echo $question['id_soal']; ?>" class="btn-icon" title="Edit">
                                                        <i class="fas fa-pencil-alt"></i>
                                                    </a>
                                                    <a href="?delete=<?php echo $question['id_soal']; ?>" class="btn-icon delete" onclick="return confirm('Delete this question?')" title="Delete">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr><td colspan="6" class="text-center py-5 text-muted">No questions found.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php if ($total_pages > 1): ?>
                            <div class="p-3 border-top d-flex justify-content-between align-items-center">
                                <div class="small text-muted">
                                    Page <?php echo $page; ?> of <?php echo $total_pages; ?>
                                </div>
                                <nav>
                                    <ul class="pagination pagination-sm mb-0">
                                        <?php
                                        $query_base = $sub_type_filter ? "sub_type=$sub_type_filter&" : '';
                                        ?>
                                        <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                            <a class="page-link" href="?<?php echo $query_base; ?>page=<?php echo $page - 1; ?>">
                                                <i class="fas fa-chevron-left"></i>
                                            </a>
                                        </li>
                                        <?php
                                        $start_page = max(1, $page - 2);
                                        $end_page = min($total_pages, $page + 2);
                                        if ($start_page > 1) {
                                            echo '<li class="page-item"><a class="page-link" href="?' . $query_base . 'page=1">1</a></li>';
                                            if ($start_page > 2) echo '<li class="page-item disabled"><span class="page-link">…</span></li>';
                                        }
                                        for ($i = $start_page; $i <= $end_page; $i++) {
                                            $active = $i == $page ? 'active' : '';
                                            echo '<li class="page-item ' . $active . '"><a class="page-link" href="?' . $query_base . 'page=' . $i . '">' . $i . '</a></li>';
                                        }
                                        if ($end_page < $total_pages) {
                                            if ($end_page < $total_pages - 1) echo '<li class="page-item disabled"><span class="page-link">…</span></li>';
                                            echo '<li class="page-item"><a class="page-link" href="?' . $query_base . 'page=' . $total_pages . '">' . $total_pages . '</a></li>';
                                        }
                                        ?>
                                        <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                                            <a class="page-link" href="?<?php echo $query_base; ?>page=<?php echo $page + 1; ?>">
                                                <i class="fas fa-chevron-right"></i>
                                            </a>
                                        </li>
                                    </ul>
                                </nav>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-save draft functionality
        const draftKey = 'structure_question_draft';
        const addForm = document.getElementById('addQuestionForm');
        
        if (addForm) {
            // Load draft
            const draft = localStorage.getItem(draftKey);
            if (draft) {
                try {
                    const data = JSON.parse(draft);
                    Object.keys(data).forEach(key => {
                        const field = addForm.querySelector(`[name="${key}"]`);
                        if (field) field.value = data[key];
                    });
                } catch(e) {}
            }
            
            // Save draft on input
            addForm.addEventListener('input', () => {
                const formData = new FormData(addForm);
                const data = {};
                formData.forEach((value, key) => {
                    if (key !== 'action') data[key] = value;
                });
                localStorage.setItem(draftKey, JSON.stringify(data));
            });
            
            // Clear draft on submit
            addForm.addEventListener('submit', () => {
                localStorage.removeItem(draftKey);
            });
        }
    </script>
</body>
</html>