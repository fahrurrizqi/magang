<?php
require_once __DIR__ . '/config.php';

function packagesTableExists() {
    global $conn;
    try {
        $res = $conn->query("SHOW TABLES LIKE 'test_packages'");
        return $res && $res->num_rows > 0;
    } catch (Exception $e) {
        return false;
    }
}

function packageQuestionsTableExists() {
    global $conn;
    try {
        $res = $conn->query("SHOW TABLES LIKE 'test_package_questions'");
        return $res && $res->num_rows > 0;
    } catch (Exception $e) {
        return false;
    }
}

function getAvailablePackages($limit = 12) {
    global $conn;
    if (packagesTableExists()) {
        try {
            $stmt = $conn->prepare("SELECT id, name, description, difficulty, tags, COALESCE(price, 0) as price FROM test_packages WHERE status = 'active' ORDER BY priority DESC, id DESC LIMIT ?");
            $stmt->bind_param("i", $limit);
            $stmt->execute();
            $res = $stmt->get_result();
            $rows = [];
            while ($row = $res->fetch_assoc()) $rows[] = $row;
            if (!empty($rows)) return $rows;
        } catch (Exception $e) {
        }
    }
    return [
        ['id' => 'sim-1', 'name' => 'Full Simulation', 'description' => 'Simulasi lengkap 3 seksi (Listening, Structure & Written Expression, Reading Comprehension) — 140 soal dengan timer per seksi sesuai format TOEFL ITP resmi, skor prediktif, dan analisis kelemahan berbasis AI untuk evaluasi menyeluruh.', 'difficulty' => 'standard', 'tags' => 'full,simulation,lengkap', 'price' => 200000],
        ['id' => 'focus-listening', 'name' => 'Focus Listening', 'description' => 'Fokus penguatan Listening Comprehension — latihan intensif 50 soal mencakup Short Conversation (Part A), Long Conversation (Part B), dan Long Talk (Part C) dengan audio berkualitas tinggi untuk melatih pemahaman dialog dan monolog akademik.', 'difficulty' => 'standard', 'tags' => 'listening,practice,fokus', 'price' => 175000],
        ['id' => 'focus-structure', 'name' => 'Focus Structure', 'description' => 'Fokus penguatan Structure & Written Expression — latihan intensif 40 soal mencakup Sentence Completion (grammar) dan Error Recognition (written expression) untuk meningkatkan akurasi tata bahasa Inggris akademik.', 'difficulty' => 'standard', 'tags' => 'structure,practice,fokus', 'price' => 150000],
        ['id' => 'focus-reading', 'name' => 'Focus Reading', 'description' => 'Fokus penguatan Reading Comprehension — latihan intensif 50 soal pemahaman bacaan akademik mencakup main idea, detail, inference, vocabulary in context, dan reference questions untuk melatih strategi membaca efektif.', 'difficulty' => 'standard', 'tags' => 'reading,practice,fokus', 'price' => 150000]
    ];
}

function getPackageQuestions($package_id) {
    global $conn;
    if (!packageQuestionsTableExists()) return null;
    try {
        $stmt = $conn->prepare("SELECT section, question_id FROM test_package_questions WHERE package_id = ? ORDER BY section, sequence_num ASC");
        $stmt->bind_param("s", $package_id);
        $stmt->execute();
        $res = $stmt->get_result();
        $bySection = ['listening' => [], 'structure' => [], 'reading' => []];
        while ($row = $res->fetch_assoc()) {
            $sec = $row['section'];
            if (!isset($bySection[$sec])) $bySection[$sec] = [];
            $bySection[$sec][] = (int)$row['question_id'];
        }
        return $bySection;
    } catch (Exception $e) {
        return null;
    }
}

