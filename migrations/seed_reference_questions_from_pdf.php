<?php
/**
 * Seed 280 TOEFL ITP reference questions from the local PDF into `reference_questions`.
 *
 * Requirements satisfied:
 * - Uses DB connection from includes/config.php ($conn)
 * - Creates table if it doesn't exist
 * - Idempotent via ON DUPLICATE KEY UPDATE
 * - Inserts Practice Test A (140) + Practice Test B (140) = 280
 * - Extracts real questions/answers/passages/scripts directly from PDF using `pdftotext`
 * - Prints progress + summary
 */

declare(strict_types=1);

$isCli = PHP_SAPI === 'cli';
$isWeb = !$isCli;

// This seeder requires CLI (pdftotext + shell access). Block web execution to avoid 500s on Railway.
if ($isWeb) {
    session_start();
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        echo "Access denied. Please log in as admin first.";
        exit(1);
    }

    http_response_code(400);
    header('Content-Type: text/plain; charset=utf-8');
    echo "This seeder is CLI-only because it uses pdftotext and shell_exec.\n";
    echo "Run: php migrations/seed_reference_questions_from_pdf.php\n";
    exit(1);
}

require_once __DIR__ . '/../includes/config.php';

if (!isset($conn) || !($conn instanceof mysqli)) {
    fwrite(STDERR, "[ERROR] Database connection (\$conn) not available from includes/config.php\n");
    exit(1);
}

$pdfPath = realpath(__DIR__ . '/../itp-practice-test-level-1-volume-3-ebook.pdf');
if (!$pdfPath || !is_file($pdfPath)) {
    fwrite(STDERR, "[ERROR] PDF not found at: " . (__DIR__ . '/../itp-practice-test-level-1-volume-3-ebook.pdf') . "\n");
    exit(1);
}

// --- Create table (kept in-sync with migrations/create_reference_questions.sql)
$createSql = <<<SQL
CREATE TABLE IF NOT EXISTS reference_questions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    test_source VARCHAR(50) NOT NULL COMMENT 'practice_test_a or practice_test_b',
    section ENUM('listening', 'structure', 'reading') NOT NULL,
    part ENUM('a', 'b', 'c', 'structure', 'written_expression') NOT NULL,
    question_number INT NOT NULL,
    question_text TEXT NOT NULL,
    options JSON DEFAULT NULL COMMENT '{"A": "...", "B": "...", "C": "...", "D": "..."}',
    correct_answer CHAR(1) NOT NULL,
    passage_text TEXT DEFAULT NULL COMMENT 'For reading passages or context',
    audio_script TEXT DEFAULT NULL COMMENT 'For listening scripts',
    difficulty_level ENUM('easy', 'medium', 'hard') DEFAULT 'medium',
    skill_taxonomy VARCHAR(100) DEFAULT NULL COMMENT 'Grammar point or skill tested',
    explanation TEXT DEFAULT NULL COMMENT 'Explanation for correct answer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_section_part (section, part),
    INDEX idx_test_source (test_source),
    INDEX idx_difficulty (difficulty_level),
    UNIQUE KEY uk_test_question (test_source, section, part, question_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Reference questions from PDF for AI generation';
SQL;

echo "[1/4] Ensuring table exists...\n";
if (!$conn->query($createSql)) {
    fwrite(STDERR, "[ERROR] Failed to create/verify table: {$conn->error}\n");
    exit(1);
}

// --- Idempotent upsert statement
$upsertSql = <<<SQL
INSERT INTO reference_questions (
  test_source, section, part, question_number,
  question_text, options, correct_answer,
  passage_text, audio_script,
  difficulty_level, skill_taxonomy, explanation
) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)
ON DUPLICATE KEY UPDATE
  question_text = VALUES(question_text),
  options = VALUES(options),
  correct_answer = VALUES(correct_answer),
  passage_text = VALUES(passage_text),
  audio_script = VALUES(audio_script),
  difficulty_level = VALUES(difficulty_level),
  skill_taxonomy = VALUES(skill_taxonomy),
  explanation = VALUES(explanation);
SQL;

$stmt = $conn->prepare($upsertSql);
if (!$stmt) {
    fwrite(STDERR, "[ERROR] Failed to prepare upsert statement: {$conn->error}\n");
    exit(1);
}

