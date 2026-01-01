<?php
// Export All Questions Data
require_once __DIR__ . '/../includes/config.php';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>

<head>
    <title>All Questions Export</title>
    <style>
        table {
            border-collapse: collapse;
            width: 100%;
            margin: 20px 0;
        }

        th,
        td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }

        th {
            background-color: #4CAF50;
            color: white;
        }

        .section {
            margin: 30px 0;
        }

        h2 {
            color: #333;
        }
    </style>
</head>

<body>

    <h1>TOEFL Questions Database Export</h1>

    <!-- LISTENING SECTION -->
    <div class="section">
        <h2>Listening Comprehension (
            <?php
            $count = $conn->query("SELECT COUNT(*) as c FROM soal_listening")->fetch_assoc()['c'];
            echo $count;
            ?> questions)
        </h2>

        <table>
            <tr>
                <th>ID</th>
                <th>Audio ID</th>
                <th>Question</th>
                <th>A</th>
                <th>B</th>
                <th>C</th>
                <th>D</th>
                <th>Correct</th>
            </tr>
            <?php
            $result = $conn->query("SELECT * FROM soal_listening ORDER BY id_soal");
            while ($row = $result->fetch_assoc()) {
                echo "<tr>";
                echo "<td>" . $row['id_soal'] . "</td>";
                echo "<td>" . ($row['id_audio'] ?? 'N/A') . "</td>";
                echo "<td>" . htmlspecialchars($row['pertanyaan']) . "</td>";
                echo "<td>" . htmlspecialchars($row['opsi_a']) . "</td>";
                echo "<td>" . htmlspecialchars($row['opsi_b']) . "</td>";
                echo "<td>" . htmlspecialchars($row['opsi_c']) . "</td>";
                echo "<td>" . htmlspecialchars($row['opsi_d']) . "</td>";
                echo "<td><strong>" . $row['jawaban_benar'] . "</strong></td>";
                echo "</tr>";
            }
            ?>
        </table>
    </div>

    <!-- STRUCTURE SECTION -->
    <div class="section">
        <h2>Structure & Written Expression (
            <?php
            $count = $conn->query("SELECT COUNT(*) as c FROM soal_structure")->fetch_assoc()['c'];
            echo $count;
            ?> questions)
        </h2>

        <table>
            <tr>
                <th>ID</th>
                <th>Question #</th>
                <th>Part</th>
                <th>Question</th>
                <th>A</th>
                <th>B</th>
                <th>C</th>
                <th>D</th>
                <th>Correct</th>
            </tr>
            <?php
            $result = $conn->query("SELECT * FROM soal_structure ORDER BY id_soal");
            while ($row = $result->fetch_assoc()) {
                echo "<tr>";
                echo "<td>" . $row['id_soal'] . "</td>";
                echo "<td>" . ($row['nomor_soal'] ?? 'N/A') . "</td>";
                echo "<td>" . ($row['tipe_part'] ?? 'N/A') . "</td>";
                echo "<td>" . htmlspecialchars($row['pertanyaan']) . "</td>";
                echo "<td>" . htmlspecialchars($row['opsi_a']) . "</td>";
                echo "<td>" . htmlspecialchars($row['opsi_b']) . "</td>";
                echo "<td>" . htmlspecialchars($row['opsi_c']) . "</td>";
                echo "<td>" . htmlspecialchars($row['opsi_d']) . "</td>";
                echo "<td><strong>" . $row['jawaban_benar'] . "</strong></td>";
                echo "</tr>";
            }
            ?>
        </table>
    </div>

    <!-- READING SECTION -->
    <div class="section">
        <h2>Reading Comprehension (
            <?php
            $count = $conn->query("SELECT COUNT(*) as c FROM soal_reading")->fetch_assoc()['c'];
            echo $count;
            ?> questions)
        </h2>

        <table>
            <tr>
                <th>ID</th>
                <th>Passage ID</th>
                <th>Question</th>
                <th>A</th>
                <th>B</th>
                <th>C</th>
                <th>D</th>
                <th>Correct</th>
            </tr>
            <?php
            $result = $conn->query("SELECT * FROM soal_reading ORDER BY id_soal");
            while ($row = $result->fetch_assoc()) {
                echo "<tr>";
                echo "<td>" . $row['id_soal'] . "</td>";
                echo "<td>" . ($row['id_teks'] ?? 'N/A') . "</td>";
                echo "<td>" . htmlspecialchars($row['pertanyaan']) . "</td>";
                echo "<td>" . htmlspecialchars($row['opsi_a']) . "</td>";
                echo "<td>" . htmlspecialchars($row['opsi_b']) . "</td>";
                echo "<td>" . htmlspecialchars($row['opsi_c']) . "</td>";
                echo "<td>" . htmlspecialchars($row['opsi_d']) . "</td>";
                echo "<td><strong>" . $row['jawaban_benar'] . "</strong></td>";
                echo "</tr>";
            }
            ?>
        </table>
    </div>

</body>

</html>