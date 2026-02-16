<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$website_title = getWebsiteTitle();

// Get filter status
$status_filter = $_GET['status'] ?? 'pending';
$section_filter = $_GET['section'] ?? '';
$method_filter = $_GET['method'] ?? '';

// Build query
$where = [];
$params = [];
$types = '';

if ($status_filter && $status_filter !== 'all') {
    $where[] = "gq.validation_status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

if ($section_filter) {
    $where[] = "gq.section = ?";
    $params[] = $section_filter;
    $types .= 's';
}

if ($method_filter) {
    $where[] = "gq.generation_method = ?";
    $params[] = $method_filter;
    $types .= 's';
}

$where_clause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Get questions with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 20;
$offset = ($page - 1) * $per_page;

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM generated_questions gq $where_clause";
$stmt = $conn->prepare($count_sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$total_count = $stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_count / $per_page);

// Get questions
$sql = "SELECT gq.*, gs.session_type, gt.template_name, gr.rule_name 
        FROM generated_questions gq 
        LEFT JOIN generation_sessions gs ON gq.session_id = gs.id 
        LEFT JOIN generation_templates gt ON gs.session_type = 'template'
        LEFT JOIN grammar_rules gr ON gs.session_type = 'grammar'
        $where_clause 
        ORDER BY gq.created_at DESC 
        LIMIT ? OFFSET ?";

$params[] = $per_page;
$params[] = $offset;
$types .= 'ii';

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

$questions = [];
while ($row = $result->fetch_assoc()) {
    $questions[] = $row;
}

// Get stats for sidebar
$stats = [
    'pending' => 0,
    'validated' => 0,
    'approved' => 0,
    'rejected' => 0
];

$result = $conn->query("SELECT validation_status, COUNT(*) as count FROM generated_questions GROUP BY validation_status");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $stats[$row['validation_status']] = $row['count'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Validation Queue - <?php echo htmlspecialchars($website_title); ?></title>
    <?php if (function_exists('getFaviconHTML')) echo getFaviconHTML(); ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../includes/modern-theme.css" rel="stylesheet">
    <style>
        body { background-color: var(--background); }
        .admin-sidebar {
            background: var(--surface);
            border-right: 1px solid var(--border);
            height: 100vh;
            position: fixed;
            overflow-y: auto;
            z-index: 100;
        }
        .main-content { margin-left: 16.66667%; padding: 2rem; }
        @media (max-width: 768px) { .main-content { margin-left: 0; padding: 1rem; } }
        
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-validated { background: #cce5ff; color: #004085; }
        .status-approved { background: #d4edda; color: #155724; }
        .status-rejected { background: #f8d7da; color: #721c24; }
        
        .filter-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 1rem;
        }
        
        .question-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 12px;
            margin-bottom: 1rem;
            overflow: hidden;
        }
        
        .question-card-header {
            background: var(--background);
            padding: 1rem;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .question-card-body {
            padding: 1rem;
            display: none;
        }
        
        .question-card.expanded .question-card-body {
            display: block;
        }
        
        .question-text {
            font-weight: 500;
            margin-bottom: 0.75rem;
        }
        
        .options-list {
            list-style: none;
            padding: 0;
        }
        
        .options-list li {
            padding: 0.5rem;
            margin-bottom: 0.25rem;
            border-radius: 4px;
            background: var(--background);
        }
        
        .options-list li.correct {
            background: #d4edda;
            border: 1px solid #c3e6cb;
        }
        
        .action-buttons .btn {
            padding: 0.25rem 0.75rem;
            font-size: 0.875rem;
        }
        
        .bulk-actions {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 1rem;
            margin-bottom: 1rem;
        }
    </style>
</head>

<body>
    <div class="container-fluid">
        <div class="row">
            <?php include 'sidebar.php'; ?>
            
            <main class="col-md-10 main-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2 class="mb-1">
                            <i class="fas fa-check-circle me-2"></i>
                            Validation Queue
                        </h2>
                        <p class="text-muted mb-0">Review and validate generated questions</p>
                    </div>
                </div>

                <!-- Stats -->
                <div class="row g-3 mb-4">
                    <div class="col-md-3">
                        <a href="?status=pending" class="text-decoration-none">
                            <div class="card border-0 shadow-sm">
                                <div class="card-body text-center">
                                    <h3 class="mb-0 text-warning"><?php echo number_format($stats['pending']); ?></h3>
                                    <small class="text-muted">Pending</small>
                                </div>
                            </div>
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="?status=validated" class="text-decoration-none">
                            <div class="card border-0 shadow-sm">
                                <div class="card-body text-center">
                                    <h3 class="mb-0 text-info"><?php echo number_format($stats['validated']); ?></h3>
                                    <small class="text-muted">Validated</small>
                                </div>
                            </div>
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="?status=approved" class="text-decoration-none">
                            <div class="card border-0 shadow-sm">
                                <div class="card-body text-center">
                                    <h3 class="mb-0 text-success"><?php echo number_format($stats['approved']); ?></h3>
                                    <small class="text-muted">Approved</small>
                                </div>
                            </div>
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="?status=rejected" class="text-decoration-none">
                            <div class="card border-0 shadow-sm">
                                <div class="card-body text-center">
                                    <h3 class="mb-0 text-danger"><?php echo number_format($stats['rejected']); ?></h3>
                                    <small class="text-muted">Rejected</small>
                                </div>
                            </div>
                        </a>
                    </div>
                </div>

                <!-- Filters -->
                <div class="filter-card mb-4">
                    <form method="GET" class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status">
                                <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All</option>
                                <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="validated" <?php echo $status_filter === 'validated' ? 'selected' : ''; ?>>Validated</option>
                                <option value="approved" <?php echo $status_filter === 'approved' ? 'selected' : ''; ?>>Approved</option>
                                <option value="rejected" <?php echo $status_filter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Section</label>
                            <select class="form-select" name="section">
                                <option value="">All Sections</option>
                                <option value="listening" <?php echo $section_filter === 'listening' ? 'selected' : ''; ?>>Listening</option>
                                <option value="structure" <?php echo $section_filter === 'structure' ? 'selected' : ''; ?>>Structure</option>
                                <option value="reading" <?php echo $section_filter === 'reading' ? 'selected' : ''; ?>>Reading</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Method</label>
                            <select class="form-select" name="method">
                                <option value="">All Methods</option>
                                <option value="template" <?php echo $method_filter === 'template' ? 'selected' : ''; ?>>Template</option>
                                <option value="passage" <?php echo $method_filter === 'passage' ? 'selected' : ''; ?>>Passage</option>
                                <option value="grammar" <?php echo $method_filter === 'grammar' ? 'selected' : ''; ?>>Grammar</option>
                                <option value="mmp" <?php echo $method_filter === 'mmp' ? 'selected' : ''; ?>>MMP</option>
                            </select>
                        </div>
                        <div class="col-md-3 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-filter me-2"></i>Filter
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Bulk Actions -->
                <div class="bulk-actions d-flex justify-content-between align-items-center">
                    <div>
                        <span class="text-muted">Showing <?php echo count($questions); ?> of <?php echo $total_count; ?> questions</span>
                    </div>
                    <div class="d-flex gap-2">
                        <button class="btn btn-success btn-sm" onclick="bulkAction('approve')">
                            <i class="fas fa-check me-1"></i> Approve Selected
                        </button>
                        <button class="btn btn-danger btn-sm" onclick="bulkAction('reject')">
                            <i class="fas fa-times me-1"></i> Reject Selected
                        </button>
                        <button class="btn btn-warning btn-sm" onclick="bulkAction('regenerate')">
                            <i class="fas fa-redo me-1"></i> Regenerate
                        </button>
                    </div>
                </div>

                <!-- Questions List -->
                <?php if (empty($questions)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                        <h5>No questions found</h5>
                        <p class="text-muted">Try adjusting your filters or generate new questions</p>
                        <a href="assessment_generator.php" class="btn btn-primary">Generate Questions</a>
                    </div>
                <?php else: ?>
                    <?php foreach ($questions as $question): ?>
                        <div class="question-card" id="question-<?php echo $question['id']; ?>">
                            <div class="question-card-header" onclick="toggleQuestion(<?php echo $question['id']; ?>)">
                                <div class="d-flex align-items-center gap-3">
                                    <input type="checkbox" class="form-check-input question-checkbox" 
                                           data-id="<?php echo $question['id']; ?>">
                                    <div>
                                        <div class="question-text">
                                            <?php echo htmlspecialchars(substr($question['question_stem'], 0, 80)); ?>...
                                        </div>
                                        <small class="text-muted">
                                            <?php echo ucfirst($question['section']); ?> • 
                                            <?php echo ucfirst($question['generation_method']); ?> • 
                                            <?php echo ucfirst($question['question_type']); ?> • 
                                            <?php echo date('M d, Y H:i', strtotime($question['created_at'])); ?>
                                        </small>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-3">
                                    <span class="status-badge status-<?php echo $question['validation_status']; ?>">
                                        <?php echo ucfirst($question['validation_status']); ?>
                                    </span>
                                    <i class="fas fa-chevron-down"></i>
                                </div>
                            </div>
                            <div class="question-card-body">
                                <?php if ($question['passage_text']): ?>
                                    <div class="mb-3">
                                        <strong>Passage:</strong>
                                        <p class="mb-0 text-muted"><?php echo htmlspecialchars(substr($question['passage_text'], 0, 300)); ?>...</p>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="mb-3">
                                    <strong>Question:</strong>
                                    <p class="mb-0"><?php echo htmlspecialchars($question['question_stem']); ?></p>
                                </div>
                                
                                <div class="mb-3">
                                    <strong>Options:</strong>
                                    <ul class="options-list">
                                        <li class="<?php echo $question['correct_answer'] === 'A' ? 'correct' : ''; ?>">
                                            A. <?php echo htmlspecialchars($question['option_a']); ?>
                                        </li>
                                        <li class="<?php echo $question['correct_answer'] === 'B' ? 'correct' : ''; ?>">
                                            B. <?php echo htmlspecialchars($question['option_b']); ?>
                                        </li>
                                        <li class="<?php echo $question['correct_answer'] === 'C' ? 'correct' : ''; ?>">
                                            C. <?php echo htmlspecialchars($question['option_c']); ?>
                                        </li>
                                        <li class="<?php echo $question['correct_answer'] === 'D' ? 'correct' : ''; ?>">
                                            D. <?php echo htmlspecialchars($question['option_d']); ?>
                                        </li>
                                    </ul>
                                </div>
                                
                                <?php if ($question['explanation']): ?>
                                    <div class="mb-3">
                                        <strong>Explanation:</strong>
                                        <p class="mb-0 text-muted"><?php echo htmlspecialchars($question['explanation']); ?></p>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="action-buttons d-flex gap-2">
                                    <button class="btn btn-success" onclick="approveQuestion(<?php echo $question['id']; ?>)">
                                        <i class="fas fa-check me-1"></i> Approve
                                    </button>
                                    <button class="btn btn-danger" onclick="rejectQuestion(<?php echo $question['id']; ?>)">
                                        <i class="fas fa-times me-1"></i> Reject
                                    </button>
                                    <button class="btn btn-info" onclick="validateQuestion(<?php echo $question['id']; ?>)">
                                        <i class="fas fa-search me-1"></i> Run Validation
                                    </button>
                                    <button class="btn btn-warning" onclick="regenerateQuestion(<?php echo $question['id']; ?>)">
                                        <i class="fas fa-redo me-1"></i> Regenerate
                                    </button>
                                </div>
                                
                                <?php if ($question['validation_notes']): ?>
                                    <div class="mt-3 p-3 bg-light rounded">
                                        <strong>Validation Notes:</strong>
                                        <p class="mb-0 text-muted"><?php echo htmlspecialchars($question['validation_notes']); ?></p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    
                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                        <nav>
                            <ul class="pagination justify-content-center">
                                <?php if ($page > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?php echo $page - 1; ?>&status=<?php echo $status_filter; ?>&section=<?php echo $section_filter; ?>&method=<?php echo $method_filter; ?>">Previous</a>
                                    </li>
                                <?php endif; ?>
                                
                                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                    <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $i; ?>&status=<?php echo $status_filter; ?>&section=<?php echo $section_filter; ?>&method=<?php echo $method_filter; ?>"><?php echo $i; ?></a>
                                    </li>
                                <?php endfor; ?>
                                
                                <?php if ($page < $total_pages): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?php echo $page + 1; ?>&status=<?php echo $status_filter; ?>&section=<?php echo $section_filter; ?>&method=<?php echo $method_filter; ?>">Next</a>
                                    </li>
                                <?php endif; ?>
                            </ul>
                        </nav>
                    <?php endif; ?>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleQuestion(id) {
            const card = document.getElementById('question-' + id);
            card.classList.toggle('expanded');
        }
        
        function approveQuestion(id) {
            fetch('ajax_assessment_approve.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'question_id=' + id
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            });
        }
        
        function rejectQuestion(id) {
            const notes = prompt('Enter rejection reason (optional):');
            fetch('ajax_assessment_reject.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'question_id=' + id + '&notes=' + encodeURIComponent(notes || '')
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            });
        }
        
        function validateQuestion(id) {
            fetch('ajax_assessment_validate.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'question_id=' + id
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    alert('Validation complete!\nScore: ' + data.validation_score + '%');
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            });
        }
        
        function regenerateQuestion(id) {
            if (confirm('Regenerate this question?')) {
                alert('Regeneration not yet implemented');
            }
        }
        
        function bulkAction(action) {
            const checkboxes = document.querySelectorAll('.question-checkbox:checked');
            const ids = Array.from(checkboxes).map(cb => cb.dataset.id);
            
            if (ids.length === 0) {
                alert('Please select at least one question');
                return;
            }
            
            if (action === 'approve') {
                fetch('ajax_assessment_approve.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'question_ids=' + ids.join(',')
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) location.reload();
                    else alert('Error: ' + data.message);
                });
            } else if (action === 'reject') {
                const notes = prompt('Enter rejection reason (optional):');
                fetch('ajax_assessment_reject.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'question_ids=' + ids.join(',') + '&notes=' + encodeURIComponent(notes || '')
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) location.reload();
                    else alert('Error: ' + data.message);
                });
            } else if (action === 'regenerate') {
                alert('Bulk regeneration not yet implemented');
            }
        }
    </script>
</body>

</html>
