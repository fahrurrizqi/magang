<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

$prompt = $_POST['prompt'] ?? 'general grammar';
$difficulty = $_POST['difficulty'] ?? 'medium';
$jumlah = (int)($_POST['jumlah'] ?? 5);
$instructions = $_POST['instructions'] ?? '';

// Sample TOEFL Written Expression questions with proper HTML format
$sample_questions = [
    [
        'pertanyaan' => 'Each of the students <strong>(A)</strong> <u>have completed</u> their assignments <strong>(B)</strong> <u>before</u> the deadline <strong>(C)</strong> <u>was announced</u> by <strong>(D)</strong> <u>the professor</u>.',
        'jawaban' => 'A',
        'penjelasan' => '"Each" adalah singular, sehingga seharusnya menggunakan "has completed" bukan "have completed".'
    ],
    [
        'pertanyaan' => 'The committee <strong>(A)</strong> <u>are discussing</u> the proposal <strong>(B)</strong> <u>that was submitted</u> <strong>(C)</strong> <u>last week</u> by <strong>(D)</strong> <u>the research team</u>.',
        'jawaban' => 'A',
        'penjelasan' => '"Committee" adalah collective noun yang diperlakukan sebagai singular, sehingga seharusnya "is discussing".'
    ],
    [
        'pertanyaan' => 'Neither the manager <strong>(A)</strong> <u>nor his assistants</u> <strong>(B)</strong> <u>was able</u> to <strong>(C)</strong> <u>solve</u> the problem <strong>(D)</strong> <u>effectively</u>.',
        'jawaban' => 'B',
        'penjelasan' => 'Dalam konstruksi "neither...nor", verb harus sesuai dengan subjek terdekat. "assistants" adalah plural, jadi seharusnya "were able".'
    ],
    [
        'pertanyaan' => 'The book <strong>(A)</strong> <u>which</u> I borrowed <strong>(B)</strong> <u>from the library</u> <strong>(C)</strong> <u>are</u> very <strong>(D)</strong> <u>informative</u>.',
        'jawaban' => 'C',
        'penjelasan' => '"Book" adalah singular, sehingga seharusnya menggunakan "is" bukan "are".'
    ],
    [
        'pertanyaan' => 'Despite <strong>(A)</strong> <u>of the heavy rain</u>, the outdoor concert <strong>(B)</strong> <u>was held</u> <strong>(C)</strong> <u>as scheduled</u> <strong>(D)</strong> <u>yesterday evening</u>.',
        'jawaban' => 'A',
        'penjelasan' => '"Despite" tidak memerlukan preposisi "of". Seharusnya "Despite the heavy rain" atau "In spite of the heavy rain".'
    ],
    [
        'pertanyaan' => 'The students <strong>(A)</strong> <u>who</u> <strong>(B)</strong> <u>studies hard</u> usually <strong>(C)</strong> <u>achieve</u> better <strong>(D)</strong> <u>results</u>.',
        'jawaban' => 'B',
        'penjelasan' => '"Students" adalah plural, sehingga seharusnya "study hard" bukan "studies hard".'
    ],
    [
        'pertanyaan' => 'If I <strong>(A)</strong> <u>would have</u> more time, I <strong>(B)</strong> <u>would visit</u> <strong>(C)</strong> <u>all the museums</u> <strong>(D)</strong> <u>in the city</u>.',
        'jawaban' => 'A',
        'penjelasan' => 'Dalam conditional sentence type 2, seharusnya "If I had" bukan "If I would have".'
    ],
    [
        'pertanyaan' => 'The professor <strong>(A)</strong> <u>explained</u> the theory <strong>(B)</strong> <u>so clear</u> that <strong>(C)</strong> <u>everyone understood</u> <strong>(D)</strong> <u>the concept</u>.',
        'jawaban' => 'B',
        'penjelasan' => 'Seharusnya menggunakan adverb "clearly" untuk memodifikasi verb "explained", bukan adjective "clear".'
    ],
    [
        'pertanyaan' => 'Between <strong>(A)</strong> <u>you and I</u>, this project <strong>(B)</strong> <u>requires</u> <strong>(C)</strong> <u>more attention</u> than <strong>(D)</strong> <u>we initially thought</u>.',
        'jawaban' => 'A',
        'penjelasan' => 'Setelah preposisi "between", seharusnya menggunakan object pronoun "me", jadi "between you and me".'
    ],
    [
        'pertanyaan' => 'The data <strong>(A)</strong> <u>shows</u> that <strong>(B)</strong> <u>most students</u> prefer <strong>(C)</strong> <u>online learning</u> <strong>(D)</strong> <u>to traditional methods</u>.',
        'jawaban' => 'A',
        'penjelasan' => '"Data" adalah plural form, sehingga seharusnya "show" bukan "shows".'
    ]
];

$selected_questions = [];
for ($i = 0; $i < min($jumlah, count($sample_questions)); $i++) {
    $selected_questions[] = $sample_questions[$i];
}

// If more questions requested than available samples, repeat some
if ($jumlah > count($sample_questions)) {
    $remaining = $jumlah - count($sample_questions);
    for ($i = 0; $i < $remaining; $i++) {
        $index = $i % count($sample_questions);
        $question = $sample_questions[$index];
        $question['pertanyaan'] = str_replace('Question', 'Question (Repeated)', $question['pertanyaan']);
        $selected_questions[] = $question;
    }
}

echo json_encode(['success' => true, 'soal' => $selected_questions]);