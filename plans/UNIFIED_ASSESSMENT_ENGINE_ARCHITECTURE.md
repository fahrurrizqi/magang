# Unified High-Difficulty Assessment Engine Architecture

**Version:** 1.0  
**Date:** 2026-02-16  
**Context:** TOEFL ITP Practice Test Analysis & System Design

---

## 1. Executive Summary

This document defines the comprehensive architecture for a Unified High-Difficulty Assessment Engine designed to generate TOEFL ITP-compliant questions using three distinct methodologies: Template-Based Generation, Passage-Driven Generation, and Rule-Based Grammar Generation. The system integrates with the existing PHP/MySQL TOEFL ITP platform and provides AI-powered question transformation, validation, and quality assurance.

### 1.1 TOEFL ITP Test Structure Reference

| Section | Part | Questions | Time | Content Type |
|---------|------|-----------|------|--------------|
| Listening | A | 30 | 35 min | Short Conversations |
| Listening | B | 8 | - | Long Conversations |
| Listening | C | 12 | - | Talks/Lectures |
| Structure | A | 15 | 25 min | Sentence Completion |
| Structure | B | 25 | - | Error Identification |
| Reading | - | 50 | 55 min | Reading Comprehension |

### 1.2 Cognitive Demand Levels

| Level | Name | Description | Implementation |
|-------|------|-------------|----------------|
| 1 | Recall/Recognition | Basic fact retrieval | Low difficulty |
| 2 | Comprehension | Understanding meaning | Medium difficulty |
| 3 | Application/Analysis | Apply concepts | High difficulty |
| 4 | Evaluation | Critical assessment | Highest difficulty |

---

## 2. System Architecture Overview

### 2.1 High-Level Architecture Diagram

```mermaid
graph TB
    subgraph "Client Layer"
        ADMIN[Admin Panel<br/>/admin/]
        USER[User Test Interface<br/>/user/]
    end

    subgraph "API Gateway"
        API[API Router<br/>api.php]
    end

    subgraph "Core Engine"
        TG[Template Generator]
        PG[Passage Generator]
        GG[Grammar Generator]
        MMP[Minimal Modification<br/>Protocol]
    end

    subgraph "AI Services"
        AI[AI Provider<br/>Groq/OpenAI/Gemini]
    end

    subgraph "Validation Layer"
        VV[Validity Validator]
        QV[Quality Validator]
        DV[Difficulty Validator]
    end

    subgraph "Data Layer"
        DB[(MySQL Database)]
        REF[Reference Questions<br/>reference_questions]
        DRAFTS[Question Drafts<br/>ai_question_drafts]
        TEMPLATES[Templates<br/>toefl_templates]
    end

    subgraph "Quality Assurance"
        QC[Quality Checker]
        SC[Similarity Checker]
        DC[Difficulty Calibrator]
    end

    ADMIN --> API
    USER --> API
    API --> TG
    API --> PG
    API --> GG
    TG --> MMP
    PG --> MMP
    GG --> MMP
    MMP --> AI
    MMP --> VV
    VV --> QV
    QV --> DV
    DV --> QC
    TG --> TEMPLATES
    PG --> REF
    GG --> TEMPLATES
    TG --> DRAFTS
    PG --> DRAFTS
    GG --> DRAFTS
    DRAFTS --> DB
    REF --> DB
    TEMPLATES --> DB
```

### 2.2 Component Responsibilities

| Component | Responsibility | Key Methods |
|-----------|---------------|-------------|
| `TemplateGenerator` | Generate questions from predefined templates | `generate()`, `applyTemplate()`, `fillSlots()` |
| `PassageGenerator` | Create questions from reading/listening passages | `extractKeyPoints()`, `generateQuestions()`, `createDistractors()` |
| `GrammarGenerator` | Generate structure questions from grammar rules | `identifyPattern()`, `applyRule()`, `validateStructure()` |
| `MinimalModificationProtocol` | Transform reference questions while preserving core structure | `analyze()`, `transform()`, `differentiate()` |
| `ValidityValidator` | Verify non-identity and structural compliance | `checkIdentity()`, `validateStructure()`, `verifyTOEFLCompliance()` |
| `QualityValidator` | Assess distractor quality and stem clarity | `assessDistractors()`, `checkClarity()`, `verifyAnswerKey()` |
| `DifficultyValidator` | Calibrate cognitive demand levels | `calculateDifficulty()`, `calibrateLevel()`, `validateCriteria()` |

---

## 3. Three Question Generation Methodologies

### 3.1 Methodology A: Template-Based Generation

**Purpose:** Generate questions using predefined TOEFL ITP-compliant templates with variable slots.

**Process Flow:**

```mermaid
flowchart LR
    A[Select Section] --> B[Choose Part]
    B --> C[Pick Template]
    C --> D[Extract Variables]
    D --> E[Fill Slots]
    E --> F[Generate Options]
    F --> G[Validate Format]
    G --> H[Save to Draft]
```

**Implementation Details:**

```php
class TemplateBasedGenerator {
    // Template categories by section and part
    private $templates = [
        'listening' => [
            'A' => [
                'What does the [SPEAKER] mean?',
                'What does the [SPEAKER] suggest?',
                'What will the [SPEAKER] probably do?',
                // ... 15+ templates
            ],
            'B' => [
                'What is the main topic of this conversation?',
                'Where does this conversation take place?',
                // ... 8+ templates
            ],
            'C' => [
                'What is the main topic of this talk?',
                'What is the speaker\'s purpose?',
                // ... 9+ templates
            ]
        ],
        'reading' => [
            'main_idea' => [
                'What is the main topic of this passage?',
                'With which of the following is the passage primarily concerned?'
            ],
            'vocabulary' => [
                'The word "[WORD]" in line [LINE] is closest in meaning to'
            ],
            'inference' => [
                'It can be inferred from the passage that'
            ],
            // ... 7 question types
        ],
        'structure' => [
            'completion' => 'Grammar patterns with blank slots',
            'error_id' => 'Sentences with embedded errors'
        ]
    ];

    public function generate($section, $part, $context) {
        // 1. Select appropriate template
        $template = $this->selectTemplate($section, $part);
        
        // 2. Extract variables from context
        $variables = $this->extractVariables($context);
        
        // 3. Fill template slots
        $question = $this->fillSlots($template, $variables);
        
        // 4. Generate answer options
        $options = $this->generateOptions($context, $question);
        
        // 5. Validate TOEFL compliance
        $validated = $this->validateTOEFLFormat($question, $options, $section);
        
        return $validated;
    }
}
```