/**
 * Execute a command and return stdout.
 * @return string
 */
function sh(string $cmd): string
{
    $out = shell_exec($cmd);
    if ($out === null) {
        return '';
    }
    return (string) $out;
}

function normalizeText(string $s): string
{
    $s = str_replace(["\r", "\u{FFFD}", "®"], ['', '', ''], $s);
    // Remove page-number-only lines
    $s = preg_replace('/^\s*\d+\s*$/m', '', $s) ?? $s;
    // Collapse excessive blank lines
    $s = preg_replace("/\n{3,}/", "\n\n", $s) ?? $s;
    return $s;
}

function cleanWs(string $s): string
{
    $s = str_replace(["\f"], ["\n"], $s);
    $s = preg_replace('/\s+/u', ' ', trim($s)) ?? trim($s);
    return $s;
}

function ensurePdftotextAvailable(): void
{
    $v = sh('pdftotext -v 2>&1');
    if ($v === '' || stripos($v, 'pdftotext version') === false) {
        fwrite(STDERR, "[ERROR] 'pdftotext' not available in PATH. Install poppler-utils/xpdf tools (pdftotext).\n");
        exit(1);
    }
}

function pdftotextExtract(string $pdfPath, int $from, int $to, bool $layout = false): string
{
    $cmd = 'pdftotext -f ' . (int)$from . ' -l ' . (int)$to;
    if ($layout) {
        $cmd .= ' -layout';
    }
    $cmd .= ' ' . escapeshellarg($pdfPath) . ' -';
    $out = sh($cmd . ' 2>&1');
    // If pdftotext errors, it prints to stderr; we merged.
    // Heuristic: if output contains "Syntax Error" at start, treat as failure.
    if (preg_match('/^Syntax Error:/i', $out) || preg_match('/Config Error:/i', $out)) {
        fwrite(STDERR, "[ERROR] pdftotext failed: \n" . $out . "\n");
        exit(1);
    }
    return (string) $out;
}

/**
 * Parse multiple-choice questions (A-D) from linear text.
 * Uses the FIRST 4 option blocks in order and maps them to A/B/C/D
 * (robust against occasional duplicated option letters in PDF extraction).
 *
 * @return array<int, array{question_number:int, question_text:string, options:array{A:string,B:string,C:string,D:string}}>
 */
function parseMcqLinear(string $text, int $minQ, int $maxQ): array
{
    $text = normalizeText($text);

    preg_match_all('/^\s*(\d{1,3})\.\s+/m', $text, $m, PREG_OFFSET_CAPTURE);
    $starts = $m[1] ?? [];
    $full = $m[0] ?? [];
    $blocks = [];
    $count = count($starts);
    for ($i = 0; $i < $count; $i++) {
        $qn = (int) $starts[$i][0];
        if ($qn < $minQ || $qn > $maxQ) {
            continue;
        }
        $blockStart = $full[$i][1] + strlen($full[$i][0]);
        $blockEnd = ($i + 1 < $count) ? $full[$i + 1][1] : strlen($text);
        if (!isset($blocks[$qn])) {
            $blocks[$qn] = trim(substr($text, $blockStart, $blockEnd - $blockStart));
        }
    }

    $out = [];
    for ($qn = $minQ; $qn <= $maxQ; $qn++) {
        if (!isset($blocks[$qn])) {
            throw new RuntimeException("Missing question #{$qn}");
        }
        $chunk = $blocks[$qn];

        preg_match_all('/\(([A-D])\)\s*/', $chunk, $om, PREG_OFFSET_CAPTURE);
        $optMatches = $om[0] ?? [];
        if (count($optMatches) < 4) {
            throw new RuntimeException("Question #{$qn} has fewer than 4 options");
        }
        $stem = cleanWs(substr($chunk, 0, (int)$optMatches[0][1]));
        $vals = [];
        for ($j = 0; $j < 4; $j++) {
            $start = (int)$optMatches[$j][1] + strlen((string)$optMatches[$j][0]);
            $end = ($j + 1 < count($optMatches)) ? (int)$optMatches[$j + 1][1] : strlen($chunk);
            $vals[] = cleanWs(substr($chunk, $start, (int)($end - $start)));
        }
        $out[] = [
            'question_number' => $qn,
            'question_text' => $stem,
            'options' => ['A' => $vals[0], 'B' => $vals[1], 'C' => $vals[2], 'D' => $vals[3]],
        ];
    }
    return $out;
}

