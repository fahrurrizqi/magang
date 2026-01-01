<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$website_title = getWebsiteTitle();
$website_logo = getWebsiteLogo();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($website_title); ?> - Bulk Question Import</title>
    <?php echo getFaviconHTML(); ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../includes/modern-theme.css" rel="stylesheet">

    <style>
        body {
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            padding-top: 76px;
        }

        .import-container {
            background: #ffffff;
            border: 2px solid #2859bd;
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(40, 89, 189, 0.1);
            margin: 2rem 0;
        }

        .section-selector {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .section-btn {
            flex: 1;
            padding: 1rem;
            border: 2px solid #2859bd;
            background: white;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s;
        }

        .section-btn:hover {
            background: #f8f9fa;
            transform: translateY(-2px);
        }

        .section-btn.active {
            background: linear-gradient(135deg, #2859bd, #4a7be0);
            color: white;
        }

        .paste-area {
            min-height: 400px;
            font-family: 'Courier New', monospace;
            font-size: 0.9rem;
        }

        .preview-container {
            background: #f8f9fa;
            border: 2px solid #2859bd;
            border-radius: 12px;
            padding: 1.5rem;
            max-height: 500px;
            overflow-y: auto;
        }

        .question-card {
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
        }

        .question-card.error {
            border-color: #dc3545;
            background: #fff5f5;
        }

        .progress-section {
            display: none;
            margin-top: 2rem;
        }

        h1,
        h2,
        h3,
        h4,
        h5,
        h6 {
            color: #2859bd;
        }

        .btn-primary {
            background: linear-gradient(135deg, #2859bd, #4a7be0);
            border: 2px solid #2859bd;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #4a7be0, #7aa3f0);
            transform: translateY(-2px);
        }

        .alert-info {
            background: linear-gradient(135deg, rgba(40, 89, 189, 0.05), rgba(255, 255, 255, 0.9));
            border: 2px solid #2859bd;
            color: #2859bd;
        }
    </style>
</head>

<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark fixed-top"
        style="background: linear-gradient(135deg, #2859bd 0%, #4a7be0 100%);">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <?php if (!empty($website_logo) && file_exists('../' . $website_logo)): ?>
                    <img src="../<?php echo htmlspecialchars($website_logo); ?>" alt="Logo"
                        style="height: 40px; margin-right: 10px;">
                <?php else: ?>
                    <i class="fas fa-graduation-cap me-2"></i>
                <?php endif; ?>
                <?php echo htmlspecialchars($website_title); ?> - Admin
            </a>
            <div class="ms-auto">
                <a href="index.php" class="btn btn-light btn-sm">
                    <i class="fas fa-arrow-left me-1"></i>Back to Dashboard
                </a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="import-container">
            <h2><i class="fas fa-upload me-2"></i>Bulk Question Import</h2>
            <p class="text-muted">Upload and import TOEFL questions in bulk with optional AI paraphrasing</p>

            <div class="alert alert-info">
                <strong><i class="fas fa-info-circle me-2"></i>Supported Format:</strong><br>
                <code>
                Question text?<br>
                A) Option A<br>
                B) Option B<br>
                C) Option C<br>
                D) Option D<br>
                Correct: B<br>
                <br>
                (Separate questions with blank line)
                </code>
            </div>

            <!-- Section Selector -->
            <div class="section-selector">
                <div class="section-btn active" data-section="structure">
                    <i class="fas fa-spell-check fs-3 d-block mb-2"></i>
                    <strong>Structure</strong>
                    <small class="d-block text-muted">Grammar & Written Expression</small>
                </div>
                <div class="section-btn" data-section="reading">
                    <i class="fas fa-book-open fs-3 d-block mb-2"></i>
                    <strong>Reading</strong>
                    <small class="d-block text-muted">Comprehension Questions</small>
                </div>
                <div class="section-btn" data-section="listening">
                    <i class="fas fa-headphones fs-3 d-block mb-2"></i>
                    <strong>Listening</strong>
                    <small class="d-block text-muted">Audio-based Questions</small>
                </div>
            </div>

            <!-- Part Selector for Structure -->
            <div id="partContainer" class="mb-4" style="display: block;">
                <label for="partSelect" class="form-label fw-bold">Structure Part:</label>
                <select class="form-select" id="partSelect">
                    <option value="A">Part A - Structure (Grammar)</option>
                    <option value="B">Part B - Written Expression (Error Identification)</option>
                </select>
                <div class="form-text">Select which part these Structure questions belong to.</div>
            </div>

            <!-- Context Selector (Dynamic) -->
            <div id="contextContainer" class="mb-4" style="display: none;">
                <label for="contextSelect" class="form-label fw-bold" id="contextLabel">Select Context:</label>
                <select class="form-select" id="contextSelect">
                    <option value="">-- Select --</option>
                </select>
                <div class="form-text" id="contextHelp">Select the passage or audio file these questions belong to.
                </div>
            </div>

            <div class="mb-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <label for="questionsText" class="form-label mb-0"><strong>Paste Questions Here:</strong></label>
                    <div class="d-flex gap-2">
                        <div class="form-check form-switch pt-1 me-2">
                            <input class="form-check-input" type="checkbox" id="smartParse">
                            <label class="form-check-label text-primary fw-bold" for="smartParse">
                                <i class="fas fa-brain me-1"></i>Smart AI Parse
                            </label>
                        </div>
                        <button class="btn btn-outline-primary btn-sm" id="btnDownloadTemplate">
                            <i class="fas fa-download me-1"></i>Download Template
                        </button>
                        <input type="file" id="fileInput" accept=".txt,.doc,.docx,.pdf" style="display: none;">
                        <button class="btn btn-outline-success btn-sm" id="btnUploadFile">
                            <i class="fas fa-file-upload me-1"></i>Upload Text File
                        </button>
                    </div>
                </div>
                <textarea class="form-control paste-area" id="questionsText"
                    placeholder="Paste your questions here or upload a file. With Smart AI Parse, you can paste any format!"></textarea>
            </div>

            <!-- Paraphrase Options -->
            <div class="card mb-3">
                <div class="card-body">
                    <h5 class="card-title"><i class="fas fa-magic me-2"></i>AI Paraphrase Options</h5>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="enableParaphrase">
                                <label class="form-check-label" for="enableParaphrase">
                                    Enable AI Paraphrasing
                                </label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label for="variationsCount" class="form-label">Variations per question:</label>
                            <select class="form-select" id="variationsCount" disabled>
                                <option value="1">1 variation</option>
                                <option value="2" selected>2 variations</option>
                                <option value="3">3 variations</option>
                                <option value="4">4 variations</option>
                                <option value="5">5 variations</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="difficultyAdjust" class="form-label">Difficulty:</label>
                            <select class="form-select" id="difficultyAdjust" disabled>
                                <option value="same" selected>Keep Same</option>
                                <option value="easier">Make Easier</option>
                                <option value="harder">Make Harder</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="d-flex gap-2 mb-3">
                <button class="btn btn-primary" id="btnParse">
                    <i class="fas fa-search me-2"></i>Parse & Preview
                </button>
                <button class="btn btn-success" id="btnImport" disabled>
                    <i class="fas fa-download me-2"></i>Import to Database
                </button>
            </div>

            <!-- Preview Section -->
            <div id="previewSection" style="display: none;">
                <h4 class="mt-4">Preview Parsed Questions</h4>
                <div class="preview-container" id="previewContainer">
                    <!-- Questions will be displayed here -->
                </div>
            </div>

            <!-- Progress Section -->
            <div class="progress-section" id="progressSection">
                <h4>Import Progress</h4>
                <div class="progress" style="height: 30px;">
                    <div class="progress-bar progress-bar-striped progress-bar-animated" id="progressBar"
                        role="progressbar" style="width: 0%">0%</div>
                </div>
                <p class="mt-2 text-center" id="progressText">Preparing import...</p>
            </div>

            <!-- Results Section -->
            <div id="resultsSection" style="display: none;" class="mt-4">
                <!-- Results will be shown here -->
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

            // Handle part selector visibility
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
                label.textContent = 'Select Reading Passage:';
            } else if (selectedSection === 'listening') {
                label.textContent = 'Select Audio File:';
            }

            try {
                const response = await fetch(`ajax_get_contexts.php?type=${selectedSection}`);
                const result = await response.json();

                if (result.success) {
                    select.innerHTML = '<option value="">-- Select --</option>';
                    if (result.data.length === 0) {
                        const emptyOption = document.createElement('option');
                        emptyOption.text = `No ${selectedSection === 'reading' ? 'passages' : 'audio files'} found. Please create one first.`;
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
            // Reset input so same file can be selected again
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
                } else {
                    alert('Error parsing questions: ' + data.error);
                }
            } catch (error) {
                console.error('Error:', error);
                alert('Failed to parse questions. Check console for details.');
            } finally {
                this.disabled = false;
                this.innerHTML = '<i class="fas fa-search me-2"></i>Parse & Preview';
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
                        <strong>Question ${index + 1}</strong>
                        ${q.error ? '<span class="badge bg-danger">Error</span>' : '<span class="badge bg-success">Valid</span>'}
                    </div>
                    <p class="mb-2">${escapeHtml(q.question || q.error || 'Invalid format')}</p>
                    ${!q.error ? `
                        <div class="small">
                            <div>A) ${escapeHtml(q.option_a)}</div>
                            <div>B) ${escapeHtml(q.option_b)}</div>
                            <div>C) ${escapeHtml(q.option_c)}</div>
                            <div>D) ${escapeHtml(q.option_d)}</div>
                            <div class="mt-2"><strong>Correct: ${q.correct_answer}</strong></div>
                        </div>
                    ` : ''}
                `;
                container.appendChild(card);
            });

            document.getElementById('previewSection').style.display = 'block';
        }

        // Import questions
        document.getElementById('btnImport').addEventListener('click', async function () {
            if (!confirm(`Import ${parsedQuestions.length} questions to ${selectedSection} section?`)) {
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
                    document.getElementById('progressText').textContent = 'Generating paraphrased variations...';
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

                document.getElementById('progressText').textContent = 'Importing to database...';
                const response = await fetch('ajax_import_questions.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        section: selectedSection,
                        questions: questionsToImport,
                        context_id: contextId,
                        part: part  // Add part for structure questions
                    })
                });

                const data = await response.json();

                if (data.success) {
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

        async function paraphraseQuestions(questions, variations, difficulty) {
            try {
                document.getElementById('progressBar').style.width = '30%';
                document.getElementById('progressBar').textContent = '30%';
                document.getElementById('progressText').textContent = 'Calling AI to generate variations...';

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
                    document.getElementById('progressBar').style.width = '60%';
                    document.getElementById('progressBar').textContent = '60%';
                    document.getElementById('progressText').textContent =
                        `Generated ${data.total_count} questions (${data.original_count} original + ${data.total_count - data.original_count} variations)`;

                    return data.questions;
                } else {
                    throw new Exception(data.error || 'Paraphrase failed');
                }
            } catch (error) {
                console.error('Paraphrase error:', error);
                alert('AI Paraphrase failed: ' + (error.message || 'Unknown error') + '\n\nProceeding with original questions only.');
                return questions; // Fallback to original
            }
        }

        function showResults(data) {
            const resultsSection = document.getElementById('resultsSection');
            resultsSection.innerHTML = `
                <div class="alert alert-success">
                    <h4><i class="fas fa-check-circle me-2"></i>Import Successful!</h4>
                    <p class="mb-0">
                        Successfully imported <strong>${data.imported_count}</strong> question(s).
                        ${data.failed_count > 0 ? `<br><span class="text-danger">Failed: ${data.failed_count} question(s).</span>` : ''}
                    </p>
                    ${data.errors && data.errors.length > 0 ? `
                        <div class="mt-3">
                            <h6 class="text-danger">Error Details:</h6>
                            <ul class="text-danger small mb-0" style="max-height: 200px; overflow-y: auto;">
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
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
    </script>
</body>

</html>