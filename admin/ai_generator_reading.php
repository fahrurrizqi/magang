<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$website_title = getWebsiteTitle();
// Ambil passages untuk tab generate soal
$passages = $conn->query("SELECT * FROM teks_bacaan ORDER BY id_teks DESC");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($website_title); ?> - AI Generator Reading</title>
    <?php echo getFaviconHTML(); ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../includes/maroon-theme.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, var(--light-gray) 0%, var(--white) 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .admin-sidebar {
            background: linear-gradient(135deg, var(--maroon-primary) 0%, var(--maroon-secondary) 100%);
            color: white;
            min-height: 100vh;
            border-right: 3px solid var(--maroon-dark);
            box-shadow: 4px 0 15px rgba(128, 0, 32, 0.2);
        }

        .admin-sidebar .nav-link {
            color: rgba(255, 255, 255, 0.9);
            padding: 1rem 1.5rem;
            border-radius: 12px;
            margin: 0.25rem 0.75rem;
            transition: all 0.3s ease;
            border: 2px solid transparent;
            font-weight: 500;
        }

        .admin-sidebar .nav-link:hover {
            background: rgba(255, 255, 255, 0.15);
            color: white;
            transform: translateX(5px);
            border-color: rgba(255, 255, 255, 0.3);
        }

        .admin-sidebar .nav-link.active {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border-color: rgba(255, 255, 255, 0.5);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }

        .admin-content {
            background: var(--white);
            min-height: 100vh;
            padding: 2rem;
        }

        .admin-header {
            background: linear-gradient(135deg, var(--maroon-primary) 0%, var(--maroon-secondary) 100%);
            color: white;
            padding: 1.5rem 2rem;
            margin: -2rem -2rem 2rem -2rem;
            border-radius: 13px 13px 0 0;
            border-bottom: 3px solid var(--maroon-dark);
        }

        .admin-header h1 {
            margin: 0;
            font-weight: bold;
            font-size: 2rem;
        }

        .content-card {
            background: var(--white);
            border: 2px solid var(--maroon-primary);
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow);
            transition: all 0.3s ease;
        }

        .content-card:hover {
            box-shadow: var(--shadow-hover);
        }

        .content-card h4 {
            color: var(--maroon-primary);
            font-weight: bold;
            margin-bottom: 1.5rem;
            padding-bottom: 0.75rem;
            border-bottom: 2px solid var(--border-gray);
        }

        .nav-tabs {
            border-bottom: 3px solid var(--maroon-primary);
            margin-bottom: 2rem;
        }

        .nav-tabs .nav-link {
            border: 2px solid transparent;
            border-radius: 12px 12px 0 0;
            color: var(--maroon-primary);
            font-weight: 600;
            padding: 1rem 1.5rem;
            margin-right: 0.5rem;
            transition: all 0.3s ease;
        }

        .nav-tabs .nav-link:hover {
            border-color: var(--maroon-primary);
            background: rgba(128, 0, 32, 0.05);
        }

        .nav-tabs .nav-link.active {
            background: linear-gradient(135deg, var(--maroon-primary) 0%, var(--maroon-secondary) 100%);
            color: white;
            border-color: var(--maroon-primary);
            border-bottom-color: var(--white);
        }

        .wysiwyg-toolbar {
            border: 2px solid var(--maroon-primary);
            border-bottom: none;
            border-radius: 12px 12px 0 0;
            background: linear-gradient(135deg, rgba(128, 0, 32, 0.05) 0%, rgba(160, 0, 42, 0.05) 100%);
            padding: 1rem;
        }

        .wysiwyg-toolbar button {
            border: 2px solid var(--maroon-primary);
            background: var(--white);
            color: var(--maroon-primary);
            padding: 0.5rem 0.75rem;
            margin: 0 0.25rem;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .wysiwyg-toolbar button:hover {
            background: var(--maroon-primary);
            color: white;
            transform: translateY(-2px);
        }

        .wysiwyg-toolbar button.active {
            background: var(--maroon-secondary);
            color: white;
            border-color: var(--maroon-secondary);
        }

        .wysiwyg-editor {
            border: 2px solid var(--maroon-primary);
            border-top: none;
            border-radius: 0 0 12px 12px;
            min-height: 120px;
            padding: 1.5rem;
            background: var(--white);
            overflow-y: auto;
            font-size: 1rem;
            line-height: 1.6;
        }

        .wysiwyg-editor:focus {
            outline: none;
            box-shadow: 0 0 0 3px rgba(128, 0, 32, 0.1);
        }

        .wysiwyg-editor:empty:before {
            content: attr(data-placeholder);
            color: #6c757d;
            font-style: italic;
        }

        .question-item {
            background: linear-gradient(135deg, rgba(128, 0, 32, 0.02) 0%, rgba(160, 0, 42, 0.02) 100%);
            border: 2px solid var(--maroon-primary);
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            transition: all 0.3s ease;
            border-left: 6px solid var(--maroon-secondary);
        }

        .question-item:hover {
            background: linear-gradient(135deg, rgba(128, 0, 32, 0.05) 0%, rgba(160, 0, 42, 0.05) 100%);
            box-shadow: var(--shadow);
            transform: translateY(-2px);
        }

        .question-item h6 {
            color: var(--maroon-primary);
            font-weight: bold;
            font-size: 1.2rem;
        }

        .form-label {
            color: var(--maroon-primary);
            font-weight: 600;
            margin-bottom: 0.75rem;
        }

        .form-control,
        .form-select {
            border: 2px solid var(--border-gray);
            border-radius: 8px;
            padding: 0.75rem;
            transition: all 0.3s ease;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: var(--maroon-primary);
            box-shadow: 0 0 0 3px rgba(128, 0, 32, 0.1);
        }

        .btn-generate {
            background: linear-gradient(135deg, var(--maroon-primary) 0%, var(--maroon-secondary) 100%);
            border: 2px solid var(--maroon-primary);
            color: white;
            padding: 0.75rem 1.5rem;
            font-weight: 600;
            border-radius: 12px;
            transition: all 0.3s ease;
        }

        .btn-generate:hover {
            background: linear-gradient(135deg, var(--maroon-secondary) 0%, var(--maroon-dark) 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(128, 0, 32, 0.3);
            color: white;
        }

        .btn-save {
            background: linear-gradient(135deg, #28a745, #20c997);
            border: 2px solid #28a745;
            color: white;
            padding: 0.75rem 1.5rem;
            font-weight: 600;
            border-radius: 12px;
            transition: all 0.3s ease;
        }

        .btn-save:hover {
            background: linear-gradient(135deg, #218838, #1e7e34);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(40, 167, 69, 0.3);
            color: white;
        }

        .alert-info {
            background: linear-gradient(135deg, rgba(128, 0, 32, 0.05) 0%, rgba(160, 0, 42, 0.05) 100%);
            border: 2px solid var(--maroon-primary);
            border-left: 6px solid var(--maroon-secondary);
            color: var(--maroon-primary);
        }
    </style>
</head>

<body>
    <div class="container-fluid p-0">
        <div class="row g-0">
            <?php include 'sidebar.php'; ?>
            <div class="col-md-9 col-lg-10 admin-content">
                <div class="admin-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h1><i class="fas fa-magic me-3"></i>AI Generator Reading</h1>
                        <div class="text-end">
                            <a href="manage_reading.php" class="btn btn-light">
                                <i class="fas fa-arrow-left me-2"></i>Back to Reading
                            </a>
                        </div>
                    </div>
                </div>
                <ul class="nav nav-tabs mb-4" id="aiGenTab" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="passage-tab" data-bs-toggle="tab" data-bs-target="#passage"
                            type="button" role="tab">Generate Passage</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="soal-tab" data-bs-toggle="tab" data-bs-target="#soal" type="button"
                            role="tab">Generate Questions</button>
                    </li>
                </ul>
                <div class="tab-content">
                    <!-- Tab 1: Generate Passage -->
                    <div class="tab-pane fade show active" id="passage" role="tabpanel">
                        <div class="content-card">
                            <h4><i class="fas fa-book me-2"></i>Generate Reading Passage</h4>
                            <form id="form-generate-passage">
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Prompt</label>
                                        <div class="wysiwyg-toolbar">
                                            <button type="button" onclick="formatText('bold')" title="Bold"><i
                                                    class="fas fa-bold"></i></button>
                                            <button type="button" onclick="formatText('italic')" title="Italic"><i
                                                    class="fas fa-italic"></i></button>
                                            <button type="button" onclick="formatText('underline')" title="Underline"><i
                                                    class="fas fa-underline"></i></button>
                                            <button type="button" onclick="formatText('insertUnorderedList')"
                                                title="Bullet List"><i class="fas fa-list-ul"></i></button>
                                            <button type="button" onclick="formatText('insertOrderedList')"
                                                title="Numbered List"><i class="fas fa-list-ol"></i></button>
                                            <button type="button" onclick="formatText('justifyLeft')"
                                                title="Align Left"><i class="fas fa-align-left"></i></button>
                                            <button type="button" onclick="formatText('justifyCenter')"
                                                title="Align Center"><i class="fas fa-align-center"></i></button>
                                            <button type="button" onclick="formatText('justifyRight')"
                                                title="Align Right"><i class="fas fa-align-right"></i></button>
                                        </div>
                                        <div class="wysiwyg-editor" contenteditable="true" id="prompt-editor"
                                            data-placeholder="Example: Reading about climate change focusing on impacts on marine ecosystems...">
                                        </div>
                                        <input type="hidden" name="prompt" id="prompt-hidden">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">Difficulty Level</label>
                                        <select class="form-select" name="difficulty">
                                            <option value="easy">Easy</option>
                                            <option value="medium">Medium</option>
                                            <option value="hard">Hard</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3 d-flex align-items-end">
                                        <button type="button" class="btn btn-generate w-100"
                                            id="btn-generate-passage"><i class="fas fa-magic me-2"></i>Generate</button>
                                    </div>
                                </div>
                            </form>
                            <div id="result-passage" style="display:none;">
                                <form id="form-save-passage">
                                    <div class="mb-3">
                                        <label class="form-label">Article Title</label>
                                        <input type="text" class="form-control" name="judul" id="judul-passage"
                                            required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Article Content</label>
                                        <textarea class="form-control" name="isi_teks" id="isi-passage" rows="10"
                                            required></textarea>
                                    </div>
                                    <button type="submit" class="btn btn-save"><i class="fas fa-save me-2"></i>Save to
                                        Passage</button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <!-- Tab 2: Generate Questions -->
                    <div class="tab-pane fade" id="soal" role="tabpanel">
                        <div class="content-card">
                            <h4><i class="fas fa-question-circle me-2"></i>Generate Questions from Passage</h4>
                            <form id="form-generate-soal">
                                <div class="row mb-3">
                                    <div class="col-md-5">
                                        <label class="form-label">Select Passage</label>
                                        <select class="form-select" name="id_teks" required>
                                            <option value="">-- Select Passage --</option>
                                            <?php if ($passages) {
                                                $passages->data_seek(0);
                                                while ($p = $passages->fetch_assoc()): ?>
                                                    <option value="<?php echo $p['id_teks']; ?>">
                                                        <?php echo htmlspecialchars($p['judul']); ?></option>
                                                <?php endwhile;
                                            } ?>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Additional Prompt</label>
                                        <input type="text" class="form-control" name="prompt"
                                            placeholder="Example: Focus on main ideas">
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">Number of Questions</label>
                                        <input type="number" class="form-control" name="jumlah" min="1" max="10"
                                            value="5" required>
                                    </div>
                                    <div class="col-md-1 d-flex align-items-end">
                                        <button type="button" class="btn btn-generate w-100" id="btn-generate-soal"><i
                                                class="fas fa-magic"></i></button>
                                    </div>
                                </div>
                            </form>
                            <div id="result-soal" style="display:none;">
                                <form id="form-save-soal">
                                    <div id="list-soal"></div>
                                    <button type="submit" class="btn btn-save mt-3"><i class="fas fa-save me-2"></i>Save
                                        All Questions</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // WYSIWYG Editor Functions
        function formatText(command) {
            document.execCommand(command, false, null);
            updatePromptValue();
        }

        function updatePromptValue() {
            const editor = document.getElementById('prompt-editor');
            const hiddenInput = document.getElementById('prompt-hidden');
            hiddenInput.value = editor.innerHTML;
        }

        // Initialize editor
        document.getElementById('prompt-editor').addEventListener('input', updatePromptValue);

        // Passage Generation
        document.getElementById('btn-generate-passage').onclick = function () {
            // Update hidden input before submitting
            updatePromptValue();

            var form = document.getElementById('form-generate-passage');
            var data = new FormData(form);
            var btn = this;
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating...';

            fetch('ajax_generate_reading.php', {
                method: 'POST',
                body: data
            }).then(r => r.json()).then(res => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-magic me-2"></i>Generate';

                console.log('AI Response:', res); // Debug log

                if (res.success) {
                    document.getElementById('result-passage').style.display = '';

                    // Only populate title and content (topic removed)
                    document.getElementById('judul-passage').value = res.judul || 'Generated Reading Passage';
                    document.getElementById('isi-passage').value = res.isi_teks || 'No content generated';

                    // Show success notification
                    showNotification('Passage generated successfully!', 'success');
                } else {
                    showNotification(res.error || 'Failed to generate passage', 'error');
                }
            }).catch(err => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-magic me-2"></i>Generate';
                console.error('Generation error:', err);
                showNotification('Network error occurred', 'error');
            });
        };

        function showNotification(message, type = 'info') {
            // Create notification element
            const notification = document.createElement('div');
            notification.className = `alert alert-${type === 'error' ? 'danger' : type === 'success' ? 'success' : 'info'} alert-dismissible fade show`;
            notification.innerHTML = `
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;

            // Insert at the top of the content
            const container = document.querySelector('.col-md-9.col-lg-10.admin-content');
            if (container) {
                container.prepend(notification);
            } else {
                // Fallback
                document.body.prepend(notification);
            }

            // Auto-remove after 5 seconds
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.remove();
                }
            }, 5000);
        }

        // Save Passage
        document.getElementById('form-save-passage').onsubmit = function (e) {
            e.preventDefault();
            var data = new FormData(this);
            fetch('ajax_save_reading_passage.php', { method: 'POST', body: data })
                .then(r => r.json()).then(res => {
                    if (res.success) {
                        showNotification('Passage saved successfully! Reloading page...', 'success');
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        showNotification(res.error || 'Failed to save passage', 'error');
                    }
                });
        };

        // Soal Generation
        document.getElementById('btn-generate-soal').onclick = function () {
            var form = document.getElementById('form-generate-soal');
            var data = new FormData(form);
            var btn = this;
            var jumlahInput = document.querySelector('input[name="jumlah"]').value;

            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

            fetch('ajax_generate_soal_reading.php', {
                method: 'POST',
                body: data
            }).then(r => r.json()).then(res => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-magic"></i>';

                console.log('Question Response:', res); // Debug log

                if (res.success && res.soal && res.soal.length) {
                    document.getElementById('result-soal').style.display = '';
                    var html = '';

                    // Show generation info
                    html += `<div class='alert alert-info mb-3'>
                    <i class="fas fa-info-circle me-2"></i>
                    Generated ${res.soal.length} questions (requested: ${jumlahInput})
                    ${res.jumlah_generated ? ` - AI returned: ${res.jumlah_generated}` : ''}
                </div>`;

                    res.soal.forEach(function (q, i) {
                        html += `<div class='mb-4 border rounded p-3 question-item' data-question='${i + 1}'>
                        <div class='d-flex justify-content-between align-items-center mb-2'>
                            <h6 class='mb-0 text-primary'>Question #${i + 1}</h6>
                            <button type='button' class='btn btn-sm btn-outline-danger' onclick='removeQuestion(this)'>
                                <i class='fas fa-trash'></i> Delete
                            </button>
                        </div>
                        <div class='mb-3'>
                            <label class='form-label'>Question</label>
                            <textarea class='form-control' name='pertanyaan[]' rows='3' required>${q.pertanyaan || ''}</textarea>
                        </div>
                        <div class='row mb-3'>
                            <div class='col-md-6 mb-2'>
                                <label class='form-label'>Option A</label>
                                <input class='form-control' name='opsi_a[]' value='${q.opsi_a || ''}' placeholder='Enter option A' required>
                            </div>
                            <div class='col-md-6 mb-2'>
                                <label class='form-label'>Option B</label>
                                <input class='form-control' name='opsi_b[]' value='${q.opsi_b || ''}' placeholder='Enter option B' required>
                            </div>
                            <div class='col-md-6 mb-2'>
                                <label class='form-label'>Option C</label>
                                <input class='form-control' name='opsi_c[]' value='${q.opsi_c || ''}' placeholder='Enter option C' required>
                            </div>
                            <div class='col-md-6 mb-2'>
                                <label class='form-label'>Option D</label>
                                <input class='form-control' name='opsi_d[]' value='${q.opsi_d || ''}' placeholder='Enter option D' required>
                            </div>
                        </div>
                        <div class='row'>
                            <div class='col-md-6'>
                                <label class='form-label'>Correct Answer</label>
                                <select class='form-select' name='jawaban_benar[]' required>
                                    <option value='A' ${q.jawaban_benar === 'A' ? 'selected' : ''}>A</option>
                                    <option value='B' ${q.jawaban_benar === 'B' ? 'selected' : ''}>B</option>
                                    <option value='C' ${q.jawaban_benar === 'C' ? 'selected' : ''}>C</option>
                                    <option value='D' ${q.jawaban_benar === 'D' ? 'selected' : ''}>D</option>
                                </select>
                            </div>
                        </div>
                    </div>`;
                    });

                    // Add button to add more questions
                    html += `<div class='mb-3 text-center'>
                    <button type='button' class='btn btn-outline-primary' onclick='addNewQuestion()'>
                        <i class='fas fa-plus me-2'></i>Add New Question
                    </button>
                </div>`;

                    document.getElementById('list-soal').innerHTML = html;
                    showNotification(`${res.soal.length} questions generated successfully!`, 'success');
                } else {
                    showNotification(res.error || 'Failed to generate questions', 'error');
                }
            }).catch(err => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-magic"></i>';
                console.error('Question generation error:', err);
                showNotification('Network error occurred', 'error');
            });
        };

        // Function to remove question
        function removeQuestion(button) {
            const questionItem = button.closest('.question-item');
            if (questionItem) {
                questionItem.remove();
                // Renumber remaining questions
                renumberQuestions();
            }
        }

        // Function to add new question
        function addNewQuestion() {
            const listSoal = document.getElementById('list-soal');
            const questionCount = document.querySelectorAll('.question-item').length + 1;

            const newQuestionHtml = `<div class='mb-4 border rounded p-3 question-item' data-question='${questionCount}'>
            <div class='d-flex justify-content-between align-items-center mb-2'>
                <h6 class='mb-0 text-primary'>Question #${questionCount}</h6>
                <button type='button' class='btn btn-sm btn-outline-danger' onclick='removeQuestion(this)'>
                    <i class='fas fa-trash'></i> Delete
                </button>
            </div>
            <div class='mb-3'>
                <label class='form-label'>Question</label>
                <textarea class='form-control' name='pertanyaan[]' rows='3' placeholder='Enter question...' required></textarea>
            </div>
            <div class='row mb-3'>
                <div class='col-md-6 mb-2'>
                    <label class='form-label'>Option A</label>
                    <input class='form-control' name='opsi_a[]' placeholder='Enter option A' required>
                </div>
                <div class='col-md-6 mb-2'>
                    <label class='form-label'>Option B</label>
                    <input class='form-control' name='opsi_b[]' placeholder='Enter option B' required>
                </div>
                <div class='col-md-6 mb-2'>
                    <label class='form-label'>Option C</label>
                    <input class='form-control' name='opsi_c[]' placeholder='Enter option C' required>
                </div>
                <div class='col-md-6 mb-2'>
                    <label class='form-label'>Option D</label>
                    <input class='form-control' name='opsi_d[]' placeholder='Enter option D' required>
                </div>
            </div>
            <div class='row'>
                <div class='col-md-6'>
                    <label class='form-label'>Correct Answer</label>
                    <select class='form-select' name='jawaban_benar[]' required>
                        <option value='A'>A</option>
                        <option value='B'>B</option>
                        <option value='C'>C</option>
                        <option value='D'>D</option>
                    </select>
                </div>
            </div>
        </div>`;

            // Insert before the add button
            const addButton = listSoal.querySelector('button[onclick="addNewQuestion()"]').parentElement;
            addButton.insertAdjacentHTML('beforebegin', newQuestionHtml);
        }

        // Function to renumber questions
        function renumberQuestions() {
            const questionItems = document.querySelectorAll('.question-item');
            questionItems.forEach((item, index) => {
                const questionNum = index + 1;
                item.setAttribute('data-question', questionNum);
                item.querySelector('h6').textContent = `Question #${questionNum}`;
            });
        }

        // Save Soal
        document.getElementById('form-save-soal').onsubmit = function (e) {
            e.preventDefault();
            var soalForm = this;
            var data = new FormData(soalForm);
            var id_teks = document.querySelector('#form-generate-soal select[name="id_teks"]').value;
            data.append('id_teks', id_teks);
            fetch('ajax_save_soal_reading.php', { method: 'POST', body: data })
                .then(r => r.json()).then(res => {
                    if (res.success) {
                        showNotification('Questions saved successfully! Reloading page...', 'success');
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        showNotification(res.error || 'Failed to save questions', 'error');
                    }
                });
        };
    </script>
</body>

</html>