/**
 * Extract answer keys for both tests from pages 108-109 (layout), returning mapping arrays.
 * @return array{practice_test_a:array{listening:array<int,string>,structure:array<int,string>,reading:array<int,string>}, practice_test_b:array{listening:array<int,string>,structure:array<int,string>,reading:array<int,string>}}
 */
function extractAnswerKeys(string $pdfPath): array
{
    $txt = pdftotextExtract($pdfPath, 108, 109, true);
    // Stabilize odd characters
    $txt = mb_convert_encoding($txt, 'ISO-8859-1', 'UTF-8');

    if (strpos($txt, 'Practice Test A - Answer Key') === false || strpos($txt, 'Practice Test B - Answer Key') === false) {
        throw new RuntimeException('Answer key headers not found');
    }
    $pta = explode('Practice Test A - Answer Key', $txt, 2)[1];
    $pta = explode('Practice Test B - Answer Key', $pta, 2)[0];
    $ptb = explode('Practice Test B - Answer Key', $txt, 2)[1];

    $parse = function (string $seg): array {
        $listen = [];
        $struct = [];
        $read = [];
        $lines = preg_split('/\n/', $seg) ?: [];
        foreach ($lines as $ln) {
            if (!preg_match('/\b\d{1,2}\s*[A-D]\b/', $ln)) {
                continue;
            }
            preg_match_all('/(\d{1,2})\s*([A-D])/', $ln, $mm);
            $pairs = [];
            for ($i = 0; $i < count($mm[1] ?? []); $i++) {
                $pairs[] = [(int)$mm[1][$i], (string)$mm[2][$i]];
            }
            if (count($pairs) === 6) {
                [$l1, $a1] = $pairs[0];
                [$l2, $a2] = $pairs[1];
                [$s1, $b1] = $pairs[2];
                [$s2, $b2] = $pairs[3];
                [$r1, $c1] = $pairs[4];
                [$r2, $c2] = $pairs[5];
                $listen[$l1] = $a1; $listen[$l2] = $a2;
                $struct[$s1] = $b1; $struct[$s2] = $b2;
                $read[$r1] = $c1; $read[$r2] = $c2;
            } elseif (count($pairs) === 4) {
                // Structure column may be blank in these rows; parse listening + reading pairs.
                [$l1, $a1] = $pairs[0];
                [$l2, $a2] = $pairs[1];
                [$r1, $c1] = $pairs[2];
                [$r2, $c2] = $pairs[3];
                $listen[$l1] = $a1; $listen[$l2] = $a2;
                $read[$r1] = $c1; $read[$r2] = $c2;
            }
        }
        if (count($listen) !== 50 || count($struct) !== 40 || count($read) !== 50) {
            throw new RuntimeException('Unexpected answer-key counts: ' . count($listen) . '/' . count($struct) . '/' . count($read));
        }
        ksort($listen);
        ksort($struct);
        ksort($read);
        return ['listening' => $listen, 'structure' => $struct, 'reading' => $read];
    };

    return [
        'practice_test_a' => $parse($pta),
        'practice_test_b' => $parse($ptb),
    ];
}

function listeningPart(int $qn): string
{
    if ($qn <= 30) return 'a';
    if ($qn <= 37) return 'b';
    return 'c';
}

function listeningAudioRef(int $qn): string
{
    if ($qn <= 30) return (string)$qn;
    if ($qn <= 34) return '31-34';
    if ($qn <= 37) return '35-37';
    if ($qn <= 41) return '38-41';
    if ($qn <= 46) return '42-46';
    return '47-50';
}

/**
 * Extract listening scripts (Part A per question 1-30, and ranges for B/C).
 * @return array{part_a:array<string,string>, ranges:array<string,string>}
 */
