<?php
session_start();
require_once '../includes/config.php';
require_once 'includes/admin_config.php';
require_once '../includes/settings.php';

// Check Authentication
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$website_title = getWebsiteTitle();
$message = '';
$messageType = '';

$package_id = $_GET['id'] ?? '';
if (empty($package_id)) {
    header("Location: manage_packages.php");
    exit();
}

// Ensure the package exists
$stmt = $conn->prepare("SELECT name, description FROM test_packages WHERE id = ?");
$stmt->bind_param("s", $package_id);
$stmt->execute();
$pkg_res = $stmt->get_result();
if ($pkg_res->num_rows === 0) {
    echo "Package not found.";
    exit();
}
$package = $pkg_res->fetch_assoc();

// Handle Form Submission (Saving selected questions)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_questions') {
    $section = $_POST['section'] ?? '';
    // Format: array of question_ids passed as questions[]
    $selected_questions = $_POST['questions'] ?? [];
    
    if (in_array($section, ['listening', 'structure', 'reading'])) {
        $conn->begin_transaction();
        try {
            // Clear existing questions for this package and section
            $stmt_del = $conn->prepare("DELETE FROM test_package_questions WHERE package_id = ? AND section = ?");
            $stmt_del->bind_param("ss", $package_id, $section);
            $stmt_del->execute();
            
            // Insert new selections
            if (!empty($selected_questions)) {
                $stmt_ins = $conn->prepare("INSERT INTO test_package_questions (package_id, section, question_id, sequence_num) VALUES (?, ?, ?, ?)");
                $seq = 1;
                foreach ($selected_questions as $qid) {
                    $qid_int = (int)$qid;
                    $stmt_ins->bind_param("ssii", $package_id, $section, $qid_int, $seq);
                    $stmt_ins->execute();
                    $seq++;
                }
            }
            $conn->commit();
            $message = ucfirst($section) . " questions updated successfully!";
            $messageType = "success";
        } catch (Exception $e) {
            $conn->rollback();
            $message = "Failed to update " . $section . " questions: " . $e->getMessage();
            $messageType = "danger";
        }
    }
}

// Get current selections for the package
$current_selections = [
    'listening' => [],
    'structure' => [],
    'reading' => []
];
$stmt_sel = $conn->prepare("SELECT section, question_id FROM test_package_questions WHERE package_id = ? ORDER BY section, sequence_num ASC");
$stmt_sel->bind_param("s", $package_id);
$stmt_sel->execute();
$res_sel = $stmt_sel->get_result();
while ($row = $res_sel->fetch_assoc()) {
    $current_selections[$row['section']][] = $row['question_id'];
}