**Slot Variables:**

| Variable | Description | Example |
|----------|-------------|---------|
| `[SPEAKER]` | Person being asked about | man, woman, professor |
| `[TOPIC]` | Main subject of content | homework, exam, research |
| `[WORD]` | Vocabulary word to test | implement, facilitate |
| `[LINE]` | Line number reference | 12, 25, 47 |
| `[PRONOUN]` | Pronoun to test reference | it, they, this |

### 3.2 Methodology B: Passage-Driven Generation

**Purpose:** Generate questions dynamically from reading passages and listening transcripts.

**Process Flow:**

```mermaid
flowchart TB
    A[Input Passage/Transcript] --> B[NLP Analysis]
    B --> C[Extract Key Information]
    C --> D[Identify Question Types]
    D --> E[Generate Questions]
    E --> F[Create Distractors]
    F --> G[Validate & Save]
    
    C --> C1[Main Ideas]
    C --> C2[Key Details]
    C --> C3[Vocabulary Items]
    C --> C4[Inference Points]
```

**Implementation Details:**

```php
class PassageDrivenGenerator {
    public function generateFromReading($passage_id, $passage_text, $num_questions = 10) {
        // 1. Analyze passage structure
        $analysis = $this->analyzePassage($passage_text);
        
        // 2. Determine question distribution
        $distribution = $this->calculateDistribution($num_questions);
        
        $questions = [];
        foreach ($distribution as $type => $count) {
            for ($i = 0; $i < $count; $i++) {
                $question = $this->generateQuestionByType($passage_text, $analysis, $type);
                $questions[] = $question;
            }
        }
        
        return $questions;
    }

    public function generateFromListening($audio_id, $transcript, $part) {
        // 1. Parse transcript for speakers and content
        $parsed = $this->parseTranscript($transcript);
        
        // 2. Extract key information by part type
        $key_points = $this->extractKeyPoints($parsed, $part);
        
        // 3. Generate appropriate questions
        $questions = $this->createListeningQuestions($key_points, $part);
        
        return $questions;
    }

    private function generateQuestionByType($passage, $analysis, $type) {
        switch ($type) {
            case 'main_idea':
                return $this->generateMainIdeaQuestion($analysis);
            case 'vocabulary':
                return $this->generateVocabularyQuestion($analysis);
            case 'detail':
                return $this->generateDetailQuestion($analysis);
            case 'inference':
                return $this->generateInferenceQuestion($analysis);
            case 'reference':
                return $this->generateReferenceQuestion($analysis);
            case 'negative':
                return $this->generateNegativeQuestion($analysis);
            default:
                return $this->generateDetailQuestion($analysis);
        }
    }
}
```

**Question Type Distribution (per 10 questions):**

| Type | Count | Rationale |
|------|-------|-----------|
| Main Idea | 1 | First question always |
| Vocabulary | 2-3 | Academic word testing |
| Detail | 3-4 | Explicit information |
| Inference | 2 | Implied meaning |
| Reference | 1-2 | Pronoun/phrase reference |
| Negative/EXCEPT | 1 | Often last question |

### 3.3 Methodology C: Rule-Based Grammar Generation

**Purpose:** Create Structure & Written Expression questions based on grammar rules.

**Process Flow:**

```mermaid
flowchart TB
    A[Select Grammar Rule] --> B[Identify Pattern]
    B --> C[Generate Base Sentence]
    C --> D[Apply Transformation]
    D --> E[Create Options]
    E --> F[Validate Correctness]
    F --> G[Save to Draft]
    
    A --> A1[Conjunctions]
    A --> A2[Verb Tenses]
    A --> A3[Word Order]
    A --> A4[Comparatives]
    A --> A5[Subject-Verb]
    A --> A6[Parallelism]
```

**Grammar Patterns Implementation:**

