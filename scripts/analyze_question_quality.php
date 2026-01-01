<?php
// Comprehensive Question Quality Analysis
require_once __DIR__ . '/../includes/config.php';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>

<head>
    <title>Question Quality Analysis Report</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
        }

        .issue {
            background: #fee;
            padding: 10px;
            margin: 10px 0;
            border-left: 4px solid #f00;
        }

        .ok {
            background: #efe;
            padding: 10px;
            margin: 10px 0;
            border-left: 4px solid #0f0;
        }

        .warning {
            background: #ffc;
            padding: 10px;
            margin: 10px 0;
            border-left: 4px solid #fa0;
        }

        h2 {
            color: #333;
            margin-top: 30px;
        }

        table {
            border-collapse: collapse;
            width: 100%;
            margin: 10px 0;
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
    </style>
</head>

<body>

    <h1>📊 Question Quality Analysis Report</h1>
    <p>Generated:
        <?php echo date('Y-m-d H:i:s'); ?>
    </p>

    <!-- STRUCTURE SECTION ANALYSIS -->
    <h2>🔧 Structure Section Analysis</h2>

    <?php
    // Check for duplicate options in same question
    $duplicate_options = [];
    $result = $conn->query("SELECT * FROM soal_structure");
    while ($row = $result->fetch_assoc()) {
        $opts = [
            trim($row['opsi_a']),
            trim($row['opsi_b']),
            trim($row['opsi_c']),
            trim($row['opsi_d'])
        ];

        if (count(array_unique($opts)) < 4) {
            $duplicate_options[] = [
                'id' => $row['id_soal'],
                'question' => $row['pertanyaan'],
                'options' => $opts
            ];
        }
    }

    if (!empty($duplicate_options)) {
        echo "<div class='issue'>";
        echo "<strong>❌ Found " . count($duplicate_options) . " questions with duplicate options:</strong><br>";
        echo "<table>";
        echo "<tr><th>ID</th><th>Question</th><th>Options</th></tr>";
        foreach ($duplicate_options as $item) {
            echo "<tr>";
            echo "<td>" . $item['id'] . "</td>";
            echo "<td>" . htmlspecialchars(substr($item['question'], 0, 100)) . "...</td>";
            echo "<td>" . implode(', ', array_map('htmlspecialchars', $item['options'])) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        echo "</div>";
    } else {
        echo "<div class='ok'>✅ No duplicate options found in structure questions</div>";
    }

    // Check for duplicate questions
    $dup_qs = $conn->query("
    SELECT pertanyaan, COUNT(*) as cnt, GROUP_CONCAT(id_soal) as ids
    FROM soal_structure
    GROUP BY pertanyaan
    HAVING cnt > 1
");

    if ($dup_qs->num_rows > 0) {
        echo "<div class='warning'>";
        echo "<strong>⚠️ Found " . $dup_qs->num_rows . " duplicate questions:</strong><br>";
        while ($row = $dup_qs->fetch_assoc()) {
            echo "IDs: " . $row['ids'] . " - " . htmlspecialchars(substr($row['pertanyaan'], 0, 80)) . "...<br>";
        }
        echo "</div>";
    } else {
        echo "<div class='ok'>✅ No duplicate structure questions</div>";
    }
    ?>

    <!-- READING SECTION ANALYSIS -->
    <h2>📖 Reading Section Analysis</h2>

    <?php
    // Check for vocab questions where word doesn't exist in passage
    $vocab_issues = [];
    $result = $conn->query("
    SELECT sr.id_soal, sr.pertanyaan, sr.opsi_a, sr.opsi_b, sr.opsi_c, sr.opsi_d, 
           tb.isi_teks, tb.judul
    FROM soal_reading sr
    LEFT JOIN teks_bacaan tb ON sr.id_teks = tb.id_teks
    WHERE sr.pertanyaan LIKE '%word%means%' 
       OR sr.pertanyaan LIKE '%passage%means%'
       OR sr.pertanyaan LIKE '%refers to%'
");

    while ($row = $result->fetch_assoc()) {
        // Extract the word being asked about
        if (preg_match('/word ["\']([^"\']+)["\']|word "([^"]+)"|word \'([^\']+)\'/', $row['pertanyaan'], $matches)) {
            $word = $matches[1] ?? $matches[2] ?? $matches[3] ?? '';

            if ($word && $row['isi_teks']) {
                // Check if word exists in passage (case insensitive)
                if (stripos($row['isi_teks'], $word) === false) {
                    $vocab_issues[] = [
                        'id' => $row['id_soal'],
                        'question' => $row['pertanyaan'],
                        'word' => $word,
                        'passage_title' => $row['judul']
                    ];
                }
            }
        }
    }

    if (!empty($vocab_issues)) {
        echo "<div class='issue'>";
        echo "<strong>❌ Found " . count($vocab_issues) . " vocab questions where word doesn't exist in passage:</strong><br>";
        echo "<table>";
        echo "<tr><th>ID</th><th>Missing Word</th><th>Passage</th><th>Question</th></tr>";
        foreach ($vocab_issues as $item) {
            echo "<tr>";
            echo "<td>" . $item['id'] . "</td>";
            echo "<td><strong>" . htmlspecialchars($item['word']) . "</strong></td>";
            echo "<td>" . htmlspecialchars($item['passage_title']) . "</td>";
            echo "<td>" . htmlspecialchars(substr($item['question'], 0, 80)) . "...</td>";
            echo "</tr>";
        }
        echo "</table>";
        echo "</div>";
    } else {
        echo "<div class='ok'>✅ All vocabulary questions have words in passages</div>";
    }

    // Check for duplicate options in reading
    $reading_dup_opts = [];
    $result = $conn->query("SELECT * FROM soal_reading");
    while ($row = $result->fetch_assoc()) {
        $opts = [
            trim($row['opsi_a']),
            trim($row['opsi_b']),
            trim($row['opsi_c']),
            trim($row['opsi_d'])
        ];

        if (count(array_unique($opts)) < 4) {
            $reading_dup_opts[] = [
                'id' => $row['id_soal'],
                'question' => $row['pertanyaan'],
                'options' => $opts
            ];
        }
    }

    if (!empty($reading_dup_opts)) {
        echo "<div class='issue'>";
        echo "<strong>❌ Found " . count($reading_dup_opts) . " questions with duplicate options:</strong><br>";
        echo "<table>";
        echo "<tr><th>ID</th><th>Question</th><th>Options</th></tr>";
        foreach ($reading_dup_opts as $item) {
            echo "<tr>";
            echo "<td>" . $item['id'] . "</td>";
            echo "<td>" . htmlspecialchars(substr($item['question'], 0, 100)) . "...</td>";
            echo "<td>" . implode(', ', array_map('htmlspecialchars', $item['options'])) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        echo "</div>";
    } else {
        echo "<div class='ok'>✅ No duplicate options in reading questions</div>";
    }
    ?>

    <!-- LISTENING SECTION ANALYSIS -->
    <h2>🎧 Listening Section Analysis</h2>

    <?php
    // Check for duplicate options
    $listening_dup_opts = [];
    $result = $conn->query("SELECT * FROM soal_listening");
    while ($row = $result->fetch_assoc()) {
        $opts = [
            trim($row['opsi_a']),
            trim($row['opsi_b']),
            trim($row['opsi_c']),
            trim($row['opsi_d'])
        ];

        if (count(array_unique($opts)) < 4) {
            $listening_dup_opts[] = [
                'id' => $row['id_soal'],
                'question' => $row['pertanyaan'],
                'options' => $opts
            ];
        }
    }

    if (!empty($listening_dup_opts)) {
        echo "<div class='issue'>";
        echo "<strong>❌ Found " . count($listening_dup_opts) . " questions with duplicate options:</strong><br>";
        foreach ($listening_dup_opts as $item) {
            echo "ID " . $item['id'] . ": " . implode(', ', array_map('htmlspecialchars', $item['options'])) . "<br>";
        }
        echo "</div>";
    } else {
        echo "<div class='ok'>✅ No duplicate options in listening questions</div>";
    }

    // Check audio distribution
    $audio_dist = $conn->query("
    SELECT id_audio, COUNT(*) as q_count
    FROM soal_listening
    GROUP BY id_audio
    ORDER BY q_count DESC
");

    echo "<div class='warning'>";
    echo "<strong>📊 Audio Distribution:</strong><br>";
    echo "<table>";
    echo "<tr><th>Audio ID</th><th>Question Count</th></tr>";
    while ($row = $audio_dist->fetch_assoc()) {
        echo "<tr><td>" . $row['id_audio'] . "</td><td>" . $row['q_count'] . "</td></tr>";
    }
    echo "</table>";
    echo "</div>";
    ?>

    <!-- SUMMARY -->
    <h2>📋 Summary</h2>
    <?php
    $total_issues = count($duplicate_options) + count($vocab_issues) + count($reading_dup_opts) + count($listening_dup_opts);

    if ($total_issues > 0) {
        echo "<div class='issue'>";
        echo "<strong>Total Issues Found: $total_issues</strong><br>";
        echo "- Structure duplicate options: " . count($duplicate_options) . "<br>";
        echo "- Reading vocab not in passage: " . count($vocab_issues) . "<br>";
        echo "- Reading duplicate options: " . count($reading_dup_opts) . "<br>";
        echo "- Listening duplicate options: " . count($listening_dup_opts) . "<br>";
        echo "</div>";
    } else {
        echo "<div class='ok'><strong>✅ No major issues found!</strong></div>";
    }
    ?>

</body>

</html>