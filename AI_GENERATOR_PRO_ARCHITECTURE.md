# AI Generator Pro - Dokumentasi Arsitektur

**Versi**: 1.0.0  
**Terakhir diperbarui**: 2026-02-15  
**Penulis**: Tim Pengembang OSGLI

---

## Daftar Isi

1. [Gambaran Umum](#1-gambaran-umum)
2. [Arsitektur Sistem](#2-arsitektur-sistem)
3. [Komponen Utama](#3-komponen-utama)
4. [Alur Kerja Lengkap](#4-alur-kerja-lengkap)
5. [Struktur Database](#5-struktur-database)
6. [Integrasi AI Provider](#6-integrasi-ai-provider)
7. [Sistem Scoring & Anti-Plagiarism](#7-sistem-scoring--anti-plagiarism)
8. [Mapping Ujian ke Tabel Database](#8-mapping-ujian-ke-tabel-database)
9. [Frontend JavaScript](#9-frontend-javascript)
10. [Keamanan](#10-keamanan)
11. [Pengembangan Lanjutan](#11-pengembangan-lanjutan)
12. [Lampiran](#12-lampiran)

---

## 1. Gambaran Umum

**AI Generator Pro** adalah sistem generasi soal berbasis AI yang mendukung tiga jenis ujian standar:

| Ujian | Deskripsi |
|-------|-----------|
| **TOEFL ITP** | Test of English as a Foreign Language - Institutional Testing Program |
| **TOEFL iBT** | Internet-based Test dengan fitur Speaking dan Writing |
| **TOEIC** | Test of English for International Communication |

### Fitur Utama

- **Multi-Provider AI**: Mendukung OpenAI, Gemini, Groq, dan OpenRouter
- **Draft System**: Soal di-generate ke tabel draft sebelum di-import ke production
- **Anti-Plagiarism**: Deteksi plagiarisme menggunakan Word Span Detection dan Jaccard Trigram
- **Schema-Adaptive**: Mendeteksi kolom tabel secara dinamis untuk kompatibilitas database
- **Context-Aware**: Menggunakan konten passage/audio untuk soal Reading/Listening

---

## 2. Arsitektur Sistem

```
┌─────────────────────────────────────────────────────────────────────────────┐
│                              FRONTEND LAYER                                  │
│  ┌─────────────────────────────────────────────────────────────────────┐   │
│  │                    ai_generator_pro.php (491 lines)                  │   │
│  │  - Session Guard (Admin Only)                                        │   │
│  │  - Schema Detection (SHOW COLUMNS)                                   │   │
│  │  - Context Loader (Passages, Audios)                                 │   │
│  │  - Dynamic Dropdown System                                           │   │
│  │  - Draft Table Rendering                                             │   │
│  └─────────────────────────────────────────────────────────────────────┘   │
└─────────────────────────────────────────────────────────────────────────────┘
                                      │
                                      │ AJAX (JSON Payload)
                                      ▼
┌─────────────────────────────────────────────────────────────────────────────┐
│                              AJAX HANDLERS                                   │
│  ┌──────────────────┐  ┌──────────────────┐  ┌──────────────────┐          │
│  │ ajax_generate_   │  │ ajax_list_ai_    │  │ ajax_import_ai_  │          │
│  │ ai_drafts.php    │  │ drafts.php       │  │ drafts.php       │          │
│  │ (598 lines)      │  │ (96 lines)       │  │ (407 lines)      │          │
│  └──────────────────┘  └──────────────────┘  └──────────────────┘          │
│  ┌──────────────────┐                                                       │
│  │ ajax_discard_ai_ │                                                       │
│  │ drafts.php       │                                                       │
│  │ (113 lines)      │                                                       │
│  └──────────────────┘                                                       │
└─────────────────────────────────────────────────────────────────────────────┘
                                      │
                                      │ mysqli
                                      ▼
┌─────────────────────────────────────────────────────────────────────────────┐
│                              DATABASE LAYER                                  │
│  ┌─────────────────────────────────────────────────────────────────────┐   │
│  │                    ai_question_drafts (Draft Table)                  │   │
│  │  - id, user_id, exam, section, part, context_id                      │   │
│  │  - question, option_a/b/c/d, correct_answer, explanation             │   │
│  │  - meta_json, fingerprint, status, created_at                        │   │
│  └─────────────────────────────────────────────────────────────────────┘   │
│                                      │                                       │
│                                      │ Import                                │
│                                      ▼                                       │
│  ┌─────────────────────────────────────────────────────────────────────┐   │
│  │                    Production Tables                                  │   │
│  │  TOEFL ITP: soal_structure, soal_reading, soal_listening             │   │
│  │  TOEFL iBT: ibt_soal_reading, ibt_soal_listening,                    │   │
│  │             ibt_soal_speaking, ibt_soal_writing                      │   │
│  │  TOEIC: toeic_soal_listening, toeic_soal_reading                     │   │
│  └─────────────────────────────────────────────────────────────────────┘   │
└─────────────────────────────────────────────────────────────────────────────┘
                                      │
                                      │ API Calls
                                      ▼
┌─────────────────────────────────────────────────────────────────────────────┐
│                              AI PROVIDERS                                    │
│  ┌────────────┐  ┌────────────┐  ┌────────────┐  ┌────────────┐            │
│  │   OpenAI   │  │   Gemini   │  │    Groq    │  │ OpenRouter │            │
│  │ gpt-4,     │  │ gemini-pro │  │ llama-3.3  │  │ multiple   │            │
│  │ gpt-3.5    │  │            │  │            │  │ models     │            │
│  └────────────┘  └────────────┘  └────────────┘  └────────────┘            │
└─────────────────────────────────────────────────────────────────────────────┘
```

---

## 3. Komponen Utama

### 3.1 Frontend (ai_generator_pro.php)

**Session Guard:**
```php
<?php
require_once '../includes/session_handler.php';
require_once '../includes/config.php';
require_once '../includes/settings.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}
```

**Schema Detection:**
```php
$hasToeicTranscript = false;
$tmp = $conn->query("SHOW COLUMNS FROM `toeic_audio` LIKE 'transcript'");
if ($tmp && $tmp->num_rows > 0) {
    $hasToeicTranscript = true;
}
```

**Context Loader:**
```php
$passages = [];
$res = $conn->query("SELECT id_teks, judul FROM teks_bacaan ORDER BY id_teks DESC");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $passages[] = $row;
    }
}

$audios = [];
$res = $conn->query("SELECT id_audio, judul FROM audio_listening ORDER BY id_audio DESC");
// ... similar for ibtPassages, ibtAudios, toeicAudios
```

### 3.2 AJAX Handlers

#### ajax_generate_ai_drafts.php

Handler utama untuk generasi soal. Fungsi kunci:

| Fungsi | Deskripsi |
|--------|-----------|
| `fetchContext()` | Mengambil konten passage/audio dari database |
| `buildSystemPrompt()` | Membangun system prompt untuk AI |
| `buildUserPrompt()` | Membangun user prompt |
| `decodeQuestionsJson()` | Parsing JSON response dari AI |
| `mapQuestion()` | Mapping dan validasi struktur soal |
| `normalizeText()` | Normalisasi teks untuk anti-plagiarism |
| `buildWordSeqIndex()` | Index word spans untuk deteksi plagiarisme |
| `hasSharedWordSpan()` | Cek apakah ada word span yang sama |
| `jaccardWordTrigrams()` | Hitung similarity Jaccard |
| `callOpenAI/Gemini/Groq/OpenRouter()` | API calls ke provider |

#### ajax_list_ai_drafts.php

```php
$where = "user_id = ? AND status = 'draft'";
$types = 'i';
$params = [$userId];

if ($exam !== '') {
    $where .= " AND exam = ?";
    $types .= 's';
    $params[] = $exam;
}
// ... filter by section, part, contextId

$sql = "SELECT id, question, option_a, option_b, option_c, option_d, 
        correct_answer, explanation, meta_json, status 
        FROM ai_question_drafts WHERE $where ORDER BY id DESC LIMIT 500";
```

#### ajax_import_ai_drafts.php

```php
function importDraft(mysqli $conn, array $d): bool {
    $exam = (string)$d['exam'];
    $section = (string)$d['section'];
    $part = (string)$d['part'];
    $contextId = $d['context_id'] !== null ? (int)$d['context_id'] : null;
    // ... mapping ke tabel production berdasarkan exam/section/part
}
```

#### ajax_discard_ai_drafts.php

```php
$sql = "UPDATE ai_question_drafts SET status = 'discarded' 
        WHERE user_id = ? AND status = 'draft' AND id IN ($placeholders)";
```

---

## 4. Alur Kerja Lengkap

### 4.1 Generate Flow

```
┌─────────────────────────────────────────────────────────────────────────────┐
│                           GENERATE FLOW                                      │
└─────────────────────────────────────────────────────────────────────────────┘

1. VALIDATE INPUT
   ├── Check exam (itp/ibt/toeic)
   ├── Check section (structure/reading/listening/speaking/writing)
   ├── Check part (A/B untuk Structure, 1-7 untuk TOEIC, etc)
   └── Clamp count (1-50)

2. LOAD AI CONFIG
   ├── Get active_ai_api from site_settings
   ├── Decode JSON config (provider, api_key, model)
   └── Validate config exists

3. FETCH CONTEXT (jika diperlukan)
   ├── ITP Reading: SELECT FROM teks_bacaan
   ├── ITP Listening: SELECT FROM audio_listening
   ├── iBT Reading: SELECT FROM ibt_teks_bacaan
   ├── iBT Listening: SELECT FROM ibt_audio
   └── TOEIC Listening: SELECT FROM toeic_audio

4. BUILD PROMPTS
   ├── buildSystemPrompt($rules, $count, $exampleText, $instructions, $contextTitle, $contextText)
   └── buildUserPrompt($rules, $count)

5. CALL AI PROVIDER
   ├── OpenAI: api.openai.com/v1/chat/completions
   ├── Gemini: generativelanguage.googleapis.com/v1beta/models/{model}:generateContent
   ├── Groq: api.groq.com/openai/v1/chat/completions
   └── OpenRouter: openrouter.ai/api/v1/chat/completions

6. PARSE RESPONSE
   ├── decodeQuestionsJson() - extract JSON from response
   ├── mapQuestion() - validate each question structure
   └── Skip invalid questions

7. ANTI-PLAGIARISM CHECK
   ├── Build word sequence index from example
   ├── hasSharedWordSpan() - check 10-word sequences
   ├── jaccardWordTrigrams() - calculate similarity
   └── Skip if similarity >= 35%

8. FINGERPRINT & SAVE
   ├── fingerprint = SHA256(exam|section|part|normalizedQuestion)
   ├── Check duplicate in draft table
   └── INSERT INTO ai_question_drafts

9. RETURN RESULT
   └── { success: true, inserted: N, skipped: M, items: [...] }
```

### 4.2 Import Flow

```
┌─────────────────────────────────────────────────────────────────────────────┐
│                            IMPORT FLOW                                       │
└─────────────────────────────────────────────────────────────────────────────┘

1. FETCH DRAFTS
   ├── Mode 'selected': filter by draft_ids
   └── Mode 'all': filter by exam/section/part/context_id

2. FOR EACH DRAFT:
   ├── Determine target table based on exam/section/part
   ├── Check if columns exist (schema-adaptive)
   ├── Calculate next nomor_soal/task_number
   ├── Build INSERT statement
   ├── Execute INSERT
   └── Update draft status to 'imported'

3. RETURN RESULT
   └── { success: true, imported: N, failed: M }
```

---

## 5. Struktur Database

### 5.1 Tabel ai_question_drafts

```sql
CREATE TABLE IF NOT EXISTS ai_question_drafts (
    id INT NOT NULL AUTO_INCREMENT,
    user_id INT NOT NULL,
    exam VARCHAR(16) NOT NULL,           -- 'itp', 'ibt', 'toeic'
    section VARCHAR(24) NOT NULL,        -- 'structure', 'reading', 'listening', 'speaking', 'writing'
    part VARCHAR(24) NOT NULL,           -- 'A', 'B', '1'-'7', 'independent', etc
    context_id INT NULL,                 -- id_teks atau id_audio
    question TEXT NOT NULL,
    option_a TEXT NOT NULL,
    option_b TEXT NOT NULL,
    option_c TEXT NOT NULL,
    option_d TEXT NOT NULL,
    correct_answer CHAR(1) NOT NULL,     -- 'A', 'B', 'C', 'D'
    explanation TEXT NULL,
    meta_json LONGTEXT NULL,             -- JSON metadata
    fingerprint VARCHAR(64) NOT NULL,    -- SHA256 hash untuk deduplikasi
    status VARCHAR(16) NOT NULL DEFAULT 'draft',  -- 'draft', 'imported', 'discarded'
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_user_status (user_id, status),
    KEY idx_exam_section_part (exam, section, part),
    KEY idx_fingerprint (fingerprint)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
```

### 5.2 Struktur meta_json

```json
{
    "type": "inference",
    "score": {
        "originality": 85,
        "difficulty": 90,
        "fidelity": 88
    }
}
```

| Field | Tipe | Deskripsi |
|-------|------|-----------|
| `type` | string | Tipe soal (vocabulary, inference, detail, gist, etc) |
| `score.originality` | int | Skor keaslian (0-100) |
| `score.difficulty` | int | Estimasi kesulitan (0-100) |
| `score.fidelity` | int | Estimasi kesesuaian dengan konteks (0-100) |

---

## 6. Integrasi AI Provider

### 6.1 Konfigurasi di site_settings

```sql
-- Setting aktif
INSERT INTO site_settings (setting_key, setting_value) 
VALUES ('active_ai_api', 'ai_config_openai');

-- Konfigurasi provider
INSERT INTO site_settings (setting_key, setting_value) 
VALUES ('ai_config_openai', '{"provider":"OpenAI","api_key":"sk-...","llm":"gpt-4"}');
```

### 6.2 Fungsi API Calls

**OpenAI:**
```php
function callOpenAI($k, $m, $s, $u) {
    return makeCurlRequest(
        'https://api.openai.com/v1/chat/completions',
        [
            'model' => $m, 
            'messages' => [
                ['role' => 'system', 'content' => $s], 
                ['role' => 'user', 'content' => $u]
            ], 
            'response_format' => ['type' => 'json_object']
        ],
        ['Content-Type: application/json', 'Authorization: Bearer ' . $k]
    );
}
```

**Gemini:**
```php
function callGemini($k, $m, $s, $u) {
    return makeCurlRequest(
        "https://generativelanguage.googleapis.com/v1beta/models/$m:generateContent?key=$k",
        [
            'contents' => [['parts' => [['text' => $s . "\n\n" . $u]]]], 
            'generationConfig' => ['response_mime_type' => 'application/json']
        ],
        ['Content-Type: application/json'],
        'gemini'
    );
}
```

**Groq:**
```php
function callGroq($k, $m, $s, $u) {
    return makeCurlRequest(
        'https://api.groq.com/openai/v1/chat/completions',
        [
            'model' => $m, 
            'messages' => [
                ['role' => 'system', 'content' => $s], 
                ['role' => 'user', 'content' => $u]
            ], 
            'response_format' => ['type' => 'json_object']
        ],
        ['Content-Type: application/json', 'Authorization: Bearer ' . $k]
    );
}
```

**OpenRouter:**
```php
function callOpenRouter($k, $m, $s, $u) {
    return makeCurlRequest(
        'https://openrouter.ai/api/v1/chat/completions',
        [
            'model' => $m, 
            'messages' => [
                ['role' => 'system', 'content' => $s], 
                ['role' => 'user', 'content' => $u]
            ], 
            'response_format' => ['type' => 'json_object']
        ],
        [
            'Content-Type: application/json', 
            'Authorization: Bearer ' . $k, 
            'HTTP-Referer: ' . ($_SERVER['HTTP_HOST'] ?? 'web-production-331e0.up.railway.app')
        ]
    );
}
```

---

## 7. Sistem Scoring & Anti-Plagiarism

### 7.1 Word Span Detection

Mendeteksi plagiarisme dengan mencari urutan kata yang identik.

```php
function buildWordSeqIndex(string $normText, int $k): array {
    if ($normText === '') return [];
    $words = array_values(array_filter(explode(' ', $normText), fn($w) => $w !== ''));
    $idx = [];
    if (count($words) < $k) return $idx;
    for ($i = 0; $i <= count($words) - $k; $i++) {
        $seq = implode(' ', array_slice($words, $i, $k));
        $idx[$seq] = true;
    }
    return $idx;
}

function hasSharedWordSpan(string $normText, array $seqIndex, int $k): bool {
    if ($normText === '' || empty($seqIndex)) return false;
    $words = array_values(array_filter(explode(' ', $normText), fn($w) => $w !== ''));
    if (count($words) < $k) return false;
    for ($i = 0; $i <= count($words) - $k; $i++) {
        $seq = implode(' ', array_slice($words, $i, $k));
        if (isset($seqIndex[$seq])) return true;
    }
    return false;
}
```

**Contoh:**
```
Example: "The quick brown fox jumps over the lazy dog"
Index (k=10): { "the quick brown fox jumps over the lazy dog": true }

Generated: "The quick brown fox jumps over the sleeping cat"
Check: "the quick brown fox jumps over the" → MATCH → SKIP
```

### 7.2 Jaccard Trigram Similarity

```php
function jaccardWordTrigrams(string $a, string $b): float {
    $setA = wordTrigrams($a);
    $setB = wordTrigrams($b);
    if (empty($setA) || empty($setB)) return 0.0;
    $inter = 0;
    foreach ($setA as $k => $_) {
        if (isset($setB[$k])) $inter++;
    }
    $union = count($setA) + count($setB) - $inter;
    if ($union <= 0) return 0.0;
    return $inter / $union;
}

function wordTrigrams(string $normText): array {
    $words = array_values(array_filter(explode(' ', $normText), fn($w) => $w !== ''));
    $set = [];
    if (count($words) < 3) return $set;
    for ($i = 0; $i <= count($words) - 3; $i++) {
        $tri = $words[$i] . ' ' . $words[$i + 1] . ' ' . $words[$i + 2];
        $set[$tri] = true;
    }
    return $set;
}
```

### 7.3 Threshold Rules

| Kondisi | Threshold | Aksi |
|---------|-----------|------|
| Shared 10-word span | Any match | Skip soal |
| Jaccard similarity | >= 35% | Skip soal |
| Originality score | Calculated | `100 - (overlap * 100)` |

```php
if ($exampleNorm !== '') {
    if (hasSharedWordSpan($normQ, $exampleSeq, 10)) {
        $skipped++;
        continue;
    }
    $overlap = jaccardWordTrigrams($normQ, $exampleNorm);
    if ($overlap >= 0.35) {
        $skipped++;
        continue;
    }
    $meta['score']['originality'] = max(0, (int)round(100 - ($overlap * 100)));
}
```

---

## 8. Mapping Ujian ke Tabel Database

### 8.1 TOEFL ITP

| Section | Part | Tabel Target | Kolom Kunci |
|---------|------|--------------|-------------|
| Structure | A | `soal_structure` | `part='A'`, `nomor_soal` |
| Structure | B | `soal_structure` | `part='B'`, `nomor_soal` |
| Reading | default | `soal_reading` | `id_teks` |
| Listening | default | `soal_listening` | `id_audio` |

### 8.2 TOEFL iBT

| Section | Part/Type | Tabel Target | Kolom Kunci |
|---------|-----------|--------------|-------------|
| Reading | vocabulary, inference, detail, rhetorical_purpose | `ibt_soal_reading` | `id_teks`, `question_type` |
| Listening | gist, detail, inference, function | `ibt_soal_listening` | `id_audio`, `question_type` |
| Speaking | independent, integrated_listening, integrated_academic | `ibt_soal_speaking` | `task_type`, `preparation_time_seconds` |
| Writing | integrated, academic_discussion | `ibt_soal_writing` | `task_type`, `writing_time_seconds` |

### 8.3 TOEIC

| Section | Part | Tabel Target | Nomor Soal Start |
|---------|------|--------------|------------------|
| Listening | 1 | `toeic_soal_listening` | 1 |
| Listening | 2 | `toeic_soal_listening` | 7 (tanpa option_d) |
| Listening | 3 | `toeic_soal_listening` | 32 |
| Listening | 4 | `toeic_soal_listening` | 71 |
| Reading | 5 | `toeic_soal_reading` | 101 |
| Reading | 6 | `toeic_soal_reading` | 131 |
| Reading | 7 | `toeic_soal_reading` | 147 |

**Catatan Khusus TOEIC:**
- Part 1 & 2: `question` boleh kosong (null)
- Part 2: `option_d` wajib null, `correct_answer` hanya A/B/C

---

## 9. Frontend JavaScript

### 9.1 Dynamic Dropdown System

```javascript
const sectionByExam = {
    itp: [
        { value: 'structure', label: 'Structure' },
        { value: 'reading', label: 'Reading' },
        { value: 'listening', label: 'Listening' },
    ],
    ibt: [
        { value: 'reading', label: 'Reading' },
        { value: 'listening', label: 'Listening' },
        { value: 'speaking', label: 'Speaking' },
        { value: 'writing', label: 'Writing' },
    ],
    toeic: [
        { value: 'listening', label: 'Listening' },
        { value: 'reading', label: 'Reading' },
    ],
};

function partsFor(exam, section) {
    if (exam === 'itp' && section === 'structure') return [
        { value: 'A', label: 'Part A' },
        { value: 'B', label: 'Part B' },
    ];
    // ... other mappings
}
```

### 9.2 Context Loading

```javascript
function refreshContext() {
    const exam = document.getElementById('exam').value;
    const section = document.getElementById('section').value;
    const wrap = document.getElementById('contextWrap');
    const sel = document.getElementById('contextId');
    const hint = document.getElementById('contextHint');

    if (exam === 'itp' && section === 'reading') {
        wrap.style.display = '';
        hint.textContent = 'Pilih passage untuk menyimpan soal Reading.';
        setOptions(sel, passages.map(p => ({ 
            value: String(p.id_teks), 
            label: `${p.id_teks} - ${p.judul}` 
        })));
        return;
    }
    // ... other context types
}
```

### 9.3 API Calls

```javascript
async function apiPost(url, payload) {
    const res = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    });
    return await res.json();
}

async function generateDrafts() {
    setStatus('genStatus', 'Generating...');
    const filter = getCurrentFilter();
    const payload = {
        ...filter,
        count: parseInt(document.getElementById('count').value, 10) || 10,
        difficulty: document.getElementById('difficulty').value,
        edit_mode: document.getElementById('editMode').value,
        example_text: document.getElementById('exampleText').value || '',
        instructions: document.getElementById('instructions').value || '',
    };
    const data = await apiPost('ajax_generate_ai_drafts.php', payload);
    // ... handle response
}
```

### 9.4 Draft Rendering

```javascript
function renderDrafts(items) {
    const tbody = document.getElementById('draftTable');
    tbody.innerHTML = '';
    document.getElementById('draftCount').textContent = `${items.length} draft`;
    for (const it of items) {
        const tr = document.createElement('tr');
        const meta = it.meta || {};
        const score = meta.score || {};
        const scoreText = `O:${score.originality ?? '-'} D:${score.difficulty ?? '-'} F:${score.fidelity ?? '-'}`;
        tr.innerHTML = `
            <td><input type="checkbox" class="draftCheck" data-id="${it.id}"></td>
            <td>
                <div class="fw-semibold">${escapeHtml(it.question || '')}</div>
                <div class="small text-muted">A) ${escapeHtml(it.option_a || '')}</div>
                <!-- ... options B, C, D ... -->
            </td>
            <td><span class="small">${escapeHtml(scoreText)}</span></td>
            <td><span class="badge ${statusClass}">${escapeHtml(it.status)}</span></td>
        `;
        tbody.appendChild(tr);
    }
}
```

---

## 10. Keamanan

### 10.1 Session Guard

Setiap file AJAX handler memulai dengan:

```php
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}
```

### 10.2 Input Validation

```php
if (!in_array($exam, ['itp', 'ibt', 'toeic'], true)) {
    echo json_encode(['success' => false, 'error' => 'Invalid exam']);
    exit();
}
if ($count < 1) $count = 1;
if ($count > 50) $count = 50;
```

### 10.3 Prepared Statements

Semua query database menggunakan prepared statements:

```php
$stmt = $conn->prepare("INSERT INTO ai_question_drafts (...) VALUES (?, ?, ?, ...)");
$stmt->bind_param('isssisssssssss', $userId, $exam, $section, ...);
$stmt->execute();
```

### 10.4 JSON-Only Responses

```php
header('Content-Type: application/json');
// ... all responses are JSON encoded
echo json_encode(['success' => true, 'items' => $items], JSON_UNESCAPED_UNICODE);
```

---

## 11. Pengembangan Lanjutan

### 11.1 Rekomendasi Peningkatan

| Fitur | Deskripsi | Prioritas |
|-------|-----------|-----------|
| **Rate Limiting** | Batasi request per user per menit untuk mencegah abuse | Tinggi |
| **Batch Queue** | Sistem antrian untuk generate soal dalam jumlah besar | Sedang |
| **Review Workflow** | Tambah status 'pending_review' sebelum import | Sedang |
| **Export Drafts** | Export draft ke JSON/CSV untuk backup | Rendah |
| **Version History** | Track perubahan soal setelah import | Rendah |
| **Quality Scoring** | Skor kualitas soal berdasarkan pattern matching | Sedang |

### 11.2 Contoh Implementasi Rate Limiting

```php
function checkRateLimit(int $userId, int $maxRequests = 10, int $windowMinutes = 5): bool {
    global $conn;
    $windowStart = date('Y-m-d H:i:s', strtotime("-{$windowMinutes} minutes"));
    
    $stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM ai_question_drafts 
                            WHERE user_id = ? AND created_at >= ?");
    $stmt->bind_param('is', $userId, $windowStart);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    return ($result['cnt'] ?? 0) < $maxRequests;
}
```

---

## 12. Lampiran

### 12.1 Contoh System Prompt

```
You are an expert test question creator.
Generate 10 NEW questions for exam=itp section=structure part_or_type=A.
Difficulty must be very high.
Transformation mode: minimal changes from the examples if examples are provided.
Rules:
- Do NOT copy sentences verbatim from the examples.
- Do NOT copy sentences verbatim from the context text.
- Keep the same question pattern and cognitive level as the examples.
- For listening/reading tasks, use the provided context text as the content basis.
- Ensure exactly one correct answer (A-D).
- Keep distractors plausible and close.
- Output must be a single valid JSON object with key "soal".
- Each item must have: question, option_a, option_b, option_c, option_d, correct_answer, explanation, meta.
- meta must include: type, difficulty_estimate (0-100), fidelity_estimate (0-100).
CONTEXT: (none)
EXAMPLES:
1. The committee ______ to meet again next month.
   A. agreed  B. agrees  C. agreeing  D. agree
   Answer: A
ADDITIONAL_INSTRUCTIONS:
Focus on subject-verb agreement and verb tense.
```

### 12.2 Contoh Response JSON

```json
{
    "soal": [
        {
            "question": "The board of directors ______ the proposal after three hours of debate.",
            "option_a": "approved",
            "option_b": "approves",
            "option_c": "approving",
            "option_d": "approve",
            "correct_answer": "A",
            "explanation": "The subject 'board of directors' is singular and requires a past tense verb to match the context.",
            "meta": {
                "type": "subject_verb_agreement",
                "difficulty_estimate": 85,
                "fidelity_estimate": 90
            }
        }
    ]
}
```

---

## Changelog

| Versi | Tanggal | Perubahan |
|-------|---------|-----------|
| 1.0.0 | 2026-02-15 | Dokumentasi awal |

---

*© 2026 OSGLI - Dokumentasi ini dibuat untuk keperluan pengembangan internal.*