```php
class GrammarBasedGenerator {
    // Grammar rule categories
    private $grammar_rules = [
        'conjunctions' => [
            'patterns' => [
                'Although [subject] [verb], [subject] [verb]',
                'Despite [subject] [verb-ing], [subject] [verb]',
                'Because of [noun], [subject] [verb]',
                'While [subject] [verb], [subject] [verb]',
                'If [subject] [verb], [subject] [will verb]'
            ],
            'difficulty_levels' => [1, 2, 3, 4]
        ],
        'verb_tenses' => [
            'patterns' => [
                'simple_past' => '[Subject] [past_verb] yesterday',
                'present_perfect' => '[Subject] [has/have] [past_participle]',
                'past_perfect' => '[Subject] [had] [past_participle] before',
                'passive_voice' => '[Object] [was/were] [past_participle]',
                'conditional' => 'If [subject] [past_verb], [subject] [would verb]'
            ],
            'common_errors' => [
                'incorrect_tense',
                'missing_auxiliary',
                'wrong_form'
            ]
        ],
        'comparative' => [
            'patterns' => [
                'as_adj_as' => '[Subject] is as [adjective] as [noun]',
                'more_than' => '[Subject] is more [adjective] than [noun]',
                'superlative' => 'This is the [superlative] [noun]'
            ]
        ],
        'parallel_structure' => [
            'patterns' => [
                'gerund_list' => '[Verb] [doing], [doing], and [doing]',
                'infinitive_list' => '[Verb] [to do], [to do], and [to do]'
            ]
        ],
        'subject_verb' => [
            'patterns' => [
                'singular' => 'The [singular_noun] [verbs]',
                'plural' => 'The [plural_noun] [verb]',
                'collective' => 'The team [agrees/agree]'
            ]
        ]
    ];

    public function generateStructureQuestion($rule_type, $difficulty = 2) {
        // 1. Select pattern based on rule type
        $pattern = $this->selectPattern($rule_type, $difficulty);
        
        // 2. Fill pattern with appropriate words
        $sentence = $this->fillPattern($pattern, $rule_type);
        
        // 3. Create completion or error question
        if ($this->isCompletionType()) {
            return $this->createCompletionQuestion($sentence, $rule_type);
        } else {
            return $this->createErrorIdentificationQuestion($sentence, $rule_type);
        }
    }

    private function createCompletionQuestion($sentence, $rule_type) {
        // Identify blank position based on grammar rule
        $blank_position = $this->identifyBlankPosition($rule_type);
        
        // Create incomplete sentence
        $incomplete = $this->createBlank($sentence, $blank_position);
        
        // Generate options
        $options = $this->generateCompletionOptions($sentence, $rule_type);
        
        return [
            'type' => 'structure_completion',
            'question' => $incomplete,
            'options' => $options,
            'correct_answer' => $this->extractCorrectOption($sentence, $blank_position),
            'grammar_rule' => $rule_type
        ];
    }

    private function createErrorIdentificationQuestion($sentence, $rule_type) {
        // Introduce error based on common mistakes
        $error_sentence = $this->introduceError($sentence, $rule_type);
        
        // Mark potential error positions
        $error_positions = $this->identifyErrorPositions($error_sentence, $rule_type);
        
        return [
            'type' => 'error_identification',
            'question' => $error_sentence,
            'options' => ['A', 'B', 'C', 'D'],
            'correct_answer' => $error_positions[array_rand($error_positions)],
            'grammar_rule' => $rule_type,
            'error_type' => $this->getErrorType($rule_type)
        ];
    }
}
```

---

## 4. Minimal Modification Protocol (MMP)

### 4.1 Purpose

The MMP subsystem transforms reference questions into new, distinct questions while preserving the core problem structure and cognitive difficulty.

### 4.2 Transformation Strategies

```mermaid
flowchart TB
    A[Input: Reference Question] --> B[Analyze Structure]
    B --> C[Identify Transformable Elements]
    C --> D[Apply Transformations]
    D --> E[Generate New Question]
    E --> F[Validate Distinctiveness]
    F --> G[Save to Draft]
    
    C --> C1[Numerical Adjustments]
    C --> C2[Context Shifts]
    C --> C3[Syntactic Rephrasing]
    C --> C4[Vocabulary Substitutions]
```

### 4.3 Implementation

```php
class MinimalModificationProtocol {
    /**
     * Transform a reference question into a new, distinct question
     * while maintaining core structure and difficulty
     */
    public function transform($reference_question, $target_difficulty = null) {
        // 1. Analyze source question structure
        $analysis = $this->analyzeStructure($reference_question);
        
        // 2. Apply transformation strategies
        $transformations = $this->determineTransformations($analysis);
        
        // 3. Generate variations
        $variations = [];
        foreach ($transformations as $strategy) {
            $variation = $this->applyStrategy($reference_question, $strategy);
            if ($this->isValid($variation, $reference_question)) {
                $variations[] = $variation;
            }
        }
        
        // 4. Select best variation
        $selected = $this->selectBestVariation($variations, $target_difficulty);
        
        return $selected;
    }

    private function determineTransformations($analysis) {
        $strategies = [];
        
        // Always apply multiple strategies for distinctiveness
        $strategies[] = 'numerical_adjustment';
        
        if ($analysis['has_context']) {
            $strategies[] = 'context_shift';
        }
        
        if ($analysis['has_technical_terms']) {
            $strategies[] = 'vocabulary_substitution';
        }
        
        $strategies[] = 'syntactic_rephrasing';
        
        return $strategies;
    }

    private function applyStrategy($question, $strategy) {
        switch ($strategy) {
            case 'numerical_adjustment':
                return $this->adjustNumbers($question);
            case 'context_shift':
                return $this->shiftContext($question);
            case 'vocabulary_substitution':
                return $this->substituteVocabulary($question);
            case 'syntactic_rephrasing':
                return $this->rephraseSyntax($question);
            default:
                return $question;
        }
    }

    private function adjustNumbers($question) {
        // Replace specific numbers with different values
        $numbers = ['one', 'two', 'three', 'first', 'second', '10', '100', '2020'];
        
        foreach ($numbers as $num) {
            if (stripos($question['question'], $num) !== false) {
                $replacement = $this->getAlternativeNumber($num);
                $question['question'] = str_replace($num, $replacement, $question['question']);
                
                // Adjust options similarly
                foreach (['opsi_a', 'opsi_b', 'opsi_c', 'opsi_d'] as $opt) {
                    if (isset($question[$opt])) {
                        $question[$opt] = str_replace($num, $replacement, $question[$opt]);
                    }
                }
            }
        }
        
        return $question;
    }

    private function shiftContext($question) {
        // Shift academic context (e.g., from biology to chemistry)
        $contexts = [
            'biology' => ['botany', 'zoology', 'ecology'],
            'chemistry' => ['physics', 'geology', 'astronomy'],
            'history' => ['anthropology', 'sociology', 'economics'],
            'arts' => ['literature', 'music', 'architecture']
        ];
        
        foreach ($contexts as $main => $alternatives) {
            if (stripos($question['question'], $main) !== false) {
                $alt = $alternatives[array_rand($alternatives)];
                $question['question'] = str_replace($main, $alt, $question['question']);
                break;
            }
        }
        
        return $question;
    }

    private function rephraseSyntax($question) {
        // Use AI to rephrase while maintaining meaning
        $prompt = "Rephrase this TOEFL question to be structurally different while keeping the same difficulty and correct answer:\n\n" .
            "Original: {$question['question']}\n" .
            "Options: A) {$question['opsi_a']} B) {$question['opsi_b']} C) {$question['opsi_c']} D) {$question['opsi_d']}\n" .
            "Correct: {$question['jawaban_benar']}";
        
        $rephrased = callAI($prompt, getActiveAIProvider());
        
        // Parse and return
        return $this->parseRephrasedOutput($rephrased, $question['jawaban_benar']);
    }
}
```

