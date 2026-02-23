<?php
require_once 'includes/config.php';
require_once 'includes/test_helper.php';

$user_id = 11; // arris
$stmt = $conn->prepare("SELECT test_session FROM test_sessions WHERE user_id = ? ORDER BY updated_at DESC LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$session = $stmt->get_result()->fetch_assoc()['test_session'];

echo "Session: $session\n";

$map = getSectionProgress($session, 'listening');

$highest_answered = 0;
foreach ($map as $num => $answered) {
    echo "Q$num: " . ($answered ? 'true' : 'false') . "\n";
    if ($answered) $highest_answered = $num;
}
$max_accessible = max($highest_answered + 1, 1);
echo "Highest Answered: $highest_answered\n";
echo "Max Accessible: $max_accessible\n";
