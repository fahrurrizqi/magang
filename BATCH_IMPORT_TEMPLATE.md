# TOEFL ITP Batch Question Import Template

## EXCEL/CSV FORMAT

Use this template to quickly create multiple questions at once, then import them via admin interface.

### Column Headers:
```
section | part | audio_id | passage_id | question | option_a | option_b | option_c | option_d | correct_answer | difficulty | question_type | toefl_compliant
```

### Example Rows:

#### Listening Part A Examples:
```csv
listening,A,1,,What will the woman probably do?,Buy a parking permit,Drive less often,Take public transportation,Complain to administration,C,medium,will_do,1
listening,A,2,,What does the man imply?,The book isn't overdue,The fine will increase,The library is closed,She should keep the book,B,medium,implication,1
listening,A,3,,What does the woman suggest the man do?,Drop chemistry class,Talk to Professor Smith,Look for another section,Change his major,C,medium,suggestion,1
```

#### Reading Examples:
```csv
reading,,,1,What is the main topic of this passage?,Migration from Siberia,Techniques for hunting,The prehistory of humans,Relationship between man and mammoth,D,medium,main_idea,1
reading,,,1,The word 'implements' in line 3 is closest in meaning to,Tools,Ornaments,Houses,Carvings,A,easy,vocabulary,1
reading,,,1,It can be inferred that when humans crossed into the New World they,had previously hunted mammoths,had never seen mammoths,brought mammoths with them,soon learned to use dogs,A,hard,inference,1
```

---

## BULK INSERT SQL

### For Listening Questions:

```sql
INSERT INTO soal_listening 
(id_audio, pertanyaan, opsi_a, opsi_b, opsi_c, opsi_d, jawaban_benar, difficulty, question_type, toefl_compliant)
VALUES
-- Part A Questions (1 per audio)
(1, 'What will the woman probably do?', 'Buy a parking permit', 'Drive less often', 'Take public transportation', 'Complain to administration', 'C', 'medium', 'will_do', 1),
(2, 'What does the man imply?', 'The book isn''t overdue', 'The fine will increase', 'The library is closed', 'She should keep the book', 'B', 'medium', 'implication', 1),
(3, 'What does the woman suggest the man do?', 'Drop chemistry class', 'Talk to Professor Smith', 'Look for another section', 'Change his major', 'C', 'medium', 'suggestion', 1),
(4, 'What does the man mean?', 'The essay is due Friday', 'The deadline was extended', 'There is no holiday', 'Professor Lee is absent', 'B', 'medium', 'inference', 1),
(5, 'What will the speakers probably do?', 'Eat in the cafeteria', 'Skip lunch', 'Order pizza quickly', 'Go to class early', 'C', 'easy', 'will_do', 1),
(6, 'What does the man mean?', 'The gym is too expensive', 'Student ID is required', 'She can save money', 'He will join with her', 'C', 'medium', 'inference', 1),
(7, 'What is the woman''s problem?', 'She doesn''t need to study', 'She has a work conflict', 'She failed the exam', 'She can''t find the group', 'B', 'medium', 'detail', 1),
(8, 'According to the man, when is the lab closed?', 'Saturdays only', 'After 6 PM Saturday', 'All day Sunday', 'Every weekend', 'C', 'easy', 'detail', 1),
(9, 'What does the woman imply?', 'She doesn''t like tennis', 'She''s busy this afternoon', 'The weather is bad', 'She prefers indoor sports', 'C', 'medium', 'implication', 1),
(10, 'What does the man suggest?', 'Buy new textbooks', 'Share books with others', 'Purchase used books', 'Order online', 'C', 'medium', 'suggestion', 1);
```

### For Reading Questions:

```sql
INSERT INTO soal_reading
(id_teks, pertanyaan, opsi_a, opsi_b, opsi_c, opsi_d, jawaban_benar, difficulty, question_type, question_order, toefl_compliant)
VALUES
-- Passage 1: Mammoths (10 questions)
(1, 'With which of the following is the passage primarily concerned?', 'Migration from Siberia to Alaska', 'Techniques used to hunt mammoths', 'The prehistory of humans', 'The relationship between man and mammoth', 'D', 'medium', 'main_idea', 1, 1),
(1, 'The word "implements" in line 3 is closest in meaning to', 'Tools', 'Ornaments', 'Houses', 'Carvings', 'A', 'easy', 'vocabulary', 2, 1),
(1, 'The phrase "these early migrants" in line 5 refers to', 'Mammoths', 'Humans', 'Dogs', 'Mastodons', 'B', 'easy', 'reference', 3, 1),
(1, 'Where were the imperial mammoths the dominant type?', 'In Alaska', 'In central North America', 'In southern North America', 'In South America', 'C', 'medium', 'detail', 4, 1),
(1, 'It can be inferred that when humans crossed into the New World they', 'had previously hunted mammoths in Siberia', 'had never seen mammoths before', 'brought mammoths with them', 'soon learned to use dogs', 'A', 'hard', 'inference', 5, 1),
(1, 'Which of the following could best substitute for the word "remains"?', 'Bones', 'Drawings', 'Footprints', 'Spear points', 'A', 'easy', 'vocabulary', 6, 1),
(1, 'The word "seemingly" in line 16 is closest in meaning to', 'tremendously', 'apparently', 'formerly', 'obviously', 'B', 'medium', 'vocabulary', 7, 1),
(1, 'The passage supports which conclusion about mammoths?', 'Humans hunted them to extinction', 'Freezing temperatures destroyed their food', 'The cause of extinction is unknown', 'Competition with mastodons caused extinction', 'C', 'hard', 'inference', 8, 1),
(1, 'The word "cunning" in line 17 is closest in meaning to', 'clever', 'determined', 'efficient', 'cautious', 'A', 'medium', 'vocabulary', 9, 1),
(1, 'Which of the following is NOT true about prehistoric humans?', 'They were relatively few in number', 'They knew how to use bows and arrows', 'They were concentrated in a small area', 'They were skilled hunters', 'C', 'medium', 'negative', 10, 1);
```

