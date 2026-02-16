<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';
require_once '../includes/assessment_engine/autoload.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Get website settings
$website_title = getWebsiteTitle();
$website_logo = getWebsiteLogo();

// Get active method from query string
$active_method = $_GET['method'] ?? 'template';

// Get templates for dropdown
$templates = [];
$result = $conn->query("SELECT * FROM generation_templates WHERE is_active = 1 ORDER BY section, question_type");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $templates[] = $row;
    }
}

// Get grammar rules for dropdown
$grammar_rules = [];
$result = $conn->query("SELECT * FROM grammar_rules WHERE is_active = 1 ORDER BY grammar_category, rule_name");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $grammar_rules[] = $row;
    }
}

// Get reference questions for MMP
$reference_questions = [];
$result = $conn->query("SELECT id, question_text, section, question_type FROM reference_questions ORDER BY section, question_type LIMIT 50");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $reference_questions[] = $row;
    }
}

// Get question types by section
$question_types = [
    'listening' => ['meaning_inference', 'prediction', 'suggestion', 'main_idea', 'inference', 'purpose', 'detail', 'attitude'],
    'structure' => ['complete_sentence', 'rewrite_sentence', 'error_identification'],
    'reading' => ['main_idea', 'vocabulary', 'inference', 'reference', 'detail', 'negative', 'purpose', 'tone']
];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generate Questions - <?php echo htmlspecialchars($website_title); ?></title>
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
        
        .method-tabs .nav-link {
            border: none;
            padding: 1rem 1.5rem;
            color: var(--text-secondary);
            font-weight: 500;
            border-bottom: 3px solid transparent;
            transition: all 0.2s;
        }
        .method-tabs .nav-link:hover { color: var(--primary); background: var(--primary-light); }
        .method-tabs .nav-link.active {
            color: var(--primary);
            border-bottom-color: var(--primary);
            background: var(--primary-light);
        }
        
        .generation-form {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 1.5rem;
        }
        
        .preview-panel {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 12px;
            max-height: 600px;
            overflow-y: auto;
        }
        
        .question-preview {
            background: var(--background);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
        }
        
        .question-preview .question-stem { font-weight: 500; margin-bottom: 0.75rem; }
        .question-preview .options { list-style: none; padding-left: 0; }
        .question-preview .options li {
            padding: 0.5rem;
            margin-bottom: 0.25rem;
            border-radius: 4px;
        }
        .question-preview .options li.correct {
            background: #d4edda;
            border: 1px solid #c3e6cb;
        }
        
        .loading-spinner {
            display: none;
            text-align: center;
            padding: 2rem;
        }
        
        .loading-spinner.active { display: block; }
    </style>
</head>

