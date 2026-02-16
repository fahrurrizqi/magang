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
        $rule_name = $_POST['rule_name'] ?? '';
        $grammar_category = $_POST['grammar_category'] ?? '';
        $rule_description = $_POST['rule_description'] ?? '';
        $example_sentences = $_POST['example_sentences'] ?? '[]';
        $common_errors = $_POST['common_errors'] ?? '[]';
        $difficulty_level = $_POST['difficulty_level'] ?? 2;
        
        if ($action === 'create') {
            $stmt = $conn->prepare("INSERT INTO grammar_rules 
                (rule_name, grammar_category, rule_description, example_sentences, common_errors, difficulty_level) 
                VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssi", $rule_name, $grammar_category, $rule_description, 
                $example_sentences, $common_errors, $difficulty_level);
            
            if ($stmt->execute()) {
                $message = 'Grammar rule created successfully!';
                $message_type = 'success';
            } else {
                $message = 'Error creating grammar rule: ' . $conn->error;
                $message_type = 'danger';
            }
        } else {
            $id = $_POST['id'];
            $stmt = $conn->prepare("UPDATE grammar_rules SET 
                rule_name = ?, grammar_category = ?, rule_description = ?, 
                example_sentences = ?, common_errors = ?, difficulty_level = ? WHERE id = ?");
            $stmt->bind_param("sssssii", $rule_name, $grammar_category, $rule_description,
                $example_sentences, $common_errors, $difficulty_level, $id);
            
            if ($stmt->execute()) {
                $message = 'Grammar rule updated successfully!';
                $message_type = 'success';
            } else {
                $message = 'Error updating grammar rule: ' . $conn->error;
                $message_type = 'danger';
            }
        }
    } elseif ($action === 'toggle') {
        $id = $_POST['id'];
        $is_active = $_POST['is_active'] ? 0 : 1;
        $stmt = $conn->prepare("UPDATE grammar_rules SET is_active = ? WHERE id = ?");
        $stmt->bind_param("ii", $is_active, $id);
        $stmt->execute();
    } elseif ($action === 'delete') {
        $id = $_POST['id'];
        $stmt = $conn->prepare("DELETE FROM grammar_rules WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
    }
}

// Get all grammar rules
$category_filter = $_GET['category'] ?? '';
$where = $category_filter ? "WHERE grammar_category = ?" : "";
$params = $category_filter ? [$category_filter] : [];
$types = $category_filter ? 's' : '';

$result = $conn->prepare("SELECT * FROM grammar_rules $where ORDER BY grammar_category, rule_name");
if ($params) $result->bind_param($types, ...$params);
$result->execute();
$rules = $result->get_result()->fetch_all(MYSQLI_ASSOC);

// Get categories
$categories = [];
$result = $conn->query("SELECT DISTINCT grammar_category FROM grammar_rules ORDER BY grammar_category");
while ($row = $result->fetch_assoc()) {
    $categories[] = $row['grammar_category'];
}

