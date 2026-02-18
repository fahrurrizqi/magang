## Notepad: Learnings

## 2025-02-17: Traceability Metadata in Draft JSON

### Pattern: Server-Side Allowlist for Section→Table Mapping
- Created `getSectionProductionTable()` private static method
- Implements strict allowlist: structure→soal_structure, reading→soal_reading, listening→soal_listening
- Prevents client-provided section values from being accepted directly
- Throws Exception if section doesn't match allowlist

### Pattern: Safe JSON Mutation in Database
- Decode existing JSON with fallback: `json_decode($draft['question_data'] ?? '{}', true) ?: []`
- Check decoded value is array (defensive against corrupt JSON)
- Mutate by adding nested key: `$existingData['_published'] = $metadata`
- Re-encode with consistent flags: `JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES`
- Prevents data loss of existing question_data keys (passage_text, audio_script, etc.)

### Pattern: Insert ID Validation
- Cast insertId to int and validate > 0 before using
- If insertId <= 0, throw Exception (stops publish and doesn't mark draft published)
- Prevents marking drafts as "published" when DB insert actually failed

### Implementation Details
- Metadata stored under '_published' nested key in question_data JSON
- Includes: section, production_table, production_id (int), published_at (MySQL timestamp string)
- published_at generated server-side: `date('Y-m-d H:i:s')`
- Both draft status AND question_data JSON updated in single UPDATE statement
- Enables safe cleanup/unpublish later via stored production_id reference

## 2025-02-17: Safe Unpublish Helper Implementation

### Pattern: Safe Deletion via Allowlisted Metadata
- `unpublishQuestion()` loads draft (require status='published')
- Extracts `_published` metadata from question_data JSON
- Validates `production_table` against hardcoded allowlist before using in DELETE
- Primary key column is `id_soal` in all production tables (soal_structure, soal_reading, soal_listening)
- Uses prepared statement: `DELETE FROM \`{table}\` WHERE id_soal = ?`
- Backticks around table name prevent SQL injection despite allowlist (defense-in-depth)

### Pattern: Strong Error Messages
- Draft not found: "Draft not found or not in published status (id={$draftId})"
- Missing _published: "Missing _published metadata in question_data"
- Invalid table: "Invalid production_table: {$productionTable}"
- Invalid production_id: "Invalid or missing production_id in _published metadata"
- Delete failed (0 rows): "Production row not found or already deleted (table={table}, id_soal={id})"
- Delete failed (>1 rows): "Unexpected delete result: {n} rows affected (expected 1)"

### Pattern: Exact Affected Row Validation
- Check `$conn->affected_rows === 0` → row already deleted or never existed
- Check `$conn->affected_rows !== 1` → multiple rows deleted (data corruption)
- Only success when exactly 1 row affected
- Prevents silent data loss

### Pattern: JSON Mutation Preserves History
- After deletion, update question_data with `unpublished_at` timestamp
- Stores in `_published.unpublished_at` (alongside published_at, production_id, etc.)
- Enables audit trail: can see when question was unpublished
- Original question_data (question_text, options, passage_text, etc.) preserved

### Pattern: Draft State Transitions
- Requires status='published' for unpublish (safe state check)
- Reverts to status='approved' after unpublish (not pending, not published)
- Clears published_at (nullable column) to show no active publication
- Enables re-publish if needed: draft is back in approved state

### Implementation Safety
- All user input (draftId) validated before use
- No client-controlled identifiers accepted (table names from allowlist only)
- Proper statement preparation and binding
- Exception thrown on any failure (no silent errors)
- Returns bool true only on complete success

## 2025-02-17: Unpublish AJAX Endpoint

### Endpoint Contract
- **Action**: `unpublish`
- **Method**: POST
- **Parameters**: `draft_id` (required, positive integer)
- **Response**: `{ success: true }` on success
- **Error Response**: `{ success: false, error: "..." }` with sanitized error message

### Implementation Pattern
- Add `case 'unpublish': handleUnpublish(); break;` to main switch statement
- Implement `handleUnpublish()` function with docblock
- Validate `draft_id` is positive integer (intval + > 0 check)
- Call `QuestionFactoryHelper::unpublishQuestion($draftId)` 
- Throw Exception on failure (caught by global try-catch)
- Return JSON with success flag on success
- Follows same error handling pattern as other endpoints (publish, approve, reject)

### Key Pattern: Reusing Helper Logic
- Handler delegates to QuestionFactoryHelper method (single responsibility)
- QuestionFactoryHelper handles all business logic (state validation, deletion, audit trail)
- Handler only validates input and formats response
- Consistent with existing handlePublish(), handleApprove(), handleReject() patterns

## 2025-02-17: Unpublish UI Action

### UI Implementation
- Added "Unpublish" button for published drafts in `admin/questions_factory.php`.
- Uses `ajax_questions_factory.php` with `action=unpublish` and `draft_id`.
- Reverts draft status from `published` to `approved` and deletes the production question.
- Button style: `btn-outline-danger` with `bi-cloud-slash` icon.
- Confirmation prompt: "Unpublish draft {id}? This will delete the published question from production."

## 2025-02-17: Bulk Publish Implementation

### Pattern: Bulk Actions in AJAX
- **Backend**: Use a loop in the controller (`ajax_questions_factory.php`) to iterate through IDs.
- **Error Handling**: Inside the loop, use `try-catch` to ensure one failure doesn't stop the whole batch. Collect results in an array.
- **Response**: Return `{ success: true, published: X, failed: Y, results: [...] }` to give detailed feedback.

### Pattern: UI Selection Logic
- **Mixed Selection**: When multiple statuses are selectable (pending + approved), the "Select All" and "Bulk Action" buttons need careful logic.
- **Exclusive Actions**: It's safer to disable "Bulk Approve" if *any* non-pending items are selected, and disable "Bulk Publish" if *any* non-approved items are selected. This prevents accidental state transitions on the wrong items.
- **Data Attributes**: Storing `data-status` on the checkbox makes it easy to filter selection in JS without re-parsing the table row.
