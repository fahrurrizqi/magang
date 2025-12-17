<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';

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
    <title><?php echo htmlspecialchars($website_title); ?> - AI Generator Structure</title>
    <?php echo getFaviconHTML(); ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../includes/maroon-theme.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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
        
        .wysiwyg-toolbar {
            border: 2px solid var(--maroon-primary);
            padding: 1rem;
            background: linear-gradient(135deg, rgba(128, 0, 32, 0.05) 0%, rgba(160, 0, 42, 0.05) 100%);
            border-radius: 12px 12px 0 0;
        }
        
        .wysiwyg-toolbar button {
            margin-right: 0.5rem;
            border: 2px solid var(--maroon-primary);
            color: var(--maroon-primary);
            background: var(--white);
            border-radius: 8px;
            padding: 0.5rem 0.75rem;
            transition: all 0.3s ease;
        }
        
        .wysiwyg-toolbar button:hover {
            background: var(--maroon-primary);
            color: white;
            transform: translateY(-2px);
        }
        
        .wysiwyg-editor {
            border: 2px solid var(--maroon-primary);
            border-top: none;
            padding: 1.5rem;
            min-height: 150px;
            border-radius: 0 0 12px 12px;
            background-color: var(--white);
            font-size: 1rem;
            line-height: 1.6;
        }
        
        .wysiwyg-editor:focus {
            outline: none;
            box-shadow: 0 0 0 3px rgba(128, 0, 32, 0.1);
        }
        
        .question-block {
            background: var(--white);
            border: 2px solid var(--maroon-primary);
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 1.5rem;
            box-shadow: var(--shadow);
            transition: all 0.3s ease;
            border-left: 6px solid var(--maroon-secondary);
        }
        
        .question-block:hover {
            box-shadow: var(--shadow-hover);
            transform: translateY(-2px);
        }
        
        .question-block h6 {
            color: var(--maroon-primary);
            font-weight: bold;
            font-size: 1.2rem;
        }
        
        .question-content {
            font-size: 1.1rem;
            line-height: 1.6;
            margin-bottom: 1rem;
            color: var(--text-dark);
            background: rgba(128, 0, 32, 0.02);
            padding: 1rem;
            border-radius: 8px;
            border-left: 4px solid var(--maroon-primary);
        }
        
        .generator-form {
            background: linear-gradient(135deg, rgba(128, 0, 32, 0.02) 0%, rgba(160, 0, 42, 0.02) 100%);
            border: 2px solid var(--maroon-primary);
            border-radius: 15px;
            padding: 2rem;
        }
        
        .form-label {
            color: var(--maroon-primary);
            font-weight: 600;
            margin-bottom: 0.75rem;
        }
        
        .form-control, .form-select {
            border: 2px solid var(--border-gray);
            border-radius: 8px;
            padding: 0.75rem;
            transition: all 0.3s ease;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--maroon-primary);
            box-shadow: 0 0 0 3px rgba(128, 0, 32, 0.1);
        }
        
        .btn-generate {
            background: linear-gradient(135deg, var(--maroon-primary) 0%, var(--maroon-secondary) 100%);
            border: 2px solid var(--maroon-primary);
            color: white;
            padding: 1rem 2rem;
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
            padding: 1rem 2rem;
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
    </style>
</head>
<body>
    <div class="container-fluid p-0">
        <div class="row g-0">
            <?php include 'sidebar.php'; ?>
            <div class="col-md-9 col-lg-10 admin-content">
                <div class="admin-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h1><i class="fas fa-spell-check me-3"></i>AI Generator Structure</h1>
                        <div class="text-end">
                            <a href="manage_structure.php" class="btn btn-light">
                                <i class="fas fa-arrow-left me-2"></i>Back to Structure
                            </a>
                        </div>
                    </div>
                </div>

                <div class="content-card">
                    <h4><i class="fas fa-magic me-2"></i>Generate Structure Questions</h4>
                    <div class="generator-form">
                        <form id="form-generate-soal">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Topic/Theme</label>
                                <input type="text" class="form-control" name="prompt" placeholder="e.g., Subjunctive mood, parallel structure, verb tenses">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Difficulty</label>
                                <select class="form-select" name="difficulty">
                                    <option value="easy">Easy</option>
                                    <option value="medium" selected>Medium</option>
                                    <option value="hard">Hard</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Number of Questions</label>
                                <input type="number" class="form-control" name="jumlah" min="1" max="20" value="5" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Additional Instructions (Optional)</label>
                            <div class="wysiwyg-toolbar">
                                <button type="button" class="btn btn-light" onclick="formatDoc('bold')"><i class="fas fa-bold"></i></button>
                                <button type="button" class="btn btn-light" onclick="formatDoc('italic')"><i class="fas fa-italic"></i></button>
                                <button type="button" class="btn btn-light" onclick="formatDoc('underline')"><i class="fas fa-underline"></i></button>
                                <button type="button" class="btn btn-light" onclick="formatDoc('insertUnorderedList')"><i class="fas fa-list-ul"></i></button>
                                <button type="button" class="btn btn-light" onclick="formatDoc('insertOrderedList')"><i class="fas fa-list-ol"></i></button>
                            </div>
                            <div id="editor" class="wysiwyg-editor" contenteditable="true"></div>
                            <textarea name="instructions" id="instructions" style="display:none;"></textarea>
                        </div>
                        <button type="submit" class="btn btn-generate" id="btn-generate-soal">
                                <i class="fas fa-magic me-2"></i>Generate Questions
                            </button>
                        </form>
                    </div>
                </div>

                <div id="result-soal" style="display:none;">
                    <div class="content-card mt-4">
                        <h4>Generated Questions Preview</h4>
                        <div id="list-soal"></div>
                        <div class="mt-4 text-center">
                            <button type="button" class="btn btn-save" id="btn-save-questions">
                                <i class="fas fa-save me-2"></i>Save All Questions to Database
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let currentGeneratedQuestions = [];

        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true
        });

        function showNotification(message, type = 'info') {
            Toast.fire({ icon: type, title: message });
        }

        function formatDoc(command, value = null) {
            document.execCommand(command, false, value);
        }

        const editor = document.getElementById('editor');
        const instructionsTextarea = document.getElementById('instructions');

        editor.addEventListener('input', () => {
            instructionsTextarea.value = editor.innerHTML;
        });

        document.getElementById('form-generate-soal').addEventListener('submit', function(e) {
            e.preventDefault();
            instructionsTextarea.value = editor.innerHTML;
            
            const btn = document.getElementById('btn-generate-soal');
            const originalHtml = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating...';

            fetch('ajax_generate_soal_structure.php', { 
                method: 'POST', 
                body: new FormData(this) 
            })
            .then(response => response.json())
            .then(data => {
                if (data.success && data.soal) {
                    displayGeneratedQuestions(data.soal);
                    document.getElementById('result-soal').style.display = 'block';
                    showNotification('Questions generated successfully!', 'success');
                } else {
                    showNotification(data.error || 'An unknown error occurred.', 'error');
                }
            })
            .catch(err => {
                console.error('Generation error:', err);
                showNotification('Network error. Please try again.', 'error');
            })
            .finally(() => {
                btn.disabled = false;
                btn.innerHTML = originalHtml;
            });
        });

        function displayGeneratedQuestions(soal) {
            currentGeneratedQuestions = soal;
            
            if (!soal || soal.length === 0) {
                document.getElementById('list-soal').innerHTML = '<div class="alert alert-warning">No questions generated. Please try again.</div>';
                return;
            }

            const html = soal.map((q, i) => {
                if (!q.pertanyaan || !q.jawaban || !q.penjelasan) {
                    return `
                        <div class="question-block">
                            <h6 class="text-danger">Question ${i + 1} - Invalid Data</h6>
                            <p class="text-muted">This question contains incomplete data.</p>
                        </div>
                    `;
                }

                return `
                    <div class="question-block">
                        <h6 class="text-primary mb-3">Question ${i + 1}</h6>
                        <div class="question-content mb-3">${q.pertanyaan}</div>
                        <p><strong>Answer:</strong> ${q.jawaban}</p>
                        <p><em>Explanation:</em> ${q.penjelasan}</p>
                    </div>
                `;
            }).join('');
            
            document.getElementById('list-soal').innerHTML = html;
        }

        document.getElementById('btn-save-questions').addEventListener('click', function() {
            if (!currentGeneratedQuestions || currentGeneratedQuestions.length === 0) {
                showNotification('No questions to save.', 'error');
                return;
            }

            const btn = this;
            const originalHtml = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';

            const formData = new FormData();
            
            currentGeneratedQuestions.forEach((q) => {
                const tempDiv = document.createElement('div');
                tempDiv.innerHTML = q.pertanyaan;
                const plainTextQuestion = tempDiv.textContent || tempDiv.innerText || '';
                
                formData.append('pertanyaan[]', plainTextQuestion);
                formData.append('opsi_a[]', 'A');
                formData.append('opsi_b[]', 'B');
                formData.append('opsi_c[]', 'C');
                formData.append('opsi_d[]', 'D');
                formData.append('jawaban_benar[]', q.jawaban || 'A');
                formData.append('penjelasan[]', q.penjelasan || '');
            });

            fetch('ajax_save_soal_structure.php', { method: 'POST', body: formData })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showNotification(data.message, 'success');
                        document.getElementById('result-soal').style.display = 'none';
                        document.getElementById('form-generate-soal').reset();
                        editor.innerHTML = '';
                        currentGeneratedQuestions = [];
                    } else {
                        showNotification(data.error || 'Failed to save questions.', 'error');
                    }
                })
                .catch(err => {
                    console.error('Save error:', err);
                    showNotification('Network error. Please try again.', 'error');
                })
                .finally(() => {
                    btn.disabled = false;
                    btn.innerHTML = originalHtml;
                });
        });
    </script>
</body>
</html>