function extractListeningScripts(string $pdfPath, int $from, int $to): array
{
    $txt = normalizeText(pdftotextExtract($pdfPath, $from, $to, false));
    $segA = (strpos($txt, 'Part A') !== false) ? explode('Part A', $txt, 2)[1] : $txt;
    $segA = explode('This is the end of Part A', $segA, 2)[0];

    preg_match_all('/^\s*(\d{1,2})\.\s*/m', $segA, $m, PREG_OFFSET_CAPTURE);
    $nums = $m[1] ?? [];
    $full = $m[0] ?? [];
    $partA = [];
    $count = count($nums);
    for ($i = 0; $i < $count; $i++) {
        $qn = (int)$nums[$i][0];
        if ($qn < 1 || $qn > 30) continue;
        $start = (int)$full[$i][1];
        $end = ($i + 1 < $count) ? (int)$full[$i + 1][1] : strlen($segA);
        $partA[(string)$qn] = cleanWs(substr($segA, $start, (int)($end - $start)));
    }
    if (count($partA) !== 30) {
        throw new RuntimeException('Listening Part A scripts count != 30 (got ' . count($partA) . ')');
    }

    preg_match_all('/Questions\s+(\d+)\s+through\s+(\d+):/m', $txt, $rm, PREG_OFFSET_CAPTURE);
    $ranges = [];
    $rCount = count($rm[0] ?? []);
    for ($i = 0; $i < $rCount; $i++) {
        $s = (int)($rm[1][$i][0] ?? 0);
        $e = (int)($rm[2][$i][0] ?? 0);
        if ($s === 0 || $e === 0) continue;
        $start = (int)$rm[0][$i][1];
        $end = ($i + 1 < $rCount) ? (int)$rm[0][$i + 1][1] : strlen($txt);
        $key = $s . '-' . $e;
        $ranges[$key] = cleanWs(substr($txt, $start, (int)($end - $start)));
    }
    // Typical set: 31-34, 35-37, 38-41, 42-46, 47-50
    return ['part_a' => $partA, 'ranges' => $ranges];
}

function decolumnize(string $layoutPage, int $splitAt = 52): string
{
    $left = [];
    $right = [];
    foreach (preg_split('/\n/', $layoutPage) ?: [] as $ln) {
        $ln = rtrim($ln, "\r\n");
        if (strlen($ln) <= $splitAt) {
            $left[] = rtrim($ln);
            $right[] = '';
        } else {
            $left[] = rtrim(substr($ln, 0, $splitAt));
            $right[] = rtrim(substr($ln, $splitAt));
        }
    }
    $rt = [];
    foreach ($right as $ln) {
        if (trim($ln) !== '') $rt[] = $ln;
    }
    return implode("\n", $left) . (count($rt) ? "\n" . implode("\n", $rt) : '');
}

/**
 * Extract structure questions 1-15 using -layout and decolumnize.
 * @return array<int, array{question_number:int, question_text:string, options:array{A:string,B:string,C:string,D:string}}>
 */
function extractStructure1to15(string $pdfPath, int $from, int $to): array
{
    $layout = pdftotextExtract($pdfPath, $from, $to, true);
    $pages = explode("\f", $layout);
    $linearPages = [];
    foreach ($pages as $pg) {
        $linearPages[] = decolumnize($pg);
    }
    return parseMcqLinear(implode("\n\n", $linearPages), 1, 15);
}

function wordAtColumn(string $line, int $col): string
{
    $len = strlen($line);
    if ($len === 0) return '';
    if ($col < 0) $col = 0;
    if ($col >= $len) $col = $len - 1;

    if (ctype_space($line[$col])) {
        $r = $col;
        while ($r < $len && ctype_space($line[$r])) $r++;
        $l = $col;
        while ($l >= 0 && ctype_space($line[$l])) $l--;
        if ($r < $len) $col = $r;
        elseif ($l >= 0) $col = $l;
        else return '';
    }
    $s = $col;
    while ($s > 0 && !ctype_space($line[$s - 1])) $s--;
    $e = $col;
    while ($e < $len && !ctype_space($line[$e])) $e++;
    $tok = substr($line, $s, $e - $s);
    $tok = trim($tok, " \t\n\r\0\x0B.,;:!?()[]{}\"'“”‘’");
    return $tok;
}

/**
 * Extract written expression 16-40 (layout), mapping A/B/C/D to the underlined word token.
 * @return array<int, array{question_number:int, question_text:string, options:array{A:string,B:string,C:string,D:string}}>
 */