// Get stats
$stats = ['total' => 0, 'active' => 0];
$result = $conn->query("SELECT COUNT(*) as total, SUM(is_active) as active FROM grammar_rules");
if ($row = $result->fetch_assoc()) {
    $stats['total'] = $row['total'];
    $stats['active'] = $row['active'];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Grammar Rules - <?php echo htmlspecialchars($website_title); ?></title>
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
        
        .rule-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 12px;
            margin-bottom: 1rem;
            overflow: hidden;
        }
        
        .rule-header {
            padding: 1rem;
            background: var(--background);
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .rule-body { padding: 1rem; display: none; }
        .rule-card.expanded .rule-body { display: block; }
        
        .category-badge {
            background: var(--success-light, #d4edda);
            color: var(--success, #155724);
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: 500;
        }
        
        .example-box, .error-box {
            background: var(--background);
            border-left: 3px solid var(--primary);
            padding: 0.75rem;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
        }
        
        .error-box {
            border-left-color: var(--danger, #dc3545);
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
                            <i class="fas fa-spell-check me-2"></i>
                            Grammar Rules
                        </h2>
                        <p class="text-muted mb-0">Manage grammar rules for structure questions</p>
                    </div>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#ruleModal">
                        <i class="fas fa-plus me-2"></i>Add Rule
                    </button>
                </div>

                <!-- Stats -->
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body text-center">
                                <h3 class="mb-0"><?php echo $stats['total']; ?></h3>
                                <small class="text-muted">Total Rules</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body text-center">
                                <h3 class="mb-0 text-success"><?php echo $stats['active']; ?></h3>
                                <small class="text-muted">Active Rules</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Category Filters -->
                <div class="mb-4">
                    <div class="btn-group flex-wrap">
                        <a href="?" class="btn btn-outline-primary <?php echo !$category_filter ? 'active' : ''; ?>">All</a>
                        <?php foreach ($categories as $cat): ?>
                            <a href="?category=<?php echo urlencode($cat); ?>" 
                               class="btn btn-outline-primary <?php echo $category_filter === $cat ? 'active' : ''; ?>">
                                <?php echo htmlspecialchars($cat); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Alert -->
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show">
                        <?php echo $message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Rules List -->
                <?php if (empty($rules)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                        <h5>No grammar rules found</h5>
                        <p class="text-muted">Create your first grammar rule to get started</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($rules as $rule): ?>
                        <?php 
                        $examples = json_decode($rule['example_sentences'], true) ?? [];
                        $errors = json_decode($rule['common_errors'], true) ?? [];
                        ?>
                        <div class="rule-card" id="rule-<?php echo $rule['id']; ?>">
                            <div class="rule-header" onclick="toggleRule(<?php echo $rule['id']; ?>)">
                                <div class="d-flex align-items-center gap-3">
                                    <div>
                                        <h6 class="mb-0"><?php echo htmlspecialchars($rule['rule_name']); ?></h6>
                                        <small class="text-muted">
                                            <span class="category-badge"><?php echo htmlspecialchars($rule['grammar_category']); ?></span>
                                            • Level <?php echo $rule['difficulty_level']; ?>
                                        </small>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-3">
                                    <span class="badge bg-<?php echo $rule['is_active'] ? 'success' : 'secondary'; ?>">
                                        <?php echo $rule['is_active'] ? 'Active' : 'Inactive'; ?>
                                    </span>
                                    <i class="fas fa-chevron-down"></i>
                                </div>
                            </div>
                            <div class="rule-body">
                                <p><strong>Description:</strong><br>
                                <?php echo nl2br(htmlspecialchars($rule['rule_description'])); ?></p>
                                
                                <?php if (!empty($examples)): ?>
                                    <p><strong>Example Sentences:</strong></p>
                                    <?php foreach ($examples as $ex): ?>
                                        <div class="example-box">
                                            <i class="fas fa-check-circle text-success me-2"></i>
                                            <?php echo htmlspecialchars($ex); ?>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                
                                <?php if (!empty($errors)): ?>
                                    <p><strong>Common Errors:</strong></p>
                                    <?php foreach ($errors as $err): ?>
                                        <div class="error-box">
                                            <i class="fas fa-times-circle text-danger me-2"></i>
                                            <?php echo htmlspecialchars($err); ?>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                
                                <div class="d-flex gap-2 mt-3">
                                    <button class="btn btn-sm btn-primary" 
                                            onclick="editRule(<?php echo htmlspecialchars(json_encode($rule)); ?>)">
                                        <i class="fas fa-edit me-1"></i>Edit
                                    </button>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="action" value="toggle">
                                        <input type="hidden" name="id" value="<?php echo $rule['id']; ?>">
                                        <input type="hidden" name="is_active" value="<?php echo $rule['is_active']; ?>">
                                        <button type="submit" class="btn btn-sm btn-<?php echo $rule['is_active'] ? 'warning' : 'success'; ?>">
                                            <i class="fas fa-toggle-<?php echo $rule['is_active'] ? 'off' : 'on'; ?> me-1"></i>
                                            <?php echo $rule['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                        </button>
                                    </form>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Delete this grammar rule?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo $rule['id']; ?>">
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

    <!-- Rule Modal -->
    <div class="modal fade" id="ruleModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Add Grammar Rule</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="ruleForm">
                    <div class="modal-body">
                        <input type="hidden" name="action" id="formAction" value="create">
                        <input type="hidden" name="id" id="ruleId">
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Rule Name</label>
                                <input type="text" class="form-control" name="rule_name" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Category</label>
                                <input type="text" class="form-control" name="grammar_category" list="categories" required>
                                <datalist id="categories">
                                    <option value="Subject-Verb Agreement">
                                    <option value="Verb Tenses">
                                    <option value="Pronoun Antecedent">
                                    <option value="Parallel Structure">
                                    <option value="Modifier Placement">
                                    <option value="Comparatives">
                                </datalist>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Rule Description</label>
                            <textarea class="form-control" name="rule_description" rows="3" required></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Example Sentences (one per line)</label>
                            <textarea class="form-control" name="example_sentences" rows="4" 
                                      placeholder="The cat eats fish.&#10;The boys play soccer."></textarea>
                            <small class="text-muted">Will be stored as JSON array</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Common Errors (one per line)</label>
                            <textarea class="form-control" name="common_errors" rows="4" 
                                      placeholder="The cat eats fishes.&#10;The boys plays soccer."></textarea>
                            <small class="text-muted">Will be stored as JSON array</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Difficulty Level</label>
                            <select class="form-select" name="difficulty_level">
                                <option value="1">Level 1 - Basic</option>
                                <option value="2" selected>Level 2 - Intermediate</option>
                                <option value="3">Level 3 - Advanced</option>
                                <option value="4">Level 4 - Expert</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Rule</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleRule(id) {
            document.getElementById('rule-' + id).classList.toggle('expanded');
        }
        
        function editRule(rule) {
            document.getElementById('modalTitle').textContent = 'Edit Grammar Rule';
            document.getElementById('formAction').value = 'update';
            document.getElementById('ruleId').value = rule.id;
            
            document.querySelector('#ruleForm [name="rule_name"]').value = rule.rule_name;
            document.querySelector('#ruleForm [name="grammar_category"]').value = rule.grammar_category;
            document.querySelector('#ruleForm [name="rule_description"]').value = rule.rule_description;
            
            // Parse JSON for examples
            try {
                var examples = JSON.parse(rule.example_sentences);
                document.querySelector('#ruleForm [name="example_sentences"]').value = examples.join('\n');
            } catch(e) {
                document.querySelector('#ruleForm [name="example_sentences"]').value = '';
            }
            
            // Parse JSON for errors
            try {
                var errors = JSON.parse(rule.common_errors);
                document.querySelector('#ruleForm [name="common_errors"]').value = errors.join('\n');
            } catch(e) {
                document.querySelector('#ruleForm [name="common_errors"]').value = '';
            }
            
            document.querySelector('#ruleForm [name="difficulty_level"]').value = rule.difficulty_level;
            
            var modal = new bootstrap.Modal(document.getElementById('ruleModal'));
            modal.show();
        }
        
        // Reset form when modal closes
        document.getElementById('ruleModal').addEventListener('hidden.bs.modal', function() {
            document.getElementById('modalTitle').textContent = 'Add Grammar Rule';
            document.getElementById('formAction').value = 'create';
            document.getElementById('ruleId').value = '';
            document.getElementById('ruleForm').reset();
        });
        
        // Convert textarea lines to JSON before submit
        document.getElementById('ruleForm').addEventListener('submit', function(e) {
            var examplesField = this.querySelector('[name="example_sentences"]');
            var errorsField = this.querySelector('[name="common_errors"]');
            
            if (examplesField.value) {
                var lines = examplesField.value.split('\n').filter(line => line.trim());
                examplesField.value = JSON.stringify(lines);
            }
            
            if (errorsField.value) {
                var lines = errorsField.value.split('\n').filter(line => line.trim());
                errorsField.value = JSON.stringify(lines);
            }
        });
    </script>
</body>

</html>
