<?php
/**
 * Reference Questions Manager
 * 
 * Admin interface for managing reference questions from PDF
 * Used as examples for AI question generation
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/includes/admin_config.php';
require_once __DIR__ . '/../includes/ReferenceQuestionHelper.php';

// Check admin authentication
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

// Get statistics
$stats = ReferenceQuestionHelper::getStats();

// Get filter parameters
$sectionFilter = $_GET['section'] ?? '';
$partFilter = $_GET['part'] ?? '';
$testFilter = $_GET['test'] ?? '';

// Build query for listing
$where = "1=1";
if ($sectionFilter) $where .= " AND section = '$sectionFilter'";
if ($partFilter) $where .= " AND part = '$partFilter'";
if ($testFilter) $where .= " AND test_source = '$testFilter'";

$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

// Get total count for pagination
$countResult = $conn->query("SELECT COUNT(*) as cnt FROM reference_questions WHERE $where");
$totalQuestions = $countResult->fetch_assoc()['cnt'];
$totalPages = ceil($totalQuestions / $perPage);

// Get questions
$questions = $conn->query("
    SELECT * FROM reference_questions 
    WHERE $where 
    ORDER BY test_source, section, part, question_number 
    LIMIT $perPage OFFSET $offset
")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reference Questions Manager - TOEFL ITP Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --maroon-primary: #800000;
            --maroon-dark: #5c0000;
            --maroon-light: #a33333;
        }
        body { background-color: #f8f9fa; }
        .sidebar {
            width: 250px;
            background: linear-gradient(135deg, var(--maroon-primary), var(--maroon-dark));
            min-height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            padding-top: 20px;
        }
        .sidebar a {
            color: rgba(255,255,255,0.8);
            padding: 12px 20px;
            display: block;
            text-decoration: none;
            transition: all 0.3s;
        }
        .sidebar a:hover, .sidebar a.active {
            background: rgba(255,255,255,0.1);
            color: white;
        }
        .main-content {
            margin-left: 250px;
            padding: 20px;
        }
        .card { border: none; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .stat-card {
            background: linear-gradient(135deg, var(--maroon-primary), var(--maroon-light));
            color: white;
            border-radius: 10px;
            padding: 20px;
        }
        .stat-card h3 { font-size: 2.5rem; margin-bottom: 5px; }
        .question-text {
            max-width: 400px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .badge-section { font-size: 0.75rem; }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="text-center mb-4">
            <h4 class="text-white">TOEFL ITP Admin</h4>
            <small class="text-white-50">Reference Questions</small>
        </div>
        <a href="index.php"><i class="bi bi-speedometer2 me-2"></i> Dashboard</a>
        <a href="ai_generator_itp.php"><i class="bi bi-robot me-2"></i> AI Generator Pro</a>
        <a href="reference_questions.php" class="active"><i class="bi bi-book me-2"></i> Reference Questions</a>
        <a href="manage_structure.php"><i class="bi bi-list-check me-2"></i> Structure Questions</a>
        <a href="manage_reading.php"><i class="bi bi-book-half me-2"></i> Reading Questions</a>
        <a href="manage_listening.php"><i class="bi bi-headphones me-2"></i> Listening Questions</a>
        <a href="users.php"><i class="bi bi-people me-2"></i> Users</a>
        <a href="settings.php"><i class="bi bi-gear me-2"></i> Settings</a>
        <a href="logout.php"><i class="bi bi-box-arrow-left me-2"></i> Logout</a>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="bi bi-book me-2"></i>Reference Questions Manager</h2>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
                <i class="bi bi-plus-lg me-1"></i> Add Question
            </button>
        </div>

        <!-- Statistics -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stat-card">
                    <h3><?= $stats['total'] ?></h3>
                    <p class="mb-0">Total Questions</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card" style="background: linear-gradient(135deg, #2563eb, #1d4ed8);">
                    <h3><?= $stats['by_section']['structure'] ?? 0 ?></h3>
                    <p class="mb-0">Structure</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card" style="background: linear-gradient(135deg, #059669, #047857);">
                    <h3><?= $stats['by_section']['reading'] ?? 0 ?></h3>
                    <p class="mb-0">Reading</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card" style="background: linear-gradient(135deg, #d97706, #b45309);">
                    <h3><?= $stats['by_section']['listening'] ?? 0 ?></h3>
                    <p class="mb-0">Listening</p>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Test Source</label>
                        <select name="test" class="form-select">
                            <option value="">All Tests</option>
                            <option value="practice_test_a" <?= $testFilter == 'practice_test_a' ? 'selected' : '' ?>>Practice Test A</option>
                            <option value="practice_test_b" <?= $testFilter == 'practice_test_b' ? 'selected' : '' ?>>Practice Test B</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Section</label>
                        <select name="section" class="form-select" id="sectionFilter">
                            <option value="">All Sections</option>
                            <option value="structure" <?= $sectionFilter == 'structure' ? 'selected' : '' ?>>Structure</option>
                            <option value="reading" <?= $sectionFilter == 'reading' ? 'selected' : '' ?>>Reading</option>
                            <option value="listening" <?= $sectionFilter == 'listening' ? 'selected' : '' ?>>Listening</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Part</label>
                        <select name="part" class="form-select" id="partFilter">
                            <option value="">All Parts</option>
                            <?php if ($sectionFilter == 'listening'): ?>
                                <option value="a" <?= $partFilter == 'a' ? 'selected' : '' ?>>Part A</option>
                                <option value="b" <?= $partFilter == 'b' ? 'selected' : '' ?>>Part B</option>
                                <option value="c" <?= $partFilter == 'c' ? 'selected' : '' ?>>Part C</option>
                            <?php elseif ($sectionFilter == 'structure'): ?>
                                <option value="structure" <?= $partFilter == 'structure' ? 'selected' : '' ?>>Structure</option>
                                <option value="written_expression" <?= $partFilter == 'written_expression' ? 'selected' : '' ?>>Written Expression</option>
                            <?php elseif ($sectionFilter == 'reading'): ?>
                                <option value="a" <?= $partFilter == 'a' ? 'selected' : '' ?>>Part A</option>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary me-2"><i class="bi bi-filter me-1"></i> Filter</button>
                        <a href="reference_questions.php" class="btn btn-outline-secondary">Reset</a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Questions Table -->
        <div class="card">
            <div class="card-body">
                <?php if (empty($questions)): ?>
                    <div class="text-center py-5">
                        <i class="bi bi-inbox display-4 text-muted"></i>
                        <p class="text-muted mt-3">No reference questions found.</p>
                        <p class="text-muted">Add questions manually or import from PDF.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Test</th>
                                    <th>Section/Part</th>
                                    <th>Q#</th>
                                    <th>Question</th>
                                    <th>Answer</th>
                                    <th>Difficulty</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($questions as $q): ?>
                                    <tr>
                                        <td><?= $q['id'] ?></td>
                                        <td>
                                            <span class="badge bg-secondary">
                                                <?= $q['test_source'] == 'practice_test_a' ? 'Test A' : 'Test B' ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge badge-section 
                                                <?= $q['section'] == 'structure' ? 'bg-primary' : 
                                                   ($q['section'] == 'reading' ? 'bg-success' : 'bg-warning') ?>">
                                                <?= ucfirst($q['section']) ?> / <?= strtoupper($q['part']) ?>
                                            </span>
                                        </td>
                                        <td><?= $q['question_number'] ?></td>
                                        <td class="question-text"><?= htmlspecialchars($q['question_text']) ?></td>
                                        <td><span class="badge bg-dark"><?= $q['correct_answer'] ?></span></td>
                                        <td>
                                            <span class="badge 
                                                <?= $q['difficulty_level'] == 'easy' ? 'bg-success' : 
                                                   ($q['difficulty_level'] == 'hard' ? 'bg-danger' : 'bg-warning') ?>">
                                                <?= ucfirst($q['difficulty_level']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-primary" onclick="viewQuestion(<?= $q['id'] ?>)">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                            <button class="btn btn-sm btn-outline-danger" onclick="deleteQuestion(<?= $q['id'] ?>)">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <?php if ($totalPages > 1): ?>
                        <nav class="mt-4">
                            <ul class="pagination justify-content-center">
                                <?php if ($page > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?= $page-1 ?>&section=<?= $sectionFilter ?>&part=<?= $partFilter ?>&test=<?= $testFilter ?>">Previous</a>
                                    </li>
                                <?php endif; ?>
                                
                                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                    <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                        <a class="page-link" href="?page=<?= $i ?>&section=<?= $sectionFilter ?>&part=<?= $partFilter ?>&test=<?= $testFilter ?>"><?= $i ?></a>
                                    </li>
                                <?php endfor; ?>
                                
                                <?php if ($page < $totalPages): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?= $page+1 ?>&section=<?= $sectionFilter ?>&part=<?= $partFilter ?>&test=<?= $testFilter ?>">Next</a>
                                    </li>
                                <?php endif; ?>
                            </ul>
                        </nav>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Add Question Modal -->
    <div class="modal fade" id="addModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add Reference Question</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="addQuestionForm">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Test Source</label>
                                    <select name="test_source" class="form-select" required>
                                        <option value="practice_test_a">Practice Test A</option>
                                        <option value="practice_test_b">Practice Test B</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Question Number</label>
                                    <input type="number" name="question_number" class="form-control" required min="1">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Section</label>
                                    <select name="section" class="form-select" id="addSection" required>
                                        <option value="structure">Structure</option>
                                        <option value="reading">Reading</option>
                                        <option value="listening">Listening</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Part</label>
                                    <select name="part" class="form-select" id="addPart" required>
                                        <option value="structure">Structure</option>
                                        <option value="written_expression">Written Expression</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Question Text</label>
                            <textarea name="question_text" class="form-control" rows="3" required></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <label class="form-label">Option A</label>
                                <input type="text" name="option_a" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Option B</label>
                                <input type="text" name="option_b" class="form-control" required>
                            </div>
                        </div>
                        <div class="row mt-2">
                            <div class="col-md-6">
                                <label class="form-label">Option C</label>
                                <input type="text" name="option_c" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Option D</label>
                                <input type="text" name="option_d" class="form-control" required>
                            </div>
                        </div>
                        <div class="row mt-2">
                            <div class="col-md-6">
                                <label class="form-label">Correct Answer</label>
                                <select name="correct_answer" class="form-select" required>
                                    <option value="A">A</option>
                                    <option value="B">B</option>
                                    <option value="C">C</option>
                                    <option value="D">D</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Difficulty</label>
                                <select name="difficulty_level" class="form-select">
                                    <option value="easy">Easy</option>
                                    <option value="medium" selected>Medium</option>
                                    <option value="hard">Hard</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3 mt-2">
                            <label class="form-label">Skill Taxonomy</label>
                            <input type="text" name="skill_taxonomy" class="form-control" placeholder="e.g., noun_phrase_subject, verb_tense">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Passage/Context (for Reading/Listening)</label>
                            <textarea name="passage_text" class="form-control" rows="3"></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Audio Script (for Listening)</label>
                            <textarea name="audio_script" class="form-control" rows="3"></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Explanation</label>
                            <textarea name="explanation" class="form-control" rows="2"></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" onclick="saveQuestion()">Save Question</button>
                </div>
            </div>
        </div>
    </div>

    <!-- View Question Modal -->
    <div class="modal fade" id="viewModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Question Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="viewModalBody">
                    <!-- Content loaded via AJAX -->
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Update part options based on section
        document.getElementById('addSection').addEventListener('change', function() {
            const partSelect = document.getElementById('addPart');
            partSelect.innerHTML = '';
            
            if (this.value === 'structure') {
                partSelect.innerHTML = `
                    <option value="structure">Structure</option>
                    <option value="written_expression">Written Expression</option>
                `;
            } else if (this.value === 'listening') {
                partSelect.innerHTML = `
                    <option value="a">Part A</option>
                    <option value="b">Part B</option>
                    <option value="c">Part C</option>
                `;
            } else if (this.value === 'reading') {
                partSelect.innerHTML = `<option value="a">Reading Comprehension</option>`;
            }
        });

        // Save question
        function saveQuestion() {
            const form = document.getElementById('addQuestionForm');
            const formData = new FormData(form);
            
            // Build options JSON
            const options = {
                A: formData.get('option_a'),
                B: formData.get('option_b'),
                C: formData.get('option_c'),
                D: formData.get('option_d')
            };
            
            formData.delete('option_a');
            formData.delete('option_b');
            formData.delete('option_c');
            formData.delete('option_d');
            formData.append('options', JSON.stringify(options));
            formData.append('action', 'add');
            
            fetch('ajax_reference_questions.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Question added successfully!');
                    location.reload();
                } else {
                    alert('Error: ' + data.error);
                }
            })
            .catch(error => {
                alert('Error: ' + error.message);
            });
        }

        // View question
        function viewQuestion(id) {
            fetch(`ajax_reference_questions.php?action=get&id=${id}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const q = data.question;
                        let html = `
                            <div class="mb-3">
                                <strong>Test:</strong> ${q.test_source == 'practice_test_a' ? 'Practice Test A' : 'Practice Test B'}<br>
                                <strong>Section:</strong> ${q.section} / ${q.part}<br>
                                <strong>Question #:</strong> ${q.question_number}<br>
                                <strong>Difficulty:</strong> ${q.difficulty_level}
                            </div>
                            <div class="mb-3">
                                <strong>Question:</strong><br>
                                ${q.question_text}
                            </div>
                        `;
                        
                        if (q.options) {
                            html += '<div class="mb-3"><strong>Options:</strong><ul>';
                            for (const [key, value] of Object.entries(q.options)) {
                                const isCorrect = key === q.correct_answer;
                                html += `<li style="${isCorrect ? 'color: green; font-weight: bold;' : ''}">${key}. ${value} ${isCorrect ? '✓' : ''}</li>`;
                            }
                            html += '</ul></div>';
                        }
                        
                        if (q.passage_text) {
                            html += `<div class="mb-3"><strong>Passage:</strong><br>${q.passage_text}</div>`;
                        }
                        
                        if (q.audio_script) {
                            html += `<div class="mb-3"><strong>Audio Script:</strong><br>${q.audio_script}</div>`;
                        }
                        
                        if (q.skill_taxonomy) {
                            html += `<div class="mb-3"><strong>Skill:</strong> ${q.skill_taxonomy}</div>`;
                        }
                        
                        if (q.explanation) {
                            html += `<div class="mb-3"><strong>Explanation:</strong><br>${q.explanation}</div>`;
                        }
                        
                        document.getElementById('viewModalBody').innerHTML = html;
                        new bootstrap.Modal(document.getElementById('viewModal')).show();
                    }
                });
        }

        // Delete question
        function deleteQuestion(id) {
            if (confirm('Are you sure you want to delete this question?')) {
                const formData = new FormData();
                formData.append('action', 'delete');
                formData.append('id', id);
                
                fetch('ajax_reference_questions.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Question deleted successfully!');
                        location.reload();
                    } else {
                        alert('Error: ' + data.error);
                    }
                });
            }
        }
    </script>
</body>
</html>
