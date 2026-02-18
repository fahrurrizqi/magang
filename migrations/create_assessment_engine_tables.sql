-- =====================================================
-- Unified Assessment Engine Database Schema
-- Created: 2026-02-16
-- Description: Core tables for AI-powered question generation
--              with template, passage, grammar, and MMP methods
-- =====================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

-- =====================================================
-- Table: generation_templates
-- Purpose: Store question templates for template-based generation
-- =====================================================
CREATE TABLE IF NOT EXISTS `generation_templates` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `template_name` VARCHAR(255) NOT NULL COMMENT 'Human-readable template name',
    `section` ENUM('listening', 'structure', 'reading') NOT NULL COMMENT 'TOEFL section',
    `question_type` VARCHAR(100) NOT NULL COMMENT 'Type: main_idea, detail, vocabulary, etc.',
    `template_pattern` TEXT NOT NULL COMMENT 'Question template with placeholders',
    `stem_pattern` TEXT NOT NULL COMMENT 'Question stem pattern',
    `option_patterns` JSON NOT NULL COMMENT 'Array of option generation patterns',
    `correct_answer_pattern` VARCHAR(10) NOT NULL DEFAULT 'A' COMMENT 'Default correct answer pattern',
    `cognitive_level` ENUM('1', '2', '3', '4') NOT NULL DEFAULT '2' COMMENT 'Bloom taxonomy level',
    `difficulty_weight` INT NOT NULL DEFAULT 5 COMMENT 'Difficulty 1-10',
    `usage_count` INT NOT NULL DEFAULT 0 COMMENT 'Times template has been used',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Template availability',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_section_type` (`section`, `question_type`),
    INDEX `idx_cognitive_level` (`cognitive_level`),
    INDEX `idx_difficulty` (`difficulty_weight`),
    INDEX `idx_is_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Question generation templates';

-- =====================================================
-- Table: grammar_rules
-- Purpose: Store grammar rules for rule-based structure questions
-- =====================================================
CREATE TABLE IF NOT EXISTS `grammar_rules` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `rule_name` VARCHAR(255) NOT NULL COMMENT 'Human-readable rule name',
    `grammar_category` VARCHAR(100) NOT NULL COMMENT 'e.g., subject-verb agreement, verb tense',
    `rule_description` TEXT NOT NULL COMMENT 'Detailed rule explanation',
    `example_sentences` JSON NOT NULL COMMENT 'Array of example sentences',
    `common_errors` JSON NOT NULL COMMENT 'Common mistakes for distractors',
    `difficulty_level` ENUM('1', '2', '3', '4') NOT NULL DEFAULT '2' COMMENT 'Rule complexity',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Rule availability',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_category` (`grammar_category`),
    INDEX `idx_difficulty_level` (`difficulty_level`),
    INDEX `idx_is_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Grammar rules for structure questions';

-- =====================================================
-- Table: generation_sessions
-- Purpose: Track question generation sessions
-- =====================================================
CREATE TABLE IF NOT EXISTS `generation_sessions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `session_type` ENUM('template', 'passage', 'grammar', 'mmp', 'hybrid') NOT NULL COMMENT 'Generation method used',
    `source_reference_id` INT DEFAULT NULL COMMENT 'Link to reference_questions for MMP method',
    `parameters` JSON DEFAULT NULL COMMENT 'Generation parameters and settings',
    `status` ENUM('pending', 'processing', 'completed', 'failed') NOT NULL DEFAULT 'pending' COMMENT 'Session status',
    `total_generated` INT NOT NULL DEFAULT 0 COMMENT 'Total questions generated',
    `validated_count` INT NOT NULL DEFAULT 0 COMMENT 'Questions passing validation',
    `approved_count` INT NOT NULL DEFAULT 0 COMMENT 'Questions approved for use',
    `created_by` INT NOT NULL COMMENT 'Admin user ID who initiated',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `completed_at` TIMESTAMP NULL DEFAULT NULL COMMENT 'When session finished',
    INDEX `idx_session_type` (`session_type`),
    INDEX `idx_status` (`status`),
    INDEX `idx_created_by` (`created_by`),
    INDEX `idx_created_at` (`created_at`),
    CONSTRAINT `fk_session_reference` FOREIGN KEY (`source_reference_id`) 
        REFERENCES `reference_questions`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Question generation session tracking';