---

## PHP IMPORT SCRIPT

Save as: `admin/import_questions_csv.php`

```php
<?php
session_start();
require_once '../includes/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['csv_file'])) {
    $file = $_FILES['csv_file']['tmp_name'];
    
    if (($handle = fopen($file, 'r')) !== FALSE) {
        // Skip header row
        fgetcsv($handle);
        
        $imported = 0;
        $errors = [];
        
        while (($data = fgetcsv($handle)) !== FALSE) {
            $section = $data[0];
            
            try {
                if ($section == 'listening') {
                    $stmt = $conn->prepare("
                        INSERT INTO soal_listening 
                        (id_audio, pertanyaan, opsi_a, opsi_b, opsi_c, opsi_d, 
                         jawaban_benar, difficulty, question_type, toefl_compliant)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->bind_param("isssssssss", 
                        $data[2], $data[4], $data[5], $data[6], 
                        $data[7], $data[8], $data[9], $data[10], 
                        $data[11], $data[12]
                    );
                } else if ($section == 'reading') {
                    $stmt = $conn->prepare("
                        INSERT INTO soal_reading 
                        (id_teks, pertanyaan, opsi_a, opsi_b, opsi_c, opsi_d, 
                         jawaban_benar, difficulty, question_type, question_order, toefl_compliant)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->bind_param("issssssssis", 
                        $data[3], $data[4], $data[5], $data[6], 
                        $data[7], $data[8], $data[9], $data[10], 
                        $data[11], $question_order, $data[12]
                    );
                    $question_order = 1; // You'd track this properly in real implementation
                }
                
                if ($stmt->execute()) {
                    $imported++;
                } else {
                    $errors[] = "Row error: " . $stmt->error;
                }
            } catch (Exception $e) {
                $errors[] = "Exception: " . $e->getMessage();
            }
        }
        
        fclose($handle);
        
        echo "<div class='alert alert-success'>Successfully imported $imported questions!</div>";
        if (!empty($errors)) {
            echo "<div class='alert alert-warning'>Errors: " . implode('<br>', $errors) . "</div>";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Batch Import Questions</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <h2>Batch Import TOEFL Questions from CSV</h2>
        
        <div class="card mt-4">
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label class="form-label">Upload CSV File</label>
                        <input type="file" name="csv_file" class="form-control" accept=".csv" required>
                        <small class="text-muted">Use the template format provided in documentation</small>
                    </div>
                    <button type="submit" class="btn btn-primary">Import Questions</button>
                    <a href="BATCH_IMPORT_TEMPLATE.csv" class="btn btn-secondary">Download Template</a>
                </form>
            </div>
        </div>
        
        <div class="alert alert-info mt-4">
            <h5>CSV Format:</h5>
            <code>section,part,audio_id,passage_id,question,option_a,option_b,option_c,option_d,correct_answer,difficulty,question_type,toefl_compliant</code>
        </div>
    </div>
</body>
</html>
```

---

## VALIDATION CHECKLIST

Before importing, verify each row:

- [ ] **Question follows TOEFL template**
- [ ] **Options are SHORT** (max 7 words for listening)
- [ ] **Exactly one correct answer**
- [ ] **All options parallel structure**
- [ ] **toefl_compliant = 1**
- [ ] **audio_id or passage_id exists** in database

---

## QUICK COMMANDS

### Count imported TOEFL-compliant questions:
```sql
SELECT 
    'Listening' as section, 
    COUNT(*) as total_compliant 
FROM soal_listening 
WHERE toefl_compliant = 1

UNION ALL

SELECT 
    'Structure' as section, 
    COUNT(*) as total_compliant 
FROM soal_structure 
WHERE toefl_compliant = 1

UNION ALL

SELECT 
    'Reading' as section, 
    COUNT(*) as total_compliant 
FROM soal_reading 
WHERE toefl_compliant = 1;
```

### Mark all questions in a range as compliant:
```sql
-- Mark questions 1-10 as compliant
UPDATE soal_listening 
SET toefl_compliant = 1 
WHERE id_soal BETWEEN 1 AND 10;
```

### Find questions with options too long:
```sql
SELECT id_soal, pertanyaan, 
    LENGTH(opsi_a) - LENGTH(REPLACE(opsi_a, ' ', '')) + 1 as words_a,
    LENGTH(opsi_b) - LENGTH(REPLACE(opsi_b, ' ', '')) + 1 as words_b,
    LENGTH(opsi_c) - LENGTH(REPLACE(opsi_c, ' ', '')) + 1 as words_c,
    LENGTH(opsi_d) - LENGTH(REPLACE(opsi_d, ' ', '')) + 1 as words_d
FROM soal_listening
HAVING words_a > 7 OR words_b > 7 OR words_c > 7 OR words_d > 7;
```

---

## TIPS FOR BULK CREATION

1. **Use spreadsheet software** (Excel, Google Sheets)
2. **One row = one question**
3. **Export as CSV** (comma-separated)
4. **Test with 5-10 rows first** before bulk import
5. **Verify in database** after import
6. **Check compliance dashboard** for statistics