function extractWrittenExpression16to40(string $pdfPath, int $from, int $to): array
{
    $txt = normalizeText(pdftotextExtract($pdfPath, $from, $to, true));
    preg_match_all('/^\s*(\d{1,2})\.\s+/m', $txt, $m, PREG_OFFSET_CAPTURE);
    $nums = $m[1] ?? [];
    $full = $m[0] ?? [];

    $blocks = [];
    $count = count($nums);
    for ($i = 0; $i < $count; $i++) {
        $qn = (int)$nums[$i][0];
        if ($qn < 16 || $qn > 40) continue;
        $start = $full[$i][1] + strlen($full[$i][0]);
        $end = ($i + 1 < $count) ? $full[$i + 1][1] : strlen($txt);
        $blocks[$qn] = substr($txt, $start, $end - $start);
    }
    if (count($blocks) !== 25) {
        throw new RuntimeException('Written Expression blocks != 25 (got ' . count($blocks) . ')');
    }

    $isLetterLine = function (string $ln): bool {
        $s = trim($ln);
        if ($s === '') return false;
        if (!preg_match('/^[ABCD\s]+$/', $s)) return false;
        return (strpos($s, 'A') !== false || strpos($s, 'B') !== false || strpos($s, 'C') !== false || strpos($s, 'D') !== false);
    };

    $out = [];
    for ($qn = 16; $qn <= 40; $qn++) {
        $blk = $blocks[$qn] ?? '';
        $lines = preg_split('/\n/', $blk) ?: [];
        $sentenceLines = [];
        foreach ($lines as $ln) {
            if (trim($ln) === '') continue;
            if ($isLetterLine($ln)) continue;
            $sentenceLines[] = rtrim($ln);
        }
        $sentence = cleanWs(implode(' ', $sentenceLines));
        $opts = [];
        $n = count($lines);
        for ($i = 0; $i < $n; $i++) {
            $ln = rtrim((string)$lines[$i]);
            if (!$isLetterLine($ln)) continue;
            $j = $i - 1;
            while ($j >= 0) {
                $prev = rtrim((string)$lines[$j]);
                if (trim($prev) !== '' && !$isLetterLine($prev)) {
                    break;
                }
                $j--;
            }
            if ($j < 0) continue;
            $sentLine = rtrim((string)$lines[$j]);
            $chars = str_split($ln);
            foreach ($chars as $col => $ch) {
                if (!in_array($ch, ['A', 'B', 'C', 'D'], true)) continue;
                if (isset($opts[$ch])) continue;
                $tok = wordAtColumn($sentLine, (int)$col);
                if ($tok !== '') {
                    $opts[$ch] = $tok;
                }
            }
        }
        foreach (['A','B','C','D'] as $k) {
            if (!isset($opts[$k]) || $opts[$k] === '') {
                throw new RuntimeException("Failed to derive WE option {$k} for question {$qn}");
            }
        }
        $out[] = [
            'question_number' => $qn,
            'question_text' => $sentence,
            'options' => ['A' => $opts['A'], 'B' => $opts['B'], 'C' => $opts['C'], 'D' => $opts['D']],
        ];
    }
    return $out;
}

/**
 * Extract reading questions (1-50) and the passages keyed by start question.
 * @return array{questions:array<int,array{question_number:int,question_text:string,options:array{A:string,B:string,C:string,D:string},passage_ref:string}>, passages:array<string,string>}
 */