function seedTestFromPackage($test_session, $user_id, $package_id) {
    global $conn;
    $pkg = getPackageQuestions($package_id);
    if (!$pkg) return false;

    // For listening: re-sort questions by id_audio to ensure audio grouping
    $listeningList = $pkg['listening'] ?? [];
    if (!empty($listeningList)) {
        // Fetch id_audio for each question
        $qidPlaceholders = implode(',', array_map('intval', $listeningList));
        $audioMap = [];
        $result = $conn->query("SELECT id_soal, id_audio FROM soal_listening WHERE id_soal IN ($qidPlaceholders)");
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $audioMap[(int)$row['id_soal']] = (int)$row['id_audio'];
            }
        }

        // Group questions by audio, preserving order of first appearance
        $audioGroups = [];
        $audioOrder = [];
        foreach ($listeningList as $idx => $qid) {
            $audioId = $audioMap[$qid] ?? 0;
            if (!isset($audioGroups[$audioId])) {
                $audioGroups[$audioId] = [];
                $audioOrder[$audioId] = $idx; // track first appearance
            }
            $audioGroups[$audioId][] = $qid;
        }

        // Sort by first appearance order
        uksort($audioGroups, function($a, $b) use ($audioOrder) {
            return $audioOrder[$a] - $audioOrder[$b];
        });

        // Flatten back into sorted list
        $listeningList = [];
        foreach ($audioGroups as $groupQuestions) {
            foreach ($groupQuestions as $qid) {
                $listeningList[] = $qid;
            }
        }
    }

    $values = [];
    $types = '';
    $params = [];
    // Use re-sorted listening list, original order for structure/reading
    $sectionLists = [
        'listening' => ['list' => $listeningList, 'max' => 20],
        'structure' => ['list' => $pkg['structure'] ?? [], 'max' => 40],
        'reading'   => ['list' => $pkg['reading'] ?? [], 'max' => 50],
    ];
    foreach ($sectionLists as $sec => $info) {
        $list = $info['list'];
        $max = $info['max'];
        if (empty($list)) continue;
        $order = 1;
        foreach ($list as $qid) {
            if ($order > $max) break;
            $values[] = "(?, ?, ?, ?, ?)";
            $params[] = $test_session;
            $params[] = $user_id;
            $params[] = $qid;
            $params[] = $sec;
            $params[] = $order++;
            $types .= 'siisi';
        }
    }
    if (empty($values)) return false;
    $sql = "INSERT INTO test_questions (test_session, user_id, question_id, section, question_order) VALUES " . implode(', ', $values);
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    return $stmt->execute();
}

function getLatestUserTestSession($user_id) {
    global $conn;
    try {
        $stmt = $conn->prepare("SELECT test_session FROM test_results WHERE id_user = ? ORDER BY completed_at DESC LIMIT 1");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $res = $stmt->get_result()->fetch_assoc();
        return $res['test_session'] ?? null;
    } catch (Exception $e) {
        return null;
    }
}

function getRecommendedPackageForUser($user_id) {
    global $conn;
    $session = getLatestUserTestSession($user_id);
    $weak = null;
    if ($session) {
        try {
            $stmt = $conn->prepare("SELECT listening_correct, structure_correct, reading_correct FROM test_results WHERE test_session = ? AND id_user = ?");
            $stmt->bind_param("si", $session, $user_id);
            $stmt->execute();
            $r = $stmt->get_result()->fetch_assoc();
            if ($r) {
                $scores = [
                    'listening' => (int)$r['listening_correct'],
                    'structure' => (int)$r['structure_correct'],
                    'reading' => (int)$r['reading_correct']
                ];
                $totals = ['listening' => 50, 'structure' => 40, 'reading' => 50];
                $percent = [];
                foreach ($scores as $k => $v) {
                    $percent[$k] = $totals[$k] > 0 ? $v / $totals[$k] : 0;
                }
                asort($percent);
                $weak = array_key_first($percent);
            }
        } catch (Exception $e) {
        }
    }
    if (!$weak) $weak = 'structure';
    $map = [
        'listening' => ['id' => 'focus-listening', 'name' => 'Focus Listening'],
        'structure' => ['id' => 'focus-structure', 'name' => 'Focus Structure'],
        'reading' => ['id' => 'focus-reading', 'name' => 'Focus Reading']
    ];
    return $map[$weak];
}

