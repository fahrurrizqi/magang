<?php
/**
 * Questions Factory Manager
 * 
 * Admin interface for the 5-stage question generation pipeline
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/includes/admin_config.php';
require_once __DIR__ . '/../includes/QuestionFactoryHelper.php';

// Check admin authentication
session_start();
if (!isset($_SESSION['admin_id'])) {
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
                        <span class="badge bg-secondary">AI Model: Gemini-3-Pro</span>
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
                        <button class="btn btn-sm btn-outline-secondary" onclick="loadDrafts()">
                            <i class="bi bi-arrow-clockwise"></i> Refresh
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover" id="draftsTable">
                                <thead>
                                    <tr>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            loadDrafts();
        });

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
            tbody.innerHTML = '<tr><td colspan="6" class="text-center">Loading...</td></tr>';
            
            fetch('ajax_questions_factory.php?action=list_drafts&limit=10')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        if (data.drafts.length === 0) {
                            tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted">No drafts found</td></tr>';
                            return;
                        }
                        
                        let html = '';
                        data.drafts.forEach(d => {
                            const scoreClass = d.quality_scores.overall >= 80 ? 'text-success' : (d.quality_scores.overall >= 60 ? 'text-warning' : 'text-danger');
                            const statusBadge = {
                                'pending': 'bg-warning',
                                'approved': 'bg-success',
                                'rejected': 'bg-danger',
                                'published': 'bg-primary'
                            }[d.status] || 'bg-secondary';
                            
                            html += `
                                <tr>
                                    <td>${d.id}</td>
                                    <td><span class="badge bg-light text-dark border">${d.section}/${d.part}</span></td>
                                    <td><div class="question-preview" title="${d.question_text}">${d.question_text}</div></td>
                                    <td class="${scoreClass} fw-bold">${d.quality_scores.overall || 'N/A'}</td>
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
                                            <button class="btn btn-outline-secondary" onclick="viewDraft(${d.id})" title="View"><i class="bi bi-eye"></i></button>
                                        </div>
                                    </td>
                                </tr>
                            `;
                        });
                        tbody.innerHTML = html;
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
        
        function viewDraft(id) {
            // Implementation for viewing details modal would go here
            alert('View details for ID: ' + id);
        }
    </script>
</body>
</html>