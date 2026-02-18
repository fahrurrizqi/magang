<?php
/**
 * Questions Factory Manager
 * 
 * Admin interface for the 5-stage question generation pipeline
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/includes/admin_config.php';
require_once __DIR__ . '/../includes/QuestionFactoryHelper.php';
require_once __DIR__ . '/../includes/settings.php';

// Check admin authentication
session_start();
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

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
    <title>Questions Factory - TOEFL ITP Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --maroon-primary: #800000;
            --maroon-dark: #5c0000;
            --maroon-light: #a33333;
        }
        body { background-color: #f8f9fa; }
        
        /* Card Styles */
        .card { border: none; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 1.5rem; }
        .card-header { background-color: white; border-bottom: 1px solid rgba(0,0,0,0.05); font-weight: 600; }
        
        /* Stat Cards */
        .stat-card {
            background: linear-gradient(135deg, var(--maroon-primary), var(--maroon-light));
            color: white;
            border-radius: 10px;
            padding: 20px;
            height: 100%;
        }
        .stat-card h3 { font-size: 2.5rem; margin-bottom: 5px; }
        .stat-card .icon { opacity: 0.2; position: absolute; right: 20px; top: 20px; font-size: 3rem; }
        
        /* Pipeline Stages */
        .pipeline-stage {
            position: relative;
            padding-left: 20px;
            margin-bottom: 15px;
        }
        .pipeline-stage::before {
            content: '';
            position: absolute;
            left: 0;
            top: 5px;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background-color: #dee2e6;
        }
        .pipeline-stage.active::before { background-color: var(--maroon-primary); }
        .pipeline-stage.completed::before { background-color: #198754; }
        
        /* Drafts Table */
        .question-preview {
            max-width: 300px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        /* Loading Overlay */
        .loading-overlay {
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(255,255,255,0.8);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 1000;
            display: none;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <?php include 'includes/admin_sidebar.php'; ?>
            
            <!-- Main Content -->
            <div class="col-md-10 p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="bi bi-robot me-2"></i>Questions Factory</h2>
                    <div>
                        <?php $activeAi = getActiveAIProvider(); ?>
                        <span class="badge bg-secondary">
                            AI: <?= htmlspecialchars(($activeAi['provider'] ?? 'unknown') . (isset($activeAi['llm']) ? (' / ' . $activeAi['llm']) : '')) ?>
                        </span>
                    </div>
                </div>

                <!-- Stats Row -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="stat-card position-relative">
                            <h3><?= $stats['total'] ?></h3>
                            <p class="mb-0">Total Drafts</p>
                            <i class="bi bi-layers icon"></i>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card position-relative" style="background: linear-gradient(135deg, #d97706, #b45309);">
                            <h3><?= $stats['pending'] ?></h3>
                            <p class="mb-0">Pending Review</p>
                            <i class="bi bi-hourglass-split icon"></i>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card position-relative" style="background: linear-gradient(135deg, #059669, #047857);">
                            <h3><?= $stats['approved'] ?></h3>
                            <p class="mb-0">Approved</p>
                            <i class="bi bi-check-circle icon"></i>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card position-relative" style="background: linear-gradient(135deg, #2563eb, #1d4ed8);">
                            <h3><?= $stats['published'] ?></h3>
                            <p class="mb-0">Published</p>
                            <i class="bi bi-cloud-upload icon"></i>
                        </div>
                    </div>
                </div>

                <!-- Main Interface -->
                <div class="card">
                    <div class="card-header">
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
                    <div class="card-body">
                        <div class="tab-content" id="factoryTabsContent">
                            <!-- Structure Tab -->
                            <div class="tab-pane fade show active" id="structure" role="tabpanel">
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="card bg-light">
                                            <div class="card-body">
                                                <h5 class="card-title mb-3">Generator Settings</h5>
                                                <form id="structureForm">
                                                    <input type="hidden" name="section" value="structure">
                                                    <div class="mb-3">
                                                        <label class="form-label">Part</label>
                                                        <select name="part" class="form-select">
                                                            <option value="structure">Part A: Structure</option>
                                                            <option value="written_expression">Part B: Written Expression</option>
                                                        </select>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">Count</label>
                                                        <input type="number" name="count" class="form-control" value="5" min="1" max="10">
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">Difficulty</label>
                                                        <select name="difficulty" class="form-select">
                                                            <option value="easy">Easy</option>
                                                            <option value="medium" selected>Medium</option>
                                                            <option value="hard">Hard</option>
                                                        </select>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">Skill Focus</label>
                                                        <select name="skill_focus[]" class="form-select" multiple size="5">
                                                            <?php foreach ($structureSkills['structure'] as $skill): ?>
                                                                <option value="<?= $skill ?>"><?= str_replace('_', ' ', ucfirst($skill)) ?></option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                        <small class="text-muted">Hold Ctrl/Cmd to select multiple</small>
                                                    </div>
                                                    <div class="d-grid gap-2">
                                                        <button type="button" class="btn btn-outline-primary" onclick="analyzeBlueprint('structure')">
                                                            <i class="bi bi-search me-1"></i> Analyze Blueprint
                                                        </button>
                                                        <button type="button" class="btn btn-primary" onclick="runPipeline('structure')">
                                                            <i class="bi bi-lightning-charge me-1"></i> Generate Questions
                                                        </button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-8">
                                        <div id="structureResults">
                                            <div class="text-center py-5 text-muted">
                                                <i class="bi bi-arrow-left-circle display-4"></i>
                                                <p class="mt-3">Configure settings and click Generate to start the pipeline.</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Reading Tab -->
                            <div class="tab-pane fade" id="reading" role="tabpanel">
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="card bg-light">
                                            <div class="card-body">
                                                <h5 class="card-title mb-3">Generator Settings</h5>
                                                <form id="readingForm">
                                                    <input type="hidden" name="section" value="reading">
                                                    <div class="mb-3">
                                                        <label class="form-label">Part</label>
                                                        <select name="part" class="form-select">
                                                            <option value="a">Reading Comprehension</option>
                                                        </select>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">Context (Optional)</label>
                                                        <select name="passage_id" id="readingPassageSelect" class="form-select">
                                                            <option value="">-- Random/New Passage --</option>
                                                        </select>
                                                        <small class="text-muted">Select existing passage or leave blank for new</small>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">Questions Count</label>
                                                        <input type="number" name="count" class="form-control" value="5" min="1" max="10">
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">Difficulty</label>
                                                        <select name="difficulty" class="form-select">
                                                            <option value="easy">Easy</option>
                                                            <option value="medium" selected>Medium</option>
                                                            <option value="hard">Hard</option>
                                                        </select>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">Skill Focus</label>
                                                        <select name="skill_focus[]" class="form-select" multiple size="5">
                                                            <?php foreach ($readingSkills as $skill): ?>
                                                                <option value="<?= $skill ?>"><?= str_replace('_', ' ', ucfirst($skill)) ?></option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>
                                                    <div class="d-grid gap-2">
                                                        <button type="button" class="btn btn-outline-primary" onclick="analyzeBlueprint('reading')">
                                                            <i class="bi bi-search me-1"></i> Analyze Blueprint
                                                        </button>
                                                        <button type="button" class="btn btn-primary" onclick="runPipeline('reading')">
                                                            <i class="bi bi-lightning-charge me-1"></i> Generate Questions
                                                        </button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-8">
                                        <div id="readingResults">
                                            <div class="text-center py-5 text-muted">
                                                <i class="bi bi-arrow-left-circle display-4"></i>
                                                <p class="mt-3">Configure settings and click Generate to start the pipeline.</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Listening Tab -->
                            <div class="tab-pane fade" id="listening" role="tabpanel">
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="card bg-light">
                                            <div class="card-body">
                                                <h5 class="card-title mb-3">Generator Settings</h5>
                                                <form id="listeningForm">
                                                    <input type="hidden" name="section" value="listening">
                                                    <div class="mb-3">
                                                        <label class="form-label">Part</label>
                                                        <select name="part" class="form-select">
                                                            <option value="a">Part A: Short Dialogues</option>
                                                            <option value="b">Part B: Longer Dialogues</option>
                                                            <option value="c">Part C: Talks/Lectures</option>
                                                        </select>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">Context (Optional)</label>
                                                        <select name="audio_id" id="listeningAudioSelect" class="form-select">
                                                            <option value="">-- Random/New Audio --</option>
                                                        </select>
                                                        <small class="text-muted">Select existing audio or leave blank for new</small>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">Count</label>
                                                        <input type="number" name="count" class="form-control" value="5" min="1" max="10">
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">Difficulty</label>
                                                        <select name="difficulty" class="form-select">
                                                            <option value="easy">Easy</option>
                                                            <option value="medium" selected>Medium</option>
                                                            <option value="hard">Hard</option>
                                                        </select>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">Skill Focus</label>
                                                        <select name="skill_focus[]" class="form-select" multiple size="5">
                                                            <?php foreach ($listeningSkills as $skill): ?>
                                                                <option value="<?= $skill ?>"><?= str_replace('_', ' ', ucfirst($skill)) ?></option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>
                                                    <div class="d-grid gap-2">
                                                        <button type="button" class="btn btn-outline-primary" onclick="analyzeBlueprint('listening')">
                                                            <i class="bi bi-search me-1"></i> Analyze Blueprint
                                                        </button>
                                                        <button type="button" class="btn btn-primary" onclick="runPipeline('listening')">
                                                            <i class="bi bi-lightning-charge me-1"></i> Generate Questions
                                                        </button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-8">
                                        <div id="listeningResults">
                                            <div class="text-center py-5 text-muted">
                                                <i class="bi bi-arrow-left-circle display-4"></i>
                                                <p class="mt-3">Configure settings and click Generate to start the pipeline.</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Drafts List -->
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Recent Drafts</h5>
                         <div>
                             <button class="btn btn-sm btn-success me-2" id="btnBulkApprove" onclick="bulkApprove()" disabled>
                                 <i class="bi bi-check-all"></i> Bulk Approve
                             </button>
                             <button class="btn btn-sm btn-primary me-2" id="btnBulkPublish" onclick="bulkPublish()" disabled>
                                 <i class="bi bi-cloud-upload"></i> Bulk Publish
                             </button>
                             <button class="btn btn-sm btn-danger me-2" id="btnBulkDeleteDrafts" onclick="bulkDeleteDrafts()" disabled>
                                 <i class="bi bi-trash"></i> Bulk Delete Drafts
                             </button>
                             <button class="btn btn-sm btn-outline-secondary" onclick="loadDrafts()">
                                 <i class="bi bi-arrow-clockwise"></i> Refresh
                             </button>
                         </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover" id="draftsTable">
                                <thead>
                                    <tr>
                                        <th width="40"><input type="checkbox" class="form-check-input" id="selectAllDrafts" onclick="toggleSelectAll()"></th>
                                        <th>ID</th>
                                        <th>Section</th>
                                        <th>Question</th>
                                        <th>Quality Score</th>
                                        <th>Status</th>
                                        <th>Actions</th>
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
    </div>

                <!-- Toast Container -->
    <div class="toast-container position-fixed bottom-0 end-0 p-3">
        <div id="liveToast" class="toast" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="toast-header">
                <strong class="me-auto" id="toastTitle">Notification</strong>
                <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
            <div class="toast-body" id="toastMessage">
                Action completed successfully.
            </div>
        </div>
    </div>

    <!-- Draft Details Modal -->
    <div class="modal fade" id="draftModal" tabindex="-1" aria-labelledby="draftModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="draftModalLabel">Draft Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <div class="border rounded p-2 bg-light">
                                <div class="small text-muted">Draft ID</div>
                                <div class="fw-bold" id="draftMetaId">-</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="border rounded p-2 bg-light">
                                <div class="small text-muted">Section/Part</div>
                                <div class="fw-bold" id="draftMetaSection">-</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="border rounded p-2 bg-light">
                                <div class="small text-muted">Status</div>
                                <div class="fw-bold" id="draftMetaStatus">-</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="border rounded p-2 bg-light">
                                <div class="small text-muted">Quality Overall</div>
                                <div class="fw-bold" id="draftMetaScore">-</div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-3">
                        <ul class="nav nav-tabs" id="draftTabs" role="tablist">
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
                        <div class="tab-content border border-top-0 rounded-bottom p-3">
                            <div class="tab-pane fade show active" id="draft-overview" role="tabpanel">
                                <div class="mb-2 small text-muted">Question</div>
                                <div class="p-2 border rounded" id="draftQuestionText">-</div>
                                <div class="mt-3">
                                    <div class="mb-2 small text-muted">Options</div>
                                    <div class="row" id="draftOptions"></div>
                                </div>
                                <div class="mt-3">
                                    <div class="small text-muted">Correct Answer</div>
                                    <div class="fw-bold" id="draftCorrect">-</div>
                                </div>
                            </div>
                            <div class="tab-pane fade" id="draft-json" role="tabpanel">
                                <div class="alert alert-info small mb-2">Edit <code>question_data</code> JSON, then click <b>Save Edits</b>. This will re-validate and re-score.</div>
                                <textarea id="draftJsonEditor" class="form-control" style="min-height: 320px; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, 'Liberation Mono', 'Courier New', monospace;"></textarea>
                            </div>
                            <div class="tab-pane fade" id="draft-validation" role="tabpanel">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <div class="small text-muted">Quality Scores</div>
                                        <pre class="border rounded p-2 bg-light small" id="draftQualityJson" style="white-space: pre-wrap;">-</pre>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="small text-muted">Validation Result</div>
                                        <pre class="border rounded p-2 bg-light small" id="draftValidationJson" style="white-space: pre-wrap;">-</pre>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" id="btnValidateDraft" onclick="validateCurrentDraft()"><i class="bi bi-shield-check me-1"></i>Validate</button>
                    <button type="button" class="btn btn-outline-secondary" id="btnRegenerateDraft" onclick="regenerateCurrentDraft()"><i class="bi bi-arrow-repeat me-1"></i>Regenerate</button>
                    <button type="button" class="btn btn-primary" id="btnSaveDraft" onclick="saveCurrentDraftEdits()"><i class="bi bi-save me-1"></i>Save Edits</button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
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
                        // Non-blocking error, just log it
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
            resultsDiv.innerHTML = '<div class="text-center py-5"><div class="spinner-border text-primary"></div><p class="mt-2">Analyzing blueprint...</p></div>';

            fetch('ajax_questions_factory.php?action=analyze&section=' + section + '&part=' + part)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        let html = `
                            <div class="card mb-3 border-info">
                                <div class="card-header bg-info text-white">Blueprint Analysis</div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <h6>Skill Distribution</h6>
                                            <ul class="list-group list-group-flush small">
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
                                            <h6>Difficulty Distribution</h6>
                                            <div class="progress mb-3" style="height: 20px;">
                                                <div class="progress-bar bg-success" style="width: ${data.blueprint.difficulty_distribution.easy / data.blueprint.sample_count * 100}%">Easy</div>
                                                <div class="progress-bar bg-warning" style="width: ${data.blueprint.difficulty_distribution.medium / data.blueprint.sample_count * 100}%">Med</div>
                                                <div class="progress-bar bg-danger" style="width: ${data.blueprint.difficulty_distribution.hard / data.blueprint.sample_count * 100}%">Hard</div>
                                            </div>
                                            <p class="small text-muted">Based on ${data.blueprint.sample_count} reference questions</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        `;
                        resultsDiv.innerHTML = html;
                    } else {
                        resultsDiv.innerHTML = `<div class="alert alert-danger">Error: ${data.error}</div>`;
                    }
                })
                .catch(error => {
                    resultsDiv.innerHTML = `<div class="alert alert-danger">Error: ${error.message}</div>`;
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
            resultsDiv.innerHTML = '<div class="text-center py-5"><div class="spinner-border text-primary"></div><p class="mt-2">Running 5-stage pipeline...</p><small class="text-muted">Generating, Validating, Rating...</small></div>';

            fetch('ajax_questions_factory.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    let html = `<div class="alert alert-success">
                        Generated ${data.results.generated} questions. 
                        Passed: ${data.results.passed}, Failed: ${data.results.failed}
                    </div>`;
                    
                    data.results.questions.forEach(q => {
                        const statusColor = q.validation.passes ? 'success' : 'danger';
                        const statusIcon = q.validation.passes ? 'check-circle' : 'exclamation-circle';
                        
                        html += `
                            <div class="card mb-3 border-${statusColor}">
                                <div class="card-header bg-${statusColor} text-white d-flex justify-content-between">
                                    <span><i class="bi bi-${statusIcon} me-2"></i>${q.validation.passes ? 'Passed Validation' : 'Failed Validation'}</span>
                                    <span>Score: ${q.rating.overall}</span>
                                </div>
                                <div class="card-body">
                                    <p class="card-text">${q.question_text}</p>
                                    <div class="row mb-2">
                                        <div class="col-md-6">
                                            <small class="text-muted">Correct: ${q.correct_answer}</small>
                                        </div>
                                        <div class="col-md-6 text-end">
                                            <small class="text-muted">Skill: ${q.skill_taxonomy}</small>
                                        </div>
                                    </div>
                                    ${!q.validation.passes ? `<div class="alert alert-warning small mb-0">Issues: ${JSON.stringify(q.failure_reasons)}</div>` : ''}
                                </div>
                            </div>
                        `;
                    });
                    
                    resultsDiv.innerHTML = html;
                    loadDrafts(); // Refresh drafts list
                    showToast('Pipeline Complete', `Generated ${data.results.generated} questions`);
                } else {
                    resultsDiv.innerHTML = `<div class="alert alert-danger">Error: ${data.error}</div>`;
                }
            })
            .catch(error => {
                resultsDiv.innerHTML = `<div class="alert alert-danger">Error: ${error.message}</div>`;
            });
        }

         function loadDrafts() {
             const tbody = document.querySelector('#draftsTable tbody');
            tbody.innerHTML = '<tr><td colspan="7" class="text-center">Loading...</td></tr>';
            
            fetch('ajax_questions_factory.php?action=list_drafts&limit=10')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                         if (data.drafts.length === 0) {
                            tbody.innerHTML = '<tr><td colspan="7" class="text-center text-muted">No drafts found</td></tr>';
                             return;
                         }
                        
                        let html = '';
                        data.drafts.forEach(d => {
                            const overallScore = (d.quality_scores && d.quality_scores.overall != null) ? Number(d.quality_scores.overall) : null;
                            const scoreClass = overallScore === null ? 'text-muted' : (overallScore >= 80 ? 'text-success' : (overallScore >= 60 ? 'text-warning' : 'text-danger'));
                            const statusBadge = {
                                'pending': 'bg-warning',
                                'approved': 'bg-success',
                                'rejected': 'bg-danger',
                                'published': 'bg-primary'
                            }[d.status] || 'bg-secondary';
                            
                            // Allow selection for bulk actions (delete is allowed to attempt any; backend blocks published)
                            const checkbox = `<input type="checkbox" class="form-check-input draft-checkbox" value="${d.id}" data-status="${d.status}" onchange="updateBulkButton()">`;

                            html += `
                                <tr>
                                    <td>${checkbox}</td>
                                    <td>${d.id}</td>
                                    <td><span class="badge bg-light text-dark border">${d.section}/${d.part}</span></td>
                                    <td><div class="question-preview" title="${d.question_text}">${d.question_text}</div></td>
                                    <td class="${scoreClass} fw-bold">${overallScore === null ? 'N/A' : overallScore}</td>
                                    <td><span class="badge ${statusBadge}">${d.status}</span></td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            ${d.status === 'pending' ? `
                                                <button class="btn btn-outline-success" onclick="updateStatus(${d.id}, 'approved')" title="Approve"><i class="bi bi-check-lg"></i></button>
                                                <button class="btn btn-outline-danger" onclick="updateStatus(${d.id}, 'rejected')" title="Reject"><i class="bi bi-x-lg"></i></button>
                                            ` : ''}
                                            ${d.status === 'approved' ? `
                                                <button class="btn btn-outline-primary" onclick="publishDraft(${d.id})" title="Publish"><i class="bi bi-cloud-upload"></i></button>
                                            ` : ''}
                                            ${d.status === 'published' ? `
                                                <button class="btn btn-outline-danger" onclick="unpublishDraft(${d.id})" title="Unpublish"><i class="bi bi-cloud-slash"></i></button>
                                            ` : ''}
                                            <button class="btn btn-outline-secondary" onclick="viewDraft(${d.id})" title="View"><i class="bi bi-eye"></i></button>
                                        </div>
                                    </td>
                                </tr>
                            `;
                        });
                        tbody.innerHTML = html;
                        
                        // Reset select all checkbox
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
                // Can only approve if we have pending items and NO approved items (mixed selection not supported for safety)
                // Actually, we could just ignore non-pending, but let's be strict to avoid confusion
                const canApprove = hasPending && !hasApproved && !hasOther;
                btnApprove.disabled = !canApprove;
                btnApprove.innerHTML = `<i class="bi bi-check-all"></i> Bulk Approve (${canApprove ? checkboxes.length : 0})`;
            }

             if (btnPublish) {
                 // Can only publish if we have approved items and NO pending items
                 const canPublish = hasApproved && !hasPending && !hasOther;
                 btnPublish.disabled = !canPublish;
                 btnPublish.innerHTML = `<i class="bi bi-cloud-upload"></i> Bulk Publish (${canPublish ? checkboxes.length : 0})`;
             }

             if (btnDelete) {
                 // Can delete whenever there is a selection; backend enforces safety (published cannot be deleted)
                 const canDelete = checkboxes.length > 0;
                 btnDelete.disabled = !canDelete;
                  btnDelete.innerHTML = `<i class="bi bi-trash"></i> Bulk Delete Drafts (${canDelete ? checkboxes.length : 0})`;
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

        function bulkApprove() {
            const checkboxes = document.querySelectorAll('.draft-checkbox:checked');
            if (checkboxes.length === 0) return;

            // Filter for pending only, just in case
            const ids = [];
            checkboxes.forEach(cb => {
                if (cb.getAttribute('data-status') === 'pending') {
                    ids.push(cb.value);
                }
            });

            if (ids.length === 0) return;
            
            if (!confirm(`Are you sure you want to approve ${ids.length} selected drafts?`)) return;

            const btn = document.getElementById('btnBulkApprove');
            const originalText = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Approving...';

            const formData = new FormData();
            formData.append('action', 'approve_bulk');
            formData.append('draft_ids', ids.join(','));

            fetch('ajax_questions_factory.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showToast('Bulk Action Complete', `Approved ${data.count} drafts.`);
                    // Explicitly reset button state immediately
                    btn.disabled = false;
                    btn.innerHTML = originalText;
                    loadDrafts();
                } else {
                    alert('Error: ' + (data.error || 'Bulk approve failed'));
                    btn.disabled = false;
                    btn.innerHTML = originalText;
                }
            })
            .catch(err => {
                alert('Error: ' + err.message);
                btn.disabled = false;
                btn.innerHTML = originalText;
            });
        }

         function bulkPublish() {
             const checkboxes = document.querySelectorAll('.draft-checkbox:checked');
             if (checkboxes.length === 0) return;

             // Filter for approved only
             const ids = [];
             checkboxes.forEach(cb => {
                 if (cb.getAttribute('data-status') === 'approved') {
                     ids.push(cb.value);
                 }
             });

             if (ids.length === 0) return;

             if (!confirm(`Are you sure you want to PUBLISH ${ids.length} selected drafts to the live database?`)) return;

             const btn = document.getElementById('btnBulkPublish');
             const originalText = btn.innerHTML;
             btn.disabled = true;
             btn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Publishing...';

             const formData = new FormData();
             formData.append('action', 'publish_bulk');
             formData.append('draft_ids', ids.join(','));

             fetch('ajax_questions_factory.php', {
                 method: 'POST',
                 body: formData
             })
             .then(response => response.json())
             .then(data => {
                 if (data.success) {
                     let msg = `Published: ${data.published}, Failed: ${data.failed}`;
                     if (data.failed > 0) {
                         // Show first few errors
                         const errors = data.results.filter(r => !r.success).map(r => `ID ${r.id}: ${r.error}`).slice(0, 3).join('\n');
                         msg += `\nErrors:\n${errors}`;
                         if (data.failed > 3) msg += '\n...';
                        alert(msg); // Alert for errors so they are seen
                    } else {
                        showToast('Bulk Publish Complete', msg);
                    }
                    // Explicitly reset button state immediately
                    btn.disabled = false;
                    btn.innerHTML = originalText;
                    
                    loadDrafts();
                } else {
                     alert('Error: ' + (data.error || 'Bulk publish failed'));
                     btn.disabled = false;
                     btn.innerHTML = originalText;
                 }
             })
             .catch(err => {
                 alert('Error: ' + err.message);
                 btn.disabled = false;
                 btn.innerHTML = originalText;
             });
         }

         function bulkDeleteDrafts() {
             const checkboxes = document.querySelectorAll('.draft-checkbox:checked');
             if (checkboxes.length === 0) return;

             // Collect selected IDs (backend will reject published)
             const ids = [];
             checkboxes.forEach(cb => {
                 ids.push(cb.value);
             });

             if (ids.length === 0) return;

             if (!confirm(`Are you sure you want to DELETE ${ids.length} selected drafts? This cannot be undone.`)) return;

             const btn = document.getElementById('btnBulkDeleteDrafts');
             const originalText = btn ? btn.innerHTML : '';
             if (btn) {
                 btn.disabled = true;
                 btn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Deleting...';
             }

             const formData = new FormData();
             formData.append('action', 'delete_bulk');
             formData.append('draft_ids', ids.join(','));

             fetch('ajax_questions_factory.php', {
                 method: 'POST',
                 body: formData
             })
             .then(response => response.json())
             .then(data => {
                 if (data.success) {
                     let msg = `Deleted: ${data.deleted}, Failed: ${data.failed}`;
                     if (data.failed > 0) {
                         const errors = (data.results || []).filter(r => !r.success).map(r => `ID ${r.id}: ${r.error}`).slice(0, 3).join('\n');
                         if (errors) {
                             msg += `\nErrors:\n${errors}`;
                             if (data.failed > 3) msg += '\n...';
                         }
                        alert(msg);
                    } else {
                        showToast('Bulk Delete Complete', msg);
                    }
                    // Explicitly reset button state immediately, don't wait for loadDrafts
                    if (btn) {
                        btn.disabled = false;
                        btn.innerHTML = originalText;
                    }
                    loadDrafts();
                } else {
                     alert('Error: ' + (data.error || 'Bulk delete failed'));
                     if (btn) {
                         btn.disabled = false;
                         btn.innerHTML = originalText;
                     }
                 }
             })
             .catch(err => {
                 alert('Error: ' + err.message);
                 if (btn) {
                     btn.disabled = false;
                     btn.innerHTML = originalText;
                 }
             });
         }

        function updateStatus(id, status) {
            if (!confirm(`Are you sure you want to mark this draft as ${status}?`)) return;
            
            const formData = new FormData();
            formData.append('action', status === 'approved' ? 'approve' : 'reject');
            formData.append('draft_id', id);
            
            fetch('ajax_questions_factory.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showToast('Status Updated', `Draft marked as ${status}`);
                    loadDrafts();
                } else {
                    alert('Error: ' + data.error);
                }
            });
        }

        function publishDraft(id) {
            if (!confirm('Are you sure you want to publish this question to the live database?')) return;
            
            const formData = new FormData();
            formData.append('action', 'publish');
            formData.append('draft_id', id);
            
            fetch('ajax_questions_factory.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showToast('Published', 'Question published successfully');
                    loadDrafts();
                } else {
                    alert('Error: ' + data.error);
                }
            });
        }

        function unpublishDraft(id) {
            if (!confirm('Unpublish draft ' + id + '? This will delete the published question from production.')) return;
            
            const formData = new FormData();
            formData.append('action', 'unpublish');
            formData.append('draft_id', id);
            
            fetch('ajax_questions_factory.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showToast('Unpublished', 'Draft reverted to approved status');
                    loadDrafts();
                } else {
                    alert('Error: ' + (data.error || 'Failed to unpublish'));
                }
            })
            .catch(err => {
                alert('Error: ' + err.message);
            });
        }
        
        function viewDraft(id) {
            fetch('ajax_questions_factory.php?action=get_draft&draft_id=' + encodeURIComponent(id))
                .then(r => r.json())
                .then(data => {
                    if (!data.success) {
                        alert('Error: ' + (data.error || 'Failed to load draft'));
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
                            col.innerHTML = `<div class="border rounded p-2"><span class="fw-bold me-1">${k}.</span> ${escapeHtml(val)}</div>`;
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
                        showToast('Validated', 'Draft re-validated and re-scored');
                        loadDrafts();
                        viewDraft(id);
                    } else {
                        alert('Error: ' + (data.error || 'Validate failed'));
                    }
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
                    } else {
                        alert('Error: ' + (data.error || 'Save failed'));
                    }
                });
        }

        function regenerateCurrentDraft() {
            const id = window.__currentDraftId;
            if (!id) return;
            if (!confirm('Regenerate a new question draft from the same section/part?')) return;
            const formData = new FormData();
            formData.append('action', 'regenerate');
            formData.append('draft_id', id);
            fetch('ajax_questions_factory.php', { method: 'POST', body: formData })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        showToast('Regenerated', 'New draft created: ' + data.new_draft_id);
                        loadDrafts();
                        viewDraft(data.new_draft_id);
                    } else {
                        alert('Error: ' + (data.error || 'Regenerate failed'));
                    }
                });
        }
    </script>
</body>
</html>
