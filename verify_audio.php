<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/test_helper.php';
require_once __DIR__ . '/includes/PackageHelper.php';

echo "Verifying Audio Group Contiguity...\n";

function verifyContiguity($test_session) {
    global $conn;
    
    $stmt = $conn->prepare("
        SELECT tq.question_order, tq.question_id, sl.id_audio 
        FROM test_questions tq
        JOIN soal_listening sl ON tq.question_id = sl.id_soal
        WHERE tq.test_session = ? AND tq.section = 'listening'
        ORDER BY tq.question_order ASC
    ");
    $stmt->bind_param("s", $test_session);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $questions = [];
    while ($row = $result->fetch_assoc()) {
        $questions[] = $row;
    }
    
    if (empty($questions)) {
        echo "No listening questions found for session $test_session.\n";
        return;
    }
    
    $seenAudios = [];
    $lastAudio = null;
    $errors = 0;
    
    foreach ($questions as $idx => $q) {
        $currentAudio = $q['id_audio'];
        
        if ($currentAudio !== $lastAudio) {
            if (in_array($currentAudio, $seenAudios)) {
                echo "❌ ERROR at Question Order {$q['question_order']}: Audio ID $currentAudio has appeared before! Grouping is broken.\n";
                $errors++;
            }
            $seenAudios[] = $currentAudio;
        }
        $lastAudio = $currentAudio;
    }
    
    if ($errors === 0) {
        echo "✅ SUCCESS: All " . count($questions) . " listening questions for session $test_session are perfectly grouped by audio.\n";
    } else {
        echo "❌ FAILED: Found $errors contiguity errors in session $test_session.\n";
    }
}

// 1. Test generateRandomizedQuestions
echo "\n--- Test 1: generateRandomizedQuestions ---\n";
$session1 = 'test_verify_' . time() . '_1';
generateRandomizedQuestions($session1, 1);
verifyContiguity($session1);

// 2. Test generateTrialQuestions
echo "\n--- Test 2: generateTrialQuestions (Listening) ---\n";
$session2 = 'test_verify_' . time() . '_2';
generateTrialQuestions($session2, 1, 'listening');
verifyContiguity($session2);

// 3. Test seedTestFromPackage (if packages exist)
echo "\n--- Test 3: seedTestFromPackage ---\n";
$packages = getAvailablePackages(1);
if (!empty($packages)) {
    $pkgId = $packages[0]['id'];
    $session3 = 'test_verify_' . time() . '_3';
    seedTestFromPackage($session3, 1, $pkgId);
    echo "Using package: $pkgId\n";
    verifyContiguity($session3);
} else {
    echo "No packages found to test.\n";
}

// Cleanup test sessions
$conn->query("DELETE FROM test_questions WHERE test_session LIKE 'test_verify_%'");
echo "\nCleanup done.\n";
?>
