I will fix the display issue where HTML tags (like `<u>`) are being shown as text instead of being rendered.

### The Fix
The issue is caused by the `htmlspecialchars()` function escaping the HTML tags, and `substr()` potentially cutting tags in half. I will remove both functions for the **Question** column in the **Detailed Answers** tables.

### Plan
1.  **Modify `admin/view_result.php`**:
    -   Locate the display logic for **Listening**, **Structure**, and **Reading** questions.
    -   Replace `echo substr(htmlspecialchars($answer['pertanyaan']), 0, 50); ?>...` with `echo $answer['pertanyaan']; ?>`.
    -   This change will allow the browser to render the underlines (`<u>`) and other formatting properly, and show the full question text instead of a truncated version.

This ensures that "Part B" questions in the Structure section (and any formatted questions in other sections) appear in the proper TOEFL ITP format with underlined segments.