### 4.4 Transformation Matrix

| Source Element | Transformation Options | Example |
|----------------|----------------------|---------|
| Numbers | Adjust values | "30 questions" → "35 questions" |
| Dates | Shift time period | "2020" → "2025" |
| Locations | Change venue | "library" → "laboratory" |
| Subjects | Swap academic field | "biology" → "chemistry" |
| Actions | Use synonyms | "implement" → "execute" |
| Sentence structure | Active ↔ Passive | "The scientist discovered" → "was discovered by the scientist" |

---

## 5. Validation Mechanism

### 5.1 Validation Pipeline

```mermaid
flowchart LR
    A[Generated Question] --> B[Identity Check]
    B --> C[Structure Validation]
    B --> D[TOEFL Compliance]
    C --> E[Difficulty Calibration]
    D --> E
    E --> F[Quality Assessment]
    F --> G[Final Approval]
    
    B --> B1[Text Similarity<br/>>85% = FAIL]
    C --> C1[Format Check]
    C --> C2[Option Count]
    D --> D1[Part Requirements]
    D --> D2[Timing Guidelines]
    E --> E1[Cognitive Level]
    E --> E2[Discrimination]
    F --> F1[Distractor Quality]
    F --> F2[Stem Clarity]
```

### 5.2 Validation Rules

```php
class ValidationEngine {
    
    public function validate($question, $source_question = null) {
        $results = [
            'is_valid' => true,
            'errors' => [],
            'warnings' => [],
            'score' => 0
        ];
        
        // 1. Identity Check
        if ($source_question) {
            $identity = $this->checkDistinctiveness($question, $source_question);
            if (!$identity['is_distinct']) {
                $results['errors'][] = "Question is too similar to source (similarity: {$identity['score']}%)";
                $results['is_valid'] = false;
            }
            $results['score'] += $identity['score'];
        }
        
        // 2. Structure Validation
        $structure = $this->validateStructure($question);
        $results['errors'] = array_merge($results['errors'], $structure['errors']);
        $results['score'] += $structure['score'];
        
        // 3. TOEFL Compliance
        $compliance = $this->validateTOEFLCompliance($question);
        if (!$compliance['is_compliant']) {
            $results['errors'] = array_merge($results['errors'], $compliance['violations']);
            $results['is_valid'] = false;
        }
        $results['score'] += $compliance['score'];
        
        // 4. Difficulty Calibration
        $difficulty = $this->validateDifficulty($question);
        $results['warnings'] = array_merge($results['warnings'], $difficulty['warnings']);
        $results['score'] += $difficulty['score'];
        
        // 5. Quality Assessment
        $quality = $this->validateQuality($question);
        $results['warnings'] = array_merge($results['warnings'], $quality['issues']);
        $results['score'] += $quality['score'];
        
        return $results;
    }

    private function checkDistinctiveness($new, $source) {
        // Calculate text similarity
        $similarity = $this->calculateSimilarity(
            $new['question'],
            $source['question']
        );
        
        // Check option similarity
        $option_similarity = $this->compareOptions($new, $source);
        
        $is_distinct = ($similarity < 85 && $option_similarity < 80);
        
        return [
            'is_distinct' => $is_distinct,
            'score' => $is_distinct ? 20 : 0,
            'similarity' => $similarity,
            'option_similarity' => $option_similarity
        ];
    }

    private function validateStructure($question) {
        $errors = [];
        $score = 25;
        
        // Check required fields
        $required = ['question', 'opsi_a', 'opsi_b', 'opsi_c', 'opsi_d', 'jawaban_benar'];
        foreach ($required as $field) {
            if (empty($question[$field])) {
                $errors[] = "Missing required field: $field";
                $score -= 5;
            }
        }
        
        // Validate answer key
        if (!in_array(strtoupper($question['jawaban_benar']), ['A', 'B', 'C', 'D'])) {
            $errors[] = "Invalid answer key: {$question['jawaban_benar']}";
            $score -= 5;
        }
        
        // Check option uniqueness
        $options = [
            $question['opsi_a'],
            $question['opsi_b'],
            $question['opsi_c'],
            $question['opsi_d']
        ];
        if (count(array_unique($options)) !== 4) {
            $errors[] = "Options are not unique";
            $score -= 5;
        }
        
        return [
            'is_valid' => empty($errors),
            'errors' => $errors,
            'score' => max(0, $score)
        ];
    }

    private function validateTOEFLCompliance($question) {
        $violations = [];
        $score = 25;
        
        $section = $question['section'] ?? 'reading';
        
        // Section-specific rules
        if ($section === 'listening') {
            // Part A questions should be ≤15 words
            if (isset($question['part']) && $question['part'] === 'A') {
                $word_count = str_word_count($question['question']);
                if ($word_count > 15) {
                    $violations[] = "Listening Part A question exceeds 15 words (found: $word_count)";
                    $score -= 5;
                }
            }
            
            // Options should be concise phrases (≤7 words)
            foreach (['opsi_a', 'opsi_b', 'opsi_c', 'opsi_d'] as $opt) {
                $opt_words = str_word_count($question[$opt] ?? '');
                if ($opt_words > 7) {
                    $violations[] = "Listening option '$opt' exceeds 7 words";
                    $score -= 2;
                }
            }
        }
        
        if ($section === 'reading') {
            // First question should be main idea
            if (isset($question['question_order']) && $question['question_order'] === 1) {
                if (stripos($question['question'], 'main') === false && 
                    stripos($question['question'], 'primarily') === false) {
                    $violations[] = "First reading question should be about main idea";
                    $score -= 5;
                }
            }
        }
        
        if ($section === 'structure') {
            // Completion should have one blank
            if ($question['question_type'] === 'completion') {
                if (substr_count($question['question'], '_____') !== 1) {
                    $violations[] = "Structure completion should have exactly one blank";
                    $score -= 5;
                }
            }
        }
        
        return [
            'is_compliant' => empty($violations),
            'violations' => $violations,
            'score' => max(0, $score)
        ];
    }

    private function calculateSimilarity($text1, $text2) {
        // Use Levenshtein distance for similarity
        $lev = levenshtein(strtolower($text1), strtolower($text2));
        $max_len = max(strlen($text1), strlen($text2));
        
        if ($max_len === 0) return 0;
        
        $similarity = (1 - ($lev / $max_len)) * 100;
        
        // Also check word-level similarity
        $words1 = explode(' ', strtolower($text1));
        $words2 = explode(' ', strtolower($text2));
        
        $common_words = array_intersect($words1, $words2);
        $word_similarity = (count($common_words) / max(count($words1), count($words2))) * 100;
        
        // Return average
        return ($similarity + $word_similarity) / 2;
    }
}
```