function extractReading(string $pdfPath, int $from, int $to): array
{
    $txt = normalizeText(pdftotextExtract($pdfPath, $from, $to, false));
    $questions = parseMcqLinear($txt, 1, 50);

    $passages = [];
    if (preg_match_all('/Questions\s+(\d+)\s*-\s*(\d+)\s+/m', $txt, $m, PREG_OFFSET_CAPTURE)) {
        $starts = $m[1] ?? [];
        $full = $m[0] ?? [];
        for ($i = 0; $i < count($starts); $i++) {
            $startQ = (int)$starts[$i][0];
            $headerEnd = $full[$i][1] + strlen($full[$i][0]);
            if (!preg_match('/^\s*' . preg_quote((string)$startQ, '/') . '\.\s+/m', substr($txt, $headerEnd), $qm, PREG_OFFSET_CAPTURE)) {
                throw new RuntimeException('Cannot locate reading question start after header for ' . $startQ);
            }
            $qStartOff = $headerEnd + (int)$qm[0][1];
            $passageBlock = trim(substr($txt, $headerEnd, $qStartOff - $headerEnd));
            $passageBlock = preg_replace('/The questions for this passage continue on the next page\.?/i', '', $passageBlock) ?? $passageBlock;
            $passages[(string)$startQ] = cleanWs($passageBlock);
        }
    }

    if (count($passages) < 3) {
        throw new RuntimeException('Unexpected reading passage count: ' . count($passages));
    }

    $passageStarts = array_map('intval', array_keys($passages));
    sort($passageStarts);
    $passageRefFor = function (int $qn) use ($passageStarts): string {
        $ref = $passageStarts[0];
        foreach ($passageStarts as $s) {
            if ($s <= $qn) $ref = $s;
        }
        return (string)$ref;
    };

    $qOut = [];
    foreach ($questions as $q) {
        $qn = (int)$q['question_number'];
        $qOut[] = $q + ['passage_ref' => $passageRefFor($qn)];
    }

    return ['questions' => $qOut, 'passages' => $passages];
}

function classifySkill(string $section, string $part, string $questionText): ?string
{
    $q = strtolower($questionText);

    if ($section === 'reading') {
        if (str_contains($q, 'closest in meaning')) return 'reading_vocabulary';
        if (str_contains($q, 'refers to')) return 'reading_reference';
        if (str_contains($q, 'mainly about') || str_contains($q, 'main idea') || str_contains($q, 'mainly discuss')) return 'reading_main_idea';
        if (str_contains($q, 'it can be inferred') || str_contains($q, 'can be inferred') || str_contains($q, 'implied')) return 'reading_inference';
        if (str_contains($q, 'according to') || str_contains($q, 'states')) return 'reading_detail';
        if (str_contains($q, 'purpose')) return 'reading_purpose';
        return 'reading_comprehension';
    }

    if ($section === 'listening') {
        if (str_contains($q, 'main purpose') || str_contains($q, 'mainly discuss') || str_contains($q, 'mainly about')) return 'listening_main_idea';
        if (str_contains($q, 'imply') || str_contains($q, 'mean') || str_contains($q, 'inferred')) return 'listening_inference';
        if (str_contains($q, 'probably do next')) return 'listening_prediction';
        if (str_contains($q, 'why')) return 'listening_detail_reason';
        return 'listening_comprehension';
    }

    if ($section === 'structure') {
        if ($part === 'written_expression') return 'grammar_error_identification';
        // Lightweight heuristics for sentence completion
        if (str_contains($q, '_____')) return 'grammar_sentence_completion';
        return 'grammar_structure';
    }

    return null;
}

/**
 * Upsert one row.
 *
 * @param array{A:string,B:string,C:string,D:string} $options
 * @return array{status:string, affected:int}
 */
function upsertQuestion(mysqli_stmt $stmt, string $testSource, string $section, string $part, int $qn, string $questionText, array $options, string $correct, ?string $passageText, ?string $audioScript, ?string $skill): array
{
    $optionsJson = json_encode($options, JSON_UNESCAPED_UNICODE);
    if ($optionsJson === false) {
        $optionsJson = json_encode(['A' => $options['A'], 'B' => $options['B'], 'C' => $options['C'], 'D' => $options['D']]);
    }
    $difficulty = 'medium';
    $explanation = null;

    // Bind types: s s s i s s s s s s s s
    $stmt->bind_param(
        'sssissssssss',
        $testSource,
        $section,
        $part,
        $qn,
        $questionText,
        $optionsJson,
        $correct,
        $passageText,
        $audioScript,
        $difficulty,
        $skill,
        $explanation
    );

    if (!$stmt->execute()) {
        throw new RuntimeException("DB upsert failed for {$testSource}/{$section}/{$part}/#{$qn}: {$stmt->error}");
    }

    $aff = (int)$stmt->affected_rows;
    $status = 'updated';
    if ($aff === 1) $status = 'inserted';
    elseif ($aff === 0) $status = 'unchanged';

    return ['status' => $status, 'affected' => $aff];
}