-- =====================================================
-- Table: generated_questions
-- Purpose: Store AI-generated questions with validation status
-- =====================================================
CREATE TABLE IF NOT EXISTS `generated_questions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `session_id` INT NOT NULL COMMENT 'Link to generation session',
    `reference_question_id` INT DEFAULT NULL COMMENT 'Original question if MMP method',
    `generation_method` ENUM('template', 'passage', 'grammar', 'mmp') NOT NULL COMMENT 'How question was generated',
    `section` ENUM('listening', 'structure', 'reading') NOT NULL COMMENT 'TOEFL section',
    `question_type` VARCHAR(100) NOT NULL COMMENT 'Type of question',
    `passage_text` TEXT DEFAULT NULL COMMENT 'Reading passage or context',
    `audio_transcript` TEXT DEFAULT NULL COMMENT 'Listening transcript',
    `question_stem` TEXT NOT NULL COMMENT 'Question text',
    `option_a` TEXT NOT NULL COMMENT 'Option A',
    `option_b` TEXT NOT NULL COMMENT 'Option B',
    `option_c` TEXT NOT NULL COMMENT 'Option C',
    `option_d` TEXT NOT NULL COMMENT 'Option D',
    `correct_answer` ENUM('A', 'B', 'C', 'D') NOT NULL COMMENT 'Correct answer',
    `explanation` TEXT DEFAULT NULL COMMENT 'Answer explanation',
    `cognitive_level` INT NOT NULL DEFAULT 2 COMMENT 'Bloom taxonomy 1-4',
    `difficulty_score` DECIMAL(3,2) NOT NULL DEFAULT 5.00 COMMENT 'Difficulty 1.00-10.00',
    `validation_status` ENUM('pending', 'validated', 'rejected', 'approved') NOT NULL DEFAULT 'pending' COMMENT 'Validation state',
    `validation_notes` TEXT DEFAULT NULL COMMENT 'Validation feedback',
    `similarity_score` DECIMAL(5,2) DEFAULT NULL COMMENT 'Similarity to reference (for MMP)',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_session_id` (`session_id`),
    INDEX `idx_reference_question` (`reference_question_id`),
    INDEX `idx_generation_method` (`generation_method`),
    INDEX `idx_section` (`section`),
    INDEX `idx_question_type` (`question_type`),
    INDEX `idx_cognitive_level` (`cognitive_level`),
    INDEX `idx_validation_status` (`validation_status`),
    INDEX `idx_created_at` (`created_at`),
    CONSTRAINT `fk_question_session` FOREIGN KEY (`session_id`) 
        REFERENCES `generation_sessions`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_question_reference` FOREIGN KEY (`reference_question_id`) 
        REFERENCES `reference_questions`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='AI-generated questions storage';

-- =====================================================
-- Table: validation_logs
-- Purpose: Track validation results for generated questions
-- =====================================================
CREATE TABLE IF NOT EXISTS `validation_logs` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `question_id` INT NOT NULL COMMENT 'Link to generated question',
    `validation_type` VARCHAR(100) NOT NULL COMMENT 'Type: similarity, quality, difficulty, etc.',
    `validation_result` ENUM('pass', 'fail', 'warning') NOT NULL COMMENT 'Validation outcome',
    `details` JSON DEFAULT NULL COMMENT 'Detailed validation data',
    `similarity_score` DECIMAL(5,2) DEFAULT NULL COMMENT 'Similarity percentage if applicable',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_question_id` (`question_id`),
    INDEX `idx_validation_type` (`validation_type`),
    INDEX `idx_validation_result` (`validation_result`),
    INDEX `idx_created_at` (`created_at`),
    CONSTRAINT `fk_validation_question` FOREIGN KEY (`question_id`) 
        REFERENCES `generated_questions`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Question validation logs';

