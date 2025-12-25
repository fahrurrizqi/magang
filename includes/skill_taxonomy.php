<?php
// includes/skill_taxonomy.php
// Standard Micro-Skills Taxonomy for TOEFL ITP

/**
 * Listening Section Micro-Skills
 * Based on TOEFL ITP official skill categories
 */
function getListeningSkillTaxonomy()
{
    return [
        'main_idea' => [
            'label' => 'Main Idea',
            'description' => 'Identifying the central topic or purpose of a conversation/lecture'
        ],
        'detail_question' => [
            'label' => 'Detail Question',
            'description' => 'Recalling specific information explicitly stated'
        ],
        'inference' => [
            'label' => 'Inference',
            'description' => 'Drawing conclusions from implied information'
        ],
        'speaker_purpose' => [
            'label' => 'Speaker Purpose',
            'description' => 'Understanding why the speaker said something'
        ],
        'speaker_attitude' => [
            'label' => 'Speaker Attitude',
            'description' => 'Identifying tone, opinion, or feelings from context'
        ],
        'function' => [
            'label' => 'Function',
            'description' => 'Understanding the purpose or role of a phrase/expression'
        ],
        'connection' => [
            'label' => 'Connection',
            'description' => 'Recognizing relationships between ideas (cause-effect, contrast, etc.)'
        ],
        'idiomatic_expression' => [
            'label' => 'Idiomatic Expression',
            'description' => 'Understanding non-literal phrases and idioms'
        ],
        'negative_statement' => [
            'label' => 'Negative Statement',
            'description' => 'Processing negative logic (hardly, rarely, neither, nor, etc.)'
        ]
    ];
}

/**
 * Reading Section Micro-Skills
 * Based on TOEFL ITP official skill categories
 */
function getReadingSkillTaxonomy()
{
    return [
        'main_idea' => [
            'label' => 'Main Idea',
            'description' => 'Identifying the overall theme or central point of a passage'
        ],
        'stated_detail' => [
            'label' => 'Stated Detail',
            'description' => 'Finding explicitly mentioned facts or information'
        ],
        'negative_fact' => [
            'label' => 'Negative Fact (EXCEPT/NOT)',
            'description' => 'Identifying information NOT mentioned (EXCEPT questions)'
        ],
        'inference' => [
            'label' => 'Inference',
            'description' => 'Drawing logical conclusions from passage evidence'
        ],
        'vocabulary_context' => [
            'label' => 'Vocabulary in Context',
            'description' => 'Determining word meaning from surrounding context'
        ],
        'reference' => [
            'label' => 'Reference',
            'description' => 'Identifying what pronouns or demonstratives refer to'
        ],
        'sentence_insertion' => [
            'label' => 'Sentence Insertion',
            'description' => 'Determining where a sentence best fits logically'
        ],
        'rhetorical_purpose' => [
            'label' => 'Rhetorical Purpose',
            'description' => 'Understanding why author included specific information'
        ],
        'factual_information' => [
            'label' => 'Factual Information',
            'description' => 'Verifying claims or statements from the passage'
        ]
    ];
}

/**
 * Get skill label by type
 */
function getSkillLabel($section, $skill_type)
{
    if ($section === 'listening') {
        $taxonomy = getListeningSkillTaxonomy();
    } elseif ($section === 'reading') {
        $taxonomy = getReadingSkillTaxonomy();
    } else {
        return ucfirst($skill_type);
    }

    return $taxonomy[$skill_type]['label'] ?? ucfirst(str_replace('_', ' ', $skill_type));
}

/**
 * Get all skill types as dropdown options
 */
function getSkillOptions($section)
{
    $taxonomy = ($section === 'listening')
        ? getListeningSkillTaxonomy()
        : getReadingSkillTaxonomy();

    $options = [];
    foreach ($taxonomy as $key => $data) {
        $options[$key] = $data['label'];
    }
    return $options;
}
?>