---

## 6. Quality Assessment Automation

### 6.1 Quality Dimensions

| Dimension | Metrics | Threshold |
|-----------|---------|-----------|
| **Distractor Quality** | Plausibility, Parallelism, Grammar | ≥75% plausible |
| **Question Stem** | Clarity, Conciseness, Grammar | ≥80% clarity |
| **Answer Key** | Correctness, Logic | 100% correct |
| **Cognitive Alignment** | Level matching | ≥90% match |

### 6.2 Quality Checker Implementation

```php
class QualityAssessmentEngine {
    
    public function assessQuality($question) {
        return [
            'distractor_quality' => $this->assessDistractors($question),
            'stem_quality' => $this->assessStem($question),
            'answer_key_quality' => $this->assessAnswerKey($question),
            'cognitive_alignment' => $this->assessCognitiveLevel($question),
            'overall_score' => 0 // Calculated below
        ];
    }

    private function assessDistractors($question) {
        $options = [
            'A' => $question['opsi_a'],
            'B' => $question['opsi_b'],
            'C' => $question['opsi_c'],
            'D' => $question['opsi_d']
        ];
        
        $correct_key = strtoupper($question['jawaban_benar']);
        $correct_option = $options[$correct_key];
        
        $plausibility_score = 0;
        $parallelism_score = 0;
        
        // Check plausibility (distractors should be plausible)
        foreach ($options as $key => $option) {
            if ($key === $correct_key) continue;
            
            // Distractor should not be obviously wrong
            if (!$this->isObviouslyWrong($option, $correct_option)) {
                $plausibility_score++;
            }
        }
        
        // Check parallelism in option structure
        $option_lengths = array_map('strlen', $options);
        $length_variance = $this->calculateVariance($option_lengths);
        
        // Good parallelism = similar lengths
        $parallelism_score = ($length_variance < 500) ? 4 : ($length_variance < 1000) ? 2 : 0;
        
        return [
            'plausibility' => ($plausibility_score / 3) * 100,
            'parallelism' => ($parallelism_score / 4) * 100,
            'score' => (($plausibility_score / 3) * 0.6 + ($parallelism_score / 4) * 0.4) * 25
        ];
    }

    private function assessStem($question) {
        $stem = $question['question'];
        
        $checks = [
            'has_clear_focus' => $this->hasClearFocus($stem),
            'is_grammatical' => $this->isGrammatical($stem),
            'is_concise' => str_word_count($stem) <= 20,
            'no_redundancy' => !$this->hasRedundancy($stem)
        ];
        
        $score = (array_sum($checks) / count($checks)) * 25;
        
        return [
            'checks' => $checks,
            'score' => $score
        ];
    }

    private function assessAnswerKey($question) {
        $correct_key = strtoupper($question['jawaban_benar']);
        $options = [
            'A' => $question['opsi_a'],
            'B' => $question['opsi_b'],
            'C' => $question['opsi_c'],
            'D' => $question['opsi_d']
        ];
        
        // Verify answer exists
        if (!isset($options[$correct_key])) {
            return [
                'is_correct' => false,
                'score' => 0,
                'error' => 'Answer key does not match any option'
            ];
        }
        
        // Verify option is not empty
        if (empty(trim($options[$correct_key]))) {
            return [
                'is_correct' => false,
                'score' => 0,
                'error' => 'Correct answer option is empty'
            ];
        }
        
        return [
            'is_correct' => true,
            'score' => 25
        ];
    }

    private function assessCognitiveLevel($question) {
        // Determine expected cognitive level
        $expected_level = $question['difficulty_level'] ?? 2;
        
        // Analyze question for cognitive indicators
        $indicators = $this->analyzeCognitiveIndicators($question);
        
        $matched_level = $this->determineLevel($indicators);
        
        $alignment = ($matched_level === $expected_level) ? 100 : 
                     (abs($matched_level - $expected_level) === 1) ? 75 : 50;
        
        return [
            'expected_level' => $expected_level,
            'determined_level' => $matched_level,
            'alignment' => $alignment,
            'indicators' => $indicators,
            'score' => ($alignment / 100) * 25
        ];
    }

    private function analyzeCognitiveIndicators($question) {
        $stem = strtolower($question['question']);
        
        return [
            'has_recognition' => preg_match('/\b(what is|who is|where is|when did)\b/', $stem),
            'has_comprehension' => preg_match('/\b(mean|suggest|imply|indicate)\b/', $stem),
            'has_analysis' => preg_match('/\b(compare|contrast|analyze|differentiate)\b/', $stem),
            'has_evaluation' => preg_match('/\b(best|most|agree|disagree|opinion)\b/', $stem),
            'has_inference' => preg_match('/\b(infer|conclude|likely|probably)\b/', $stem)
        ];
    }
}
```