-- =====================================================
-- Table: quality_metrics
-- Purpose: Store quality assessment metrics for questions
-- =====================================================
CREATE TABLE IF NOT EXISTS `quality_metrics` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `question_id` INT NOT NULL UNIQUE COMMENT 'Link to generated question (one-to-one)',
    `distractor_quality_score` DECIMAL(5,2) NOT NULL DEFAULT 0.00 COMMENT 'Distractor plausibility 0-100',
    `stem_clarity_score` DECIMAL(5,2) NOT NULL DEFAULT 0.00 COMMENT 'Question clarity 0-100',
    `answer_key_correctness` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Is answer actually correct',
    `cognitive_level_accuracy` DECIMAL(5,2) NOT NULL DEFAULT 0.00 COMMENT 'Cognitive level match 0-100',
    `overall_quality_score` DECIMAL(5,2) NOT NULL DEFAULT 0.00 COMMENT 'Combined quality 0-100',
    `assessment_details` JSON DEFAULT NULL COMMENT 'Detailed scoring breakdown',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_question_id` (`question_id`),
    INDEX `idx_overall_score` (`overall_quality_score`),
    CONSTRAINT `fk_metrics_question` FOREIGN KEY (`question_id`) 
        REFERENCES `generated_questions`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Question quality metrics';

-- =====================================================
-- Alter: Add columns to reference_questions
-- Purpose: Enhance reference questions with cognitive data
-- =====================================================
ALTER TABLE `reference_questions` 
    ADD COLUMN `cognitive_level` INT NOT NULL DEFAULT 2 COMMENT 'Bloom taxonomy 1-4' AFTER `difficulty_level`,
    ADD COLUMN `difficulty_score` DECIMAL(3,2) NOT NULL DEFAULT 5.00 COMMENT 'Difficulty 1.00-10.00' AFTER `cognitive_level`,
    ADD COLUMN `usage_count` INT NOT NULL DEFAULT 0 COMMENT 'Times used in MMP generation' AFTER `difficulty_score`,
    ADD COLUMN `last_used_at` DATETIME DEFAULT NULL COMMENT 'Last used timestamp for MMP' AFTER `usage_count`,
    ADD INDEX `idx_cognitive_level` (`cognitive_level`),
    ADD INDEX `idx_difficulty_score` (`difficulty_score`),
    ADD INDEX `idx_usage_count` (`usage_count`);

-- =====================================================
-- Sample Data: generation_templates
-- =====================================================
INSERT INTO `generation_templates` (`template_name`, `section`, `question_type`, `template_pattern`, `stem_pattern`, `option_patterns`, `correct_answer_pattern`, `cognitive_level`, `difficulty_weight`) VALUES
-- Listening Part A Templates
('What does the speaker mean', 'listening', 'meaning_inference', 'What does the [SPEAKER] mean?', 'What does the [SPEAKER] mean when they say "[QUOTE]"?', '["[PARAPHRASE_A]", "[PARAPHRASE_B]", "[PARAPHRASE_C]", "[PARAPHRASE_D]"]', 'A', 2, 5),
('What will the speaker probably do', 'listening', 'prediction', 'What will the [SPEAKER] probably do next?', 'What will the [SPEAKER] probably do next?', '["[ACTION_A]", "[ACTION_B]", "[ACTION_C]", "[ACTION_D]"]', 'A', 3, 6),
('What suggestion is made', 'listening', 'suggestion', 'What suggestion is made by the [SPEAKER]?', 'What suggestion is made by the [SPEAKER]?', '["[SUGGESTION_A]", "[SUGGESTION_B]", "[SUGGESTION_C]", "[SUGGESTION_D]"]', 'A', 3, 7),

-- Listening Part B Templates
('Main topic of conversation', 'listening', 'main_idea', 'What is the main topic of this conversation?', 'What is the main topic of this conversation?', '["[TOPIC_A]", "[TOPIC_B]", "[TOPIC_C]", "[TOPIC_D]"]', 'A', 2, 4),
('Where does this take place', 'listening', 'inference', 'Where does this conversation most likely take place?', 'Where does this conversation most likely take place?', '["[LOCATION_A]", "[LOCATION_B]", "[LOCATION_C]", "[LOCATION_D]"]', 'A', 2, 5),

-- Listening Part C Templates
('Main topic of talk', 'listening', 'main_idea', 'What is the main topic of this talk?', 'What is the main topic of this talk?', '["[TOPIC_A]", "[TOPIC_B]", "[TOPIC_C]", "[TOPIC_D]"]', 'A', 2, 4),
('Speaker purpose', 'listening', 'purpose', 'What is the speaker\'s primary purpose?', 'What is the speaker\'s primary purpose in giving this talk?', '["[PURPOSE_A]", "[PURPOSE_B]", "[PURPOSE_C]", "[PURPOSE_D]"]', 'A', 3, 6),

-- Reading Templates
('Main idea question', 'reading', 'main_idea', 'What is the main topic of this passage?', 'What is the main topic of this passage?', '["[TOPIC_A]", "[TOPIC_B]", "[TOPIC_C]", "[TOPIC_D]"]', 'A', 2, 4),
('Vocabulary in context', 'reading', 'vocabulary', 'The word "[WORD]" in line [LINE] is closest in meaning to', 'The word "[WORD]" in line [LINE] is closest in meaning to', '["[MEANING_A]", "[MEANING_B]", "[MEANING_C]", "[MEANING_D]"]', 'A', 2, 5),
('Inference question', 'reading', 'inference', 'It can be inferred from the passage that', 'It can be inferred from the passage that', '["[INFERENCE_A]", "[INFERENCE_B]", "[INFERENCE_C]", "[INFERENCE_D]"]', 'A', 3, 7),
('Reference question', 'reading', 'reference', 'The word "[WORD]" in line [LINE] refers to', 'The word "[WORD]" in line [LINE] refers to', '["[REFERENCE_A]", "[REFERENCE_B]", "[REFERENCE_C]", "[REFERENCE_D]"]', 'A', 2, 5),
('Detail question', 'reading', 'detail', 'According to the passage,', 'According to the passage,', '["[FACT_A]", "[FACT_B]", "[FACT_C]", "[FACT_D]"]', 'A', 2, 4),
('Negative detail', 'reading', 'negative', 'All of the following are mentioned EXCEPT', 'All of the following are mentioned EXCEPT', '["[ITEM_A]", "[ITEM_B]", "[ITEM_C]", "[ITEM_D]"]', 'A', 3, 6),

-- Structure Templates
('Sentence completion', 'structure', 'completion', '[SENTENCE] _____', '[INCOMPLETE_SENTENCE]', '["[OPTION_A]", "[OPTION_B]", "[OPTION_C]", "[OPTION_D]"]', 'A', 2, 5),
('Error identification', 'structure', 'error_id', '[SENTENCE] (A) (B) (C) (D)', 'In the following sentence, there is a underlined part that might contain an error. Identify the part that would make the sentence incorrect.', '["A", "B", "C", "D"]', 'A', 2, 5);

-- =====================================================
-- Sample Data: grammar_rules
-- =====================================================
INSERT INTO `grammar_rules` (`rule_name`, `grammar_category`, `rule_description`, `example_sentences`, `common_errors`, `difficulty_level`) VALUES
('Subject-Verb Agreement', 'subject-verb agreement', 'The subject and verb must agree in number. Singular subjects take singular verbs; plural subjects take plural verbs.', '["The team wins every game.", "The books are on the shelf."]', '["Missing -s on third-person singular verb", "Wrong verb form with collective noun"]', 2),
('Present Simple Tense', 'verb tense', 'Use present simple for habits, general truths, and scheduled events.', '["She works at a bank.", "The sun rises in the east."]', '["Using past tense for general truths", "Missing -s in third person"]', 1),
('Past Simple Tense', 'verb tense', 'Use past simple for completed actions in the past.', '["They visited Paris last year.", "I studied English yesterday."]', '["Using present perfect instead", "Irregular verb mistakes"]', 2),
('Present Perfect Tense', 'verb tense', 'Use present perfect for actions that started in the past and continue to present, or past actions with present relevance.', '["She has lived here for five years.", "I have already eaten breakfast."]', '["Using past simple for experience", "Wrong time expression pairing"]', 3),
('Past Perfect Tense', 'verb tense', 'Use past perfect for actions completed before another past action.', '["By the time I arrived, the movie had started."]', '["Using past simple instead", "Missing auxiliary verb"]', 3),
('Passive Voice', 'voice', 'Use passive when the receiver of the action is more important than the doer.', '["The book was written by the author.", "The letters are being mailed today."]', '["Wrong tense in passive", "Missing by + agent"]', 3),
('Comparative Form', 'comparative', 'Use comparative adjectives to compare two things.', '["This book is more interesting than that one.", "She runs faster than him."]', '["Double comparative", "Using more + -er together"]', 2),
('Superlative Form', 'superlative', 'Use superlative adjectives to show the highest degree among three or more.', '["This is the most beautiful city in the world."]', '["Missing the before superlative", "Double superlative"]', 2),
('Conditional Type 1', 'conditionals', 'Real conditional for possible future situations.', '["If it rains, I will stay home."]', '["Using will in the if-clause", "Wrong verb form in if-clause"]', 3),
('Conditional Type 2', 'conditionals', 'Unreal conditional for hypothetical present situations.', '["If I won the lottery, I would buy a house."]', '["Using will instead of would", "Past tense error in main clause"]', 4),
('Gerund vs Infinitive', 'verb forms', 'Some verbs are followed by gerunds, others by infinitives.', '["I enjoy reading.", "She wants to travel."]', '["Confusing gerund and infinitive verbs", "Using base form after verb"]', 3),
('Relative Clauses', 'relative clauses', 'Use relative clauses to add information about a noun.', '["The man who called is my brother.", "The book that I bought is interesting."]', '["Missing relative pronoun", "Wrong relative pronoun choice"]', 3),
('Conjunctions', 'connectors', 'Use coordinating and subordinating conjunctions to connect ideas.', '["Although it was raining, we went for a walk.", "I stayed home because I was sick."]', '["Comma splice", "Wrong conjunction choice"]', 2),
('Parallel Structure', 'parallelism', 'Items in a list should have the same grammatical form.', '["She likes swimming, running, and cycling.", "To err is human, to forgive is divine."]', '["Mixing gerunds and infinitives", "Inconsistent grammatical forms"]', 4),
('Article Usage', 'articles', 'Use a/an for countable nouns, the for specific nouns, zero article for plurals/uncountables.', '["I need a book.", "The sun is bright.", "Water is essential."]', '["Using article with uncountable nouns", "Wrong article before vowel sound"]', 1);

COMMIT;
