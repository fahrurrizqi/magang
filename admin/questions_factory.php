<?php
/**
 * Questions Factory Manager
 * 
 * Admin interface for the 5-stage question generation pipeline
 */

require_once '../includes/config.php';
require_once 'includes/admin_config.php';
require_once '../includes/QuestionFactoryHelper.php';
require_once '../includes/settings.php';

// Check admin authentication
session_start();
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$website_title = getWebsiteTitle();

// Get statistics
$stats = QuestionFactoryHelper::getStats();

// Get available skills
$structureSkills = [
    'structure' => [
        'noun_phrase_subject', 'noun_clause', 'relative_clause', 'passive_voice',
        'conjunction', 'participle_phrase', 'comparison', 'existential_there',
        'preposition_phrase', 'inversion', 'infinitive', 'reduced_relative_clause',
        'subject_verb_agreement', 'verb_tense', 'superlative'
    ],
    'written_expression' => [
        'parallel_structure', 'subject_verb_agreement', 'word_form', 'pronoun_reference',
        'article_usage', 'preposition_choice', 'verb_tense', 'comparison',
        'dangling_modifier', 'conjunction', 'redundancy', 'count_noncount',
        'relative_pronoun', 'verb_preposition_pattern'
    ]
];

$readingSkills = [
    'main_idea', 'detail', 'inference', 'vocabulary_context', 'reference',
    'author_purpose', 'organization', 'tone'
];

