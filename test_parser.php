<?php
$str1 = "The Renaissance, a period (A) of profound cultural (B) transformation, was characterized (C) by a renewed interest on (D) classical antiquity.";
$str2 = "The <u>amount</u> of students <u>who attended</u> the lecture <u>were</u> <u>surprisingly high</u>.";
$str3 = "Some (A) species of birds (B) migrate thousands (C) of miles each year (D).";

function normalizePbtStructure($text) {
    // If it already has <u> tags, it's mostly in standard format and maybe we don't need to touch it
    // Wait, some might just say <u>word</u> WITHOUT the (A). 
    // In TOEFL ITP, it's better if we just do: `<u>word</u>` without the (A) in the text itself, since the options are A, B, C, D below.
    
    // First, let's normalize the case where the text has "word (A)" or "word (A )"
    // Regex matches one or more words right before a letter in parentheses.
    // Actually, the database already has the exact option strings!
    // But since we only have the question text and we want to just format it nicely:
    
    // Case 1: "word (A)" -> "<u>word</u>"
    // We can just rely on the existing <u> tags if present.
    // If not present, we find the (A), (B), (C), (D) and underline the word before it.
    
    // Replace "word (X)" with "<u>word</u>"
    // Match any non-space characters followed by optional spaces and (A), (B), (C), or (D)
    // Actually, sometimes it's multiple words like "was characterized (C)"
    // Using the option strings is safer!
}

function formatWithOptionStrings($text, $a, $b, $c, $d) {
    // 1. If the string already contains <u> tags, it's likely already formatted.
    $alreadyFormatted = strpos($text, '<u>') !== false;
    
    if (!$alreadyFormatted) {
        // Strip (A), (B), etc just in case they are there
        $cleanText = preg_replace('/\s*\([A-D]\)\s*/i', ' ', $text);
        
        // Sometimes the maker put "word(A)" without space. 
        $cleanText = preg_replace('/\([A-D]\)/i', '', $cleanText);
        $cleanText = preg_replace('/\s+/', ' ', $cleanText);
        $cleanText = trim($cleanText);

        // Now we have a clean text. We need to replace the first occurrence of $a, $b, etc.
        // Wait, what if they don't appear in order? Or what if "on" matches part of "profound"?
        // We must match whole words.
        
        $options = [$a, $b, $c, $d];
        foreach ($options as $opt) {
            $opt = trim($opt);
            if (empty($opt)) continue;
            
            // Whole word replacement, only first occurrence
            // Using \b word boundaries
            $escaped = preg_quote($opt, '/');
            $cleanText = preg_replace('/\b' . $escaped . '\b/', '<u>$0</u>', $cleanText, 1);
        }
        return $cleanText;
    } else {
        // Already has <u> tags, just ensure we remove spurious (A) (B) if any are left over
        $cleanText = preg_replace('/\s*\([A-D]\)\s*/i', ' ', $text);
        $cleanText = preg_replace('/\([A-D]\)/i', '', $cleanText);
        return preg_replace('/\s+/', ' ', $cleanText);
    }
}

echo "STR 1:\n";
echo "Before: $str1\n";
echo "After: " . formatWithOptionStrings($str1, "a period", "cultural", "was characterized", "on") . "\n\n";

echo "STR 2:\n";
echo "Before: $str2\n";
echo "After: " . formatWithOptionStrings($str2, "amount", "who attended", "were", "surprisingly high") . "\n\n";

?>
