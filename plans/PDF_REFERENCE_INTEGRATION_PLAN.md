# PDF Reference Integration Plan

## Overview
Integrate `itp-practice-test-level-1-volume-3-ebook.pdf` as the reference source for AI question generation. The PDF contains 2 complete TOEFL ITP practice tests with authentic ETS questions that will serve as templates for generating similar questions.

## PDF Content Analysis

### Available Question Types by Section

| Section | Part | Question Count | Description |
|---------|------|----------------|-------------|
| Listening | Part A | 30 per test | Short conversations |
| Listening | Part B | 7 per test | Longer conversations |
| Listening | Part C | 13 per test | Talks/lectures |
| Structure | Structure | 15 per test | Incomplete sentences |
| Structure | Written Expression | 25 per test | Error identification |
| Reading | All | 50 per test | Reading comprehension |

**Total: 140 questions per test × 2 tests = 280 reference questions**

## Implementation Architecture

### Phase 1: Database Schema for Reference Questions

```sql
CREATE TABLE reference_questions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    test_source VARCHAR(50) NOT NULL,           -- 'practice_test_a' or 'practice_test_b'
    section ENUM('listening', 'structure', 'reading') NOT NULL,
    part ENUM('a', 'b', 'c', 'structure', 'written_expression') NOT NULL,
    question_number INT NOT NULL,
    question_text TEXT NOT NULL,
    options JSON,                                -- {"A": "...", "B": "...", "C": "...", "D": "..."}
    correct_answer CHAR(1) NOT NULL,
    passage_text TEXT,                           -- For reading/listening context
    audio_script TEXT,                           -- For listening scripts
    difficulty_level ENUM('easy', 'medium', 'hard') DEFAULT 'medium',
    skill_taxonomy VARCHAR(100),                  -- Grammar point or skill tested
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_section_part (section, part),
    INDEX idx_test_source (test_source)
);
```

### Phase 2: PDF Extraction Strategy

#### Option A: Manual Extraction (Recommended for accuracy)
1. Create admin UI to manually input questions from PDF
2. Use structured form to ensure data quality
3. Validate against answer keys

#### Option B: Semi-Automated Extraction
1. Use PHP PDF libraries (smalot/pdfparser or similar)
2. Extract text content
3. Manual review and correction interface
4. Store in database

### Phase 3: AI Generation Integration

#### Modified Generation Flow

```
┌─────────────────────────────────────────────────────────────────┐
│                    AI Question Generation Flow                   │
├─────────────────────────────────────────────────────────────────┤
│                                                                 │
│  1. User selects section/part                                   │
│           ↓                                                     │
│  2. System retrieves random reference questions (3-5 samples)   │
│           ↓                                                     │
│  3. Build AI prompt with:                                       │
│     - Reference questions as examples                           │
│     - Section-specific instructions                             │
│     - Anti-plagiarism requirements                              │
│           ↓                                                     │
│  4. AI generates new question following patterns                │
│           ↓                                                     │
│  5. Anti-plagiarism check against:                              │
│     - Reference questions database                              │
│     - Existing production questions                             │
│     - Previous drafts                                           │
│           ↓                                                     │
│  6. Quality scoring and save to drafts                          │
│                                                                 │
└─────────────────────────────────────────────────────────────────┘
```

#### AI Prompt Template Enhancement

```php
$referenceExamples = getReferenceQuestions($section, $part, 3);

$prompt = "Generate a TOEFL ITP {$section} question for Part {$part}.

REFERENCE EXAMPLES (for style and format only - DO NOT COPY):
" . formatReferenceExamples($referenceExamples) . "

REQUIREMENTS:
1. Follow the same format and style as reference examples
2. Test similar grammar/skill points
3. Create ORIGINAL content - no copying from references
4. Include 4 options (A, B, C, D)
5. Mark the correct answer
6. Difficulty: {$difficulty}

Generate 1 question now:";
```

### Phase 4: Admin Interface Updates

#### New UI Components

1. **Reference Question Manager** (`admin/reference_questions.php`)
   - List all reference questions
   - Add/edit/delete questions
   - Import from PDF (manual entry form)
   - Filter by section/part

2. **Generation Settings Panel**
   - Select reference source (PDF test A/B)
   - Number of reference examples to use
   - Similarity threshold settings

3. **Bulk Import Interface**
   - Paste questions from PDF
   - Parse and validate
   - Preview before saving

## Implementation Steps

### Step 1: Create Database Table
- [ ] Create migration file `migrations/create_reference_questions.sql`
- [ ] Run migration

### Step 2: Build Reference Question Manager
- [ ] Create `admin/reference_questions.php` - main management page
- [ ] Create `admin/ajax_reference_questions.php` - CRUD operations
- [ ] Add to admin sidebar

### Step 3: Populate Reference Questions
- [ ] Manual entry interface for each section
- [ ] Start with Structure section (easiest to format)
- [ ] Then Reading passages
- [ ] Finally Listening scripts

### Step 4: Update AI Generator
- [ ] Modify `admin/ajax_ai_generator_generate.php`
- [ ] Add reference question retrieval
- [ ] Update prompt templates
- [ ] Add reference to anti-plagiarism check

### Step 5: Testing
- [ ] Test generation with references
- [ ] Verify anti-plagiarism catches copied content
- [ ] Compare quality with/without references

## File Structure

```
├── migrations/
│   └── create_reference_questions.sql      # Database schema
├── admin/
│   ├── reference_questions.php             # Management UI
│   ├── ajax_reference_questions.php        # CRUD handler
│   └── ajax_ai_generator_generate.php      # Modified with references
├── includes/
│   └── ReferenceQuestionHelper.php         # Helper functions
└── plans/
    └── PDF_REFERENCE_INTEGRATION_PLAN.md   # This file
```

## Sample Reference Question Data

### Structure Example
```json
{
  "test_source": "practice_test_a",
  "section": "structure",
  "part": "structure",
  "question_number": 1,
  "question_text": "_____ of classical ballet in the United States began around 1830.",
  "options": {
    "A": "To teach",
    "B": "Is teaching",
    "C": "It was taught",
    "D": "The teaching"
  },
  "correct_answer": "D",
  "skill_taxonomy": "noun_phrase_subject"
}
```

### Listening Part A Example
```json
{
  "test_source": "practice_test_a",
  "section": "listening",
  "part": "a",
  "question_number": 1,
  "question_text": "What does the woman imply?",
  "options": {
    "A": "She lost the man's calculator.",
    "B": "She will lend the man her calculator.",
    "C": "The calculator may be under the man's book.",
    "D": "The man will not have time to find the calculator."
  },
  "correct_answer": "C",
  "audio_script": "(man) Have you seen my calculator? It was right here a minute ago. (woman) Did you look under your book? I'm always losing things that way."
}
```

## Benefits of This Approach

1. **Authentic Patterns**: AI learns from real ETS questions
2. **Consistent Quality**: Reference ensures proper format
3. **Anti-Plagiarism**: Built-in detection against source material
4. **Skill Coverage**: Ensures all grammar points are covered
5. **Difficulty Calibration**: Can match difficulty levels

## Risk Mitigation

| Risk | Mitigation |
|------|------------|
| AI copies reference content | Anti-plagiarism check includes references |
| Incomplete extraction | Manual review interface |
| Format inconsistencies | Validation before save |
| Copyright concerns | Generate NEW content, use only as style guide |

## Next Actions

1. **Immediate**: Create database table for reference questions
2. **Short-term**: Build admin interface for manual entry
3. **Medium-term**: Populate with Structure questions first
4. **Long-term**: Complete all sections and integrate with generator
