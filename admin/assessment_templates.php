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

// Handle CRUD operations
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create' || $action === 'update') {
        $template_name = $_POST['template_name'] ?? '';
        $section = $_POST['section'] ?? '';
        $question_type = $_POST['question_type'] ?? '';
        $template_pattern = $_POST['template_pattern'] ?? '';
        $stem_pattern = $_POST['stem_pattern'] ?? '';
        $option_patterns = $_POST['option_patterns'] ?? '[]';
        $correct_answer_pattern = $_POST['correct_answer_pattern'] ?? 'A';
        $cognitive_level = $_POST['cognitive_level'] ?? 2;
        $difficulty_weight = $_POST['difficulty_weight'] ?? 5;
        
        if ($action === 'create') {
            $stmt = $conn->prepare("INSERT INTO generation_templates 
                (template_name, section, question_type, template_pattern, stem_pattern, 
                 option_patterns, correct_answer_pattern, cognitive_level, difficulty_weight) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssssii", $template_name, $section, $question_type, 
                $template_pattern, $stem_pattern, $option_patterns, 
                $correct_answer_pattern, $cognitive_level, $difficulty_weight);
            
            if ($stmt->execute()) {
                $message = 'Template created successfully!';
                $message_type = 'success';
            } else {
                $message = 'Error creating template: ' . $conn->error;
                $message_type = 'danger';
            }
        } else {
            $id = $_POST['id'];
            $stmt = $conn->prepare("UPDATE generation_templates SET 
                template_name = ?, section = ?, question_type = ?, template_pattern = ?, 
                stem_pattern = ?, option_patterns = ?, correct_answer_pattern = ?, 
                cognitive_level = ?, difficulty_weight = ? WHERE id = ?");
            $stmt->bind_param("sssssssiii", $template_name, $section, $question_type,
                $template_pattern, $stem_pattern, $option_patterns,
                $correct_answer_pattern, $cognitive_level, $difficulty_weight, $id);
            
            if ($stmt->execute()) {
                $message = 'Template updated successfully!';
                $message_type = 'success';
            } else {
                $message = 'Error updating template: ' . $conn->error;
                $message_type = 'danger';
            }
        }
    } elseif ($action === 'toggle') {
        $id = $_POST['id'];
        $is_active = $_POST['is_active'] ? 0 : 1;
        $stmt = $conn->prepare("UPDATE generation_templates SET is_active = ? WHERE id = ?");
        $stmt->bind_param("ii", $is_active, $id);
        $stmt->execute();
    } elseif ($action === 'delete') {
        $id = $_POST['id'];
        $stmt = $conn->prepare("DELETE FROM generation_templates WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
    }
}

// Get all templates
$section_filter = $_GET['section'] ?? '';
$where = $section_filter ? "WHERE section = ?" : "";
$params = $section_filter ? [$section_filter] : [];
$types = $section_filter ? 's' : '';

$result = $conn->prepare("SELECT * FROM generation_templates $where ORDER BY section, question_type");
if ($params) $result->bind_param($types, ...$params);
$result->execute();
$templates = $result->get_result()->fetch_all(MYSQLI_ASSOC);

