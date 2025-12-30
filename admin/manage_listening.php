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

            // Handle file upload
            if (isset($_FILES['audio_file']) && $_FILES['audio_file']['error'] == 0) {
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
            $id_audio = $_POST['id_audio'];
            $judul = trim($_POST['judul']);
            $tipe_part = $_POST['tipe_part'];
            $transcript = trim($_POST['transcript']);

            // Handle file upload for edit
            $file_path_update = '';
            if (isset($_FILES['audio_file']) && $_FILES['audio_file']['error'] == 0) {
                $upload_dir = '../uploads/audio/';
                $file_extension = strtolower(pathinfo($_FILES['audio_file']['name'], PATHINFO_EXTENSION));
                $allowed_extensions = ['mp3', 'wav', 'ogg'];

                if (in_array($file_extension, $allowed_extensions)) {
                    $file_name = uniqid() . '.' . $file_extension;

                    if (move_uploaded_file($_FILES['audio_file']['tmp_name'], $upload_dir . $file_name)) {
                        // Delete old file if exists
                        $old_file_query = $conn->query("SELECT file_path FROM audio_listening WHERE id_audio = $id_audio");
                        if ($old_file_query && $old_file = $old_file_query->fetch_assoc()) {
                            if (!empty($old_file['file_path']) && file_exists($upload_dir . $old_file['file_path'])) {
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

            // Handle file upload
            if (isset($_FILES['audio_file']) && $_FILES['audio_file']['error'] == 0) {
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
        if (!empty($file_data['file_path']) && file_exists('../uploads/audio/' . $file_data['file_path'])) {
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
    <title><?php echo htmlspecialchars($website_title); ?> - Manage Listening</title>
    <?php echo getFaviconHTML(); ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../includes/modern-theme.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, var(--light-gray) 0%, var(--white) 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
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

        .edit-form {
            background: var(--white);
            border: 3px solid var(--maroon-primary);
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-hover);
            border-left: 6px solid var(--maroon-secondary);
        }

        .table-container {
            background: var(--white);
            border: 2px solid var(--maroon-primary);
            border-radius: 15px;
            overflow: hidden;
            box-shadow: var(--shadow);
        }

        .table thead th {
            background: linear-gradient(135deg, var(--maroon-primary) 0%, var(--maroon-secondary) 100%);
            color: white;
            border: none;
            padding: 1.25rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .table tbody td {
            padding: 1.25rem;
            border-bottom: 1px solid var(--border-gray);
            vertical-align: middle;
        }

        .table tbody tr:hover {
            background: rgba(128, 0, 32, 0.05);
        }

        .badge-maroon {
            background: linear-gradient(135deg, var(--maroon-primary), var(--maroon-secondary));
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 600;
        }

        .info-section {
            background: linear-gradient(135deg, rgba(128, 0, 32, 0.05) 0%, rgba(160, 0, 42, 0.05) 100%);
            border: 2px solid var(--maroon-primary);
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            border-left: 6px solid var(--maroon-primary);
        }

        .question-section {
            background: linear-gradient(135deg, rgba(255, 193, 7, 0.05) 0%, rgba(255, 193, 7, 0.1) 100%);
            border: 2px solid #ffc107;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            border-left: 6px solid #ffc107;
        }

        .stats-badge {
            background: var(--white);
            border: 2px solid var(--maroon-primary);
            border-radius: 20px;
            padding: 0.5rem 1rem;
            color: var(--maroon-primary);
            font-weight: 600;
            margin-left: 0.5rem;
        }
    </style>
</head>

<body>
    <div class="container-fluid p-0">
        <div class="row g-0">
            <?php include 'sidebar.php'; ?>

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 admin-content">
                <div class="admin-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h1><i class="fas fa-headphones me-3"></i>Manage Listening Questions</h1>
                        <div class="text-end">
                            <span class="stats-badge">Total Audio: <?php echo $audio_list->num_rows; ?></span>
                            <span class="stats-badge">Total Questions: <?php echo $questions->num_rows; ?></span>
                        </div>
                    </div>
                </div>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (!empty($success)): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Edit Audio Form -->
                <?php if ($edit_audio): ?>
                    <div class="edit-form">
                        <h4><i class="fas fa-edit me-2"></i>Edit Audio</h4>
                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="action" value="edit_audio">
                            <input type="hidden" name="id_audio" value="<?php echo $edit_audio['id_audio']; ?>">
                            <div class="row">
                                <div class="col-md-6">
                                    <label class="form-label">Audio Title</label>
                                    <input type="text" name="judul" class="form-control"
                                        value="<?php echo htmlspecialchars($edit_audio['judul']); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Part Type</label>
                                    <select name="tipe_part" class="form-select" required>
                                        <option value="A" <?php echo $edit_audio['tipe_part'] == 'A' ? 'selected' : ''; ?>>
                                            Part A - Short Dialogues</option>
                                        <option value="B" <?php echo $edit_audio['tipe_part'] == 'B' ? 'selected' : ''; ?>>
                                            Part B - Long Conversations</option>
                                        <option value="C" <?php echo $edit_audio['tipe_part'] == 'C' ? 'selected' : ''; ?>>
                                            Part C - Talks/Lectures</option>
                                    </select>
                                </div>
                            </div>
                            <div class="mt-3">
                                <label class="form-label">Audio File (optional - leave empty to keep current)</label>
                                <input type="file" name="audio_file" class="form-control" accept=".mp3,.wav,.ogg">
                                <?php if (!empty($edit_audio['file_path'])): ?>
                                    <small class="text-muted">Current file:
                                        <?php echo htmlspecialchars($edit_audio['file_path']); ?></small>
                                <?php endif; ?>
                            </div>
                            <div class="mt-3">
                                <label class="form-label">Transcript</label>
                                <textarea name="transcript" class="form-control" rows="3"
                                    required><?php echo htmlspecialchars($edit_audio['transcript']); ?></textarea>
                            </div>
                            <div class="mt-3">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Update Audio
                                </button>
                                <a href="manage_listening.php" class="btn btn-secondary ms-2">
                                    <i class="fas fa-times me-2"></i>Cancel
                                </a>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>

                <!-- Edit Question Form -->
                <?php if ($edit_question): ?>
                    <div class="edit-form">
                        <h4><i class="fas fa-edit me-2"></i>Edit Question</h4>
                        <form method="POST">
                            <input type="hidden" name="action" value="edit_question">
                            <input type="hidden" name="id_soal" value="<?php echo $edit_question['id_soal']; ?>">
                            <div class="row">
                                <div class="col-md-6">
                                    <label class="form-label">Audio</label>
                                    <select name="id_audio" class="form-select" required>
                                        <?php
                                        $audio_list->data_seek(0);
                                        while ($audio = $audio_list->fetch_assoc()):
                                            ?>
                                            <option value="<?php echo $audio['id_audio']; ?>" <?php echo $edit_question['id_audio'] == $audio['id_audio'] ? 'selected' : ''; ?>>
                                                Part <?php echo $audio['tipe_part']; ?> -
                                                <?php echo htmlspecialchars($audio['judul']); ?>
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Question Number</label>
                                    <input type="text" class="form-control"
                                        value="<?php echo $edit_question['id_soal']; ?> (Auto-assigned)" readonly>
                                    <small class="text-muted">Question numbers are automatically assigned</small>
                                </div>
                            </div>
                            <div class="mt-3">
                                <label class="form-label">Question</label>
                                <textarea name="pertanyaan" class="form-control" rows="2"
                                    required><?php echo htmlspecialchars($edit_question['pertanyaan']); ?></textarea>
                            </div>
                            <div class="row mt-3">
                                <div class="col-md-6">
                                    <label class="form-label">Option A</label>
                                    <input type="text" name="opsi_a" class="form-control"
                                        value="<?php echo htmlspecialchars($edit_question['opsi_a']); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Option B</label>
                                    <input type="text" name="opsi_b" class="form-control"
                                        value="<?php echo htmlspecialchars($edit_question['opsi_b']); ?>" required>
                                </div>
                            </div>
                            <div class="row mt-3">
                                <div class="col-md-6">
                                    <label class="form-label">Option C</label>
                                    <input type="text" name="opsi_c" class="form-control"
                                        value="<?php echo htmlspecialchars($edit_question['opsi_c']); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Option D</label>
                                    <input type="text" name="opsi_d" class="form-control"
                                        value="<?php echo htmlspecialchars($edit_question['opsi_d']); ?>" required>
                                </div>
                            </div>
                            <div class="row mt-3">
                                <div class="col-md-6">
                                    <label class="form-label">Correct Answer</label>
                                    <select name="jawaban_benar" class="form-select" required>
                                        <option value="A" <?php echo $edit_question['jawaban_benar'] == 'A' ? 'selected' : ''; ?>>A</option>
                                        <option value="B" <?php echo $edit_question['jawaban_benar'] == 'B' ? 'selected' : ''; ?>>B</option>
                                        <option value="C" <?php echo $edit_question['jawaban_benar'] == 'C' ? 'selected' : ''; ?>>C</option>
                                        <option value="D" <?php echo $edit_question['jawaban_benar'] == 'D' ? 'selected' : ''; ?>>D</option>
                                    </select>
                                </div>
                            </div>
                            <div class="mt-3">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Update Question
                                </button>
                                <a href="manage_listening.php" class="btn btn-secondary ms-2">
                                    <i class="fas fa-times me-2"></i>Cancel
                                </a>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>

                <!-- Add Audio + Question Form -->
                <?php if (!$edit_audio && !$edit_question && !isset($_GET['manage_audio'])): ?>
                    <div class="content-card">
                        <h4><i class="fas fa-plus me-2"></i>Add New Audio with First Question</h4>
                        <p class="text-muted">Create a new audio file and add the first question for it. You can add more
                            questions later using the "Manage" button.</p>

                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="action" value="add_audio_with_question">

                            <!-- Audio Information -->
                            <div class="info-section">
                                <h6 class="text-maroon mb-3"><i class="fas fa-volume-up me-2"></i>Audio Information</h6>
                                <div class="row">
                                    <div class="col-md-6">
                                        <label class="form-label">Audio Title</label>
                                        <input type="text" name="judul" class="form-control" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Part Type</label>
                                        <select name="tipe_part" class="form-select" required>
                                            <option value="A">Part A - Short Dialogues</option>
                                            <option value="B">Part B - Long Conversations</option>
                                            <option value="C">Part C - Talks/Lectures</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="mt-3">
                                    <label class="form-label">Audio File (optional)</label>
                                    <input type="file" name="audio_file" class="form-control" accept=".mp3,.wav,.ogg">
                                    <small class="text-muted">Supported formats: MP3, WAV, OGG</small>
                                </div>
                                <div class="mt-3">
                                    <label class="form-label">Transcript</label>
                                    <textarea name="transcript" class="form-control" rows="3" required
                                        placeholder="Enter the audio transcript here..."></textarea>
                                </div>
                            </div>

                            <!-- Question Information -->
                            <div class="question-section">
                                <h6 class="text-warning mb-3"><i class="fas fa-question-circle me-2"></i>First Question</h6>
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    <strong>Question Number:</strong> Will be automatically assigned (next available number)
                                </div>
                                <div class="mt-3">
                                    <label class="form-label">Question</label>
                                    <textarea name="pertanyaan" class="form-control" rows="2" required
                                        placeholder="Enter the question text..."></textarea>
                                </div>
                                <div class="row mt-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Option A</label>
                                        <input type="text" name="opsi_a" class="form-control" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Option B</label>
                                        <input type="text" name="opsi_b" class="form-control" required>
                                    </div>
                                </div>
                                <div class="row mt-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Option C</label>
                                        <input type="text" name="opsi_c" class="form-control" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Option D</label>
                                        <input type="text" name="opsi_d" class="form-control" required>
                                    </div>
                                </div>
                                <div class="row mt-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Correct Answer</label>
                                        <select name="jawaban_benar" class="form-select" required>
                                            <option value="">Select correct answer</option>
                                            <option value="A">A</option>
                                            <option value="B">B</option>
                                            <option value="C">C</option>
                                            <option value="D">D</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-success btn-lg">
                                <i class="fas fa-plus me-2"></i>Add Audio + Question
                            </button>
                        </form>
                    </div>
                <?php endif; ?>

                <!-- Manage Audio Questions -->
                <?php if (isset($_GET['manage_audio'])):
                    $manage_audio_id = (int) $_GET['manage_audio'];

                    // Get audio details
                    $audio_stmt = $conn->prepare("SELECT * FROM audio_listening WHERE id_audio = ?");
                    $audio_stmt->bind_param("i", $manage_audio_id);
                    $audio_stmt->execute();
                    $manage_audio = $audio_stmt->get_result()->fetch_assoc();

                    if (!$manage_audio) {
                        echo '<div class="alert alert-danger">Audio not found!</div>';
                    } else {
                        // Get questions for this audio
                        $questions_stmt = $conn->prepare("SELECT * FROM soal_listening WHERE id_audio = ? ORDER BY id_soal");
                        $questions_stmt->bind_param("i", $manage_audio_id);
                        $questions_stmt->execute();
                        $audio_questions = $questions_stmt->get_result();
                        ?>
                        <div class="content-card">
                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <div>
                                    <h4><i class="fas fa-cogs me-2"></i>Manage Audio:
                                        <?php echo htmlspecialchars($manage_audio['judul']); ?>
                                    </h4>
                                    <p class="text-muted mb-0">
                                        <span class="badge-maroon me-2">Part <?php echo $manage_audio['tipe_part']; ?></span>
                                        <span class="badge-maroon"><?php echo $audio_questions->num_rows; ?> questions</span>
                                    </p>
                                </div>
                                <a href="manage_listening.php" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left me-2"></i>Back to Audio List
                                </a>
                            </div>

                            <!-- Audio Info -->
                            <div class="row mb-4">
                                <div class="col-md-8">
                                    <div class="border rounded p-3" style="background-color: #f8f9fa;">
                                        <h6 class="text-primary mb-2"><i class="fas fa-volume-up me-2"></i>Audio Information
                                        </h6>
                                        <p><strong>Title:</strong> <?php echo htmlspecialchars($manage_audio['judul']); ?></p>
                                        <p><strong>Transcript:</strong>
                                            <?php echo htmlspecialchars($manage_audio['transcript']); ?></p>
                                        <?php if (!empty($manage_audio['file_path'])): ?>
                                            <audio controls class="w-100">
                                                <source
                                                    src="../uploads/audio/<?php echo htmlspecialchars($manage_audio['file_path']); ?>"
                                                    type="audio/mpeg">
                                                Your browser does not support the audio element.
                                            </audio>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="border rounded p-3" style="background-color: #fff3cd;">
                                        <h6 class="text-warning mb-3"><i class="fas fa-tools me-2"></i>Quick Actions</h6>
                                        <div class="d-grid gap-2">
                                            <button type="button" class="btn btn-success" onclick="showAddQuestionForm()">
                                                <i class="fas fa-plus me-2"></i>Add New Question
                                            </button>
                                            <a href="?edit_audio=<?php echo $manage_audio_id; ?>" class="btn btn-warning">
                                                <i class="fas fa-edit me-2"></i>Edit Audio Info
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Add Question Form (Hidden by default) -->
                            <div id="addQuestionForm" class="border rounded p-3 mb-4"
                                style="background-color: #e8f5e8; display: none;">
                                <h6 class="text-success mb-3"><i class="fas fa-plus me-2"></i>Add New Question</h6>
                                <form method="POST">
                                    <input type="hidden" name="action" value="add_question">
                                    <input type="hidden" name="id_audio" value="<?php echo $manage_audio_id; ?>">

                                    <div class="alert alert-info">
                                        <i class="fas fa-info-circle me-2"></i>
                                        <strong>Question Number:</strong> Will be automatically assigned (next available number)
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Question</label>
                                        <textarea name="pertanyaan" class="form-control" rows="2" required
                                            placeholder="Enter the question text..."></textarea>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Option A</label>
                                            <input type="text" name="opsi_a" class="form-control" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Option B</label>
                                            <input type="text" name="opsi_b" class="form-control" required>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Option C</label>
                                            <input type="text" name="opsi_c" class="form-control" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Option D</label>
                                            <input type="text" name="opsi_d" class="form-control" required>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Correct Answer</label>
                                            <select name="jawaban_benar" class="form-select" required>
                                                <option value="">Select correct answer</option>
                                                <option value="A">A</option>
                                                <option value="B">B</option>
                                                <option value="C">C</option>
                                                <option value="D">D</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Skill Type (Micro-skill)</label>
                                            <select name="question_type" class="form-select">
                                                <option value="">-- Select Skill --</option>
                                                <?php
                                                $skills = getSkillOptions('listening');
                                                foreach ($skills as $key => $label): ?>
                                                    <option value="<?php echo $key; ?>"><?php echo htmlspecialchars($label); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="d-flex gap-2">
                                        <button type="submit" class="btn btn-success">
                                            <i class="fas fa-plus me-2"></i>Add Question
                                        </button>
                                        <button type="button" class="btn btn-secondary" onclick="hideAddQuestionForm()">
                                            <i class="fas fa-times me-2"></i>Cancel
                                        </button>
                                    </div>
                                </form>
                            </div>

                            <!-- Questions List -->
                            <div class="table-container">
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0">
                                        <thead>
                                            <tr>
                                                <th>Question #</th>
                                                <th>Question Text</th>
                                                <th>Options</th>
                                                <th>Skill Type</th>
                                                <th>Correct Answer</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if ($audio_questions->num_rows > 0): ?>
                                                <?php while ($question = $audio_questions->fetch_assoc()): ?>
                                                    <tr>
                                                        <td><span class="badge-maroon"><?php echo $question['id_soal']; ?></span></td>
                                                        <td><?php echo htmlspecialchars($question['pertanyaan']); ?></td>
                                                        <td>
                                                            <small>
                                                                <strong>A:</strong>
                                                                <?php echo htmlspecialchars($question['opsi_a']); ?><br>
                                                                <strong>B:</strong>
                                                                <?php echo htmlspecialchars($question['opsi_b']); ?><br>
                                                                <strong>C:</strong>
                                                                <?php echo htmlspecialchars($question['opsi_c']); ?><br>
                                                                <strong>D:</strong> <?php echo htmlspecialchars($question['opsi_d']); ?>
                                                            </small>
                                                        </td>
                                                        <td>
                                                            <?php if (!empty($question['question_type'])): ?>
                                                                <span
                                                                    class="badge bg-info text-dark"><?php echo getSkillLabel('listening', $question['question_type']); ?></span>
                                                            <?php else: ?>
                                                                <span class="badge bg-secondary">Untagged</span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td><span class="badge-maroon"><?php echo $question['jawaban_benar']; ?></span>
                                                        </td>
                                                        <td>
                                                            <a href="?edit_question=<?php echo $question['id_soal']; ?>"
                                                                class="btn btn-sm btn-warning me-1" title="Edit Question">
                                                                <i class="fas fa-edit"></i>
                                                            </a>
                                                            <a href="?delete_question=<?php echo $question['id_soal']; ?>"
                                                                class="btn btn-sm btn-danger"
                                                                onclick="return confirm('Delete this question?')"
                                                                title="Delete Question">
                                                                <i class="fas fa-trash"></i>
                                                            </a>
                                                        </td>
                                                    </tr>
                                                <?php endwhile; ?>
                                            <?php else: ?>
                                                <tr>
                                                    <td colspan="5" class="text-center text-muted">
                                                        <i class="fas fa-question-circle fa-3x mb-3"></i><br>
                                                        No questions found for this audio.<br>
                                                        <button type="button" class="btn btn-success mt-2"
                                                            onclick="showAddQuestionForm()">
                                                            <i class="fas fa-plus me-2"></i>Add First Question
                                                        </button>
                                                    </td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <?php
                    }
                else: ?>
                    <!-- Audio List -->
                    <div class="content-card">
                        <h4><i class="fas fa-list me-2"></i>Audio Files</h4>
                        <div class="table-container">
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Title</th>
                                            <th>Part</th>
                                            <th>File</th>
                                            <th>Transcript</th>
                                            <th>Questions</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $audio_list->data_seek(0);
                                        while ($audio = $audio_list->fetch_assoc()):
                                            // Count questions for this audio
                                            $count_query = $conn->query("SELECT COUNT(*) as count FROM soal_listening WHERE id_audio = " . $audio['id_audio']);
                                            $question_count = $count_query->fetch_assoc()['count'];
                                            ?>
                                            <tr>
                                                <td><?php echo $audio['id_audio']; ?></td>
                                                <td><?php echo htmlspecialchars($audio['judul']); ?></td>
                                                <td><span class="badge-maroon">Part <?php echo $audio['tipe_part']; ?></span>
                                                </td>
                                                <td>
                                                    <?php if (!empty($audio['file_path'])): ?>
                                                        <audio controls style="width: 200px;">
                                                            <source
                                                                src="../uploads/audio/<?php echo htmlspecialchars($audio['file_path']); ?>"
                                                                type="audio/mpeg">
                                                            Your browser does not support the audio element.
                                                        </audio>
                                                    <?php else: ?>
                                                        <span class="text-muted">No file</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo substr(htmlspecialchars($audio['transcript']), 0, 50); ?>...</td>
                                                <td><span class="badge-maroon"><?php echo $question_count; ?> questions</span>
                                                </td>
                                                <td>
                                                    <a href="?manage_audio=<?php echo $audio['id_audio']; ?>"
                                                        class="btn btn-sm btn-primary me-1" title="Manage Questions">
                                                        <i class="fas fa-cogs"></i> Manage
                                                    </a>
                                                    <a href="?edit_audio=<?php echo $audio['id_audio']; ?>"
                                                        class="btn btn-sm btn-warning me-1" title="Edit Audio">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <a href="?delete_audio=<?php echo $audio['id_audio']; ?>"
                                                        class="btn btn-sm btn-danger"
                                                        onclick="return confirm('Delete this audio and all related questions?')"
                                                        title="Delete Audio">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Questions List -->
                <div class="content-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h4><i class="fas fa-question-circle me-2"></i>Questions</h4>
                        <div>
                            <form method="GET" class="d-inline-flex align-items-center">
                                <label class="me-2">Filter by Part:</label>
                                <select name="part" class="form-select form-select-sm me-2" style="width: auto;"
                                    onchange="this.form.submit()">
                                    <option value="">All Parts</option>
                                    <option value="A" <?php echo $part_filter === 'A' ? 'selected' : ''; ?>>Part A - Short
                                        Dialogues</option>
                                    <option value="B" <?php echo $part_filter === 'B' ? 'selected' : ''; ?>>Part B - Long
                                        Conversations</option>
                                    <option value="C" <?php echo $part_filter === 'C' ? 'selected' : ''; ?>>Part C -
                                        Talks/Lectures</option>
                                </select>
                                <?php if ($part_filter): ?>
                                    <a href="manage_listening.php" class="btn btn-sm btn-secondary"><i
                                            class="fas fa-times"></i></a>
                                <?php endif; ?>
                            </form>
                            <span class="text-muted ms-3">Showing <?php echo $questions->num_rows; ?> of
                                <?php echo $total_questions; ?> questions</span>
                        </div>
                    </div>
                    <div class="table-container">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>No.</th>
                                        <th>Part</th>
                                        <th>Audio</th>
                                        <th>Question</th>
                                        <th>Options</th>
                                        <th>Correct</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $questions->data_seek(0);
                                    while ($question = $questions->fetch_assoc()):
                                        ?>
                                        <tr>
                                            <td><?php echo $question['id_soal']; ?></td>
                                            <td>
                                                <?php
                                                $part = $question['tipe_part'];
                                                $part_labels = ['A' => 'Short Dialogue', 'B' => 'Long Conv', 'C' => 'Talk/Lecture'];
                                                $part_classes = ['A' => 'bg-primary', 'B' => 'bg-info', 'C' => 'bg-success'];
                                                ?>
                                                <span class="badge <?php echo $part_classes[$part] ?? 'bg-secondary'; ?>">
                                                    <?php echo $part_labels[$part] ?? "Part $part"; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php echo htmlspecialchars($question['audio_title']); ?>
                                            </td>
                                            <td><?php echo substr(htmlspecialchars($question['pertanyaan']), 0, 50); ?>...
                                            </td>
                                            <td>
                                                <small>
                                                    A:
                                                    <?php echo substr(htmlspecialchars($question['opsi_a']), 0, 20); ?>...<br>
                                                    B:
                                                    <?php echo substr(htmlspecialchars($question['opsi_b']), 0, 20); ?>...<br>
                                                    C:
                                                    <?php echo substr(htmlspecialchars($question['opsi_c']), 0, 20); ?>...<br>
                                                    D:
                                                    <?php echo substr(htmlspecialchars($question['opsi_d']), 0, 20); ?>...
                                                </small>
                                            </td>
                                            <td><span class="badge-maroon"><?php echo $question['jawaban_benar']; ?></span>
                                            </td>
                                            <td>
                                                <a href="?edit_question=<?php echo $question['id_soal']; ?>"
                                                    class="btn btn-sm btn-warning me-1" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="?delete_question=<?php echo $question['id_soal']; ?>"
                                                    class="btn btn-sm btn-danger"
                                                    onclick="return confirm('Delete this question?')" title="Delete">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Show add question form
        function showAddQuestionForm() {
            const form = document.getElementById('addQuestionForm');
            if (form) {
                form.style.display = 'block';
                form.scrollIntoView({ behavior: 'smooth' });
                // Focus on the first input
                const firstInput = form.querySelector('textarea[name="pertanyaan"]');
                if (firstInput) {
                    setTimeout(() => firstInput.focus(), 300);
                }
            }
        }

        // Hide add question form
        function hideAddQuestionForm() {
            const form = document.getElementById('addQuestionForm');
            if (form) {
                form.style.display = 'none';
                // Clear form data
                const formElement = form.querySelector('form');
                if (formElement) {
                    formElement.reset();
                }
            }
        }

        // Auto-dismiss alerts after 5 seconds
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert-dismissible');
            alerts.forEach(alert => {
                if (alert.querySelector('.btn-close')) {
                    alert.querySelector('.btn-close').click();
                }
            });
        }, 5000);

        // Show success message and refresh if question was added successfully
        <?php if (!empty($success) && isset($_GET['manage_audio'])): ?>
            setTimeout(() => {
                hideAddQuestionForm();
                // Optionally refresh the page to show the new question
                window.location.href = window.location.href;
            }, 2000);
        <?php endif; ?>
    </script>
</body>

</html>