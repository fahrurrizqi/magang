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
        ['id' => 'sim-1', 'name' => 'Full Simulation A', 'description' => 'Paket lengkap 3 seksi berbasis bank soal acak', 'difficulty' => 'standard', 'tags' => 'full,length,simulation', 'price' => 0],
        ['id' => 'focus-listening', 'name' => 'Focus Listening', 'description' => 'Penekanan pada micro-skill Listening', 'difficulty' => 'standard', 'tags' => 'listening,practice', 'price' => 0],
        ['id' => 'focus-structure', 'name' => 'Focus Structure', 'description' => 'Penguatan grammar dan written expression', 'difficulty' => 'standard', 'tags' => 'structure,practice', 'price' => 0],
        ['id' => 'focus-reading', 'name' => 'Focus Reading', 'description' => 'Pemahaman bacaan akademik dan inference', 'difficulty' => 'standard', 'tags' => 'reading,practice', 'price' => 0]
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
    $values = [];
    $types = '';
    $params = [];
    foreach (['listening' => 50, 'structure' => 40, 'reading' => 50] as $sec => $max) {
        $list = $pkg[$sec] ?? [];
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