function getPackageById($package_id) {
    global $conn;
    if (!packagesTableExists()) return null;
    try {
        $stmt = $conn->prepare("SELECT * FROM test_packages WHERE id = ?");
        $stmt->bind_param("s", $package_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    } catch (Exception $e) {
        return null;
    }
}

function getUserRetakeCount($user_id, $package_id) {
    global $conn;
    try {
        $stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM test_sessions WHERE user_id = ? AND package_id = ? AND status = 'completed'");
        $stmt->bind_param("is", $user_id, $package_id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return (int)($row['cnt'] ?? 0);
    } catch (Exception $e) {
        return 0;
    }
}

/**
 * Check if user can access a package (payment + retake limit + expiry)
 * Returns ['allowed' => bool, 'reason' => string]
 */
function isPackageAccessible($user_id, $package_id) {
    global $conn;
    
    $pkg = getPackageById($package_id);
    if (!$pkg) {
        return ['allowed' => true, 'reason' => '']; // Fallback packages always allowed
    }
    
    $price = (int)($pkg['price'] ?? 0);
    $max_retakes = (int)($pkg['max_retakes'] ?? 0);
    $expiry_days = (int)($pkg['expiry_days'] ?? 0);
    
    // Free package — skip payment check
    if ($price <= 0) {
        // Still check retakes for free packages
        if ($max_retakes > 0) {
            $count = getUserRetakeCount($user_id, $package_id);
            if ($count >= $max_retakes) {
                return ['allowed' => false, 'reason' => "Anda sudah mencapai batas maksimal $max_retakes kali percobaan untuk paket ini."];
            }
        }
        return ['allowed' => true, 'reason' => '', 'retakes_used' => getUserRetakeCount($user_id, $package_id), 'max_retakes' => $max_retakes];
    }
    
    // Paid package — check payment
    require_once __DIR__ . '/TripayHelper.php';
    if (!TripayHelper::hasUserPaid($conn, $user_id, $package_id)) {
        return ['allowed' => false, 'reason' => 'unpaid'];
    }
    
    // Check expiry
    if ($expiry_days > 0) {
        try {
            $stmt = $conn->prepare("SELECT paid_at FROM payments WHERE user_id = ? AND package_id = ? AND status = 'PAID' ORDER BY paid_at DESC LIMIT 1");
            $stmt->bind_param("is", $user_id, $package_id);
            $stmt->execute();
            $payment = $stmt->get_result()->fetch_assoc();
            
            if ($payment && !empty($payment['paid_at'])) {
                $paid_date = strtotime($payment['paid_at']);
                $expiry_date = $paid_date + ($expiry_days * 86400);
                if (time() > $expiry_date) {
                    $expiry_formatted = date('d M Y', $expiry_date);
                    return ['allowed' => false, 'reason' => "Akses paket ini sudah kadaluarsa sejak $expiry_formatted."];
                }
            }
        } catch (Exception $e) {
            // If payments table doesn't exist, skip expiry check
        }
    }
    
    // Check retake limit
    if ($max_retakes > 0) {
        $count = getUserRetakeCount($user_id, $package_id);
        if ($count >= $max_retakes) {
            return ['allowed' => false, 'reason' => "Anda sudah mencapai batas maksimal $max_retakes kali percobaan untuk paket ini."];
        }
        return ['allowed' => true, 'reason' => '', 'retakes_used' => $count, 'max_retakes' => $max_retakes];
    }
    
    return ['allowed' => true, 'reason' => '', 'retakes_used' => getUserRetakeCount($user_id, $package_id), 'max_retakes' => $max_retakes];
}