// Get stats
$stats = ['total' => 0, 'active' => 0, 'by_section' => []];
$result = $conn->query("SELECT COUNT(*) as total, SUM(is_active) as active FROM generation_templates");
if ($row = $result->fetch_assoc()) {
    $stats['total'] = $row['total'];
    $stats['active'] = $row['active'];
}
$result = $conn->query("SELECT section, COUNT(*) as count FROM generation_templates GROUP BY section");
while ($row = $result->fetch_assoc()) {
    $stats['by_section'][$row['section']] = $row['count'];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Templates - <?php echo htmlspecialchars($website_title); ?></title>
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
        
        .template-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 12px;
            margin-bottom: 1rem;
            overflow: hidden;
        }
        
        .template-header {
            padding: 1rem;
            background: var(--background);
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .template-body { padding: 1rem; display: none; }
        .template-card.expanded .template-body { display: block; }
        
        .usage-badge {
            background: var(--primary-light);
            color: var(--primary);
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.75rem;
        }
        
        .modal-lg { max-width: 800px; }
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
                            <i class="fas fa-file-alt me-2"></i>
                            Template Management
                        </h2>
                        <p class="text-muted mb-0">Manage question generation templates</p>
                    </div>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#templateModal">
                        <i class="fas fa-plus me-2"></i>Add Template
                    </button>
                </div>

                <!-- Stats -->
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body text-center">
                                <h3 class="mb-0"><?php echo $stats['total']; ?></h3>
                                <small class="text-muted">Total Templates</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body text-center">
                                <h3 class="mb-0 text-success"><?php echo $stats['active']; ?></h3>
                                <small class="text-muted">Active</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body text-center">
                                <h3 class="mb-0 text-primary"><?php echo $stats['total'] - $stats['active']; ?></h3>
                                <small class="text-muted">Inactive</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filters -->
                <div class="mb-4">
                    <div class="btn-group">
                        <a href="?" class="btn btn-outline-primary <?php echo !$section_filter ? 'active' : ''; ?>">All</a>
                        <a href="?section=listening" class="btn btn-outline-primary <?php echo $section_filter === 'listening' ? 'active' : ''; ?>">Listening</a>
                        <a href="?section=structure" class="btn btn-outline-primary <?php echo $section_filter === 'structure' ? 'active' : ''; ?>">Structure</a>
                        <a href="?section=reading" class="btn btn-outline-primary <?php echo $section_filter === 'reading' ? 'active' : ''; ?>">Reading</a>
                    </div>
                </div>

                <!-- Alert -->
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show">
                        <?php echo $message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Templates List -->
                <?php if (empty($templates)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                        <h5>No templates found</h5>
                        <p class="text-muted">Create your first template to get started</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($templates as $template): ?>
                        <div class="template-card" id="template-<?php echo $template['id']; ?>">
                            <div class="template-header" onclick="toggleTemplate(<?php echo $template['id']; ?>)">
                                <div class="d-flex align-items-center gap-3">
                                    <div>
                                        <h6 class="mb-0"><?php echo htmlspecialchars($template['template_name']); ?></h6>
                                        <small class="text-muted">
                                            <?php echo ucfirst($template['section']); ?> • 
                                            <?php echo $template['question_type']; ?> • 
                                            Level <?php echo $template['cognitive_level']; ?>
                                        </small>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-3">
                                    <span class="usage-badge">
                                        <i class="fas fa-redo me-1"></i><?php echo $template['usage_count']; ?> uses
                                    </span>
                                    <span class="badge bg-<?php echo $template['is_active'] ? 'success' : 'secondary'; ?>">
                                        <?php echo $template['is_active'] ? 'Active' : 'Inactive'; ?>
                                    </span>
                                    <i class="fas fa-chevron-down"></i>
                                </div>
                            </div>
                            <div class="template-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <p><strong>Template Pattern:</strong><br>
                                        <code><?php echo htmlspecialchars($template['template_pattern']); ?></code></p>
                                        <p><strong>Stem Pattern:</strong><br>
                                        <code><?php echo htmlspecialchars($template['stem_pattern']); ?></code></p>
                                        <p><strong>Correct Answer:</strong> <?php echo $template['correct_answer_pattern']; ?></p>
                                    </div>
                                    <div class="col-md-6">
                                        <p><strong>Difficulty:</strong> <?php echo $template['difficulty_weight']; ?>/10</p>
                                        <p><strong>Cognitive Level:</strong> <?php echo $template['cognitive_level']; ?>/4</p>
                                        <p><strong>Created:</strong> <?php echo date('M d, Y', strtotime($template['created_at'])); ?></p>
                                    </div>
                                </div>
                                <div class="d-flex gap-2 mt-3">
                                    <button class="btn btn-sm btn-primary" 
                                            onclick="editTemplate(<?php echo htmlspecialchars(json_encode($template)); ?>)">
                                        <i class="fas fa-edit me-1"></i>Edit
                                    </button>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="action" value="toggle">
                                        <input type="hidden" name="id" value="<?php echo $template['id']; ?>">
                                        <input type="hidden" name="is_active" value="<?php echo $template['is_active']; ?>">
                                        <button type="submit" class="btn btn-sm btn-<?php echo $template['is_active'] ? 'warning' : 'success'; ?>">
                                            <i class="fas fa-toggle-<?php echo $template['is_active'] ? 'off' : 'on'; ?> me-1"></i>
                                            <?php echo $template['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                        </button>
                                    </form>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Delete this template?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo $template['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">
                                            <i class="fas fa-trash me-1"></i>Delete
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <!-- Template Modal -->
    <div class="modal fade" id="templateModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Add Template</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="templateForm">
                    <div class="modal-body">
                        <input type="hidden" name="action" id="formAction" value="create">
                        <input type="hidden" name="id" id="templateId">
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Template Name</label>
                                <input type="text" class="form-control" name="template_name" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Section</label>
                                <select class="form-select" name="section" required>
                                    <option value="listening">Listening</option>
                                    <option value="structure">Structure</option>
                                    <option value="reading">Reading</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Question Type</label>
                                <input type="text" class="form-control" name="question_type" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Template Pattern</label>
                            <textarea class="form-control" name="template_pattern" rows="2" required></textarea>
                            <small class="text-muted">Use placeholders like [SPEAKER], [TOPIC], [WORD], etc.</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Stem Pattern</label>
                            <textarea class="form-control" name="stem_pattern" rows="2" required></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Option Patterns (JSON)</label>
                            <textarea class="form-control" name="option_patterns" rows="2" placeholder='["Option A", "Option B", "Option C", "Option D"]'></textarea>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-4">
                                <label class="form-label">Correct Answer</label>
                                <select class="form-select" name="correct_answer_pattern">
                                    <option value="A">A</option>
                                    <option value="B">B</option>
                                    <option value="C">C</option>
                                    <option value="D">D</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Cognitive Level</label>
                                <select class="form-select" name="cognitive_level">
                                    <option value="1">Level 1 - Remember</option>
                                    <option value="2" selected>Level 2 - Apply</option>
                                    <option value="3">Level 3 - Analyze</option>
                                    <option value="4">Level 4 - Evaluate</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Difficulty (1-10)</label>
                                <input type="number" class="form-control" name="difficulty_weight" value="5" min="1" max="10">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Template</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleTemplate(id) {
            document.getElementById('template-' + id).classList.toggle('expanded');
        }
        
        function editTemplate(template) {
            document.getElementById('modalTitle').textContent = 'Edit Template';
            document.getElementById('formAction').value = 'update';
            document.getElementById('templateId').value = template.id;
            
            document.querySelector('#templateForm [name="template_name"]').value = template.template_name;
            document.querySelector('#templateForm [name="section"]').value = template.section;
            document.querySelector('#templateForm [name="question_type"]').value = template.question_type;
            document.querySelector('#templateForm [name="template_pattern"]').value = template.template_pattern;
            document.querySelector('#templateForm [name="stem_pattern"]').value = template.stem_pattern;
            document.querySelector('#templateForm [name="option_patterns"]').value = template.option_patterns;
            document.querySelector('#templateForm [name="correct_answer_pattern"]').value = template.correct_answer_pattern;
            document.querySelector('#templateForm [name="cognitive_level"]').value = template.cognitive_level;
            document.querySelector('#templateForm [name="difficulty_weight"]').value = template.difficulty_weight;
            
            var modal = new bootstrap.Modal(document.getElementById('templateModal'));
            modal.show();
        }
        
        // Reset form when modal closes
        document.getElementById('templateModal').addEventListener('hidden.bs.modal', function() {
            document.getElementById('modalTitle').textContent = 'Add Template';
            document.getElementById('formAction').value = 'create';
            document.getElementById('templateId').value = '';
            document.getElementById('templateForm').reset();
        });
    </script>
</body>

</html>