$listeningSkills = [
    'implication', 'suggestion', 'inference', 'detail', 'main_idea',
    'speaker_attitude', 'purpose', 'prediction'
];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Questions Factory - <?php echo htmlspecialchars($website_title); ?></title>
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

        /* Content Card */
        .content-card {
            background: white;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }

        .card-header-tabs {
            margin-bottom: -1.5rem; /* Pull tabs down to border */
            border-bottom: 0;
        }
        
        .nav-tabs .nav-link {
            border: none;
            border-bottom: 2px solid transparent;
            color: #64748b;
            font-weight: 600;
            padding: 1rem 1.5rem;
            transition: all 0.2s;
        }
        
        .nav-tabs .nav-link:hover {
            color: #2563eb;
            background: transparent;
        }
        
        .nav-tabs .nav-link.active {
            color: #2563eb;
            background: transparent;
            border-bottom-color: #2563eb;
        }

        /* Stats Cards */
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            border: 1px solid #e2e8f0;
            position: relative;
            overflow: hidden;
            transition: transform 0.2s;
        }

        .stat-card:hover {
            transform: translateY(-2px);
        }

        .stat-card h3 {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.25rem;
            color: #0f172a;
        }
        
        .stat-card .label {
            color: #64748b;
            font-size: 0.875rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .stat-card .icon {
            position: absolute;
            right: 1.5rem;
            top: 50%;
            transform: translateY(-50%);
            font-size: 2.5rem;
            opacity: 0.1;
            color: inherit;
        }

        .stat-primary { border-left: 4px solid #2563eb; }
        .stat-icon-primary { color: #2563eb; }
        
        .stat-warning { border-left: 4px solid #f59e0b; }
        .stat-icon-warning { color: #f59e0b; }
        
        .stat-success { border-left: 4px solid #10b981; }
        .stat-icon-success { color: #10b981; }
        
        .stat-info { border-left: 4px solid #3b82f6; }
        .stat-icon-info { color: #3b82f6; }

        /* Generator Results */
        .result-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            margin-bottom: 1rem;
            transition: all 0.2s;
        }
        
        .result-card.success { border-left: 4px solid #10b981; }
        .result-card.error { border-left: 4px solid #ef4444; }

        /* Draft Table */
        .table-custom th {
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.05em;
            color: #64748b;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            padding: 1rem;
        }
        
        .table-custom td {
            padding: 1rem;
            vertical-align: middle;
            border-bottom: 1px solid #f1f5f9;
            font-size: 0.9rem;
        }

        .question-preview {
            max-width: 300px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* JSON Editor */
        #draftJsonEditor {
            font-family: 'Monaco', 'Consolas', monospace;
            font-size: 0.85rem;
            line-height: 1.5;
            background-color: #f8fafc;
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
                        <h1 class="fw-bold mb-1" style="color: #0f172a;">Questions Factory</h1>
                        <p class="text-muted mb-0">AI-powered question generation pipeline</p>
                    </div>
                    <div>
                        <?php $activeAi = getActiveAIProvider(); ?>
                        <div class="d-flex align-items-center gap-2 bg-white px-3 py-2 rounded-pill shadow-sm border">
                            <i class="fas fa-robot text-primary"></i>
                            <span class="fw-bold small text-dark">
                                <?= htmlspecialchars(($activeAi['provider'] ?? 'unknown') . (isset($activeAi['llm']) ? (' / ' . $activeAi['llm']) : '')) ?>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Stats Row -->
                <div class="row g-4 mb-4">
                    <div class="col-md-3">
                        <div class="stat-card stat-primary">
                            <h3><?= $stats['total'] ?></h3>
                            <div class="label">Total Drafts</div>
                            <i class="fas fa-layer-group icon stat-icon-primary"></i>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card stat-warning">
                            <h3><?= $stats['pending'] ?></h3>
                            <div class="label">Pending Review</div>
                            <i class="fas fa-hourglass-half icon stat-icon-warning"></i>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card stat-success">
                            <h3><?= $stats['approved'] ?></h3>
                            <div class="label">Approved</div>
                            <i class="fas fa-check-circle icon stat-icon-success"></i>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card stat-info">
                            <h3><?= $stats['published'] ?></h3>
                            <div class="label">Published</div>
                            <i class="fas fa-cloud-upload-alt icon stat-icon-info"></i>
                        </div>
                    </div>
                </div>

                <!-- Main Interface -->
                <div class="content-card p-0 overflow-hidden">
                    <div class="card-header bg-white px-4 pt-3 pb-3">
                        <ul class="nav nav-tabs card-header-tabs" id="factoryTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active" id="structure-tab" data-bs-toggle="tab" data-bs-target="#structure" type="button" role="tab">Structure</button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="reading-tab" data-bs-toggle="tab" data-bs-target="#reading" type="button" role="tab">Reading</button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="listening-tab" data-bs-toggle="tab" data-bs-target="#listening" type="button" role="tab">Listening</button>
                            </li>
                        </ul>
                    </div>
                    <div class="card-body p-4">
                        <div class="tab-content" id="factoryTabsContent">
                            <!-- Structure Tab -->
                            <div class="tab-pane fade show active" id="structure" role="tabpanel">
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="bg-light p-4 rounded-3 border">
                                            <h6 class="fw-bold mb-3 text-uppercase small text-muted ls-1">Generator Settings</h6>
                                            <form id="structureForm">
                                                <input type="hidden" name="section" value="structure">
                                                <div class="mb-3">
                                                    <label class="form-label small fw-bold">Part</label>
                                                    <select name="part" class="form-select tg-select">
                                                        <option value="structure">Part A: Structure</option>
                                                        <option value="written_expression">Part B: Written Expression</option>
                                                    </select>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label small fw-bold">Count</label>
                                                    <input type="number" name="count" class="form-control" value="5" min="1" max="10">
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label small fw-bold">Difficulty</label>
                                                    <select name="difficulty" class="form-select tg-select">
                                                        <option value="easy">Easy</option>
                                                        <option value="medium" selected>Medium</option>
                                                        <option value="hard">Hard</option>
                                                    </select>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label small fw-bold">Skill Focus</label>
                                                    <select name="skill_focus[]" class="form-select tg-select" multiple size="5">
                                                        <?php foreach ($structureSkills['structure'] as $skill): ?>
                                                            <option value="<?= $skill ?>"><?= str_replace('_', ' ', ucfirst($skill)) ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <small class="text-muted d-block mt-1" style="font-size: 0.75rem;">Hold Ctrl/Cmd to select multiple</small>
                                                </div>
                                                <div class="d-grid gap-2 mt-4">
                                                    <button type="button" class="btn btn-outline-primary" onclick="analyzeBlueprint('structure')">
                                                        <i class="fas fa-search me-1"></i> Analyze Blueprint
                                                    </button>
                                                    <button type="button" class="btn btn-primary" onclick="runPipeline('structure')">
                                                        <i class="fas fa-bolt me-1"></i> Generate Questions
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                    <div class="col-md-8">
                                        <div id="structureResults" class="h-100">
                                            <div class="text-center py-5 text-muted h-100 d-flex flex-column justify-content-center align-items-center border rounded-3 bg-light border-dashed">
                                                <i class="fas fa-arrow-left fa-3x mb-3 text-secondary opacity-50"></i>
                                                <p class="mb-0 fw-medium">Configure settings and click Generate to start.</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Reading Tab -->
                            <div class="tab-pane fade" id="reading" role="tabpanel">
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="bg-light p-4 rounded-3 border">
                                            <h6 class="fw-bold mb-3 text-uppercase small text-muted ls-1">Generator Settings</h6>
                                            <form id="readingForm">
                                                <input type="hidden" name="section" value="reading">
                                                <div class="mb-3">
                                                    <label class="form-label small fw-bold">Part</label>
                                                    <select name="part" class="form-select tg-select">
                                                        <option value="a">Reading Comprehension</option>
                                                    </select>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label small fw-bold">Context (Optional)</label>
                                                    <select name="passage_id" id="readingPassageSelect" class="form-select tg-select">
                                                        <option value="">-- Random/New Passage --</option>
                                                    </select>
                                                    <small class="text-muted d-block mt-1" style="font-size: 0.75rem;">Select existing passage or leave blank for new</small>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label small fw-bold">Questions Count</label>
                                                    <input type="number" name="count" class="form-control" value="5" min="1" max="10">
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label small fw-bold">Difficulty</label>
                                                    <select name="difficulty" class="form-select tg-select">
                                                        <option value="easy">Easy</option>
                                                        <option value="medium" selected>Medium</option>
                                                        <option value="hard">Hard</option>
                                                    </select>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label small fw-bold">Skill Focus</label>
                                                    <select name="skill_focus[]" class="form-select tg-select" multiple size="5">
                                                        <?php foreach ($readingSkills as $skill): ?>
                                                            <option value="<?= $skill ?>"><?= str_replace('_', ' ', ucfirst($skill)) ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="d-grid gap-2 mt-4">
                                                    <button type="button" class="btn btn-outline-primary" onclick="analyzeBlueprint('reading')">
                                                        <i class="fas fa-search me-1"></i> Analyze Blueprint
                                                    </button>
                                                    <button type="button" class="btn btn-primary" onclick="runPipeline('reading')">
                                                        <i class="fas fa-bolt me-1"></i> Generate Questions
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                    <div class="col-md-8">
                                        <div id="readingResults" class="h-100">
                                            <div class="text-center py-5 text-muted h-100 d-flex flex-column justify-content-center align-items-center border rounded-3 bg-light border-dashed">
                                                <i class="fas fa-arrow-left fa-3x mb-3 text-secondary opacity-50"></i>
                                                <p class="mb-0 fw-medium">Configure settings and click Generate to start.</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Listening Tab -->
                            <div class="tab-pane fade" id="listening" role="tabpanel">
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="bg-light p-4 rounded-3 border">
                                            <h6 class="fw-bold mb-3 text-uppercase small text-muted ls-1">Generator Settings</h6>
                                            <form id="listeningForm">
                                                <input type="hidden" name="section" value="listening">
                                                <div class="mb-3">
                                                    <label class="form-label small fw-bold">Part</label>
                                                    <select name="part" class="form-select tg-select">
                                                        <option value="a">Part A: Short Dialogues</option>
                                                        <option value="b">Part B: Longer Dialogues</option>
                                                        <option value="c">Part C: Talks/Lectures</option>
                                                    </select>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label small fw-bold">Context (Optional)</label>
                                                    <select name="audio_id" id="listeningAudioSelect" class="form-select tg-select">
                                                        <option value="">-- Random/New Audio --</option>
                                                    </select>
                                                    <small class="text-muted d-block mt-1" style="font-size: 0.75rem;">Select existing audio or leave blank for new</small>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label small fw-bold">Count</label>
                                                    <input type="number" name="count" class="form-control" value="5" min="1" max="10">
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label small fw-bold">Difficulty</label>
                                                    <select name="difficulty" class="form-select tg-select">
                                                        <option value="easy">Easy</option>
                                                        <option value="medium" selected>Medium</option>
                                                        <option value="hard">Hard</option>
                                                    </select>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label small fw-bold">Skill Focus</label>
                                                    <select name="skill_focus[]" class="form-select tg-select" multiple size="5">
                                                        <?php foreach ($listeningSkills as $skill): ?>
                                                            <option value="<?= $skill ?>"><?= str_replace('_', ' ', ucfirst($skill)) ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="d-grid gap-2 mt-4">
                                                    <button type="button" class="btn btn-outline-primary" onclick="analyzeBlueprint('listening')">
                                                        <i class="fas fa-search me-1"></i> Analyze Blueprint
                                                    </button>
                                                    <button type="button" class="btn btn-primary" onclick="runPipeline('listening')">
                                                        <i class="fas fa-bolt me-1"></i> Generate Questions
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                    <div class="col-md-8">
                                        <div id="listeningResults" class="h-100">
                                            <div class="text-center py-5 text-muted h-100 d-flex flex-column justify-content-center align-items-center border rounded-3 bg-light border-dashed">
                                                <i class="fas fa-arrow-left fa-3x mb-3 text-secondary opacity-50"></i>
                                                <p class="mb-0 fw-medium">Configure settings and click Generate to start.</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Drafts List -->
                <div class="content-card">
                    <div class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom">
                        <h5 class="fw-bold mb-0 text-dark">Recent Drafts</h5>
                         <div class="d-flex gap-2">
                             <button class="btn btn-sm btn-success rounded-pill px-3" id="btnBulkApprove" onclick="bulkApprove()" disabled>
                                 <i class="fas fa-check-double me-1"></i> Bulk Approve
                             </button>
                             <button class="btn btn-sm btn-primary rounded-pill px-3" id="btnBulkPublish" onclick="bulkPublish()" disabled>
                                 <i class="fas fa-cloud-upload-alt me-1"></i> Bulk Publish
                             </button>
                             <button class="btn btn-sm btn-danger rounded-pill px-3" id="btnBulkDeleteDrafts" onclick="bulkDeleteDrafts()" disabled>
                                 <i class="fas fa-trash me-1"></i> Delete
                             </button>
                             <button class="btn btn-sm btn-light border rounded-pill px-3" onclick="loadDrafts()">
                                 <i class="fas fa-sync-alt me-1"></i> Refresh
                             </button>
                         </div>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table table-custom table-hover" id="draftsTable">
                            <thead>
                                <tr>
                                    <th width="40"><input type="checkbox" class="form-check-input" id="selectAllDrafts" onclick="toggleSelectAll()"></th>
                                    <th>ID</th>
                                    <th>Section</th>
                                    <th>Question</th>
                                    <th>Quality Score</th>
                                    <th>Status</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Loaded via AJAX -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Toast Container -->
    <div class="toast-container position-fixed bottom-0 end-0 p-3">
        <div id="liveToast" class="toast align-items-center text-white bg-success border-0" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body">
                    <strong class="me-2" id="toastTitle">Notification</strong><br>
                    <span id="toastMessage">Action completed successfully.</span>
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    </div>

    <!-- Draft Details Modal -->
    <div class="modal fade" id="draftModal" tabindex="-1" aria-labelledby="draftModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content rounded-4 border-0">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold" id="draftModalLabel">Draft Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body bg-light">
                    <div class="row g-3 mb-4">
                        <div class="col-md-3">
                            <div class="bg-white rounded-3 p-3 border shadow-sm h-100">
                                <div class="small text-muted text-uppercase fw-bold ls-1 mb-1">Draft ID</div>
                                <div class="fs-5 fw-bold text-dark" id="draftMetaId">-</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="bg-white rounded-3 p-3 border shadow-sm h-100">
                                <div class="small text-muted text-uppercase fw-bold ls-1 mb-1">Section/Part</div>
                                <div class="fs-5 fw-bold text-dark" id="draftMetaSection">-</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="bg-white rounded-3 p-3 border shadow-sm h-100">
                                <div class="small text-muted text-uppercase fw-bold ls-1 mb-1">Status</div>
                                <div class="fs-5 fw-bold text-dark" id="draftMetaStatus">-</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="bg-white rounded-3 p-3 border shadow-sm h-100">
                                <div class="small text-muted text-uppercase fw-bold ls-1 mb-1">Quality Score</div>
                                <div class="fs-5 fw-bold text-dark" id="draftMetaScore">-</div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-3 shadow-sm border overflow-hidden">
                        <ul class="nav nav-tabs px-3 pt-3" id="draftTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active" id="draft-overview-tab" data-bs-toggle="tab" data-bs-target="#draft-overview" type="button" role="tab">Overview</button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="draft-json-tab" data-bs-toggle="tab" data-bs-target="#draft-json" type="button" role="tab">Edit JSON</button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="draft-validation-tab" data-bs-toggle="tab" data-bs-target="#draft-validation" type="button" role="tab">Validation</button>
                            </li>
                        </ul>
                        <div class="tab-content p-4">
                            <div class="tab-pane fade show active" id="draft-overview" role="tabpanel">
                                <div class="mb-4">
                                    <h6 class="fw-bold small text-muted text-uppercase mb-2">Question Text</h6>
                                    <div class="p-3 bg-light rounded-3 border fw-medium text-dark" id="draftQuestionText">-</div>
                                </div>
                                <div class="mb-4">
                                    <h6 class="fw-bold small text-muted text-uppercase mb-2">Options</h6>
                                    <div class="row" id="draftOptions"></div>
                                </div>
                                <div>
                                    <h6 class="fw-bold small text-muted text-uppercase mb-2">Correct Answer</h6>
                                    <div class="d-inline-block px-3 py-1 bg-success bg-opacity-10 text-success rounded-pill fw-bold border border-success" id="draftCorrect">-</div>
                                </div>
                            </div>
                            <div class="tab-pane fade" id="draft-json" role="tabpanel">
                                <div class="alert alert-info small mb-3 border-0 bg-info bg-opacity-10 text-info">
                                    <i class="fas fa-info-circle me-1"></i> Edit <code>question_data</code> JSON, then click <b>Save Edits</b>. This will re-validate and re-score.
                                </div>
                                <textarea id="draftJsonEditor" class="form-control" style="min-height: 400px;"></textarea>
                            </div>
                            <div class="tab-pane fade" id="draft-validation" role="tabpanel">
                                <div class="row g-4">
                                    <div class="col-md-6">
                                        <h6 class="fw-bold small text-muted text-uppercase mb-2">Quality Scores</h6>
                                        <pre class="bg-light p-3 rounded border small" id="draftQualityJson" style="white-space: pre-wrap; max-height: 400px; overflow-y: auto;">-</pre>
                                    </div>
                                    <div class="col-md-6">
                                        <h6 class="fw-bold small text-muted text-uppercase mb-2">Validation Result</h6>
                                        <pre class="bg-light p-3 rounded border small" id="draftValidationJson" style="white-space: pre-wrap; max-height: 400px; overflow-y: auto;">-</pre>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top bg-white">
                    <button type="button" class="btn btn-outline-secondary rounded-pill" id="btnValidateDraft" onclick="validateCurrentDraft()"><i class="fas fa-check-shield me-1"></i> Validate</button>
                    <button type="button" class="btn btn-outline-secondary rounded-pill" id="btnRegenerateDraft" onclick="regenerateCurrentDraft()"><i class="fas fa-sync me-1"></i> Regenerate</button>
                    <button type="button" class="btn btn-primary rounded-pill px-4" id="btnSaveDraft" onclick="saveCurrentDraftEdits()"><i class="fas fa-save me-1"></i> Save Edits</button>
                    <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            loadDrafts();
            loadContexts('reading');
            loadContexts('listening');
        });

        function loadContexts(type) {
            const selectId = type === 'reading' ? 'readingPassageSelect' : 'listeningAudioSelect';
            const selectEl = document.getElementById(selectId);
            if (!selectEl) return;

            fetch('ajax_get_contexts.php?type=' + type)
                .then(response => response.json())
                .then(data => {
                    if (data.success && Array.isArray(data.data)) {
                        data.data.forEach(item => {
                            const option = document.createElement('option');
                            option.value = item.id;
                            option.textContent = item.title;
                            selectEl.appendChild(option);
                        });
                    } else {
                        console.warn('Failed to load contexts for ' + type, data.error);
                    }
                })
                .catch(err => {
                    console.error('Error loading contexts:', err);
                });
        }

        function showToast(title, message, type = 'success') {
            document.getElementById('toastTitle').textContent = title;
            document.getElementById('toastMessage').textContent = message;
            const toastEl = document.getElementById('liveToast');
            const toast = new bootstrap.Toast(toastEl);
            toast.show();
        }

        function analyzeBlueprint(section) {
            const form = document.getElementById(section + 'Form');
            const formData = new FormData(form);
            const part = formData.get('part');
            
            const resultsDiv = document.getElementById(section + 'Results');
            resultsDiv.innerHTML = '<div class="text-center py-5 h-100 d-flex flex-column justify-content-center align-items-center"><div class="spinner-border text-primary mb-3"></div><p class="text-muted fw-medium">Analyzing blueprint...</p></div>';

            fetch('ajax_questions_factory.php?action=analyze&section=' + section + '&part=' + part)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        let html = `
                            <div class="result-card h-100 mb-0 d-flex flex-column">
                                <div class="card-header bg-white border-bottom fw-bold text-uppercase small text-muted ls-1 py-3">Blueprint Analysis</div>
                                <div class="card-body">
                                    <div class="row g-4">
                                        <div class="col-md-6">
                                            <h6 class="fw-bold small mb-3">Skill Distribution</h6>
                                            <ul class="list-group list-group-flush small border rounded">
                        `;
                        
                        for (const [skill, count] of Object.entries(data.blueprint.skill_distribution)) {
                            html += `<li class="list-group-item d-flex justify-content-between align-items-center">
                                ${skill.replace(/_/g, ' ')}
                                <span class="badge bg-primary rounded-pill">${count}</span>
                            </li>`;
                        }
                        
                        html += `
                                            </ul>
                                        </div>
                                        <div class="col-md-6">
                                            <h6 class="fw-bold small mb-3">Difficulty Distribution</h6>
                                            <div class="progress mb-3" style="height: 24px;">
                                                <div class="progress-bar bg-success" style="width: ${data.blueprint.difficulty_distribution.easy / data.blueprint.sample_count * 100}%">Easy</div>
                                                <div class="progress-bar bg-warning" style="width: ${data.blueprint.difficulty_distribution.medium / data.blueprint.sample_count * 100}%">Medium</div>
                                                <div class="progress-bar bg-danger" style="width: ${data.blueprint.difficulty_distribution.hard / data.blueprint.sample_count * 100}%">Hard</div>
                                            </div>
                                            <p class="small text-muted mb-0"><i class="fas fa-info-circle me-1"></i> Based on ${data.blueprint.sample_count} reference questions</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        `;
                        resultsDiv.innerHTML = html;
                    } else {
                        resultsDiv.innerHTML = `<div class="alert alert-danger border-0 shadow-sm"><i class="fas fa-exclamation-circle me-2"></i> Error: ${data.error}</div>`;
                    }
                })
                .catch(error => {
                    resultsDiv.innerHTML = `<div class="alert alert-danger border-0 shadow-sm"><i class="fas fa-exclamation-circle me-2"></i> Error: ${error.message}</div>`;
                });
        }

        function runPipeline(section) {
            const form = document.getElementById(section + 'Form');
            const formData = new FormData(form);
            formData.append('action', 'generate');
            
            // Handle skill_focus array to string conversion
            const skills = formData.getAll('skill_focus[]');
            formData.delete('skill_focus[]');
            if (skills.length > 0) {
                formData.append('skill_focus', skills.join(', '));
            }
            
            // Clean up empty context IDs so backend generates new if not selected
            if (section === 'reading' && !formData.get('passage_id')) {
                formData.delete('passage_id');
            }
            if (section === 'listening' && !formData.get('audio_id')) {
                formData.delete('audio_id');
            }
            
            const resultsDiv = document.getElementById(section + 'Results');
            resultsDiv.innerHTML = '<div class="text-center py-5 h-100 d-flex flex-column justify-content-center align-items-center"><div class="spinner-border text-primary mb-3"></div><p class="text-dark fw-bold mb-1">Running Pipeline...</p><small class="text-muted">Generating > Validating > Rating</small></div>';

            fetch('ajax_questions_factory.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    let html = `<div class="alert alert-success border-0 shadow-sm mb-4">
                        <i class="fas fa-check-circle me-2"></i> Generated <strong>${data.results.generated}</strong> questions. 
                        <span class="ms-3 badge bg-success">Passed: ${data.results.passed}</span> 
                        <span class="badge bg-danger">Failed: ${data.results.failed}</span>
                    </div>`;
                    
                    data.results.questions.forEach(q => {
                        const statusColor = q.validation.passes ? 'success' : 'danger'; // CSS class suffix
                        const statusIcon = q.validation.passes ? 'check-circle' : 'exclamation-circle';
                        
                        html += `
                            <div class="result-card ${statusColor} p-3">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div class="badge bg-${q.validation.passes ? 'success' : 'danger'} mb-2">
                                        <i class="fas fa-${statusIcon} me-1"></i> ${q.validation.passes ? 'Passed' : 'Failed'}
                                    </div>
                                    <div class="badge bg-light text-dark border">Score: ${q.rating.overall}</div>
                                </div>
                                <p class="mb-3 fw-medium text-dark">${q.question_text}</p>
                                <div class="row g-2 text-muted small">
                                    <div class="col-6">
                                        <i class="fas fa-check text-success me-1"></i> Correct: <strong>${q.correct_answer}</strong>
                                    </div>
                                    <div class="col-6 text-end">
                                        Skill: ${q.skill_taxonomy}
                                    </div>
                                </div>
                                ${!q.validation.passes ? `<div class="mt-3 alert alert-warning small mb-0 p-2"><i class="fas fa-exclamation-triangle me-1"></i> Issues: ${JSON.stringify(q.failure_reasons)}</div>` : ''}
                            </div>
                        `;
                    });
                    
                    resultsDiv.innerHTML = html;
                    loadDrafts(); // Refresh drafts list
                    showToast('Pipeline Complete', `Generated ${data.results.generated} questions`);
                } else {
                    resultsDiv.innerHTML = `<div class="alert alert-danger border-0 shadow-sm"><i class="fas fa-exclamation-circle me-2"></i> Error: ${data.error}</div>`;
                }
            })
            .catch(error => {
                resultsDiv.innerHTML = `<div class="alert alert-danger border-0 shadow-sm"><i class="fas fa-exclamation-circle me-2"></i> Error: ${error.message}</div>`;
            });
        }

         function loadDrafts() {
             const tbody = document.querySelector('#draftsTable tbody');
            tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-muted"><i class="fas fa-spinner fa-spin me-2"></i> Loading drafts...</td></tr>';
            
            fetch('ajax_questions_factory.php?action=list_drafts&limit=10')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                         if (data.drafts.length === 0) {
                            tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-muted">No drafts found. Generate some questions above!</td></tr>';
                             return;
                         }
                        
                        let html = '';
                        data.drafts.forEach(d => {
                            const overallScore = (d.quality_scores && d.quality_scores.overall != null) ? Number(d.quality_scores.overall) : null;
                            const scoreClass = overallScore === null ? 'text-muted' : (overallScore >= 80 ? 'text-success' : (overallScore >= 60 ? 'text-warning' : 'text-danger'));
                            const statusBadge = {
                                'pending': 'bg-warning text-dark',
                                'approved': 'bg-success',
                                'rejected': 'bg-danger',
                                'published': 'bg-info text-white'
                            }[d.status] || 'bg-secondary';
                            
                            // Checkbox
                            const checkbox = `<input type="checkbox" class="form-check-input draft-checkbox" value="${d.id}" data-status="${d.status}" onchange="updateBulkButton()">`;

                            html += `
                                <tr>
                                    <td>${checkbox}</td>
                                    <td class="text-muted small">#${d.id}</td>
                                    <td><span class="badge bg-light text-dark border fw-normal">${d.section}/${d.part}</span></td>
                                    <td><div class="question-preview" title="${d.question_text}">${d.question_text || '<i class="text-muted">No text</i>'}</div></td>
                                    <td class="${scoreClass} fw-bold">${overallScore === null ? 'N/A' : overallScore}</td>
                                    <td><span class="badge ${statusBadge} rounded-pill">${d.status}</span></td>
                                    <td class="text-end">
                                        <div class="btn-group btn-group-sm">
                                            ${d.status === 'pending' ? `
                                                <button class="btn btn-light border text-success" onclick="updateStatus(${d.id}, 'approved')" title="Approve"><i class="fas fa-check"></i></button>
                                                <button class="btn btn-light border text-danger" onclick="updateStatus(${d.id}, 'rejected')" title="Reject"><i class="fas fa-times"></i></button>
                                            ` : ''}
                                            ${d.status === 'approved' ? `
                                                <button class="btn btn-light border text-primary" onclick="publishDraft(${d.id})" title="Publish"><i class="fas fa-cloud-upload-alt"></i></button>
                                            ` : ''}
                                            ${d.status === 'published' ? `
                                                <button class="btn btn-light border text-danger" onclick="unpublishDraft(${d.id})" title="Unpublish"><i class="fas fa-cloud-download-alt"></i></button>
                                            ` : ''}
                                            <button class="btn btn-light border text-secondary" onclick="viewDraft(${d.id})" title="View Details"><i class="fas fa-eye"></i></button>
                                        </div>
                                    </td>
                                </tr>
                            `;
                        });
                        tbody.innerHTML = html;
                        
                        // Reset select all
                        const selectAll = document.getElementById('selectAllDrafts');
                        if (selectAll) {
                            selectAll.checked = false;
                            selectAll.indeterminate = false;
                        }
                        updateBulkButton();
                    }
                });
        }

        function toggleSelectAll() {
            const selectAll = document.getElementById('selectAllDrafts');
            const checkboxes = document.querySelectorAll('.draft-checkbox');
            checkboxes.forEach(cb => cb.checked = selectAll.checked);
            updateBulkButton();
        }

         function updateBulkButton() {
             const checkboxes = document.querySelectorAll('.draft-checkbox:checked');
             const btnApprove = document.getElementById('btnBulkApprove');
              const btnPublish = document.getElementById('btnBulkPublish');
              const btnDelete = document.getElementById('btnBulkDeleteDrafts');

              let hasPending = false;
             let hasApproved = false;
             let hasOther = false;

            checkboxes.forEach(cb => {
                const status = cb.getAttribute('data-status');
                if (status === 'pending') hasPending = true;
                else if (status === 'approved') hasApproved = true;
                else hasOther = true;
            });

            if (btnApprove) {
                const canApprove = hasPending && !hasApproved && !hasOther;
                btnApprove.disabled = !canApprove;
                btnApprove.innerHTML = `<i class="fas fa-check-double me-1"></i> Bulk Approve (${canApprove ? checkboxes.length : 0})`;
            }

             if (btnPublish) {
                 const canPublish = hasApproved && !hasPending && !hasOther;
                 btnPublish.disabled = !canPublish;
                 btnPublish.innerHTML = `<i class="fas fa-cloud-upload-alt me-1"></i> Bulk Publish (${canPublish ? checkboxes.length : 0})`;
             }

             if (btnDelete) {
                 const canDelete = checkboxes.length > 0;
                 btnDelete.disabled = !canDelete;
                  btnDelete.innerHTML = `<i class="fas fa-trash me-1"></i> Delete (${canDelete ? checkboxes.length : 0})`;
              }

              // Update select all state
             const allCheckboxes = document.querySelectorAll('.draft-checkbox');
             const selectAll = document.getElementById('selectAllDrafts');
            if (selectAll && allCheckboxes.length > 0) {
                if (checkboxes.length === 0) {
                    selectAll.checked = false;
                    selectAll.indeterminate = false;
                } else if (checkboxes.length === allCheckboxes.length) {
                    selectAll.checked = true;
                    selectAll.indeterminate = false;
                } else {
                    selectAll.checked = false;
                    selectAll.indeterminate = true;
                }
            }
        }

        // --- Bulk Actions (Same Logic, updated UI interaction) ---
        function bulkApprove() {
            const checkboxes = document.querySelectorAll('.draft-checkbox:checked');
            if (checkboxes.length === 0) return;

            const ids = [];
            checkboxes.forEach(cb => {
                if (cb.getAttribute('data-status') === 'pending') ids.push(cb.value);
            });
            if (ids.length === 0) return;
            
            if (!confirm(`Approve ${ids.length} selected drafts?`)) return;

            const btn = document.getElementById('btnBulkApprove');
            const originalText = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Approving...';

            const formData = new FormData();
            formData.append('action', 'approve_bulk');
            formData.append('draft_ids', ids.join(','));

            fetch('ajax_questions_factory.php', { method: 'POST', body: formData })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    showToast('Success', `Approved ${data.count} drafts.`);
                    loadDrafts();
                } else {
                    alert('Error: ' + (data.error || 'Failed'));
                }
            })
            .catch(e => alert(e.message))
            .finally(() => {
                btn.disabled = false;
                btn.innerHTML = originalText;
            });
        }

         function bulkPublish() {
             const checkboxes = document.querySelectorAll('.draft-checkbox:checked');
             if (checkboxes.length === 0) return;

             const ids = [];
             checkboxes.forEach(cb => {
                 if (cb.getAttribute('data-status') === 'approved') ids.push(cb.value);
             });
             if (ids.length === 0) return;

             if (!confirm(`PUBLISH ${ids.length} selected drafts to live database?`)) return;

             const btn = document.getElementById('btnBulkPublish');
             const originalText = btn.innerHTML;
             btn.disabled = true;
             btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Publishing...';

             const formData = new FormData();
             formData.append('action', 'publish_bulk');
             formData.append('draft_ids', ids.join(','));

             fetch('ajax_questions_factory.php', { method: 'POST', body: formData })
             .then(r => r.json())
             .then(data => {
                 if (data.success) {
                     let msg = `Published: ${data.published}, Failed: ${data.failed}`;
                     if (data.failed > 0) alert(msg + '\nCheck console for details'); // Simplified for brevity
                     else showToast('Success', msg);
                     loadDrafts();
                 } else {
                     alert('Error: ' + (data.error || 'Failed'));
                 }
             })
             .catch(e => alert(e.message))
             .finally(() => {
                 btn.disabled = false;
                 btn.innerHTML = originalText;
             });
         }

         function bulkDeleteDrafts() {
             const checkboxes = document.querySelectorAll('.draft-checkbox:checked');
             if (checkboxes.length === 0) return;

             const ids = [];
             checkboxes.forEach(cb => ids.push(cb.value));
             
             if (!confirm(`DELETE ${ids.length} selected drafts? This cannot be undone.`)) return;

             const btn = document.getElementById('btnBulkDeleteDrafts');
             const originalText = btn.innerHTML;
             btn.disabled = true;
             btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Deleting...';

             const formData = new FormData();
             formData.append('action', 'delete_bulk');
             formData.append('draft_ids', ids.join(','));

             fetch('ajax_questions_factory.php', { method: 'POST', body: formData })
             .then(r => r.json())
             .then(data => {
                 if (data.success) {
                     showToast('Success', `Deleted ${data.deleted} drafts.`);
                     loadDrafts();
                 } else {
                     alert('Error: ' + (data.error || 'Failed'));
                 }
             })
             .catch(e => alert(e.message))
             .finally(() => {
                 btn.disabled = false;
                 btn.innerHTML = originalText;
             });
         }

        function updateStatus(id, status) {
            // Simplified confirm for UX
            // if (!confirm(`Mark draft as ${status}?`)) return; 
            
            const formData = new FormData();
            formData.append('action', status === 'approved' ? 'approve' : 'reject');
            formData.append('draft_id', id);
            
            fetch('ajax_questions_factory.php', { method: 'POST', body: formData })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    showToast('Updated', `Draft marked as ${status}`);
                    loadDrafts();
                } else alert(data.error);
            });
        }

        function publishDraft(id) {
            if (!confirm('Publish this question to live database?')) return;
            
            const formData = new FormData();
            formData.append('action', 'publish');
            formData.append('draft_id', id);
            
            fetch('ajax_questions_factory.php', { method: 'POST', body: formData })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    showToast('Published', 'Question live!');
                    loadDrafts();
                } else alert(data.error);
            });
        }

        function unpublishDraft(id) {
            if (!confirm('Unpublish this question? It will be removed from live tests.')) return;
            
            const formData = new FormData();
            formData.append('action', 'unpublish');
            formData.append('draft_id', id);
            
            fetch('ajax_questions_factory.php', { method: 'POST', body: formData })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    showToast('Unpublished', 'Reverted to approved draft.');
                    loadDrafts();
                } else alert(data.error);
            });
        }
        
        function viewDraft(id) {
            fetch('ajax_questions_factory.php?action=get_draft&draft_id=' + encodeURIComponent(id))
                .then(r => r.json())
                .then(data => {
                    if (!data.success) {
                        alert(data.error);
                        return;
                    }
                    const d = data.draft;
                    window.__currentDraftId = d.id;
                    document.getElementById('draftMetaId').textContent = d.id;
                    document.getElementById('draftMetaSection').textContent = (d.section || '-') + '/' + (d.part || '-');
                    document.getElementById('draftMetaStatus').textContent = d.status || '-';
                    document.getElementById('draftMetaScore').textContent = (d.quality_scores && d.quality_scores.overall != null) ? d.quality_scores.overall : 'N/A';
                    document.getElementById('draftQuestionText').textContent = (d.question_data && d.question_data.question_text) ? d.question_data.question_text : (d.question_text || '-');
                    document.getElementById('draftCorrect').textContent = (d.question_data && d.question_data.correct_answer) ? d.question_data.correct_answer : '-';

                    const optDiv = document.getElementById('draftOptions');
                    optDiv.innerHTML = '';
                    const opts = (d.question_data && d.question_data.options) ? d.question_data.options : null;
                    if (opts) {
                        ['A','B','C','D'].forEach(k => {
                            const val = (opts[k] != null) ? String(opts[k]) : '';
                            const col = document.createElement('div');
                            col.className = 'col-md-6 mb-2';
                            col.innerHTML = `<div class="p-2 border rounded bg-white"><strong class="me-2 text-primary">${k}.</strong> ${escapeHtml(val)}</div>`;
                            optDiv.appendChild(col);
                        });
                    } else {
                        optDiv.innerHTML = '<div class="text-muted small">No options found.</div>';
                    }

                    document.getElementById('draftJsonEditor').value = JSON.stringify(d.question_data || {}, null, 2);
                    document.getElementById('draftQualityJson').textContent = JSON.stringify(d.quality_scores || {}, null, 2);
                    document.getElementById('draftValidationJson').textContent = JSON.stringify(d.validation_result || {}, null, 2);

                    const modal = new bootstrap.Modal(document.getElementById('draftModal'));
                    modal.show();
                });
        }

        function escapeHtml(str) {
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        // --- Editor Functions (Preserved) ---
        function validateCurrentDraft() {
            const id = window.__currentDraftId;
            if (!id) return;
            const formData = new FormData();
            formData.append('action', 'validate');
            formData.append('draft_id', id);
            fetch('ajax_questions_factory.php', { method: 'POST', body: formData })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        showToast('Validated', 'Draft re-validated');
                        loadDrafts();
                        viewDraft(id);
                    } else alert(data.error);
                });
        }

        function saveCurrentDraftEdits() {
            const id = window.__currentDraftId;
            if (!id) return;
            let parsed;
            try {
                parsed = JSON.parse(document.getElementById('draftJsonEditor').value);
            } catch (e) {
                alert('Invalid JSON: ' + e.message);
                return;
            }
            const formData = new FormData();
            formData.append('action', 'edit');
            formData.append('draft_id', id);
            formData.append('question_data', JSON.stringify(parsed));
            fetch('ajax_questions_factory.php', { method: 'POST', body: formData })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        showToast('Saved', 'Draft updated');
                        loadDrafts();
                        viewDraft(id);
                    } else alert(data.error);
                });
        }

        function regenerateCurrentDraft() {
            const id = window.__currentDraftId;
            if (!id) return;
            if (!confirm('Regenerate will create a NEW draft. Continue?')) return;
            const formData = new FormData();
            formData.append('action', 'regenerate');
            formData.append('draft_id', id);
            fetch('ajax_questions_factory.php', { method: 'POST', body: formData })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        showToast('Regenerated', 'New draft created');
                        loadDrafts();
                        viewDraft(data.new_draft_id);
                    } else alert(data.error);
                });
        }
    </script>
</body>
</html>