---

## 7. Database Schema Design

### 7.1 New Tables

```sql
-- =====================================================
-- UNIFIED ASSESSMENT ENGINE TABLES
-- Created: 2026-02-16
-- =====================================================

-- --------------------------------------------------------
-- Table: generation_templates
-- Purpose: Store question templates for generation
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `generation_templates` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `section` ENUM('listening', 'structure', 'reading') NOT NULL,
    `part` VARCHAR(10) DEFAULT NULL COMMENT 'A, B, C, or NULL for reading',
    `question_type` VARCHAR(50) NOT NULL COMMENT 'main_idea, vocabulary, etc.',
    `template_text` TEXT NOT NULL COMMENT 'Template with [VARIABLES]',
    `variables` JSON DEFAULT NULL COMMENT '["SPEAKER", "TOPIC", "WORD"]',
    `cognitive_level` TINYINT UNSIGNED DEFAULT 2 COMMENT '1-4',
    `usage_count` INT UNSIGNED DEFAULT 0,
    `success_rate` DECIMAL(5,2) DEFAULT 0 COMMENT 'Percentage of successful generations',
    `is_active` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_section_part` (`section`, `part`),
    INDEX `idx_question_type` (`question_type`),
    INDEX `idx_cognitive_level` (`cognitive_level`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: grammar_rules
-- Purpose: Store grammar rules for structure questions
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `grammar_rules` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `rule_category` VARCHAR(50) NOT NULL COMMENT 'conjunctions, verb_tenses, etc.',
    `rule_name` VARCHAR(100) NOT NULL,
    `pattern_template` TEXT NOT NULL COMMENT 'Base pattern with placeholders',
    `error_patterns` JSON DEFAULT NULL COMMENT 'Common error patterns',
    `difficulty_weight` TINYINT UNSIGNED DEFAULT 2 COMMENT '1-4',
    `frequency_weight` TINYINT UNSIGNED DEFAULT 3 COMMENT '1-5 how often tested',
    `examples` JSON DEFAULT NULL COMMENT 'Example sentences',
    `is_active` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_category` (`rule_category`),
    INDEX `idx_difficulty` (`difficulty_weight`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: generation_sessions
-- Purpose: Track question generation sessions
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `generation_sessions` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `session_uuid` VARCHAR(36) NOT NULL UNIQUE,
    `methodology` ENUM('template', 'passage', 'grammar', 'mmp') NOT NULL,
    `section` ENUM('listening', 'structure', 'reading') NOT NULL,
    `part` VARCHAR(10) DEFAULT NULL,
    `target_count` INT UNSIGNED DEFAULT 0,
    `generated_count` INT UNSIGNED DEFAULT 0,
    `validated_count` INT UNSIGNED DEFAULT 0,
    `rejected_count` INT UNSIGNED DEFAULT 0,
    `source_reference_id` INT UNSIGNED DEFAULT NULL COMMENT 'For MMP transformations',
    `parameters` JSON DEFAULT NULL COMMENT 'Generation parameters used',
    `status` ENUM('pending', 'processing', 'completed', 'failed') DEFAULT 'pending',
    `started_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `completed_at` TIMESTAMP NULL DEFAULT NULL,
    `duration_seconds` INT UNSIGNED DEFAULT NULL,
    `created_by` INT UNSIGNED DEFAULT NULL,
    INDEX `idx_uuid` (`session_uuid`),
    INDEX `idx_methodology` (`methodology`),
    INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: generated_questions
-- Purpose: Store generated questions before approval
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `generated_questions` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `session_id` INT UNSIGNED NOT NULL,
    `reference_question_id` INT UNSIGNED DEFAULT NULL COMMENT 'Source question for MMP',
    `generation_method` ENUM('template', 'passage', 'grammar', 'mmp') NOT NULL,
    `section` ENUM('listening', 'structure', 'reading') NOT NULL,
    `part` VARCHAR(10) DEFAULT NULL,
    `question_type` VARCHAR(50) NOT NULL,
    `question_text` TEXT NOT NULL,
    `options` JSON NOT NULL COMMENT '{"A": "...", "B": "...", "C": "...", "D": "..."}',
    `correct_answer` CHAR(1) NOT NULL,
    `passage_id` INT UNSIGNED DEFAULT NULL COMMENT 'For reading/listening',
    `audio_id` INT UNSIGNED DEFAULT NULL,
    `cognitive_level` TINYINT UNSIGNED DEFAULT 2 COMMENT '1-4',
    `skill_taxonomy` VARCHAR(100) DEFAULT NULL,
    `difficulty_score` DECIMAL(4,2) DEFAULT NULL COMMENT 'Calculated difficulty',
    -- Validation Results
    `identity_score` DECIMAL(5,2) DEFAULT NULL COMMENT 'Similarity to source',
    `structure_score` DECIMAL(5,2) DEFAULT NULL,
    `toefl_compliance` TINYINT(1) DEFAULT 0,
    `quality_score` DECIMAL(5,2) DEFAULT NULL,
    `validation_status` ENUM('pending', 'passed', 'failed', 'manual_review') DEFAULT 'pending',
    `validation_errors` JSON DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`session_id`) REFERENCES `generation_sessions`(`id`) ON DELETE CASCADE,
    INDEX `idx_session` (`session_id`),
    INDEX `idx_section` (`section`),
    INDEX `idx_validation_status` (`validation_status`),
    INDEX `idx_cognitive_level` (`cognitive_level`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: validation_logs
-- Purpose: Detailed validation audit trail
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `validation_logs` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `question_id` INT UNSIGNED NOT NULL,
    `validation_type` VARCHAR(50) NOT NULL COMMENT 'identity, structure, quality, etc.',
    `check_name` VARCHAR(100) NOT NULL,
    `check_result` TINYINT(1) NOT NULL COMMENT '1=pass, 0=fail',
    `score` DECIMAL(5,2) DEFAULT NULL,
    `details` TEXT DEFAULT NULL,
    `checked_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`question_id`) REFERENCES `generated_questions`(`id`) ON DELETE CASCADE,
    INDEX `idx_question` (`question_id`),
    INDEX `idx_type` (`validation_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: quality_metrics
-- Purpose: Aggregate quality metrics over time
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `quality_metrics` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `metric_date` DATE NOT NULL,
    `section` ENUM('listening', 'structure', 'reading') NOT NULL,
    `methodology` ENUM('template', 'passage', 'grammar', 'mmp') DEFAULT NULL,
    `total_generated` INT UNSIGNED DEFAULT 0,
    `total_validated` INT UNSIGNED DEFAULT 0,
    `validation_rate` DECIMAL(5,2) DEFAULT 0 COMMENT 'Percentage passed',
    `avg_quality_score` DECIMAL(5,2) DEFAULT 0,
    `avg_difficulty_score` DECIMAL(4,2) DEFAULT 0,
    `avg_identity_score` DECIMAL(5,2) DEFAULT 0 COMMENT 'Avg similarity to source',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_daily_section` (`metric_date`, `section`, `methodology`),
    INDEX `idx_date` (`metric_date`),
    INDEX `idx_section` (`section`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 7.2 Updated Reference Questions Table

```sql
-- Add columns to existing reference_questions table
ALTER TABLE `reference_questions` 
ADD COLUMN IF NOT EXISTS `usage_count` INT UNSIGNED DEFAULT 0 COMMENT 'Times used for MMP',
ADD COLUMN IF NOT EXISTS `generation_count` INT UNSIGNED DEFAULT 0 COMMENT 'Questions generated from this',
ADD COLUMN IF NOT EXISTS `avg_similarity_score` DECIMAL(5,2) DEFAULT NULL COMMENT 'Avg similarity when transformed',
ADD COLUMN IF NOT EXISTS `success_rate` DECIMAL(5,2) DEFAULT NULL COMMENT 'Successful transformation rate',
ADD COLUMN IF NOT EXISTS `cognitive_level` TINYINT UNSIGNED DEFAULT 2 COMMENT '1-4 Override',
ADD COLUMN IF NOT EXISTS `metadata` JSON DEFAULT NULL COMMENT 'Additional extraction metadata';
```

---

## 8. API Endpoint Specifications

### 8.1 Generation Endpoints

| Endpoint | Method | Description | Parameters |
|----------|--------|-------------|------------|
| `/api/generate/template` | POST | Generate from template | `section`, `part`, `count`, `difficulty` |
| `/api/generate/passage` | POST | Generate from passage | `passage_id`, `passage_text`, `count` |
| `/api/generate/grammar` | POST | Generate grammar questions | `rule_type`, `count`, `difficulty` |
| `/api/generate/mmp` | POST | Transform reference question | `reference_id`, `count`, `target_difficulty` |
| `/api/generate/batch` | POST | Multiple methodologies | `requests[]` |

### 8.2 Validation Endpoints

| Endpoint | Method | Description | Parameters |
|----------|--------|-------------|------------|
| `/api/validate/question` | POST | Validate single question | `question_id` or `question_data` |
| `/api/validate/batch` | POST | Validate multiple questions | `question_ids[]` |
| `/api/validate/quality` | POST | Run quality assessment | `question_id` |

### 8.3 Session Management

| Endpoint | Method | Description | Parameters |
|----------|--------|-------------|------------|
| `/api/session/create` | POST | Create generation session | `methodology`, `section`, `target_count` |
| `/api/session/status` | GET | Get session status | `session_id` |
| `/api/session/results` | GET | Get session questions | `session_id`, `status_filter` |

### 8.4 Template & Rules Management

| Endpoint | Method | Description |
|----------|--------|-------------|
| `/api/templates/list` | GET | List all templates |
| `/api/templates/create` | POST | Add new template |
| `/api/templates/update` | PUT | Update template |
| `/api/rules/list` | GET | List grammar rules |
| `/api/rules/create` | POST | Add new rule |

### 8.5 API Response Format

```json
// Success Response
{
    "success": true,
    "data": { ... },
    "meta": {
        "execution_time": "1.234s",
        "timestamp": "2026-02-16T10:00:00Z"
    }
}

// Error Response
{
    "success": false,
    "error": {
        "code": "VALIDATION_FAILED",
        "message": "Question failed validation",
        "details": [
            {
                "check": "identity_score",
                "expected": "<85%",
                "actual": "92%",
                "severity": "error"
            }
        ]
    }
}
```

---

## 9. File Structure Recommendation

### 9.1 New Directory Structure

```
includes/
├── assessment_engine/
│   ├── AssessmentEngine.php          # Main orchestrator
│   ├── generators/
│   │   ├── BaseGenerator.php         # Abstract base class
│   │   ├── TemplateGenerator.php     # Methodology A
│   │   ├── PassageGenerator.php      # Methodology B
│   │   ├── GrammarGenerator.php      # Methodology C
│   │   └── MMPGenerator.php          # Minimal Modification Protocol
│   ├── validators/
│   │   ├── BaseValidator.php
│   │   ├── IdentityValidator.php
│   │   ├── StructureValidator.php
│   │   ├── TOEFLComplianceValidator.php
│   │   └── QualityValidator.php
│   ├── quality/
│   │   ├── QualityAssessor.php
│   │   ├── DistractorAnalyzer.php
│   │   └── CognitiveAnalyzer.php
│   ├── templates/
│   │   ├── TemplateManager.php
│   │   └── template_data.json
│   ├── rules/
│   │   ├── GrammarRuleManager.php
│   │   └── grammar_rules.json
│   └── helpers/
│       ├── NLPHelper.php
│       └── SimilarityHelper.php

api/
├── index.php                          # API router
├── generate.php                      # Generation endpoints
├── validate.php                      # Validation endpoints
├── templates.php                     # Template management
├── rules.php                         # Grammar rules management
└── sessions.php                      # Session management

admin/
├── assessment_engine.php             # Main dashboard
├── generator_template.php            # Template-based generator UI
├── generator_passage.php             # Passage-driven generator UI
├── generator_grammar.php             # Grammar generator UI
├── generator_mmp.php                 # MMP transformation UI
├── validation_results.php            # Validation results viewer
├── quality_dashboard.php             # Quality metrics dashboard
└── ajax/
    ├── generate_template.php
    ├── generate_passage.php
    ├── generate_grammar.php
    ├── generate_mmp.php
    ├── validate_question.php
    └── get_quality_metrics.php

migrations/
├── create_assessment_engine_tables.sql
└── update_reference_questions.sql
```

### 9.2 Integration with Existing Files

| Existing File | Integration Point |
|--------------|-------------------|
| `includes/ai_helper.php` | Reuse `callAI()` function for AI transformations |
| `includes/question_generator.php` | Integrate with new `TemplateGenerator` |
| `includes/toefl_question_templates.php` | Migrate templates to database + JSON |
| `includes/skill_taxonomy.php` | Use for cognitive level mapping |
| `admin/ai_generator_*.php` | Extend with new methodology options |

---

## 10. Integration Points

### 10.1 Existing System Integration

```php
// Integration with existing AI helper
require_once 'includes/ai_helper.php';

// Integration with existing templates
require_once 'includes/toefl_question_templates.php';

// Integration with existing skill taxonomy
require_once 'includes/skill_taxonomy.php';
```

### 10.2 Database Integration

```php
// Use existing database connection
global $conn;

// New tables use same connection
$conn->query("INSERT INTO generation_sessions ...");
$conn->query("INSERT INTO generated_questions ...");
```

### 10.3 Admin Panel Integration

```php
// Add to existing sidebar
$menu_items = [
    // ... existing items
    'assessment_engine' => [
        'label' => 'Assessment Engine',
        'icon' => 'fa-robot',
        'children' => [
            ['url' => 'assessment_engine.php', 'label' => 'Dashboard'],
            ['url' => 'generator_template.php', 'label' => 'Template Generator'],
            ['url' => 'generator_passage.php', 'label' => 'Passage Generator'],
            ['url' => 'generator_grammar.php', 'label' => 'Grammar Generator'],
            ['url' => 'generator_mmp.php', 'label' => 'MMP Transform'],
            ['url' => 'quality_dashboard.php', 'label' => 'Quality Dashboard']
        ]
    ]
];
```

---

## 11. Implementation Roadmap

### Phase 1: Foundation (Week 1-2)
- [ ] Create database tables
- [ ] Set up directory structure
- [ ] Implement base generator classes
- [ ] Integrate with existing AI helper

### Phase 2: Generators (Week 3-4)
- [ ] Implement Template Generator
- [ ] Implement Passage Generator
- [ ] Implement Grammar Generator
- [ ] Create admin UIs for each

### Phase 3: MMP & Validation (Week 5-6)
- [ ] Implement Minimal Modification Protocol
- [ ] Build validation engine
- [ ] Create quality assessment system

### Phase 4: UI & Integration (Week 7-8)
- [ ] Create main dashboard
- [ ] Build quality dashboard
- [ ] Integrate with existing admin panel
- [ ] Add API endpoints

### Phase 5: Testing & Refinement (Week 9-10)
- [ ] Unit testing
- [ ] Integration testing
- [ ] Performance optimization
- [ ] Documentation

---

## 12. Appendices

### Appendix A: Cognitive Level Indicators

| Level | Listening Indicators | Reading Indicators | Structure Indicators |
|-------|---------------------|-------------------|---------------------|
| 1 | "Where does this conversation take place?" | "According to the passage..." | Basic subject-verb agreement |
| 2 | "What does the speaker mean?" | "The word...means..." | Simple tenses |
| 3 | "What can be inferred..." | "It can be inferred..." | Complex clauses |
| 4 | "What does the speaker imply about..." | "The author's attitude is..." | Advanced transformations |

### Appendix B: Template Variable Reference

| Variable | Section | Description | Example |
|----------|---------|-------------|---------|
| `[SPEAKER]` | Listening | Person being asked about | man, woman, professor |
| `[TOPIC]` | Listening/Reading | Main subject | homework, research |
| `[WORD]` | Reading | Vocabulary word | implement, facilitate |
| `[LINE]` | Reading | Line number reference | 12, 35 |
| `[PRONOUN]` | Reading | Pronoun to test | it, they, this |
| `[BLANK]` | Structure | Completion blank | _____ |
| `[ERROR]` | Structure | Error position marker | (A) (B) (C) (D) |

### Appendix C: Error Codes

| Code | Description | Resolution |
|------|-------------|------------|
| `ID_001` | Question too similar to source | Apply more transformations |
| `ST_001` | Invalid question format | Check template syntax |
| `TOEFL_001` | Part A listening exceeds word limit | Reduce question length |
| `TOEFL_002` | First reading question not main idea | Use main idea template |
| `QUAL_001` | Distractor not plausible | Improve distractor quality |
| `QUAL_002` | Options lack parallelism | Align option structure |

---

**Document Version:** 1.0  
**Last Updated:** 2026-02-16  
**Author:** Architecture Design  
**Status:** Ready for Implementation Review