// Fetch bank data
function fetchListeningBank($conn) {
    $data = [];
    $res = $conn->query("
        SELECT sl.id_soal, sl.pertanyaan, al.judul as audio_title, al.tipe_part 
        FROM soal_listening sl 
        JOIN audio_listening al ON sl.id_audio = al.id_audio 
        ORDER BY al.tipe_part ASC, sl.id_soal ASC
    ");
    while ($r = $res->fetch_assoc()) {
        $data[] = $r;
    }
    return $data;
}

function fetchStructureBank($conn) {
    $data = [];
    $res = $conn->query("SELECT id_soal, pertanyaan, part FROM soal_structure ORDER BY id_soal ASC");
    if ($res) {
        while ($r = $res->fetch_assoc()) {
            $data[] = $r;
        }
    }
    return $data;
}

function fetchReadingBank($conn) {
    $data = [];
    $res = $conn->query("
        SELECT sr.id_soal, sr.pertanyaan, tb.judul 
        FROM soal_reading sr 
        JOIN teks_bacaan tb ON sr.id_teks = tb.id_teks 
        ORDER BY tb.id_teks ASC, sr.id_soal ASC
    ");
    if ($res) {
        while ($r = $res->fetch_assoc()) {
            $data[] = $r;
        }
    }
    return $data;
}

$listening_bank = fetchListeningBank($conn);
$structure_bank = fetchStructureBank($conn);
$reading_bank = fetchReadingBank($conn);

$active_tab = $_GET['tab'] ?? 'listening';
if (!in_array($active_tab, ['listening', 'structure', 'reading'])) {
    $active_tab = 'listening';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Questions: <?php echo htmlspecialchars($package['name']); ?> - <?php echo htmlspecialchars($website_title); ?></title>
    <?php echo getFaviconHTML(); ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="../includes/tg-theme.css" rel="stylesheet">
    <?php include __DIR__ . "/../includes/theme_loader.php"; ?>
    <style>
        body { background-color: #f1f5f9; font-family: 'Inter', sans-serif; }
        .main-content { margin-left: 16.66667%; padding: 2rem; min-height: 100vh; }
        @media (max-width: 768px) { .main-content { margin-left: 0; padding: 1rem; padding-top: 5rem; } }
        
        .content-card { background: white; border-radius: 16px; border: 1px solid #e2e8f0; padding: 2rem; margin-bottom: 2rem; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        .tab-btn { color: #64748b; font-weight: 500; border: none; background: transparent; padding: 0.75rem 1.5rem; border-bottom: 2px solid transparent; transition: all 0.2s; }
        .tab-btn:hover { color: #0f172a; }
        .tab-btn.active { color: #2563eb; border-bottom-color: #2563eb; font-weight: 600; }
        
        /* Custom Checkbox Row */
        .question-row { transition: background-color 0.2s; border-radius: 8px; margin-bottom: 0.5rem; padding: 0.75rem 1rem; border: 1px solid #e2e8f0; }
        .question-row:hover { background-color: #f8fafc; cursor: pointer; }
        .question-row.selected { background-color: #eff6ff; border-color: #bfdbfe; }
        .form-check-input { cursor: pointer; }
        .form-check-label { cursor: pointer; width: 100%; display: block; margin: 0; }
        
        .sticky-toolbar { position: sticky; top: 0; background: rgba(255,255,255,0.95); backdrop-filter: blur(4px); z-index: 10; border-bottom: 1px solid #e2e8f0; padding: 1rem 0; margin-bottom: 1.5rem; }
    </style>
</head>
<body>
    <div class="container-fluid p-0">
        <div class="row g-0">
            <?php include 'sidebar.php'; ?>
            
            <div class="col-md-10 offset-md-2 main-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <a href="manage_packages.php" class="text-secondary text-decoration-none small mb-2 d-inline-block"><i class="fas fa-arrow-left me-1"></i> Back to Packages</a>
                        <h1 class="fw-bold mb-1" style="color: #0f172a;">Custom Package Questions</h1>
                        <p class="text-muted mb-0">Assigning specific questions to: <strong><?php echo htmlspecialchars($package['name']); ?></strong> (ID: <?php echo htmlspecialchars($package_id); ?>)</p>
                    </div>
                </div>

                <?php if ($message): ?>
                    <div class="alert <?php echo $messageType == 'danger' ? 'alert-danger' : 'alert-success'; ?> py-3 rounded-3 border-0 shadow-sm d-flex align-items-center mb-4" role="alert">
                        <i class="fas <?php echo $messageType == 'danger' ? 'fa-exclamation-circle' : 'fa-check-circle'; ?> fs-4 me-3"></i>
                        <div><?php echo htmlspecialchars($message); ?></div>
                        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="content-card p-0 overflow-hidden">
                    <div class="d-flex border-bottom bg-light px-3 pt-3">
                        <button class="tab-btn <?php echo $active_tab === 'listening' ? 'active' : ''; ?>" onclick="switchTab('listening')">
                            <i class="fas fa-headphones me-2"></i>Listening (<span id="count-listening"><?php echo count($current_selections['listening']); ?></span>)
                        </button>
                        <button class="tab-btn <?php echo $active_tab === 'structure' ? 'active' : ''; ?>" onclick="switchTab('structure')">
                            <i class="fas fa-code me-2"></i>Structure (<span id="count-structure"><?php echo count($current_selections['structure']); ?></span>)
                        </button>
                        <button class="tab-btn <?php echo $active_tab === 'reading' ? 'active' : ''; ?>" onclick="switchTab('reading')">
                            <i class="fas fa-book-open me-2"></i>Reading (<span id="count-reading"><?php echo count($current_selections['reading']); ?></span>)
                        </button>
                    </div>

                    <div class="p-4">
                        <!-- LISTENING TAB -->
                        <div id="tab-listening" class="tab-pane" style="display: <?php echo $active_tab === 'listening' ? 'block' : 'none'; ?>;">
                            <form method="POST">
                                <input type="hidden" name="action" value="save_questions">
                                <input type="hidden" name="section" value="listening">
                                
                                <div class="sticky-toolbar d-flex justify-content-between align-items-center">
                                    <div class="text-muted small">Select questions from the Listening bank. (Typically 50 questions)</div>
                                    <button type="submit" class="btn btn-primary rounded-pill px-4"><i class="fas fa-save me-2"></i>Save Listening</button>
                                </div>
                                
                                <?php if(empty($listening_bank)): echo "<div class='text-muted'>No questions found in bank.</div>"; else: ?>
                                    <?php 
                                    $current_group = '';
                                    foreach ($listening_bank as $q): 
                                        $group = "Part " . $q['tipe_part'] . " - " . $q['audio_title'];
                                        if ($group !== $current_group):
                                            $current_group = $group;
                                            echo '<h6 class="mt-4 mb-3 text-primary border-bottom pb-2 fw-bold">' . htmlspecialchars($group) . '</h6>';
                                        endif;
                                        $is_selected = in_array($q['id_soal'], $current_selections['listening']);
                                    ?>
                                    <div class="question-row <?php echo $is_selected ? 'selected' : ''; ?>" onclick="toggleCheckbox('list-<?php echo $q['id_soal']; ?>')">
                                        <div class="form-check d-flex align-items-center">
                                            <input class="form-check-input me-3" type="checkbox" name="questions[]" value="<?php echo $q['id_soal']; ?>" id="list-<?php echo $q['id_soal']; ?>" <?php echo $is_selected ? 'checked' : ''; ?> onclick="event.stopPropagation(); toggleRowClass(this);">
                                            <label class="form-check-label text-dark" for="list-<?php echo $q['id_soal']; ?>" onclick="event.stopPropagation();">
                                                <span class="badge bg-secondary me-2">#<?php echo $q['id_soal']; ?></span> 
                                                <?php echo htmlspecialchars(strip_tags($q['pertanyaan'])) ?: '(Audio only question)'; ?>
                                            </label>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </form>
                        </div>

                        <!-- STRUCTURE TAB -->
                        <div id="tab-structure" class="tab-pane" style="display: <?php echo $active_tab === 'structure' ? 'block' : 'none'; ?>;">
                            <form method="POST">
                                <input type="hidden" name="action" value="save_questions">
                                <input type="hidden" name="section" value="structure">
                                
                                <div class="sticky-toolbar d-flex justify-content-between align-items-center">
                                    <div class="text-muted small">Select questions from the Structure bank. (Typically 40 questions)</div>
                                    <button type="submit" class="btn btn-primary rounded-pill px-4"><i class="fas fa-save me-2"></i>Save Structure</button>
                                </div>
                                
                                <?php if(empty($structure_bank)): echo "<div class='text-muted'>No questions found in bank.</div>"; else: ?>
                                    <?php foreach ($structure_bank as $q): 
                                        $is_selected = in_array($q['id_soal'], $current_selections['structure']);
                                    ?>
                                    <div class="question-row <?php echo $is_selected ? 'selected' : ''; ?>" onclick="toggleCheckbox('struc-<?php echo $q['id_soal']; ?>')">
                                        <div class="form-check d-flex align-items-center">
                                            <input class="form-check-input me-3" type="checkbox" name="questions[]" value="<?php echo $q['id_soal']; ?>" id="struc-<?php echo $q['id_soal']; ?>" <?php echo $is_selected ? 'checked' : ''; ?> onclick="event.stopPropagation(); toggleRowClass(this);">
                                            <label class="form-check-label text-dark" for="struc-<?php echo $q['id_soal']; ?>" onclick="event.stopPropagation();">
                                                <span class="badge bg-secondary me-2">#<?php echo $q['id_soal']; ?></span> 
                                                <?php if($q['part']) echo '<span class="badge bg-light text-dark border me-2">Part '.$q['part'].'</span>'; ?>
                                                <?php echo htmlspecialchars(strip_tags($q['pertanyaan'])); ?>
                                            </label>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </form>
                        </div>

                        <!-- READING TAB -->
                        <div id="tab-reading" class="tab-pane" style="display: <?php echo $active_tab === 'reading' ? 'block' : 'none'; ?>;">
                            <form method="POST">
                                <input type="hidden" name="action" value="save_questions">
                                <input type="hidden" name="section" value="reading">
                                
                                <div class="sticky-toolbar d-flex justify-content-between align-items-center">
                                    <div class="text-muted small">Select questions from the Reading bank. (Typically 50 questions)</div>
                                    <button type="submit" class="btn btn-primary rounded-pill px-4"><i class="fas fa-save me-2"></i>Save Reading</button>
                                </div>
                                
                                <?php if(empty($reading_bank)): echo "<div class='text-muted'>No questions found in bank.</div>"; else: ?>
                                    <?php 
                                    $current_group = '';
                                    foreach ($reading_bank as $q): 
                                        $group = $q['judul'];
                                        if ($group !== $current_group):
                                            $current_group = $group;
                                            echo '<h6 class="mt-4 mb-3 text-primary border-bottom pb-2 fw-bold"><i class="fas fa-file-alt me-2"></i>' . htmlspecialchars($group) . '</h6>';
                                        endif;
                                        $is_selected = in_array($q['id_soal'], $current_selections['reading']);
                                    ?>
                                    <div class="question-row <?php echo $is_selected ? 'selected' : ''; ?>" onclick="toggleCheckbox('read-<?php echo $q['id_soal']; ?>')">
                                        <div class="form-check d-flex align-items-center">
                                            <input class="form-check-input me-3" type="checkbox" name="questions[]" value="<?php echo $q['id_soal']; ?>" id="read-<?php echo $q['id_soal']; ?>" <?php echo $is_selected ? 'checked' : ''; ?> onclick="event.stopPropagation(); toggleRowClass(this);">
                                            <label class="form-check-label text-dark" for="read-<?php echo $q['id_soal']; ?>" onclick="event.stopPropagation();">
                                                <span class="badge bg-secondary me-2">#<?php echo $q['id_soal']; ?></span> 
                                                <?php echo htmlspecialchars(strip_tags($q['pertanyaan'])); ?>
                                            </label>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </form>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function switchTab(tabName) {
            // Update URL argument without page reload
            const url = new URL(window.location);
            url.searchParams.set('tab', tabName);
            window.history.pushState({}, '', url);

            // Hide all
            document.querySelectorAll('.tab-pane').forEach(el => el.style.display = 'none');
            document.querySelectorAll('.tab-btn').forEach(el => el.classList.remove('active'));
            
            // Show new
            document.getElementById('tab-' + tabName).style.display = 'block';
            document.querySelector(`.tab-btn[onclick="switchTab('${tabName}')"]`).classList.add('active');
        }

        // Handle Row Clicks for Checkboxes
        function toggleCheckbox(id) {
            const cb = document.getElementById(id);
            cb.checked = !cb.checked;
            toggleRowClass(cb);
            updateCounts();
        }

        function toggleRowClass(checkbox) {
            if (checkbox.checked) {
                checkbox.closest('.question-row').classList.add('selected');
            } else {
                checkbox.closest('.question-row').classList.remove('selected');
            }
            updateCounts();
        }

        function updateCounts() {
            // Count listening
            const listeningCount = document.querySelectorAll('#tab-listening input[type="checkbox"]:checked').length;
            document.getElementById('count-listening').textContent = listeningCount;
            
            // Count structure
            const structureCount = document.querySelectorAll('#tab-structure input[type="checkbox"]:checked').length;
            document.getElementById('count-structure').textContent = structureCount;
            
            // Count reading
            const readingCount = document.querySelectorAll('#tab-reading input[type="checkbox"]:checked').length;
            document.getElementById('count-reading').textContent = readingCount;
        }

        // Initialize counts on load
        document.addEventListener('DOMContentLoaded', function() {
            updateCounts();
            
            // Prevent double triggering when clicking label directly
            document.querySelectorAll('.form-check-label').forEach(label => {
                label.addEventListener('click', function(e) {
                    const cb = document.getElementById(this.getAttribute('for'));
                    setTimeout(() => toggleRowClass(cb), 10);
                });
            });
        });
    </script>
</body>
</html>
