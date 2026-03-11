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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bulk Import - <?php echo htmlspecialchars($website_title); ?></title>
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

        /* Section Selectors */
        .section-selector {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .section-btn {
            background: white;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            padding: 1.5rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.2s;
        }

        .section-btn:hover {
            border-color: #cbd5e1;
            transform: translateY(-2px);
        }

        .section-btn.active {
            border-color: #2563eb;
            background: #eff6ff;
            color: #1e40af;
        }

        .section-btn i {
            font-size: 2rem;
            margin-bottom: 1rem;
            color: #64748b;
        }

        .section-btn.active i {
            color: #2563eb;
        }

        /* Paste Area */
        .paste-area {
            min-height: 300px;
            font-family: 'Monaco', 'Consolas', monospace;
            font-size: 0.9rem;
            border-radius: 12px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
        }
        .paste-area:focus {
            background: white;
            border-color: #3b82f6;
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1);
        }

        /* Preview Cards */
        .preview-container {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 1.5rem;
            max-height: 600px;
            overflow-y: auto;
        }

        .question-card {
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 1.25rem;
            margin-bottom: 1rem;
            transition: all 0.2s;
        }
        .question-card:hover {
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        .question-card.error {
            border-color: #fca5a5;
            background: #fef2f2;
        }

        .format-guide {
            background: #e0f2fe;
            border: 1px solid #bae6fd;
            color: #0369a1;
            border-radius: 12px;
            padding: 1.5rem;
            font-size: 0.9rem;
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
                        <h1 class="fw-bold mb-1" style="color: #0f172a;">Bulk Question Import</h1>
                        <p class="text-muted mb-0">Upload and import multiple questions efficiently</p>
                    </div>
                    <div class="d-flex gap-2">
                         <button class="btn btn-outline-primary btn-sm rounded-pill px-3" id="btnDownloadTemplate">
                            <i class="fas fa-download me-2"></i>Download Template
                        </button>
                    </div>
                </div>

                <!-- Format Guide -->
                <div class="format-guide mb-4">
                    <div class="d-flex align-items-start">
                        <i class="fas fa-info-circle fs-5 me-3 mt-1"></i>
                        <div>
                            <h6 class="fw-bold mb-2">Supported Format</h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <code class="text-dark bg-white p-2 rounded d-block border">
                                        Question text goes here?<br>
                                        A) First Option<br>
                                        B) Second Option<br>
                                        C) Third Option<br>
                                        D) Fourth Option<br>
                                        Correct: A
                                    </code>
                                </div>
                                <div class="col-md-6">
                                    <p class="mb-0 mt-2 mt-md-0">
                                        Separate multiple questions with a blank line.
                                        You can also use number prefixes (1., 2.) which will be automatically removed.
                                        For Structure questions, use underscores (____) for blanks.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- Left Column: Settings -->
                    <div class="col-lg-4 order-lg-2">
                        <div class="content-card">
                            <div class="section-title"><i class="fas fa-sliders-h me-2"></i>Import Settings</div>
                            
                            <!-- Section Selection -->
                            <div class="mb-4">
                                <label class="form-label fw-bold small text-muted text-uppercase ls-1">Target Section</label>
                                <div class="d-grid gap-2">
                                    <div class="section-btn active p-3 d-flex align-items-center text-start gap-3" data-section="structure">
                                        <i class="fas fa-spell-check fs-4 mb-0"></i>
                                        <div>
                                            <div class="fw-bold">Structure</div>
                                            <div class="small opacity-75">Grammar Part A/B</div>
                                        </div>
                                    </div>
                                    <div class="section-btn p-3 d-flex align-items-center text-start gap-3" data-section="reading">
                                        <i class="fas fa-book-open fs-4 mb-0"></i>
                                        <div>
                                            <div class="fw-bold">Reading</div>
                                            <div class="small opacity-75">Comprehension</div>
                                        </div>
                                    </div>
                                    <div class="section-btn p-3 d-flex align-items-center text-start gap-3" data-section="listening">
                                        <i class="fas fa-headphones fs-4 mb-0"></i>
                                        <div>
                                            <div class="fw-bold">Listening</div>
                                            <div class="small opacity-75">Audio Comprehension</div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Context Selector -->
                            <div id="partContainer" class="mb-4">
                                <label for="partSelect" class="form-label fw-bold small text-muted text-uppercase ls-1">Structure Part</label>
                                <select class="form-select tg-select" id="partSelect">
                                    <option value="A">Part A - Structure (Grammar)</option>
                                    <option value="B">Part B - Written Expression</option>
                                </select>
                            </div>

                            <div id="contextContainer" class="mb-4" style="display: none;">
                                <label for="contextSelect" class="form-label fw-bold small text-muted text-uppercase ls-1" id="contextLabel">Select Context</label>
                                <select class="form-select tg-select" id="contextSelect">
                                    <option value="">-- Select --</option>
                                </select>
                                <div class="form-text small" id="contextHelp">Select the parent passage or audio.</div>
                            </div>

                            <!-- AI Options -->
                            <div class="bg-light p-3 rounded-3 border">
                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" id="enableParaphrase">
                                    <label class="form-check-label fw-bold text-primary" for="enableParaphrase">
                                        <i class="fas fa-magic me-1"></i>AI Paraphrasing
                                    </label>
                                </div>
                                <div id="paraphraseOptions">
                                    <div class="mb-2">
                                        <label class="form-label small text-muted">Variations</label>
                                        <select class="form-select form-select-sm" id="variationsCount" disabled>
                                            <option value="1">1 variation</option>
                                            <option value="2" selected>2 variations</option>
                                            <option value="3">3 variations</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="form-label small text-muted">Difficulty</label>
                                        <select class="form-select form-select-sm" id="difficultyAdjust" disabled>
                                            <option value="same" selected>Keep Same</option>
                                            <option value="easier">Make Easier</option>
                                            <option value="harder">Make Harder</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>

                    <!-- Right Column: Input -->
                    <div class="col-lg-8 order-lg-1">
                        <div class="content-card">
                            <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-3">
                                <h5 class="fw-bold mb-0 text-dark">Question Content</h5>
                                <div class="d-flex align-items-center gap-3">
                                    <div class="form-check form-switch m-0">
                                        <input class="form-check-input" type="checkbox" id="smartParse">
                                        <label class="form-check-label text-success fw-bold small" for="smartParse">
                                            <i class="fas fa-brain me-1"></i>Smart AI Parse
                                        </label>
                                    </div>
                                    <div class="vr"></div>
                                    <input type="file" id="fileInput" accept=".txt,.doc,.docx,.pdf" style="display: none;">
                                    <button class="btn btn-light btn-sm border text-secondary" id="btnUploadFile">
                                        <i class="fas fa-upload me-2"></i>Upload File
                                    </button>
                                </div>
                            </div>
                            
                            <textarea class="form-control paste-area mb-3" id="questionsText" 
                                placeholder="Paste your questions here..."></textarea>
                            
                            <div class="d-flex gap-2">
                                <button class="btn btn-primary rounded-pill px-4" id="btnParse">
                                    <i class="fas fa-search me-2"></i>Parse Questions
                                </button>
                                <button class="btn btn-success rounded-pill px-4" id="btnImport" disabled>
                                    <i class="fas fa-file-import me-2"></i>Import to Database
                                </button>
                            </div>
                        </div>

                        <!-- Results & Preview -->
                        <div id="progressSection" class="content-card bg-light border-0" style="display: none;">
                            <h6 class="fw-bold mb-2">Processing...</h6>
                            <div class="progress" style="height: 10px;">
                                <div class="progress-bar progress-bar-striped progress-bar-animated" id="progressBar" role="progressbar" style="width: 0%"></div>
                            </div>
                            <p class="small text-muted mt-2 mb-0" id="progressText">Initializing...</p>
                        </div>

                        <div id="resultsSection" style="display: none;" class="mb-4"></div>

                        <div id="previewSection" style="display: none;">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="fw-bold mb-0">Preview</h5>
                                <span class="badge bg-secondary" id="previewCount">0 questions found</span>
                            </div>
                            <div class="preview-container" id="previewContainer">
                                <!-- Cards injected here -->
                            </div>
                        </div>

                    </div>
                </div>

            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let selectedSection = 'structure';
        let parsedQuestions = [];

        // Section selector
        document.querySelectorAll('.section-btn').forEach(btn => {
            btn.addEventListener('click', function () {
                document.querySelectorAll('.section-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                selectedSection = this.dataset.section;
                updateContextSelector();
            });
        });

        // Initial update
        updateContextSelector();

        async function updateContextSelector() {
            const contextContainer = document.getElementById('contextContainer');
            const partContainer = document.getElementById('partContainer');
            const select = document.getElementById('contextSelect');
            const label = document.getElementById('contextLabel');

            if (selectedSection === 'structure') {
                partContainer.style.display = 'block';
                contextContainer.style.display = 'none';
                return;
            } else {
                partContainer.style.display = 'none';
            }

            contextContainer.style.display = 'block';
            select.innerHTML = '<option value="">Loading...</option>';
            select.disabled = true;

            if (selectedSection === 'reading') {
                label.textContent = 'Select Reading Passage';
            } else if (selectedSection === 'listening') {
                label.textContent = 'Select Audio File';
            }

            try {
                const response = await fetch(`ajax_get_contexts.php?type=${selectedSection}`);
                const result = await response.json();

                if (result.success) {
                    select.innerHTML = '<option value="">-- Select --</option>';
                    if (result.data.length === 0) {
                        const emptyOption = document.createElement('option');
                        emptyOption.text = `No ${selectedSection === 'reading' ? 'passages' : 'audio files'} found.`;
                        emptyOption.disabled = true;
                        select.appendChild(emptyOption);
                    } else {
                        result.data.forEach(item => {
                            const option = document.createElement('option');
                            option.value = item.id;
                            option.textContent = item.title;
                            select.appendChild(option);
                        });
                    }
                    select.disabled = false;
                } else {
                    select.innerHTML = '<option value="">Error loading data</option>';
                }
            } catch (error) {
                console.error('Error fetching contexts:', error);
                select.innerHTML = '<option value="">Error loading data</option>';
            }
        }

        // Enable/disable paraphrase options
        document.getElementById('enableParaphrase').addEventListener('change', function () {
            const enabled = this.checked;
            document.getElementById('variationsCount').disabled = !enabled;
            document.getElementById('difficultyAdjust').disabled = !enabled;
        });

        // Handle File Upload trigger
        document.getElementById('btnUploadFile').addEventListener('click', function () {
            document.getElementById('fileInput').click();
        });

        // Handle File Reading
        document.getElementById('fileInput').addEventListener('change', function (e) {
            const file = e.target.files[0];
            if (!file) return;

            const reader = new FileReader();
            reader.onload = function (e) {
                document.getElementById('questionsText').value = e.target.result;
            };
            reader.readAsText(file);
            this.value = '';
        });

        // Handle Download Template
        document.getElementById('btnDownloadTemplate').addEventListener('click', function () {
            const template = `Question text here?
A) Option A
B) Option B
C) Option C
D) Option D
Correct: A

Second question text?
A) Choice 1
B) Choice 2
C) Choice 3
D) Choice 4
Correct: B
`;
            const blob = new Blob([template], { type: 'text/plain' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'toefl_questions_template.txt';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            window.URL.revokeObjectURL(url);
        });

        // Parse questions
        document.getElementById('btnParse').addEventListener('click', async function () {
            const text = document.getElementById('questionsText').value.trim();

            if (!text) {
                alert('Please paste some questions first!');
                return;
            }

            this.disabled = true;
            this.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Parsing...';

            try {
                const smartParse = document.getElementById('smartParse').checked;
                const response = await fetch('ajax_parse_questions.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `text=${encodeURIComponent(text)}&section=${selectedSection}&smart_parse=${smartParse ? '1' : '0'}`
                });

                const data = await response.json();

                if (data.success) {
                    parsedQuestions = data.questions;
                    displayPreview(data.questions);
                    document.getElementById('btnImport').disabled = false;
                    document.getElementById('previewCount').textContent = `${data.questions.length} questions found`;
                } else {
                    alert('Error parsing questions: ' + data.error);
                }
            } catch (error) {
                console.error('Error:', error);
                alert('Failed to parse questions. Check console for details.');
            } finally {
                this.disabled = false;
                this.innerHTML = '<i class="fas fa-search me-2"></i>Parse Questions';
            }
        });

        // Display preview
        function displayPreview(questions) {
            const container = document.getElementById('previewContainer');
            container.innerHTML = '';

            questions.forEach((q, index) => {
                const card = document.createElement('div');
                card.className = 'question-card' + (q.error ? ' error' : '');
                card.innerHTML = `
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <strong class="text-secondary small text-uppercase">Question ${index + 1}</strong>
                        ${q.error ? '<span class="badge bg-danger">Error</span>' : '<span class="badge bg-success">Valid</span>'}
                    </div>
                    <p class="mb-2 fw-medium text-dark">${escapeHtml(q.question || q.error || 'Invalid format')}</p>
                    ${!q.error ? `
                        <div class="small text-muted ps-3 border-start border-3">
                            <div class="mb-1"><strong class="me-2 text-dark">A)</strong> ${escapeHtml(q.option_a)}</div>
                            <div class="mb-1"><strong class="me-2 text-dark">B)</strong> ${escapeHtml(q.option_b)}</div>
                            <div class="mb-1"><strong class="me-2 text-dark">C)</strong> ${escapeHtml(q.option_c)}</div>
                            <div class="mb-1"><strong class="me-2 text-dark">D)</strong> ${escapeHtml(q.option_d)}</div>
                            <div class="mt-2 text-success"><i class="fas fa-check-circle me-1"></i> Correct: <strong>${q.correct_answer}</strong></div>
                        </div>
                    ` : ''}
                `;
                container.appendChild(card);
            });

            document.getElementById('previewSection').style.display = 'block';
            // Scroll to preview
            document.getElementById('previewSection').scrollIntoView({ behavior: 'smooth' });
        }

        // Import questions
        document.getElementById('btnImport').addEventListener('click', async function () {
            if (!confirm(`Import ${parsedQuestions.length} questions to ${selectedSection.toUpperCase()} section?`)) {
                return;
            }

            const enableParaphrase = document.getElementById('enableParaphrase').checked;
            const variations = document.getElementById('variationsCount').value;
            const difficulty = document.getElementById('difficultyAdjust').value;

            this.disabled = true;
            document.getElementById('progressSection').style.display = 'block';

            try {
                let questionsToImport = parsedQuestions;

                // Paraphrase if enabled
                if (enableParaphrase) {
                    updateProgress(30, 'Generating paraphrased variations...');
                    questionsToImport = await paraphraseQuestions(parsedQuestions, variations, difficulty);
                }

                // Import to database
                const contextId = document.getElementById('contextSelect').value;
                const part = document.getElementById('partSelect').value;

                // Validate context selection for non-structure sections
                if (selectedSection !== 'structure' && !contextId) {
                    alert(`Please select a ${selectedSection === 'reading' ? 'Reading Passage' : 'Listening Audio'} first!`);
                    this.disabled = false;
                    document.getElementById('progressSection').style.display = 'none';
                    return;
                }

                updateProgress(70, 'Importing to database...');
                const response = await fetch('ajax_import_questions.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        section: selectedSection,
                        questions: questionsToImport,
                        context_id: contextId,
                        part: part
                    })
                });

                const data = await response.json();

                if (data.success) {
                    updateProgress(100, 'Done!');
                    showResults(data);
                } else {
                    alert('Import failed: ' + data.error);
                }
            } catch (error) {
                console.error('Error:', error);
                alert('Import failed. Check console for details.');
            } finally {
                this.disabled = false;
                document.getElementById('progressSection').style.display = 'none';
            }
        });
        
        function updateProgress(percent, text) {
            const bar = document.getElementById('progressBar');
            bar.style.width = percent + '%';
            document.getElementById('progressText').textContent = text;
        }

        async function paraphraseQuestions(questions, variations, difficulty) {
            try {
                const response = await fetch('ajax_paraphrase_questions.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        questions: questions,
                        variations: parseInt(variations),
                        difficulty: difficulty
                    })
                });

                const data = await response.json();

                if (data.success) {
                    return data.questions;
                } else {
                    throw new Exception(data.error || 'Paraphrase failed');
                }
            } catch (error) {
                console.error('Paraphrase error:', error);
                alert('AI Paraphrase failed: ' + (error.message || 'Unknown error') + '\n\nProceeding with original questions only.');
                return questions;
            }
        }

        function showResults(data) {
            const resultsSection = document.getElementById('resultsSection');
            resultsSection.innerHTML = `
                <div class="alert alert-success border-0 shadow-sm rounded-3">
                    <h5 class="alert-heading"><i class="fas fa-check-circle me-2"></i>Import Successful!</h5>
                    <p class="mb-0">
                        Successfully imported <strong>${data.imported_count}</strong> question(s).
                        ${data.failed_count > 0 ? `<br><span class="text-danger fw-bold">Failed: ${data.failed_count} question(s).</span>` : ''}
                    </p>
                    ${data.errors && data.errors.length > 0 ? `
                        <div class="mt-3 bg-white p-3 rounded border">
                            <h6 class="text-danger fw-bold small text-uppercase">Error Details</h6>
                            <ul class="text-danger small mb-0 ps-3" style="max-height: 150px; overflow-y: auto;">
                                ${data.errors.map(err => `<li>${escapeHtml(err)}</li>`).join('')}
                            </ul>
                        </div>
                    ` : ''}
                </div>
            `;
            resultsSection.style.display = 'block';

            // Clear form
            document.getElementById('questionsText').value = '';
            document.getElementById('previewSection').style.display = 'none';
            parsedQuestions = [];
            document.getElementById('btnImport').disabled = true;
            window.scrollTo(0, 0);
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
    </script>
</body>
</html>