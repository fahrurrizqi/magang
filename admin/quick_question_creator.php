<?php
/**
 * Quick Question Creator - Admin Tool
 * Fast interface for creating TOEFL-compliant questions
 */

session_start();
require_once '../includes/config.php';
require_once '../includes/toefl_question_templates.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_question'])) {
    $section = $_POST['section'];

    if ($section == 'listening') {
        $stmt = $conn->prepare("
            INSERT INTO soal_listening 
            (id_audio, pertanyaan, opsi_a, opsi_b, opsi_c, opsi_d, jawaban_benar, difficulty, question_type, toefl_compliant)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
        ");
        $stmt->bind_param(
            "isssssss",
            $_POST['audio_id'],
            $_POST['question'],
            $_POST['opsi_a'],
            $_POST['opsi_b'],
            $_POST['opsi_c'],
            $_POST['opsi_d'],
            $_POST['correct_answer'],
            $_POST['difficulty'],
            $_POST['question_type']
        );

        if ($stmt->execute()) {
            $success_message = "Listening question created successfully!";
        } else {
            $error_message = "Error: " . $stmt->error;
        }
    }
}

// Get audio files for selection
$audio_files = $conn->query("SELECT id_audio, judul, part_type FROM audio_listening ORDER BY part_type, id_audio");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quick Question Creator</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .template-selector {
            cursor: pointer;
            transition: all 0.3s;
        }

        .template-selector:hover {
            background: #f0f0f0;
            transform: translateX(5px);
        }

        .char-counter {
            font-size: 0.85rem;
            color: #666;
        }

        .char-counter.warning {
            color: #ffc107;
            font-weight: bold;
        }

        .char-counter.danger {
            color: #dc3545;
            font-weight: bold;
        }

        .preview-box {
            background: #f8f9fa;
            border: 2px solid #dee2e6;
            border-radius: 10px;
            padding: 20px;
            margin-top: 20px;
        }
    </style>
</head>

<body>
    <nav class="navbar navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-arrow-left me-2"></i> Admin Dashboard
            </a>
            <span class="navbar-text text-white">Quick Question Creator</span>
        </div>
    </nav>

    <div class="container mt-4">
        <?php if (isset($success_message)): ?>
            <div class="alert alert-success alert-dismissible">
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                <?php echo $success_message; ?>
            </div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger alert-dismissible">
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                <?php echo $error_message; ?>
            </div>
        <?php endif; ?>

        <div class="row">
            <!-- Template Selector -->
            <div class="col-md-3">
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="fas fa-magic"></i> Quick Templates</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="list-group list-group-flush">
                            <h6 class="list-group-item bg-light"><strong>Part A Templates</strong></h6>
                            <?php
                            $part_a_templates = TOEFLQuestionTemplates::$listening_part_a_questions;
                            foreach (array_slice($part_a_templates, 0, 8) as $template):
                                ?>
                                <a href="#" class="list-group-item list-group-item-action template-selector"
                                    data-template="<?php echo htmlspecialchars($template); ?>">
                                    <small><?php echo htmlspecialchars($template); ?></small>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div class="card mt-3">
                    <div class="card-header bg-success text-white">
                        <h6 class="mb-0"><i class="fas fa-check"></i> TOEFL Compliance</h6>
                    </div>
                    <div class="card-body">
                        <small>
                            <strong>Part A Rules:</strong>
                            <ul class="mb-2">
                                <li>1 question per audio</li>
                                <li>Options max 7 words</li>
                                <li>Test inference</li>
                            </ul>
                            <strong>✓ Auto-marked as compliant</strong>
                        </small>
                    </div>
                </div>
            </div>

            <!-- Question Form -->
            <div class="col-md-9">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-plus-circle"></i> Create New Question</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" id="questionForm">
                            <input type="hidden" name="create_question" value="1">
                            <input type="hidden" name="section" value="listening">

                            <!-- Audio Selection -->
                            <div class="mb-3">
                                <label class="form-label"><strong>Select Audio File</strong> <span
                                        class="text-danger">*</span></label>
                                <select name="audio_id" class="form-select" required>
                                    <option value="">-- Choose Audio --</option>
                                    <?php while ($audio = $audio_files->fetch_assoc()): ?>
                                        <option value="<?php echo $audio['id_audio']; ?>">
                                            [Part <?php echo $audio['part_type']; ?>]
                                            <?php echo htmlspecialchars($audio['judul']); ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>

                            <!-- Question Text -->
                            <div class="mb-3">
                                <label class="form-label"><strong>Question</strong> <span
                                        class="text-danger">*</span></label>
                                <input type="text" name="question" id="question" class="form-control"
                                    placeholder="What does the woman mean?" required>
                                <small class="text-muted">Use TOEFL templates (click from sidebar)</small>
                            </div>

                            <!-- Answer Options -->
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label"><strong>Option A</strong> <span
                                            class="text-danger">*</span></label>
                                    <input type="text" name="opsi_a" class="form-control option-input"
                                        placeholder="Short answer (max 7 words)" required>
                                    <span class="char-counter" data-input="opsi_a">0 words</span>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label"><strong>Option B</strong> <span
                                            class="text-danger">*</span></label>
                                    <input type="text" name="opsi_b" class="form-control option-input"
                                        placeholder="Short answer (max 7 words)" required>
                                    <span class="char-counter" data-input="opsi_b">0 words</span>
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label"><strong>Option C</strong> <span
                                            class="text-danger">*</span></label>
                                    <input type="text" name="opsi_c" class="form-control option-input"
                                        placeholder="Short answer (max 7 words)" required>
                                    <span class="char-counter" data-input="opsi_c">0 words</span>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label"><strong>Option D</strong> <span
                                            class="text-danger">*</span></label>
                                    <input type="text" name="opsi_d" class="form-control option-input"
                                        placeholder="Short answer (max 7 words)" required>
                                    <span class="char-counter" data-input="opsi_d">0 words</span>
                                </div>
                            </div>

                            <!-- Correct Answer -->
                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <label class="form-label"><strong>Correct Answer</strong> <span
                                            class="text-danger">*</span></label>
                                    <select name="correct_answer" class="form-select" required>
                                        <option value="">-- Select --</option>
                                        <option value="A">A</option>
                                        <option value="B">B</option>
                                        <option value="C">C</option>
                                        <option value="D">D</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label"><strong>Difficulty</strong></label>
                                    <select name="difficulty" class="form-select">
                                        <option value="easy">Easy</option>
                                        <option value="medium" selected>Medium</option>
                                        <option value="hard">Hard</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label"><strong>Question Type</strong></label>
                                    <select name="question_type" class="form-select">
                                        <option value="inference">Inference</option>
                                        <option value="will_do">What will do</option>
                                        <option value="suggestion">Suggestion</option>
                                        <option value="main_idea">Main idea</option>
                                        <option value="detail">Detail</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Preview -->
                            <div class="preview-box" id="preview">
                                <h6><i class="fas fa-eye"></i> Preview (TOEFL Format)</h6>
                                <div id="previewContent">
                                    <p><em>Fill in the form to see preview...</em></p>
                                </div>
                            </div>

                            <!-- Submit -->
                            <div class="mt-4">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-save"></i> Create Question
                                </button>
                                <button type="reset" class="btn btn-secondary btn-lg">
                                    <i class="fas fa-undo"></i> Reset
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Template selector
        document.querySelectorAll('.template-selector').forEach(item => {
            item.addEventListener('click', function (e) {
                e.preventDefault();
                const template = this.getAttribute('data-template');
                document.getElementById('question').value = template;
                updatePreview();
            });
        });

        // Word counter for options
        document.querySelectorAll('.option-input').forEach(input => {
            input.addEventListener('input', function () {
                const words = this.value.trim().split(/\s+/).filter(w => w.length > 0);
                const wordCount = words.length;
                const counterSpan = document.querySelector(`span[data-input="${this.name}"]`);

                counterSpan.textContent = `${wordCount} words`;

                if (wordCount > 7) {
                    counterSpan.classList.add('danger');
                    counterSpan.classList.remove('warning');
                } else if (wordCount > 5) {
                    counterSpan.classList.add('warning');
                    counterSpan.classList.remove('danger');
                } else {
                    counterSpan.classList.remove('warning', 'danger');
                }

                updatePreview();
            });
        });

        // Live preview
        function updatePreview() {
            const question = document.getElementById('question').value;
            const optionA = document.querySelector('input[name="opsi_a"]').value;
            const optionB = document.querySelector('input[name="opsi_b"]').value;
            const optionC = document.querySelector('input[name="opsi_c"]').value;
            const optionD = document.querySelector('input[name="opsi_d"]').value;

            if (question) {
                let html = `<p><strong>${question}</strong></p><ul>`;
                if (optionA) html += `<li>(A) ${optionA}</li>`;
                if (optionB) html += `<li>(B) ${optionB}</li>`;
                if (optionC) html += `<li>(C) ${optionC}</li>`;
                if (optionD) html += `<li>(D) ${optionD}</li>`;
                html += '</ul>';

                document.getElementById('previewContent').innerHTML = html;
            }
        }

        // Question input listener
        document.getElementById('question').addEventListener('input', updatePreview);
    </script>
</body>

</html>