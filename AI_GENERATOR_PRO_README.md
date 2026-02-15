# AI Generator Pro - Documentation

**Version**: 1.0.0  
**Date**: 2026-02-15  
**Author**: AI Generator Pro Development Team

---

## Table of Contents

1. [Feature Overview](#1-feature-overview)
2. [Installation Instructions](#2-installation-instructions)
3. [Usage Guide](#3-usage-guide)
4. [API Reference](#4-api-reference)
5. [Anti-Plagiarism System](#5-anti-plagiarism-system)
6. [Troubleshooting](#6-troubleshooting)

---

## 1. Feature Overview

AI Generator Pro is an advanced AI-powered question generation system for TOEFL ITP tests. It provides a unified interface for generating, reviewing, and importing high-quality questions across all three test sections.

### Key Features

| Feature | Description |
|---------|-------------|
| **Multi-Provider AI** | Support for OpenAI, Gemini, Groq, and OpenRouter APIs |
| **Draft System** | Questions saved to draft table before import for review |
| **Anti-Plagiarism** | Two-tier detection: Word Span + Jaccard Trigram Similarity |
| **Quality Scoring** | Originality, Difficulty, and Fidelity scores (0-100) |
| **Fingerprinting** | SHA256 hash for duplicate detection |
| **Context-Aware** | Uses passage/transcript content for question generation |
| **Status Tracking** | Draft, Imported, and Discarded states |

### Supported Sections

- **Structure & Written Expression**
  - Part A: Structure (sentence completion)
  - Part B: Written Expression (error identification)

- **Reading Comprehension**
  - Context-based questions from reading passages

- **Listening Comprehension**
  - Context-based questions from audio transcripts

---

## 2. Installation Instructions

### Prerequisites

- PHP 7.4+ with mysqli extension
- MySQL 5.7+ or MariaDB 10.3+
- Web server (Apache/Nginx)
- Active AI API key (OpenAI, Gemini, Groq, or OpenRouter)

### Step 1: Run Database Migration

**IMPORTANT**: Run the migration BEFORE using the AI Generator Pro feature.

1. Log in to the Admin Panel
2. Navigate to `admin/run_ai_drafts_migration.php`
3. Click "Run Migration" to create the `ai_question_drafts` table

Alternatively, run the SQL directly:

```sql
-- Run this SQL in your database management tool
SOURCE migrations/create_ai_question_drafts.sql;

-- Or manually execute:
CREATE TABLE IF NOT EXISTS ai_question_drafts (
    id INT NOT NULL AUTO_INCREMENT,
    section ENUM('structure', 'reading', 'listening') NOT NULL,
    part VARCHAR(10) NOT NULL DEFAULT 'default',
    question_data JSON NOT NULL,
    context_id INT NULL,
    fingerprint VARCHAR(64) NOT NULL,
    originality_score DECIMAL(5,2) NULL,
    difficulty_score DECIMAL(5,2) NULL,
    fidelity_score DECIMAL(5,2) NULL,
    plagiarism_flags JSON NULL,
    ai_provider VARCHAR(50) NULL,
    model_used VARCHAR(100) NULL,
    created_by INT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    imported_at TIMESTAMP NULL,
    status ENUM('draft', 'imported', 'discarded') NOT NULL DEFAULT 'draft',
    PRIMARY KEY (id),
    KEY idx_section_part (section, part),
    KEY idx_fingerprint (fingerprint),
    KEY idx_status (status),
    KEY idx_created_by (created_by),
    KEY idx_context_id (context_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
```

### Step 2: Configure AI API

1. Log in to Admin Panel
2. Navigate to **Settings** or **AI API Settings**
3. Configure your preferred AI provider:
   - Enter API Key
   - Select Model (e.g., gpt-4, gemini-pro, llama3-70b)
   - Set as Active API

### Step 3: Verify Installation

1. Navigate to `admin/test_ai_generator_pro.php`
2. Verify all tests pass
3. If any tests fail, review the troubleshooting section

---

## 3. Usage Guide

### Accessing AI Generator Pro

1. Log in to Admin Panel (`admin/login.php`)
2. Navigate to **AI Generator Pro** in the sidebar
3. Or directly access `admin/ai_generator_itp.php`

### Generating Questions

#### Step 1: Select Section

Choose the test section:
- **Structure & Written Expression**: Grammar-focused questions
- **Reading Comprehension**: Passage-based questions
- **Listening Comprehension**: Audio transcript-based questions

#### Step 2: Select Part (Structure Only)

For Structure section, select:
- **Part A**: Structure questions (sentence completion)
- **Part B**: Written Expression questions (error identification)

#### Step 3: Select Context (Reading/Listening Only)

For Reading or Listening sections:
- Select a reading passage from the dropdown
- Or select an audio file with transcript

#### Step 4: Configure Generation

| Setting | Description | Range |
|---------|-------------|-------|
| **Count** | Number of questions to generate | 1-50 |
| **Difficulty** | Target difficulty level | Easy/Medium/Hard |
| **Example Text** | Sample question format (optional) | Free text |
| **Instructions** | Additional AI instructions | Free text |

#### Step 5: Generate

Click **Generate Questions** button. The system will:
1. Validate inputs
2. Fetch context (if applicable)
3. Call AI API with optimized prompts
4. Run plagiarism checks
5. Save to draft table with scores
6. Display results in the draft table

### Reviewing Drafts

The draft table displays:
- **Checkbox**: For bulk selection
- **Question**: Preview of question text
- **Options**: Answer choices (A, B, C, D)
- **Answer**: Correct answer indicator
- **Scores**: Originality, Difficulty, Fidelity
- **Plagiarism**: Warning indicator if flagged

### Importing Questions

1. Select drafts using checkboxes
2. Click **Import Selected** button
3. Questions are moved to production tables
4. Draft status changes to "imported"

### Discarding Questions

1. Select drafts using checkboxes
2. Click **Discard Selected** button
3. Draft status changes to "discarded"
4. Questions remain in database for audit purposes

---

## 4. API Reference

### AJAX Handlers

All AJAX handlers are located in `admin/` directory and accept POST requests with JSON responses.

#### ajax_ai_generator_generate.php

**Purpose**: Generate new questions and save to draft table

**Request**:
```
POST admin/ajax_ai_generator_generate.php
Content-Type: application/x-www-form-urlencoded

section=structure&part=A&count=5&context_id=null
```

**Parameters**:
| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| section | string | Yes | 'structure', 'reading', or 'listening' |
| part | string | No | 'A' or 'B' for structure, 'default' for others |
| count | int | Yes | Number of questions (1-50) |
| context_id | int | No | ID of passage (reading) or audio (listening) |
| difficulty | string | No | 'easy', 'medium', or 'hard' |
| example_text | string | No | Sample question format |
| instructions | string | No | Additional AI instructions |

**Response**:
```json
{
    "success": true,
    "draft_ids": [1, 2, 3, 4, 5],
    "plagiarism_warnings": [],
    "quality_scores": {
        "avg_originality": 85.5,
        "avg_difficulty": 72.3,
        "avg_fidelity": 88.0
    },
    "message": "Generated 5 questions successfully"
}
```

---

#### ajax_ai_generator_list.php

**Purpose**: List drafts with optional filtering

**Request**:
```
POST admin/ajax_ai_generator_list.php
Content-Type: application/x-www-form-urlencoded

section=structure&status=draft
```

**Parameters**:
| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| section | string | No | Filter by section |
| part | string | No | Filter by part |
| status | string | No | Filter by status ('draft', 'imported', 'discarded') |
| context_id | int | No | Filter by context ID |

**Response**:
```json
{
    "success": true,
    "drafts": [
        {
            "id": 1,
            "section": "structure",
            "part": "A",
            "question_data": {
                "question": "The manager decided ____ the meeting until next week.",
                "option_a": "to postpone",
                "option_b": "postponing",
                "option_c": "to postponing",
                "option_d": "postpone",
                "correct_answer": "A"
            },
            "originality_score": 92.50,
            "difficulty_score": 65.00,
            "fidelity_score": 88.00,
            "status": "draft",
            "created_at": "2026-02-15 10:30:00"
        }
    ],
    "total": 1
}
```

---

#### ajax_ai_generator_import.php

**Purpose**: Import selected drafts to production tables

**Request**:
```
POST admin/ajax_ai_generator_import.php
Content-Type: application/x-www-form-urlencoded

mode=selected&draft_ids[]=1&draft_ids[]=2
```

**Parameters**:
| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| mode | string | Yes | 'selected' or 'all' |
| draft_ids | array | Conditional | Array of draft IDs (required if mode='selected') |
| section | string | Conditional | Filter by section (required if mode='all') |
| part | string | No | Filter by part (for mode='all') |

**Response**:
```json
{
    "success": true,
    "imported_count": 2,
    "imported_ids": [1, 2],
    "errors": [],
    "message": "Successfully imported 2 questions"
}
```

---

#### ajax_ai_generator_discard.php

**Purpose**: Mark drafts as discarded

**Request**:
```
POST admin/ajax_ai_generator_discard.php
Content-Type: application/x-www-form-urlencoded

draft_ids[]=3&draft_ids[]=4
```

**Parameters**:
| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| draft_ids | array | Yes | Array of draft IDs to discard |

**Response**:
```json
{
    "success": true,
    "discarded_count": 2,
    "message": "Successfully discarded 2 drafts"
}
```

---

#### ajax_ai_generator_preview.php

**Purpose**: Get detailed preview of a single draft

**Request**:
```
POST admin/ajax_ai_generator_preview.php
Content-Type: application/x-www-form-urlencoded

draft_id=1
```

**Parameters**:
| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| draft_id | int | Yes | Draft ID to preview |

**Response**:
```json
{
    "success": true,
    "draft": {
        "id": 1,
        "section": "structure",
        "part": "A",
        "question_data": {
            "question": "The manager decided ____ the meeting until next week.",
            "option_a": "to postpone",
            "option_b": "postponing",
            "option_c": "to postponing",
            "option_d": "postpone",
            "correct_answer": "A",
            "explanation": "The verb 'decide' is followed by infinitive 'to + verb'."
        },
        "originality_score": 92.50,
        "difficulty_score": 65.00,
        "fidelity_score": 88.00,
        "plagiarism_flags": {
            "word_span_matches": [],
            "jaccard_similarity": 7.5
        },
        "ai_provider": "OpenAI",
        "model_used": "gpt-4",
        "created_at": "2026-02-15 10:30:00"
    }
}
```

---

## 5. Anti-Plagiarism System

### Overview

AI Generator Pro implements a two-tier plagiarism detection system to ensure question originality.

### Tier 1: Word Span Detection

**Purpose**: Detect verbatim copying of phrases

**Algorithm**:
1. Normalize text (lowercase, remove punctuation, collapse whitespace)
2. Build index of 10-word sequences
3. Compare new question against existing questions
4. Any matching 10-word sequence triggers a flag

**Threshold**: Any match = Skip question

**Example**:
```
Existing: "The quick brown fox jumps over the lazy dog in the forest"
New:      "The quick brown fox jumps over the lazy dog in the park"
           ^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^
           10-word match detected!
```

### Tier 2: Jaccard Trigram Similarity

**Purpose**: Detect paraphrasing plagiarism

**Algorithm**:
1. Generate word trigrams from normalized text
2. Calculate Jaccard similarity coefficient
3. Formula: J(A,B) = |A intersection B| / |A union B|

**Threshold**: >= 35% similarity = Skip question

**Example**:
```
Text A: "The manager decided to postpone the meeting"
Trigrams: ["the manager decided", "manager decided to", "decided to postpone", "to postpone the", "postpone the meeting"]

Text B: "The manager decided to delay the meeting"
Trigrams: ["the manager decided", "manager decided to", "decided to delay", "to delay the", "delay the meeting"]

Similarity: 2/8 = 25% (PASS - below threshold)
```

### Quality Scores

Each generated question receives three quality scores:

| Score | Range | Calculation |
|-------|-------|-------------|
| **Originality** | 0-100 | 100 - (Jaccard overlap × 100) - (Span matches × 10) |
| **Difficulty** | 0-100 | Based on word count, option length, vocabulary complexity |
| **Fidelity** | 0-100 | Context relevance estimate based on keyword overlap |

**Interpretation**:
- **Originality > 80**: Highly original question
- **Originality < 50**: Potentially plagiarized, review recommended
- **Difficulty > 70**: Challenging question for advanced students
- **Fidelity > 80**: Strong connection to source context

---

## 6. Troubleshooting

### Common Issues

#### "No active AI API configured"

**Cause**: AI API not set up in settings

**Solution**:
1. Navigate to Admin Panel > Settings
2. Configure an AI API provider
3. Set it as the active API

---

#### "ai_question_drafts table not found"

**Cause**: Migration not run

**Solution**:
1. Navigate to `admin/run_ai_drafts_migration.php`
2. Click "Run Migration"
3. Verify table creation in database

---

#### "API key or model not configured"

**Cause**: Incomplete API configuration

**Solution**:
1. Check API settings in Admin Panel
2. Ensure both API key and model are filled
3. Save settings and retry

---

#### "Unauthorized" error in AJAX calls

**Cause**: Session expired or not logged in as admin

**Solution**:
1. Log out and log back in as admin
2. Clear browser cache
3. Ensure you're accessing via `admin/` directory

---

#### Questions not appearing in draft table

**Cause**: Plagiarism check may be filtering all questions

**Solution**:
1. Check plagiarism_warnings in response
2. Try different example text or instructions
3. Verify context content is unique

---

#### Import fails with "Column not found"

**Cause**: Production table schema mismatch

**Solution**:
1. Verify production tables exist (soal_structure, soal_reading, soal_listening)
2. Check table structure matches expected columns
3. Run any pending migrations

---

### Debug Mode

To enable debug logging:

1. Edit `includes/config.php`
2. Add: `define('AI_DEBUG', true);`
3. Check `logs/` directory for debug output

---

### Test Page

Run integration tests at:
```
admin/test_ai_generator_pro.php
```

This page verifies:
- Database table structure
- AntiPlagiarismHelper functions
- AJAX handler existence and format
- UI file accessibility

---

## File Reference

| File | Purpose |
|------|---------|
| `admin/ai_generator_itp.php` | Main UI for AI Generator Pro |
| `admin/ajax_ai_generator_generate.php` | Generate questions handler |
| `admin/ajax_ai_generator_list.php` | List drafts handler |
| `admin/ajax_ai_generator_import.php` | Import drafts handler |
| `admin/ajax_ai_generator_discard.php` | Discard drafts handler |
| `admin/ajax_ai_generator_preview.php` | Preview draft handler |
| `admin/run_ai_drafts_migration.php` | Migration runner script |
| `admin/test_ai_generator_pro.php` | Integration test page |
| `includes/AntiPlagiarismHelper.php` | Plagiarism detection functions |
| `migrations/create_ai_question_drafts.sql` | Database migration SQL |

---

## Support

For issues or feature requests:
- Create an issue in the project repository
- Contact system administrator

---

**AI Generator Pro** - Advanced AI-powered question generation for TOEFL ITP