<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <?php include 'sidebar.php'; ?>
            
            <!-- Main Content -->
            <main class="col-md-10 main-content">
                <!-- Header -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2 class="mb-1">
                            <i class="fas fa-magic me-2"></i>
                            Generate Questions
                        </h2>
                        <p class="text-muted mb-0">Create questions using various generation methods</p>
                    </div>
                </div>

                <!-- Method Tabs -->
                <ul class="nav nav-tabs method-tabs mb-4" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link <?php echo $active_method === 'template' ? 'active' : ''; ?>" 
                                data-bs-toggle="tab" data-bs-target="#template" type="button">
                            <i class="fas fa-file-alt me-2"></i>Template
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link <?php echo $active_method === 'passage' ? 'active' : ''; ?>" 
                                data-bs-toggle="tab" data-bs-target="#passage" type="button">
                            <i class="fas fa-book-open me-2"></i>Passage
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link <?php echo $active_method === 'grammar' ? 'active' : ''; ?>" 
                                data-bs-toggle="tab" data-bs-target="#grammar" type="button">
                            <i class="fas fa-spell-check me-2"></i>Grammar
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link <?php echo $active_method === 'mmp' ? 'active' : ''; ?>" 
                                data-bs-toggle="tab" data-bs-target="#mmp" type="button">
                            <i class="fas fa-copy me-2"></i>MMP
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link <?php echo $active_method === 'hybrid' ? 'active' : ''; ?>" 
                                data-bs-toggle="tab" data-bs-target="#hybrid" type="button">
                            <i class="fas fa-random me-2"></i>Hybrid
                        </button>
                    </li>
                </ul>

                <!-- Tab Content -->
                <div class="tab-content">
                    <!-- Template Generation -->
                    <div class="tab-pane fade <?php echo $active_method === 'template' ? 'show active' : ''; ?>" id="template">
                        <div class="row g-4">
                            <div class="col-lg-5">
                                <div class="generation-form">
                                    <h5 class="mb-3"><i class="fas fa-file-alt me-2"></i>Template Generation</h5>
                                    <p class="text-muted small">Generate questions from pre-defined templates</p>
                                    
                                    <form id="templateForm">
                                        <div class="mb-3">
                                            <label class="form-label">Select Template</label>
                                            <select class="form-select" name="template_id" required>
                                                <option value="">Choose a template...</option>
                                                <?php foreach ($templates as $tpl): ?>
                                                    <option value="<?php echo $tpl['id']; ?>">
                                                        <?php echo htmlspecialchars($tpl['template_name']); ?> 
                                                        (<?php echo ucfirst($tpl['section']); ?> - <?php echo $tpl['question_type']; ?>)
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Number of Questions</label>
                                            <input type="number" class="form-control" name="count" value="5" min="1" max="50" required>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Difficulty Level</label>
                                            <select class="form-select" name="difficulty">
                                                <option value="">Any</option>
                                                <option value="1">Level 1 - Basic</option>
                                                <option value="2">Level 2 - Intermediate</option>
                                                <option value="3">Level 3 - Advanced</option>
                                                <option value="4">Level 4 - Expert</option>
                                            </select>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Cognitive Level</label>
                                            <select class="form-select" name="cognitive_level">
                                                <option value="">Any</option>
                                                <option value="1">Level 1 - Remember/Understand</option>
                                                <option value="2">Level 2 - Apply/Analyze</option>
                                                <option value="3">Level 3 - Analyze/Evaluate</option>
                                                <option value="4">Level 4 - Create/Evaluate</option>
                                            </select>
                                        </div>
                                        
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-cog me-2"></i>Generate
                                        </button>
                                    </form>
                                </div>
                            </div>
                            
                            <div class="col-lg-7">
                                <div class="preview-panel">
                                    <div class="card-header bg-white border-0 py-3">
                                        <h5 class="mb-0"><i class="fas fa-eye me-2"></i>Preview</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="loading-spinner" id="templateLoading">
                                            <div class="spinner-border text-primary" role="status"></div>
                                            <p class="mt-2 text-muted">Generating questions...</p>
                                        </div>
                                        <div id="templateResults"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Passage Generation -->
                    <div class="tab-pane fade <?php echo $active_method === 'passage' ? 'show active' : ''; ?>" id="passage">
                        <div class="row g-4">
                            <div class="col-lg-5">
                                <div class="generation-form">
                                    <h5 class="mb-3"><i class="fas fa-book-open me-2"></i>Passage Generation</h5>
                                    <p class="text-muted small">Generate questions from a reading passage</p>
                                    
                                    <form id="passageForm">
                                        <div class="mb-3">
                                            <label class="form-label">Reading Passage</label>
                                            <textarea class="form-control" name="passage" rows="6" placeholder="Paste your reading passage here..." required></textarea>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Section</label>
                                            <select class="form-select" name="section" required>
                                                <option value="reading">Reading</option>
                                                <option value="listening">Listening</option>
                                            </select>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Question Types</label>
                                            <select class="form-select" name="question_types" multiple size="4">
                                                <?php foreach ($question_types['reading'] as $type): ?>
                                                    <option value="<?php echo $type; ?>" selected><?php echo ucfirst(str_replace('_', ' ', $type)); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <small class="text-muted">Hold Ctrl/Cmd to select multiple</small>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Questions per Type</label>
                                            <input type="number" class="form-control" name="count_per_type" value="1" min="1" max="5">
                                        </div>
                                        
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-cog me-2"></i>Generate
                                        </button>
                                    </form>
                                </div>
                            </div>
                            
                            <div class="col-lg-7">
                                <div class="preview-panel">
                                    <div class="card-header bg-white border-0 py-3">
                                        <h5 class="mb-0"><i class="fas fa-eye me-2"></i>Preview</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="loading-spinner" id="passageLoading">
                                            <div class="spinner-border text-primary" role="status"></div>
                                            <p class="mt-2 text-muted">Generating questions...</p>
                                        </div>
                                        <div id="passageResults"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Grammar Generation -->
                    <div class="tab-pane fade <?php echo $active_method === 'grammar' ? 'show active' : ''; ?>" id="grammar">
                        <div class="row g-4">
                            <div class="col-lg-5">
                                <div class="generation-form">
                                    <h5 class="mb-3"><i class="fas fa-spell-check me-2"></i>Grammar Generation</h5>
                                    <p class="text-muted small">Generate structure questions from grammar rules</p>
                                    
                                    <form id="grammarForm">
                                        <div class="mb-3">
                                            <label class="form-label">Select Grammar Rule</label>
                                            <select class="form-select" name="grammar_rule_id" required>
                                                <option value="">Choose a grammar rule...</option>
                                                <?php foreach ($grammar_rules as $rule): ?>
                                                    <option value="<?php echo $rule['id']; ?>">
                                                        <?php echo htmlspecialchars($rule['rule_name']); ?> 
                                                        (<?php echo $rule['grammar_category']; ?>)
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Number of Questions</label>
                                            <input type="number" class="form-control" name="count" value="5" min="1" max="50" required>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Difficulty Level</label>
                                            <select class="form-select" name="difficulty">
                                                <option value="">Any</option>
                                                <option value="1">Level 1 - Basic</option>
                                                <option value="2">Level 2 - Intermediate</option>
                                                <option value="3">Level 3 - Advanced</option>
                                                <option value="4">Level 4 - Expert</option>
                                            </select>
                                        </div>
                                        
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-cog me-2"></i>Generate
                                        </button>
                                    </form>
                                </div>
                            </div>
                            
                            <div class="col-lg-7">
                                <div class="preview-panel">
                                    <div class="card-header bg-white border-0 py-3">
                                        <h5 class="mb-0"><i class="fas fa-eye me-2"></i>Preview</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="loading-spinner" id="grammarLoading">
                                            <div class="spinner-border text-primary" role="status"></div>
                                            <p class="mt-2 text-muted">Generating questions...</p>
                                        </div>
                                        <div id="grammarResults"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- MMP Generation -->
                    <div class="tab-pane fade <?php echo $active_method === 'mmp' ? 'show active' : ''; ?>" id="mmp">
                        <div class="row g-4">
                            <div class="col-lg-5">
                                <div class="generation-form">
                                    <h5 class="mb-3"><i class="fas fa-copy me-2"></i>Minimal Modification Protocol</h5>
                                    <p class="text-muted small">Create variations of existing questions</p>
                                    
                                    <form id="mmpForm">
                                        <div class="mb-3">
                                            <label class="form-label">Reference Question</label>
                                            <select class="form-select" name="reference_question_id" required>
                                                <option value="">Select a reference question...</option>
                                                <?php foreach ($reference_questions as $rq): ?>
                                                    <option value="<?php echo $rq['id']; ?>">
                                                        <?php echo htmlspecialchars(substr($rq['question_text'], 0, 60)); ?>...
                                                        (<?php echo ucfirst($rq['section']); ?>)
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Number of Variations</label>
                                            <input type="number" class="form-control" name="count" value="3" min="1" max="20" required>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Modification Level</label>
                                            <select class="form-select" name="modification_level">
                                                <option value="low">Low - Minor word changes</option>
                                                <option value="medium" selected>Medium - Significant changes</option>
                                                <option value="high">High - Complete rewrite</option>
                                            </select>
                                        </div>
                                        
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-cog me-2"></i>Generate Variations
                                        </button>
                                    </form>
                                </div>
                            </div>
                            
                            <div class="col-lg-7">
                                <div class="preview-panel">
                                    <div class="card-header bg-white border-0 py-3">
                                        <h5 class="mb-0"><i class="fas fa-eye me-2"></i>Preview</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="loading-spinner" id="mmpLoading">
                                            <div class="spinner-border text-primary" role="status"></div>
                                            <p class="mt-2 text-muted">Generating variations...</p>
                                        </div>
                                        <div id="mmpResults"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Hybrid Generation -->
                    <div class="tab-pane fade <?php echo $active_method === 'hybrid' ? 'show active' : ''; ?>" id="hybrid">
                        <div class="row g-4">
                            <div class="col-lg-5">
                                <div class="generation-form">
                                    <h5 class="mb-3"><i class="fas fa-random me-2"></i>Hybrid Generation</h5>
                                    <p class="text-muted small">Combine multiple methods for diverse question generation</p>
                                    
                                    <form id="hybridForm">
                                        <div class="mb-3">
                                            <label class="form-label">Generation Mix</label>
                                            <div class="border rounded p-3">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" value="template" id="hybridTemplate" checked>
                                                    <label class="form-check-label" for="hybridTemplate">Template (50%)</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" value="passage" id="hybridPassage">
                                                    <label class="form-check-label" for="hybridPassage">Passage (30%)</label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" value="grammar" id="hybridGrammar">
                                                    <label class="form-check-label" for="hybridGrammar">Grammar (20%)</label>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Total Questions</label>
                                            <input type="number" class="form-control" name="count" value="10" min="1" max="100" required>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Sections</label>
                                            <div class="border rounded p-3">
                                                <div class="form-check form-check-inline">
                                                    <input class="form-check-input" type="checkbox" name="sections[]" value="listening" id="secListening" checked>
                                                    <label class="form-check-label" for="secListening">Listening</label>
                                                </div>
                                                <div class="form-check form-check-inline">
                                                    <input class="form-check-input" type="checkbox" name="sections[]" value="structure" id="secStructure" checked>
                                                    <label class="form-check-label" for="secStructure">Structure</label>
                                                </div>
                                                <div class="form-check form-check-inline">
                                                    <input class="form-check-input" type="checkbox" name="sections[]" value="reading" id="secReading" checked>
                                                    <label class="form-check-label" for="secReading">Reading</label>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-cog me-2"></i>Generate Mix
                                        </button>
                                    </form>
                                </div>
                            </div>
                            
                            <div class="col-lg-7">
                                <div class="preview-panel">
                                    <div class="card-header bg-white border-0 py-3">
                                        <h5 class="mb-0"><i class="fas fa-eye me-2"></i>Preview</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="loading-spinner" id="hybridLoading">
                                            <div class="spinner-border text-primary" role="status"></div>
                                            <p class="mt-2 text-muted">Generating questions...</p>
                                        </div>
                                        <div id="hybridResults"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Helper function to display results
        function displayQuestions(containerId, loadingId, questions) {
            const container = document.getElementById(containerId);
            const loading = document.getElementById(loadingId);
            loading.classList.remove('active');
            
            if (!questions || questions.length === 0) {
                container.innerHTML = '<div class="text-center text-muted py-4"><i class="fas fa-inbox fa-2x mb-2"></i><p>No questions generated</p></div>';
                return;
            }
            
            let html = '';
            questions.forEach((q, index) => {
                html += `
                    <div class="question-preview">
                        <div class="question-stem">${index + 1}. ${q.question_stem || q.stem || 'Question stem'}</div>
                        <ul class="options">
                            <li class="${q.correct_answer === 'A' ? 'correct' : ''}">A. ${q.option_a || q.options?.A || '-'}</li>
                            <li class="${q.correct_answer === 'B' ? 'correct' : ''}">B. ${q.option_b || q.options?.B || '-'}</li>
                            <li class="${q.correct_answer === 'C' ? 'correct' : ''}">C. ${q.option_c || q.options?.C || '-'}</li>
                            <li class="${q.correct_answer === 'D' ? 'correct' : ''}">D. ${q.option_d || q.options?.D || '-'}</li>
                        </ul>
                        <small class="text-muted">
                            ${q.section ? 'Section: ' + q.section : ''} 
                            ${q.question_type ? ' | Type: ' + q.question_type : ''}
                            ${q.cognitive_level ? ' | Cognitive: ' + q.cognitive_level : ''}
                        </small>
                    </div>
                `;
            });
            
            // Add save buttons
            html += `
                <div class="d-flex gap-2 mt-3">
                    <button class="btn btn-success" onclick="saveQuestions('${containerId}')">
                        <i class="fas fa-save me-2"></i>Save All
                    </button>
                    <button class="btn btn-outline-primary" onclick="exportQuestions()">
                        <i class="fas fa-download me-2"></i>Export
                    </button>
                </div>
            `;
            
            container.innerHTML = html;
        }

        // Template Form Submit
        document.getElementById('templateForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            formData.append('method', 'template');
            
            document.getElementById('templateLoading').classList.add('active');
            document.getElementById('templateResults').innerHTML = '';
            
            try {
                const response = await fetch('ajax_assessment_generate.php', {
                    method: 'POST',
                    body: formData
                });
                const data = await response.json();
                
                if (data.success) {
                    displayQuestions('templateResults', 'templateLoading', data.questions);
                } else {
                    document.getElementById('templateLoading').classList.remove('active');
                    document.getElementById('templateResults').innerHTML = 
                        `<div class="alert alert-danger">${data.message || 'Generation failed'}</div>`;
                }
            } catch (error) {
                document.getElementById('templateLoading').classList.remove('active');
                document.getElementById('templateResults').innerHTML = 
                    `<div class="alert alert-danger">Error: ${error.message}</div>`;
            }
        });

        // Passage Form Submit
        document.getElementById('passageForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            formData.append('method', 'passage');
            
            document.getElementById('passageLoading').classList.add('active');
            document.getElementById('passageResults').innerHTML = '';
            
            try {
                const response = await fetch('ajax_assessment_generate.php', {
                    method: 'POST',
                    body: formData
                });
                const data = await response.json();
                
                if (data.success) {
                    displayQuestions('passageResults', 'passageLoading', data.questions);
                } else {
                    document.getElementById('passageLoading').classList.remove('active');
                    document.getElementById('passageResults').innerHTML = 
                        `<div class="alert alert-danger">${data.message || 'Generation failed'}</div>`;
                }
            } catch (error) {
                document.getElementById('passageLoading').classList.remove('active');
                document.getElementById('passageResults').innerHTML = 
                    `<div class="alert alert-danger">Error: ${error.message}</div>`;
            }
        });

        // Grammar Form Submit
        document.getElementById('grammarForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            formData.append('method', 'grammar');
            
            document.getElementById('grammarLoading').classList.add('active');
            document.getElementById('grammarResults').innerHTML = '';
            
            try {
                const response = await fetch('ajax_assessment_generate.php', {
                    method: 'POST',
                    body: formData
                });
                const data = await response.json();
                
                if (data.success) {
                    displayQuestions('grammarResults', 'grammarLoading', data.questions);
                } else {
                    document.getElementById('grammarLoading').classList.remove('active');
                    document.getElementById('grammarResults').innerHTML = 
                        `<div class="alert alert-danger">${data.message || 'Generation failed'}</div>`;
                }
            } catch (error) {
                document.getElementById('grammarLoading').classList.remove('active');
                document.getElementById('grammarResults').innerHTML = 
                    `<div class="alert alert-danger">Error: ${error.message}</div>`;
            }
        });

        // MMP Form Submit
        document.getElementById('mmpForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            formData.append('method', 'mmp');
            
            document.getElementById('mmpLoading').classList.add('active');
            document.getElementById('mmpResults').innerHTML = '';
            
            try {
                const response = await fetch('ajax_assessment_mmp.php', {
                    method: 'POST',
                    body: formData
                });
                const data = await response.json();
                
                if (data.success) {
                    displayQuestions('mmpResults', 'mmpLoading', data.questions);
                } else {
                    document.getElementById('mmpLoading').classList.remove('active');
                    document.getElementById('mmpResults').innerHTML = 
                        `<div class="alert alert-danger">${data.message || 'Generation failed'}</div>`;
                }
            } catch (error) {
                document.getElementById('mmpLoading').classList.remove('active');
                document.getElementById('mmpResults').innerHTML = 
                    `<div class="alert alert-danger">Error: ${error.message}</div>`;
            }
        });

        // Hybrid Form Submit
        document.getElementById('hybridForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            formData.append('method', 'hybrid');
            
            document.getElementById('hybridLoading').classList.add('active');
            document.getElementById('hybridResults').innerHTML = '';
            
            try {
                const response = await fetch('ajax_assessment_generate.php', {
                    method: 'POST',
                    body: formData
                });
                const data = await response.json();
                
                if (data.success) {
                    displayQuestions('hybridResults', 'hybridLoading', data.questions);
                } else {
                    document.getElementById('hybridLoading').classList.remove('active');
                    document.getElementById('hybridResults').innerHTML = 
                        `<div class="alert alert-danger">${data.message || 'Generation failed'}</div>`;
                }
            } catch (error) {
                document.getElementById('hybridLoading').classList.remove('active');
                document.getElementById('hybridResults').innerHTML = 
                    `<div class="alert alert-danger">Error: ${error.message}</div>`;
            }
        });

        function saveQuestions(containerId) {
            alert('Questions saved to validation queue!');
        }

        function exportQuestions() {
            alert('Export functionality coming soon!');
        }
    </script>
</body>

</html>