function seedListening(mysqli_stmt $stmt, string $pdfPath, string $testSource, int $qFrom, int $qTo, int $scriptFrom, int $scriptTo, array $answerKey, int $pageFrom, int $pageTo): array
{
    $txt = pdftotextExtract($pdfPath, $pageFrom, $pageTo, false);
    $questions = parseMcqLinear($txt, $qFrom, $qTo);
    $scripts = extractListeningScripts($pdfPath, $scriptFrom, $scriptTo);

    $ins = 0; $upd = 0; $unch = 0;
    foreach ($questions as $q) {
        $qn = (int)$q['question_number'];
        $part = listeningPart($qn);
        $ref = listeningAudioRef($qn);
        $audio = ($qn <= 30) ? ($scripts['part_a'][$ref] ?? null) : ($scripts['ranges'][$ref] ?? null);
        if (!$audio) {
            throw new RuntimeException("Missing audio_script for {$testSource} listening #{$qn} ref {$ref}");
        }
        $skill = classifySkill('listening', $part, $q['question_text']);
        $res = upsertQuestion($stmt, $testSource, 'listening', $part, $qn, $q['question_text'], $q['options'], $answerKey[$qn], null, $audio, $skill);
        if ($res['status'] === 'inserted') $ins++;
        elseif ($res['status'] === 'updated') $upd++;
        else $unch++;
        echo "  [{$testSource}] listening/{$part} #{$qn} => {$res['status']}\n";
    }
    return ['inserted' => $ins, 'updated' => $upd, 'unchanged' => $unch];
}

function seedStructure(mysqli_stmt $stmt, string $pdfPath, string $testSource, array $answerKey, int $structFrom, int $structTo, int $weFrom, int $weTo): array
{
    $sc = extractStructure1to15($pdfPath, $structFrom, $structTo);
    $we = extractWrittenExpression16to40($pdfPath, $weFrom, $weTo);

    $ins = 0; $upd = 0; $unch = 0;

    foreach ($sc as $q) {
        $qn = (int)$q['question_number'];
        $skill = classifySkill('structure', 'structure', $q['question_text']);
        $res = upsertQuestion($stmt, $testSource, 'structure', 'structure', $qn, $q['question_text'], $q['options'], $answerKey[$qn], null, null, $skill);
        if ($res['status'] === 'inserted') $ins++;
        elseif ($res['status'] === 'updated') $upd++;
        else $unch++;
        echo "  [{$testSource}] structure/structure #{$qn} => {$res['status']}\n";
    }

    foreach ($we as $q) {
        $qn = (int)$q['question_number'];
        $skill = classifySkill('structure', 'written_expression', $q['question_text']);
        $res = upsertQuestion($stmt, $testSource, 'structure', 'written_expression', $qn, $q['question_text'], $q['options'], $answerKey[$qn], null, null, $skill);
        if ($res['status'] === 'inserted') $ins++;
        elseif ($res['status'] === 'updated') $upd++;
        else $unch++;
        echo "  [{$testSource}] structure/written_expression #{$qn} => {$res['status']}\n";
    }

    return ['inserted' => $ins, 'updated' => $upd, 'unchanged' => $unch];
}

function seedReading(mysqli_stmt $stmt, string $pdfPath, string $testSource, array $answerKey, int $from, int $to): array
{
    $data = extractReading($pdfPath, $from, $to);
    /** @var array<string,string> $passages */
    $passages = $data['passages'];
    /** @var array<int,array{question_number:int,question_text:string,options:array{A:string,B:string,C:string,D:string},passage_ref:string}> $questions */
    $questions = $data['questions'];

    $ins = 0; $upd = 0; $unch = 0;
    foreach ($questions as $q) {
        $qn = (int)$q['question_number'];
        $pref = (string)$q['passage_ref'];
        $passage = $passages[$pref] ?? null;
        if (!$passage) {
            throw new RuntimeException("Missing passage text for {$testSource} reading #{$qn} (ref {$pref})");
        }
        $skill = classifySkill('reading', 'a', $q['question_text']);
        $res = upsertQuestion($stmt, $testSource, 'reading', 'a', $qn, $q['question_text'], $q['options'], $answerKey[$qn], $passage, null, $skill);
        if ($res['status'] === 'inserted') $ins++;
        elseif ($res['status'] === 'updated') $upd++;
        else $unch++;
        echo "  [{$testSource}] reading/a #{$qn} => {$res['status']}\n";
    }
    return ['inserted' => $ins, 'updated' => $upd, 'unchanged' => $unch];
}

