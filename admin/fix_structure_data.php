<?php
require_once '../includes/config.php';
// Check if user is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

// $conn is already available from config.php

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // IDs identified as malformed in the SQL dump
        $sql_delete_questions = "DELETE FROM soal_structure WHERE id_soal >= 135";
        $conn->query($sql_delete_questions);
        $affected_questions = $conn->affected_rows;

        // Clean up related tables
        $sql_delete_test_questions = "DELETE FROM test_questions WHERE section = 'structure' AND question_id >= 135";
        $conn->query($sql_delete_test_questions);
        $affected_test_questions = $conn->affected_rows;

        $sql_delete_answers = "DELETE FROM jawaban_user WHERE section = 'structure' AND id_soal >= 135";
        $conn->query($sql_delete_answers);
        $affected_answers = $conn->affected_rows;

        $message = "Successfully deleted: <br>" .
            "- $affected_questions malformed structure questions (ID >= 135)<br>" .
            "- $affected_test_questions orphaned entries in test_questions<br>" .
            "- $affected_answers orphaned entries in jawaban_user";
    } catch (Exception $e) {
        $error = "Error fixing structure questions: " . $e->getMessage();
    }
}

// Get current count
$result = $conn->query("SELECT COUNT(*) as count FROM soal_structure");
$row = $result->fetch_assoc();
$total_structure = $row['count'];

// Check if bad questions still exist
$result = $conn->query("SELECT COUNT(*) as count FROM soal_structure WHERE id_soal >= 135");
$row = $result->fetch_assoc();
$bad_questions_count = $row['count'];

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fix Structure Data</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">
    <div class="container mt-5">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0">Fix Malformed Structure Data</h4>
            </div>
            <div class="card-body">
                <?php if ($message): ?>
                    <div class="alert alert-success"><?php echo $message; ?></div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>

                <p>Total Structure Questions present: <strong><?php echo $total_structure; ?></strong></p>
                <p>Potential Malformed Questions (ID >= 135): <strong><?php echo $bad_questions_count; ?></strong></p>

                <?php if ($bad_questions_count > 0): ?>
                    <div class="alert alert-warning">
                        Found <?php echo $bad_questions_count; ?> questions that appear to be malformed (imported with
                        placeholder options 'A', 'B', 'C', 'D').
                    </div>
                    <form method="POST">
                        <button type="submit" class="btn btn-danger">Delete Malformed Questions</button>
                    </form>
                <?php else: ?>
                    <div class="alert alert-success">
                        No malformed structure questions found (ID >= 135). The database appears to be clean.
                    </div>
                <?php endif; ?>

                <hr>
                <a href="index.php" class="btn btn-secondary">Back to Dashboard</a>
            </div>
        </div>
    </div>
</body>

</html>