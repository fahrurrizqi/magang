<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';
require_once '../includes/skill_taxonomy.php';

// Get website settings
$website_title = getWebsiteTitle();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$error = '';
$success = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] == 'add_audio') {
            $judul = trim($_POST['judul']);
            $tipe_part = $_POST['tipe_part'];
            $transcript = trim($_POST['transcript']);
            $file_path = '';

            // Handle file upload or SoundCloud URL
            $soundcloud_url = trim($_POST['soundcloud_url'] ?? '');
            if (!empty($soundcloud_url)) {
                // Strip query parameters for cleaner URLs (e.g. ?si=...&utm_source=...)
                $parsed_url = parse_url($soundcloud_url);
                $file_path = $parsed_url['scheme'] . '://' . $parsed_url['host'] . $parsed_url['path'];
            } elseif (isset($_FILES['audio_file']) && $_FILES['audio_file']['error'] == 0) {
                $upload_dir = '../uploads/audio/';
                $file_extension = strtolower(pathinfo($_FILES['audio_file']['name'], PATHINFO_EXTENSION));
                $allowed_extensions = ['mp3', 'wav', 'ogg'];

                if (in_array($file_extension, $allowed_extensions)) {
                    $file_name = uniqid() . '.' . $file_extension;
                    $file_path = $file_name;

                    if (!move_uploaded_file($_FILES['audio_file']['tmp_name'], $upload_dir . $file_name)) {
                        $error = "Failed to upload audio file.";
                    }
                } else {
                    $error = "Invalid file type. Only MP3, WAV, and OGG files are allowed.";
                }
            }

            if (empty($error)) {
                $stmt = $conn->prepare("INSERT INTO audio_listening (judul, tipe_part, file_path, transcript) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("ssss", $judul, $tipe_part, $file_path, $transcript);

                if ($stmt->execute()) {
                    $audio_id = $conn->insert_id;
                    $success = "Audio added successfully with ID: " . $audio_id;
                } else {
                    $error = "Failed to add audio: " . $conn->error;
                }
            }
        } elseif ($_POST['action'] == 'edit_audio') {
            $id_audio = (int)$_POST['id_audio'];
            $judul = trim($_POST['judul']);
            $tipe_part = $_POST['tipe_part'];
            $transcript = trim($_POST['transcript']);

            // Handle file upload or SoundCloud update for edit
            $file_path_update = '';
            $soundcloud_url = trim($_POST['soundcloud_url'] ?? '');
            
            if (!empty($soundcloud_url)) {
                // Strip query parameters for cleaner URLs
                $parsed_url = parse_url($soundcloud_url);
                $clean_url = $parsed_url['scheme'] . '://' . $parsed_url['host'] . $parsed_url['path'];
                
                $file_path = $conn->real_escape_string($clean_url);
                $file_path_update = ", file_path = '$file_path'";
                
                // Optional: Delete old physical file if switching to SoundCloud
                $old_file_query = $conn->query("SELECT file_path FROM audio_listening WHERE id_audio = $id_audio");
                if ($old_file_query && $old_file = $old_file_query->fetch_assoc()) {
                    if (!empty($old_file['file_path']) && !str_contains($old_file['file_path'], 'soundcloud.com') && file_exists('../uploads/audio/' . $old_file['file_path'])) {
                        unlink('../uploads/audio/' . $old_file['file_path']);
                    }
                }
            } elseif (isset($_FILES['audio_file']) && $_FILES['audio_file']['error'] == 0) {
                $upload_dir = '../uploads/audio/';
                $file_extension = strtolower(pathinfo($_FILES['audio_file']['name'], PATHINFO_EXTENSION));
                $allowed_extensions = ['mp3', 'wav', 'ogg'];

                if (in_array($file_extension, $allowed_extensions)) {
                    $file_name = uniqid() . '.' . $file_extension;

                    if (move_uploaded_file($_FILES['audio_file']['tmp_name'], $upload_dir . $file_name)) {
                        // Delete old file if exists
                        $old_file_query = $conn->query("SELECT file_path FROM audio_listening WHERE id_audio = $id_audio");
                        if ($old_file_query && $old_file = $old_file_query->fetch_assoc()) {
                            if (!empty($old_file['file_path']) && !str_contains($old_file['file_path'], 'soundcloud.com') && file_exists($upload_dir . $old_file['file_path'])) {
                                unlink($upload_dir . $old_file['file_path']);
                            }
                        }
                        $file_path_update = ", file_path = '$file_name'";
                    } else {
                        $error = "Failed to upload new audio file.";
                    }
                } else {
                    $error = "Invalid file type. Only MP3, WAV, and OGG files are allowed.";
                }
            }

            if (empty($error)) {
                $sql = "UPDATE audio_listening SET judul = ?, tipe_part = ?, transcript = ? $file_path_update WHERE id_audio = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("sssi", $judul, $tipe_part, $transcript, $id_audio);

                if ($stmt->execute()) {
                    $success = "Audio updated successfully!";
                } else {
                    $error = "Failed to update audio: " . $conn->error;
                }
            }
        } elseif ($_POST['action'] == 'add_question') {
            $id_audio = $_POST['id_audio'];
            $pertanyaan = trim($_POST['pertanyaan']);
            $opsi_a = trim($_POST['opsi_a']);
            $opsi_b = trim($_POST['opsi_b']);
            $opsi_c = trim($_POST['opsi_c']);
            $opsi_d = trim($_POST['opsi_d']);
            $jawaban_benar = $_POST['jawaban_benar'];
            $question_type = !empty($_POST['question_type']) ? $_POST['question_type'] : null;

            // Auto-generate question number (get next available number)
            $max_query = $conn->query("SELECT MAX(id_soal) as max_num FROM soal_listening");
            $max_result = $max_query->fetch_assoc();
            $id_soal = ($max_result['max_num'] ?? 0) + 1;

            $stmt = $conn->prepare("INSERT INTO soal_listening (id_audio, pertanyaan, opsi_a, opsi_b, opsi_c, opsi_d, jawaban_benar, id_soal, question_type) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("issssssis", $id_audio, $pertanyaan, $opsi_a, $opsi_b, $opsi_c, $opsi_d, $jawaban_benar, $id_soal, $question_type);

            if ($stmt->execute()) {
                $success = "Question added successfully with number: " . $id_soal;
            } else {
                $error = "Failed to add question: " . $conn->error;
            }
        } elseif ($_POST['action'] == 'add_audio_with_question') {
            // Add audio first
            $judul = trim($_POST['judul']);
            $tipe_part = $_POST['tipe_part'];
            $transcript = trim($_POST['transcript']);
            $file_path = '';

            // Handle file upload or SoundCloud URL
            $soundcloud_url = trim($_POST['soundcloud_url'] ?? '');
            if (!empty($soundcloud_url)) {
                // Strip query parameters for cleaner URLs
                $parsed_url = parse_url($soundcloud_url);
                $file_path = $parsed_url['scheme'] . '://' . $parsed_url['host'] . $parsed_url['path'];
            } elseif (isset($_FILES['audio_file']) && $_FILES['audio_file']['error'] == 0) {
                $upload_dir = '../uploads/audio/';
                $file_extension = strtolower(pathinfo($_FILES['audio_file']['name'], PATHINFO_EXTENSION));
                $allowed_extensions = ['mp3', 'wav', 'ogg'];

                if (in_array($file_extension, $allowed_extensions)) {
                    $file_name = uniqid() . '.' . $file_extension;
                    $file_path = $file_name;

                    if (!move_uploaded_file($_FILES['audio_file']['tmp_name'], $upload_dir . $file_name)) {
                        $error = "Failed to upload audio file.";
                    }
                } else {
                    $error = "Invalid file type. Only MP3, WAV, and OGG files are allowed.";
                }
            }

            if (empty($error)) {
                // Insert audio
                $stmt = $conn->prepare("INSERT INTO audio_listening (judul, tipe_part, file_path, transcript) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("ssss", $judul, $tipe_part, $file_path, $transcript);

                if ($stmt->execute()) {
                    $audio_id = $conn->insert_id;

                    // Add question for this audio
                    $pertanyaan = trim($_POST['pertanyaan']);
                    $opsi_a = trim($_POST['opsi_a']);
                    $opsi_b = trim($_POST['opsi_b']);
                    $opsi_c = trim($_POST['opsi_c']);
                    $opsi_d = trim($_POST['opsi_d']);
                    $jawaban_benar = $_POST['jawaban_benar'];
                    $question_type = !empty($_POST['question_type']) ? $_POST['question_type'] : null;

                    // Auto-generate question number
                    $max_query = $conn->query("SELECT MAX(id_soal) as max_num FROM soal_listening");
                    $max_result = $max_query->fetch_assoc();
                    $id_soal = ($max_result['max_num'] ?? 0) + 1;

                    $stmt = $conn->prepare("INSERT INTO soal_listening (id_audio, pertanyaan, opsi_a, opsi_b, opsi_c, opsi_d, jawaban_benar, id_soal, question_type) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->bind_param("issssssis", $audio_id, $pertanyaan, $opsi_a, $opsi_b, $opsi_c, $opsi_d, $jawaban_benar, $id_soal, $question_type);

                    if ($stmt->execute()) {
                        $success = "Audio and question added successfully! Audio ID: " . $audio_id . ", Question Number: " . $id_soal;
                    } else {
                        $error = "Audio added but failed to add question: " . $conn->error;
                    }
                } else {
                    $error = "Failed to add audio: " . $conn->error;
                }
            }
        } elseif ($_POST['action'] == 'edit_question') {
            $id_soal = $_POST['id_soal'];
            $id_audio = $_POST['id_audio'];
            $pertanyaan = trim($_POST['pertanyaan']);
            $opsi_a = trim($_POST['opsi_a']);
            $opsi_b = trim($_POST['opsi_b']);
            $opsi_c = trim($_POST['opsi_c']);
            $opsi_d = trim($_POST['opsi_d']);
            $jawaban_benar = $_POST['jawaban_benar'];
            $question_type = !empty($_POST['question_type']) ? $_POST['question_type'] : null;

            // Keep the existing question number when editing
            $stmt = $conn->prepare("UPDATE soal_listening SET id_audio = ?, pertanyaan = ?, opsi_a = ?, opsi_b = ?, opsi_c = ?, opsi_d = ?, jawaban_benar = ?, question_type = ? WHERE id_soal = ?");
            $stmt->bind_param("isssssssi", $id_audio, $pertanyaan, $opsi_a, $opsi_b, $opsi_c, $opsi_d, $jawaban_benar, $question_type, $id_soal);

            if ($stmt->execute()) {
                $success = "Question updated successfully!";
            } else {
                $error = "Failed to update question: " . $conn->error;
            }
        }
    }
}

// Handle delete operations
if (isset($_GET['delete_audio'])) {
    $id = (int) $_GET['delete_audio'];

    // Get file path before deleting
    $file_query = $conn->query("SELECT file_path FROM audio_listening WHERE id_audio = $id");
    if ($file_query && $file_data = $file_query->fetch_assoc()) {
        if (!empty($file_data['file_path']) && !str_contains($file_data['file_path'], 'soundcloud.com') && file_exists('../uploads/audio/' . $file_data['file_path'])) {
            unlink('../uploads/audio/' . $file_data['file_path']);
        }
    }

    // Delete related questions first
    $conn->query("DELETE FROM soal_listening WHERE id_audio = $id");

    // Delete audio
    if ($conn->query("DELETE FROM audio_listening WHERE id_audio = $id")) {
        $success = "Audio and related questions deleted successfully!";
    } else {
        $error = "Failed to delete audio: " . $conn->error;
    }
}

if (isset($_GET['delete_question'])) {
    $id = (int) $_GET['delete_question'];

    if ($conn->query("DELETE FROM soal_listening WHERE id_soal = $id")) {
        $success = "Question deleted successfully!";
    } else {
        $error = "Failed to delete question: " . $conn->error;
    }
}

// Get data for editing
$edit_audio = null;
$edit_question = null;

if (isset($_GET['edit_audio'])) {
    $edit_id = (int) $_GET['edit_audio'];
    $edit_stmt = $conn->prepare("SELECT * FROM audio_listening WHERE id_audio = ?");
    $edit_stmt->bind_param("i", $edit_id);
    $edit_stmt->execute();
    $edit_audio = $edit_stmt->get_result()->fetch_assoc();
}

if (isset($_GET['edit_question'])) {
    $edit_id = (int) $_GET['edit_question'];
    $edit_stmt = $conn->prepare("SELECT * FROM soal_listening WHERE id_soal = ?");
    $edit_stmt->bind_param("i", $edit_id);
    $edit_stmt->execute();
    $edit_question = $edit_stmt->get_result()->fetch_assoc();
}

// Handle part filter
$part_filter = isset($_GET['part']) ? $_GET['part'] : '';
$where_clause = '';
if ($part_filter && in_array($part_filter, ['A', 'B', 'C'])) {
    $where_clause = " WHERE al.tipe_part = '" . $conn->real_escape_string($part_filter) . "'";
}

// Get data for display
$audio_list = $conn->query("SELECT * FROM audio_listening ORDER BY tipe_part, id_audio");
$questions = $conn->query("
    SELECT sl.*, al.judul as audio_title, al.tipe_part 
    FROM soal_listening sl 
    JOIN audio_listening al ON sl.id_audio = al.id_audio 
    " . $where_clause . "
    ORDER BY al.tipe_part, sl.id_soal
");
$total_questions_query = $conn->query("SELECT COUNT(*) as total FROM soal_listening");
$total_questions = $total_questions_query->fetch_assoc()['total'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Listening - <?php echo htmlspecialchars($website_title); ?></title>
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

        /* Stats Badge */
        .stats-badge {
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 9999px;
            padding: 0.5rem 1rem;
            font-size: 0.85rem;
            font-weight: 600;
            color: #64748b;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            box-shadow: 0 1px 2px rgba(0,0,0,0.05);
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

        /* Table */
        .table-custom {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }
        .table-custom th {
            background: #f8fafc;
            color: #64748b;
            font-weight: 600;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 1rem;
            border-bottom: 1px solid #e2e8f0;
        }
        .table-custom td {
            padding: 1rem;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
            color: #334155;
            font-size: 0.9rem;
        }
        .table-custom tr:last-child td {
            border-bottom: none;
        }
        .table-custom tr:hover td {
            background-color: #f8fafc;
        }

        .badge-part {
            padding: 0.25rem 0.6rem;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .badge-part-a { background: #eff6ff; color: #2563eb; }
        .badge-part-b { background: #fff7ed; color: #d97706; }
        .badge-part-c { background: #ecfdf5; color: #059669; }

        .btn-icon {
            width: 32px;
            height: 32px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            transition: all 0.2s;
            color: #64748b;
            background: #f1f5f9;
            border: none;
        }
        .btn-icon:hover {
            color: white;
            background: #2563eb;
        }
        .btn-icon.delete:hover {
            background: #ef4444;
        }

        /* Forms */
        .info-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }
        .section-header {
            font-size: 0.95rem;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .code-block {
            background: #0f172a;
            color: #e2e8f0;
            padding: 0.5rem 1rem;
            border-radius: 6px;
            font-family: monospace;
            font-size: 0.85rem;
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
                        <h1 class="fw-bold mb-1" style="color: #0f172a;">Listening Management</h1>
                        <p class="text-muted mb-0">Add, edit, and organize listening comprehension materials</p>
                    </div>
                    <div class="d-flex gap-2">
                        <div class="stats-badge">
                            <i class="fas fa-music text-primary"></i>
                            <span><?php echo $audio_list->num_rows; ?> Audio Files</span>
                        </div>
                        <div class="stats-badge">
                            <i class="fas fa-question-circle text-success"></i>
                            <span><?php echo $questions->num_rows; ?> Questions</span>
                        </div>
                    </div>
                </div>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger py-3 rounded-3 border-0 shadow-sm d-flex align-items-center mb-4" role="alert">
                        <i class="fas fa-exclamation-circle fs-4 me-3"></i>
                        <div><?php echo $error; ?></div>
                        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (!empty($success)): ?>
                    <div class="alert alert-success py-3 rounded-3 border-0 shadow-sm d-flex align-items-center mb-4" role="alert">
                        <i class="fas fa-check-circle fs-4 me-3"></i>
                        <div><?php echo $success; ?></div>
                        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Edit Forms -->
                <?php if ($edit_audio): ?>
                    <div class="content-card">
                        <div class="section-title text-primary"><i class="fas fa-edit me-2"></i>Edit Audio</div>
                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="action" value="edit_audio">
                            <input type="hidden" name="id_audio" value="<?php echo $edit_audio['id_audio']; ?>">
                            
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-medium text-secondary">Audio Title</label>
                                    <input type="text" name="judul" class="form-control" value="<?php echo htmlspecialchars($edit_audio['judul']); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-medium text-secondary">Part Type</label>
                                    <select name="tipe_part" class="form-select" required>
                                        <option value="A" <?php echo $edit_audio['tipe_part'] == 'A' ? 'selected' : ''; ?>>Part A - Short Dialogues</option>
                                        <option value="B" <?php echo $edit_audio['tipe_part'] == 'B' ? 'selected' : ''; ?>>Part B - Long Conversations</option>
                                        <option value="C" <?php echo $edit_audio['tipe_part'] == 'C' ? 'selected' : ''; ?>>Part C - Talks/Lectures</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-medium text-secondary">SoundCloud URL (Optional)</label>
                                    <input type="url" name="soundcloud_url" class="form-control" placeholder="https://soundcloud.com/..." value="<?php echo str_contains($edit_audio['file_path'], 'soundcloud.com') ? htmlspecialchars($edit_audio['file_path']) : ''; ?>">
                                    <div class="form-text mt-1">Paste a full SoundCloud track URL here. This overrides any uploaded file.</div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-medium text-secondary">Audio File (.mp3)</label>
                                    <input type="file" name="audio_file" class="form-control" accept=".mp3,.wav,.ogg">
                                    <?php if (!empty($edit_audio['file_path'])): ?>
                                        <div class="mt-2 text-muted small"><i class="fas fa-file-audio me-1"></i> Current file: <?php echo htmlspecialchars($edit_audio['file_path']); ?></div>
                                    <?php endif; ?>
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-medium text-secondary">Transcript</label>
                                    <textarea name="transcript" class="form-control" rows="4" required><?php echo htmlspecialchars($edit_audio['transcript']); ?></textarea>
                                </div>
                                <div class="col-12 mt-4">
                                    <button type="submit" class="btn btn-primary px-4 rounded-pill"><i class="fas fa-save me-2"></i>Update Audio</button>
                                    <a href="manage_listening.php" class="btn btn-light px-4 rounded-pill ms-2 text-secondary">Cancel</a>
                                </div>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>

                <?php if ($edit_question): ?>
                    <div class="content-card">
                        <div class="section-title text-primary"><i class="fas fa-edit me-2"></i>Edit Question</div>
                        <form method="POST">
                            <input type="hidden" name="action" value="edit_question">
                            <input type="hidden" name="id_soal" value="<?php echo $edit_question['id_soal']; ?>">
                            
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-medium text-secondary">Linked Audio</label>
                                    <select name="id_audio" class="form-select" required>
                                        <?php
                                        $audio_list->data_seek(0);
                                        while ($audio = $audio_list->fetch_assoc()):
                                            ?>
                                            <option value="<?php echo $audio['id_audio']; ?>" <?php echo $edit_question['id_audio'] == $audio['id_audio'] ? 'selected' : ''; ?>>
                                                Part <?php echo $audio['tipe_part']; ?> - <?php echo htmlspecialchars($audio['judul']); ?>
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-medium text-secondary">Question ID</label>
                                    <input type="text" class="form-control bg-light" value="#<?php echo $edit_question['id_soal']; ?>" readonly>
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-medium text-secondary">Question Text</label>
                                    <textarea name="pertanyaan" class="form-control" rows="2" required><?php echo htmlspecialchars($edit_question['pertanyaan']); ?></textarea>
                                </div>
                                <div class="col-md-6">
                                    <div class="input-group">
                                        <span class="input-group-text bg-light fw-bold text-secondary">A</span>
                                        <input type="text" name="opsi_a" class="form-control" value="<?php echo htmlspecialchars($edit_question['opsi_a']); ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="input-group">
                                        <span class="input-group-text bg-light fw-bold text-secondary">B</span>
                                        <input type="text" name="opsi_b" class="form-control" value="<?php echo htmlspecialchars($edit_question['opsi_b']); ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="input-group">
                                        <span class="input-group-text bg-light fw-bold text-secondary">C</span>
                                        <input type="text" name="opsi_c" class="form-control" value="<?php echo htmlspecialchars($edit_question['opsi_c']); ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="input-group">
                                        <span class="input-group-text bg-light fw-bold text-secondary">D</span>
                                        <input type="text" name="opsi_d" class="form-control" value="<?php echo htmlspecialchars($edit_question['opsi_d']); ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-medium text-secondary mt-2">Correct Answer</label>
                                    <select name="jawaban_benar" class="form-select" required>
                                        <option value="A" <?php echo $edit_question['jawaban_benar'] == 'A' ? 'selected' : ''; ?>>A</option>
                                        <option value="B" <?php echo $edit_question['jawaban_benar'] == 'B' ? 'selected' : ''; ?>>B</option>
                                        <option value="C" <?php echo $edit_question['jawaban_benar'] == 'C' ? 'selected' : ''; ?>>C</option>
                                        <option value="D" <?php echo $edit_question['jawaban_benar'] == 'D' ? 'selected' : ''; ?>>D</option>
                                    </select>
                                </div>
                                <div class="col-12 mt-4">
                                    <button type="submit" class="btn btn-primary px-4 rounded-pill"><i class="fas fa-save me-2"></i>Update Question</button>
                                    <a href="manage_listening.php" class="btn btn-light px-4 rounded-pill ms-2 text-secondary">Cancel</a>
                                </div>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>

                <!-- Manage Specific Audio View -->
                <?php if (isset($_GET['manage_audio'])): 
                    $manage_audio_id = (int) $_GET['manage_audio'];
                    $audio_stmt = $conn->prepare("SELECT * FROM audio_listening WHERE id_audio = ?");
                    $audio_stmt->bind_param("i", $manage_audio_id);
                    $audio_stmt->execute();
                    $manage_audio = $audio_stmt->get_result()->fetch_assoc();

                    if (!$manage_audio): echo '<div class="alert alert-danger">Audio not found!</div>';
                    else:
                        $questions_stmt = $conn->prepare("SELECT * FROM soal_listening WHERE id_audio = ? ORDER BY id_soal");
                        $questions_stmt->bind_param("i", $manage_audio_id);
                        $questions_stmt->execute();
                        $audio_questions = $questions_stmt->get_result();
                ?>
                    <div class="content-card">
                        <div class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom">
                            <div>
                                <h4 class="mb-1 fw-bold text-dark"><?php echo htmlspecialchars($manage_audio['judul']); ?></h4>
                                <div class="d-flex gap-2 align-items-center">
                                    <span class="badge-part badge-part-<?php echo strtolower($manage_audio['tipe_part']); ?>">
                                        <i class="fas fa-layer-group me-1"></i> Part <?php echo $manage_audio['tipe_part']; ?>
                                    </span>
                                    <span class="text-muted small"><i class="fas fa-clock me-1"></i> ID: <?php echo $manage_audio['id_audio']; ?></span>
                                </div>
                            </div>
                            <a href="manage_listening.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                                <i class="fas fa-arrow-left me-2"></i>Back
                            </a>
                        </div>

                        <div class="row g-4">
                            <div class="col-lg-8">
                                <div class="info-card">
                                    <div class="d-flex align-items-center gap-2 mb-3">
                                        <i class="fas fa-align-left text-primary"></i>
                                        <h6 class="mb-0 fw-bold">Transcript</h6>
                                    </div>
                                    <p class="text-secondary small mb-4" style="line-height: 1.6; white-space: pre-wrap;"><?php echo htmlspecialchars($manage_audio['transcript']); ?></p>
                                    
                                    <?php if (!empty($manage_audio['file_path'])): ?>
                                        <div class="bg-white p-3 rounded border">
                                            <div class="mb-2 small fw-bold text-muted">Audio Preview</div>
                                            <?php if (str_contains($manage_audio['file_path'], 'soundcloud.com')): ?>
                                                <iframe width="100%" height="166" scrolling="no" frameborder="no" allow="autoplay; encrypted-media" src="https://w.soundcloud.com/player/?url=<?php echo urlencode($manage_audio['file_path']); ?>&color=%232563eb&auto_play=false&hide_related=true&show_comments=false&show_user=false&show_reposts=false&show_teaser=false&sharing=false&like=false&show_playcount=false&visual=false"></iframe>
                                            <?php else: ?>
                                                <audio controls class="w-100">
                                                    <source src="../uploads/audio/<?php echo htmlspecialchars($manage_audio['file_path']); ?>" type="audio/mpeg">
                                                </audio>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="col-lg-4">
                                <div class="info-card bg-white h-100">
                                    <h6 class="mb-3 fw-bold text-dark">Actions</h6>
                                    <div class="d-grid gap-2">
                                        <button type="button" class="btn btn-success btn-sm py-2 rounded-pill" onclick="document.getElementById('addQuestionForm').style.display = 'block'; window.location.hash = 'addQuestionForm';">
                                            <i class="fas fa-plus me-2"></i>Add Question
                                        </button>
                                        <a href="?edit_audio=<?php echo $manage_audio_id; ?>" class="btn btn-light btn-sm py-2 rounded-pill text-start px-3 border">
                                            <i class="fas fa-pencil-alt me-2 text-warning"></i>Edit Information
                                        </a>
                                        <a href="?delete_audio=<?php echo $manage_audio_id; ?>" class="btn btn-light btn-sm py-2 rounded-pill text-start px-3 border text-danger" onclick="return confirm('Delete this audio and all its questions?')">
                                            <i class="fas fa-trash me-2"></i>Delete Entire Set
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Add Question Inline Form -->
                        <div id="addQuestionForm" class="mt-4 p-4 border rounded-3 bg-light" style="display: none;">
                            <h5 class="mb-3 section-title border-0 pb-0 text-success"><i class="fas fa-plus-circle me-2"></i>Add New Question</h5>
                            <form method="POST">
                                <input type="hidden" name="action" value="add_question">
                                <input type="hidden" name="id_audio" value="<?php echo $manage_audio_id; ?>">
                                
                                <div class="row g-3">
                                    <div class="col-12">
                                        <textarea name="pertanyaan" class="form-control" rows="2" placeholder="Question text..." required></textarea>
                                    </div>
                                    <div class="col-md-6">
                                        <input type="text" name="opsi_a" class="form-control" placeholder="Option A" required>
                                    </div>
                                    <div class="col-md-6">
                                        <input type="text" name="opsi_b" class="form-control" placeholder="Option B" required>
                                    </div>
                                    <div class="col-md-6">
                                        <input type="text" name="opsi_c" class="form-control" placeholder="Option C" required>
                                    </div>
                                    <div class="col-md-6">
                                        <input type="text" name="opsi_d" class="form-control" placeholder="Option D" required>
                                    </div>
                                    <div class="col-md-6">
                                        <select name="jawaban_benar" class="form-select" required>
                                            <option value="">Select Correct Answer...</option>
                                            <option value="A">Answer A</option>
                                            <option value="B">Answer B</option>
                                            <option value="C">Answer C</option>
                                            <option value="D">Answer D</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <select name="question_type" class="form-select">
                                            <option value="">Skill Type (Optional)</option>
                                            <?php $skills = getSkillOptions('listening'); foreach ($skills as $key => $label): ?>
                                                <option value="<?php echo $key; ?>"><?php echo htmlspecialchars($label); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-12 text-end">
                                        <button type="submit" class="btn btn-success px-4 rounded-pill">Add Question</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php endif; endif; ?>

                <!-- Default View: Add New & List -->
                <?php if (!$edit_audio && !$edit_question && !isset($_GET['manage_audio'])): ?>
                    <div class="content-card">
                        <div class="section-title"><i class="fas fa-cloud-upload-alt me-2 text-primary"></i>Add New Material</div>
                        <p class="text-muted small mb-4">Upload a new audio file and add its first question to get started.</p>
                        
                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="action" value="add_audio_with_question">
                            
                            <div class="row g-4">
                                <div class="col-lg-5">
                                    <div class="info-card h-100">
                                        <div class="section-header text-primary"><i class="fas fa-music"></i> Audio Details</div>
                                        <div class="mb-3">
                                            <label class="form-label small fw-bold">Title</label>
                                            <input type="text" name="judul" class="form-control" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label small fw-bold">Part</label>
                                            <select name="tipe_part" class="form-select" required>
                                                <option value="A">Part A - Dialogues</option>
                                                <option value="B">Part B - Conversations</option>
                                                <option value="C">Part C - Talks</option>
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label small fw-bold">SoundCloud URL (Optional)</label>
                                            <input type="url" name="soundcloud_url" class="form-control" placeholder="https://soundcloud.com/...">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label small fw-bold">OR File (.mp3)</label>
                                            <input type="file" name="audio_file" class="form-control" accept=".mp3,.wav,.ogg">
                                        </div>
                                        <div>
                                            <label class="form-label small fw-bold">Transcript</label>
                                            <textarea name="transcript" class="form-control" rows="3" required></textarea>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-7">
                                    <div class="info-card h-100 bg-white border-warning">
                                        <div class="section-header text-warning"><i class="fas fa-question-circle"></i> First Question</div>
                                        <div class="mb-3">
                                            <textarea name="pertanyaan" class="form-control" rows="2" placeholder="Question..." required></textarea>
                                        </div>
                                        <div class="row g-2 mb-3">
                                            <div class="col-6"><input type="text" name="opsi_a" class="form-control form-control-sm" placeholder="A" required></div>
                                            <div class="col-6"><input type="text" name="opsi_b" class="form-control form-control-sm" placeholder="B" required></div>
                                            <div class="col-6"><input type="text" name="opsi_c" class="form-control form-control-sm" placeholder="C" required></div>
                                            <div class="col-6"><input type="text" name="opsi_d" class="form-control form-control-sm" placeholder="D" required></div>
                                        </div>
                                        <div class="row g-2 align-items-center">
                                            <div class="col-md-6">
                                                <select name="jawaban_benar" class="form-select form-select-sm" required>
                                                    <option value="">Correct Answer...</option>
                                                    <option value="A">A</option><option value="B">B</option><option value="C">C</option><option value="D">D</option>
                                                </select>
                                            </div>
                                            <div class="col-md-6 text-end">
                                                <button type="submit" class="btn btn-primary rounded-pill px-4 btn-sm">Save & Add</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>

                    <div class="content-card p-0 overflow-hidden">
                        <div class="p-4 border-bottom d-flex justify-content-between align-items-center">
                            <h5 class="mb-0 fw-bold">Audio Library</h5>
                            <div class="btn-group">
                                <a href="manage_listening.php" class="btn btn-outline-secondary btn-sm <?php echo $part_filter == '' ? 'active' : ''; ?>">All</a>
                                <a href="?part=A" class="btn btn-outline-secondary btn-sm <?php echo $part_filter == 'A' ? 'active' : ''; ?>">Part A</a>
                                <a href="?part=B" class="btn btn-outline-secondary btn-sm <?php echo $part_filter == 'B' ? 'active' : ''; ?>">Part B</a>
                                <a href="?part=C" class="btn btn-outline-secondary btn-sm <?php echo $part_filter == 'C' ? 'active' : ''; ?>">Part C</a>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table-custom">
                                <thead>
                                    <tr>
                                        <th style="width: 50px;">ID</th>
                                        <th>Title & Transcript</th>
                                        <th>Part</th>
                                        <th>Audio</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $audio_list->data_seek(0);
                                    if ($audio_list->num_rows > 0):
                                        while ($row = $audio_list->fetch_assoc()):
                                            // Handle filtering
                                            if ($part_filter && $row['tipe_part'] != $part_filter) continue;
                                    ?>
                                    <tr>
                                        <td><span class="text-muted small">#<?php echo $row['id_audio']; ?></span></td>
                                        <td>
                                            <div class="fw-bold text-dark mb-1"><?php echo htmlspecialchars($row['judul']); ?></div>
                                            <div class="text-muted small text-truncate" style="max-width: 300px;"><?php echo htmlspecialchars($row['transcript']); ?></div>
                                        </td>
                                        <td>
                                            <span class="badge-part badge-part-<?php echo strtolower($row['tipe_part']); ?>">
                                                Part <?php echo $row['tipe_part']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if (str_contains($row['file_path'], 'soundcloud.com')): ?>
                                                <span class="badge bg-primary text-white"><i class="fab fa-soundcloud me-1"></i> SoundCloud</span>
                                            <?php elseif (!empty($row['file_path'])): ?>
                                                <i class="fas fa-volume-up text-secondary" title="<?php echo htmlspecialchars($row['file_path']); ?>"></i>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end">
                                            <a href="?manage_audio=<?php echo $row['id_audio']; ?>" class="btn-icon" title="Manage Questions">
                                                <i class="fas fa-list-ul"></i>
                                            </a>
                                            <a href="?edit_audio=<?php echo $row['id_audio']; ?>" class="btn-icon" title="Edit">
                                                <i class="fas fa-pencil-alt"></i>
                                            </a>
                                            <a href="?delete_audio=<?php echo $row['id_audio']; ?>" class="btn-icon delete" onclick="return confirm('Are you sure? This will delete the audio and ALL its questions.')" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endwhile; else: ?>
                                    <tr><td colspan="5" class="text-center py-5 text-muted">No audio files found.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>