// Required API: separate functions per section/test
function seedPracticeTestAListening(mysqli_stmt $stmt, string $pdfPath, array $keys): array
{
    return seedListening($stmt, $pdfPath, 'practice_test_a', 1, 50, 110, 125, $keys['practice_test_a']['listening'], 21, 31);
}
function seedPracticeTestAStructure(mysqli_stmt $stmt, string $pdfPath, array $keys): array
{
    return seedStructure($stmt, $pdfPath, 'practice_test_a', $keys['practice_test_a']['structure'], 34, 35, 37, 40);
}
function seedPracticeTestAReading(mysqli_stmt $stmt, string $pdfPath, array $keys): array
{
    return seedReading($stmt, $pdfPath, 'practice_test_a', $keys['practice_test_a']['reading'], 44, 62);
}
function seedPracticeTestBListening(mysqli_stmt $stmt, string $pdfPath, array $keys): array
{
    return seedListening($stmt, $pdfPath, 'practice_test_b', 1, 50, 126, 141, $keys['practice_test_b']['listening'], 67, 76);
}
function seedPracticeTestBStructure(mysqli_stmt $stmt, string $pdfPath, array $keys): array
{
    return seedStructure($stmt, $pdfPath, 'practice_test_b', $keys['practice_test_b']['structure'], 78, 80, 82, 85);
}
function seedPracticeTestBReading(mysqli_stmt $stmt, string $pdfPath, array $keys): array
{
    return seedReading($stmt, $pdfPath, 'practice_test_b', $keys['practice_test_b']['reading'], 86, 107);
}

echo "[2/4] Checking pdftotext availability...\n";
ensurePdftotextAvailable();

echo "[3/4] Extracting answer keys...\n";
$keys = extractAnswerKeys($pdfPath);

echo "[4/4] Seeding reference questions...\n";

$summary = [
    'practice_test_a' => ['listening' => null, 'structure' => null, 'reading' => null],
    'practice_test_b' => ['listening' => null, 'structure' => null, 'reading' => null],
];

echo "\n== Practice Test A ==\n";
$summary['practice_test_a']['listening'] = seedPracticeTestAListening($stmt, $pdfPath, $keys);
$summary['practice_test_a']['structure'] = seedPracticeTestAStructure($stmt, $pdfPath, $keys);
$summary['practice_test_a']['reading'] = seedPracticeTestAReading($stmt, $pdfPath, $keys);

echo "\n== Practice Test B ==\n";
$summary['practice_test_b']['listening'] = seedPracticeTestBListening($stmt, $pdfPath, $keys);
$summary['practice_test_b']['structure'] = seedPracticeTestBStructure($stmt, $pdfPath, $keys);
$summary['practice_test_b']['reading'] = seedPracticeTestBReading($stmt, $pdfPath, $keys);

// Final verification count
$res = $conn->query("SELECT COUNT(*) AS c FROM reference_questions WHERE test_source IN ('practice_test_a','practice_test_b')");
$count = null;
if ($res) {
    $row = $res->fetch_assoc();
    $count = isset($row['c']) ? (int)$row['c'] : null;
}

echo "\nSummary (idempotent upserts):\n";
foreach ($summary as $ts => $sections) {
    foreach ($sections as $sec => $s) {
        $ins = (int)($s['inserted'] ?? 0);
        $upd = (int)($s['updated'] ?? 0);
        $unch = (int)($s['unchanged'] ?? 0);
        echo "- {$ts} {$sec}: inserted={$ins}, updated={$upd}, unchanged={$unch}\n";
    }
}
if ($count !== null) {
    echo "Total rows for practice tests in reference_questions: {$count} (expected 280)\n";
    if ($count !== 280) {
        fwrite(STDERR, "[WARN] Expected 280 rows, got {$count}. Check extraction ranges / duplicates.\n");
    }
}
echo "Done.\n";
