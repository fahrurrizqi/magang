<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$website_title = getWebsiteTitle();

// Get filter params
$section_filter = $_GET['section'] ?? '';
$type_filter = $_GET['type'] ?? '';
$level_filter = $_GET['level'] ?? '';

// Build where clause
$where = ['1=1'];
$params = [];
$types = '';
if ($section_filter) {
    $where[] = "gq.section = ?";
    $params[] = $section_filter;
    $types .= 's';
}

if ($type_filter) {
    $where[] = "gq.question_type = ?";
    $params[] = $type_filter;
    $types .= 's';
}

if ($level_filter) {
    $where[] = "qm.cognitive_level_accuracy > ?";
    $params[] = (int)$level_filter * 20;
    $types .= 'i';
}

$where_clause = 'WHERE ' . implode(' AND ', $where);

// Get overall stats
$stats = [
    'avg_overall' => 0,
    'avg_distractor' => 0,
    'avg_stem' => 0,
    'avg_cognitive' => 0,
    'total_evaluated' => 0
];

$result = $conn->query("
    SELECT 
        AVG(qm.overall_quality_score) as avg_overall,
        AVG(qm.distractor_quality_score) as avg_distractor,
        AVG(qm.stem_clarity_score) as avg_stem,
        AVG(qm.cognitive_level_accuracy) as avg_cognitive,
        COUNT(*) as total
    FROM quality_metrics qm
    JOIN generated_questions gq ON qm.question_id = gq.id
");
if ($result && $row = $result->fetch_assoc()) {
    $stats = [
        'avg_overall' => round($row['avg_overall'] ?? 0, 1),
        'avg_distractor' => round($row['avg_distractor'] ?? 0, 1),
        'avg_stem' => round($row['avg_stem'] ?? 0, 1),
        'avg_cognitive' => round($row['avg_cognitive'] ?? 0, 1),
        'total_evaluated' => $row['total'] ?? 0
    ];
}

// Get score distribution
$distribution = [
    'excellent' => 0,  // 90-100
    'good' => 0,       // 70-89
    'fair' => 0,       // 50-69
    'poor' => 0        // 0-49
];

$result = $conn->query("
    SELECT 
        SUM(CASE WHEN overall_quality_score >= 90 THEN 1 ELSE 0 END) as excellent,
        SUM(CASE WHEN overall_quality_score >= 70 AND overall_quality_score < 90 THEN 1 ELSE 0 END) as good,
        SUM(CASE WHEN overall_quality_score >= 50 AND overall_quality_score < 70 THEN 1 ELSE 0 END) as fair,
        SUM(CASE WHEN overall_quality_score < 50 THEN 1 ELSE 0 END) as poor
    FROM quality_metrics
");
if ($result) {
    $row = $result->fetch_assoc();
    $distribution = [
        'excellent' => $row['excellent'] ?? 0,
        'good' => $row['good'] ?? 0,
        'fair' => $row['fair'] ?? 0,
        'poor' => $row['poor'] ?? 0
    ];
}

// Get section breakdown
$sections = [];
$result = $conn->query("
    SELECT gq.section, AVG(qm.overall_quality_score) as avg_score, COUNT(*) as count
    FROM generated_questions gq
    JOIN quality_metrics qm ON gq.id = qm.question_id
    GROUP BY gq.section
");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $sections[$row['section']] = $row;
    }
}

// Get questions with quality scores
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 15;
$offset = ($page - 1) * $per_page;

$count_sql = "SELECT COUNT(*) as total FROM quality_metrics qm 
              JOIN generated_questions gq ON qm.question_id = gq.id 
              $where_clause";
$stmt = $conn->prepare($count_sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$total_count = $stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_count / $per_page);

$sql = "SELECT gq.*, qm.overall_quality_score, qm.distractor_quality_score, 
               qm.stem_clarity_score, qm.cognitive_level_accuracy, qm.assessment_details
        FROM generated_questions gq
        JOIN quality_metrics qm ON gq.id = qm.question_id
        $where_clause
        ORDER BY qm.overall_quality_score DESC
        LIMIT ? OFFSET ?";

$params[] = $per_page;
$params[] = $offset;
$types .= 'ii';

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

$questions = [];
while ($row = $result->fetch_assoc()) {
    $questions[] = $row;
}

// Get recommendations
$recommendations = [];

$result = $conn->query("
    SELECT 'Low Distractor Quality' as issue, 
           COUNT(*) as count, 'Improve distractor plausibility' as suggestion
    FROM quality_metrics WHERE distractor_quality_score < 50
    UNION ALL
    SELECT 'Unclear Question Stem', COUNT(*), 'Simplify question language'
    FROM quality_metrics WHERE stem_clarity_score < 50
    UNION ALL
    SELECT 'Cognitive Level Mismatch', COUNT(*), 'Review Bloom taxonomy alignment'
    FROM quality_metrics WHERE cognitive_level_accuracy < 50
");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $recommendations[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quality Dashboard - <?php echo htmlspecialchars($website_title); ?></title>
    <?php if (function_exists('getFaviconHTML')) echo getFaviconHTML(); ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/css/all.min.css" rel="stylesheet">
    <link href="../includes/modern-theme.css" rel="stylesheet">
    <style>
        body { background-color: var(--background); }
        .admin-sidebar {
            background: var(--surface);
            border-right: 1px solid var(--border);
            height: 100vh;
            position: fixed;
            overflow-y: auto;
            z-index: 100;
        }
        .main-content { margin-left: 16.66667%; padding: 2rem; }
        @media (max-width: 768px) { .main-content { margin-left: 0; padding: 1rem; } }
        
        .quality-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 1.5rem;
        }
        
        .score-circle {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            font-weight: 700;
            margin: 0 auto;
        }
        
        .score-excellent { background: #d4edda; color: #155724; }
        .score-good { background: #cce5ff; color: #004085; }
        .score-fair { background: #fff3cd; color: #856404; }
        .score-poor { background: #f8d7da; color: #721c24; }
        
        .distribution-bar {
            height: 30px;
            border-radius: 15px;
            overflow: hidden;
            display: flex;
        }
        
        .distribution-bar div {
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
            font-weight: 600;
            color: white;
        }
        
        .bar-excellent { background: #28a745; }
        .bar-good { background: #17a2b8; }
        .bar-fair { background: #ffc107; color: #333; }
        .bar-poor { background: #dc3545; }
        
        .question-quality-row {
            border-bottom: 1px solid var(--border);
            padding: 1rem 0;
        }
        
        .question-quality-row:last-child { border-bottom: none; }
        
        .quality-score-badge {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 1rem;
        }
    </style>
</head>

<body>
    <div class="container-fluid">
        <div class="row">
            <?php include 'sidebar.php'; ?>
            
            <main class="col-md-10 main-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2 class="mb-1">
                            <i class="fas fa-chart-bar me-2"></i>
                            Quality Dashboard
                        </h2>
                        <p class="text-muted mb-0">Quality metrics and insights for generated questions</p>
                    </div>
                </div>

                <!-- Overall Stats -->
                <div class="row g-4 mb-4">
                    <div class="col-md-3">
                        <div class="quality-card text-center">
                            <h6 class="text-muted mb-3">Overall Quality</h6>
                            <div class="score-circle score-<?php echo $stats['avg_overall'] >= 70 ? 'good' : ($stats['avg_overall'] >= 50 ? 'fair' : 'poor'); ?>">
                                <?php echo $stats['avg_overall']; ?>
                            </div>
                            <p class="text-muted mt-2 mb-0">out of 100</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="quality-card">
                            <h6 class="text-muted mb-2">Distractor Quality</h6>
                            <h3 class="mb-1"><?php echo $stats['avg_distractor']; ?></h3>
                            <small class="text-muted">Plausibility of wrong answers</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="quality-card">
                            <h6 class="text-muted mb-2">Stem Clarity</h6>
                            <h3 class="mb-1"><?php echo $stats['avg_stem']; ?></h3>
                            <small class="text-muted">Question clarity score</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="quality-card">
                            <h6 class="text-muted mb-2">Cognitive Accuracy</h6>
                            <h3 class="mb-1"><?php echo $stats['avg_cognitive']; ?></h3>
                            <small class="text-muted">Bloom taxonomy alignment</small>
                        </div>
                    </div>
                </div>

                <!-- Distribution -->
                <div class="row g-4 mb-4">
                    <div class="col-md-8">
                        <div class="quality-card">
                            <h5 class="mb-3"><i class="fas fa-chart-pie me-2"></i>Quality Score Distribution</h5>
                            <?php 
                            $total_dist = array_sum($distribution);
                            $pct_excellent = $total_dist ? round($distribution['excellent'] / $total_dist * 100) : 0;
                            $pct_good = $total_dist ? round($distribution['good'] / $total_dist * 100) : 0;
                            $pct_fair = $total_dist ? round($distribution['fair'] / $total_dist * 100) : 0;
                            $pct_poor = $total_dist ? round($distribution['poor'] / $total_dist * 100) : 0;
                            ?>
                            <div class="distribution-bar mb-3">
                                <div class="bar-excellent" style="width: <?php echo $pct_excellent; ?>%"><?php echo $pct_excellent; ?>%</div>
                                <div class="bar-good" style="width: <?php echo $pct_good; ?>%"><?php echo $pct_good; ?>%</div>
                                <div class="bar-fair" style="width: <?php echo $pct_fair; ?>%"><?php echo $pct_fair; ?>%</div>
                                <div class="bar-poor" style="width: <?php echo $pct_poor; ?>%"><?php echo $pct_poor; ?>%</div>
                            </div>
                            <div class="row text-center">
                                <div class="col">
                                    <span class="badge bg-success me-1">●</span>
                                    <small>Excellent (90-100)</small>
                                    <strong><?php echo $distribution['excellent']; ?></strong>
                                </div>
                                <div class="col">
                                    <span class="badge bg-info me-1">●</span>
                                    <small>Good (70-89)</small>
                                    <strong><?php echo $distribution['good']; ?></strong>
                                </div>
                                <div class="col">
                                    <span class="badge bg-warning me-1">●</span>
                                    <small>Fair (50-69)</small>
                                    <strong><?php echo $distribution['fair']; ?></strong>
                                </div>
                                <div class="col">
                                    <span class="badge bg-danger me-1">●</span>
                                    <small>Poor (0-49)</small>
                                    <strong><?php echo $distribution['poor']; ?></strong>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="quality-card">
                            <h5 class="mb-3"><i class="fas fa-layer-group me-2"></i>By Section</h5>
                            <?php foreach ($sections as $section => $data): ?>
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between mb-1">
                                        <span><?php echo ucfirst($section); ?></span>
                                        <span class="fw-bold"><?php echo round($data['avg_score'], 1); ?></span>
                                    </div>
                                    <div class="progress" style="height: 8px;">
                                        <div class="progress-bar" style="width: <?php echo $data['avg_score']; ?>%"></div>
                                    </div>
                                    <small class="text-muted"><?php echo $data['count']; ?> questions</small>
                                </div>
                            <?php endforeach; ?>
                            <?php if (empty($sections)): ?>
                                <p class="text-muted text-center">No data available</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Filters & Questions -->
                <div class="row g-4">
                    <div class="col-12">
                        <div class="quality-card">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="mb-0"><i class="fas fa-list me-2"></i>Questions Breakdown</h5>
                                <form method="GET" class="d-flex gap-2">
                                    <select class="form-select form-select-sm" name="section">
                                        <option value="">All Sections</option>
                                        <option value="listening" <?php echo $section_filter === 'listening' ? 'selected' : ''; ?>>Listening</option>
                                        <option value="structure" <?php echo $section_filter === 'structure' ? 'selected' : ''; ?>>Structure</option>
                                        <option value="reading" <?php echo $section_filter === 'reading' ? 'selected' : ''; ?>>Reading</option>
                                    </select>
                                    <select class="form-select form-select-sm" name="level">
                                        <option value="">All Levels</option>
                                        <option value="4" <?php echo $level_filter === '4' ? 'selected' : ''; ?>>Excellent (80%+)</option>
                                        <option value="3" <?php echo $level_filter === '3' ? 'selected' : ''; ?>>Good (60-79%)</option>
                                        <option value="2" <?php echo $level_filter === '2' ? 'selected' : ''; ?>>Fair (40-59%)</option>
                                        <option value="1" <?php echo $level_filter === '1' ? 'selected' : ''; ?>>Poor (<40%)</option>
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-primary">Filter</button>
                                </form>
                            </div>
                            
                            <?php if (empty($questions)): ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-inbox fa-2x text-muted mb-2"></i>
                                    <p class="text-muted">No quality data available</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($questions as $q): ?>
                                    <div class="question-quality-row">
                                        <div class="d-flex align-items-start gap-3">
                                            <div class="quality-score-badge score-<?php echo $q['overall_quality_score'] >= 70 ? 'good' : ($q['overall_quality_score'] >= 50 ? 'fair' : 'poor'); ?>">
                                                <?php echo round($q['overall_quality_score']); ?>
                                            </div>
                                            <div class="flex-grow-1">
                                                <div class="d-flex justify-content-between">
                                                    <h6 class="mb-1">
                                                        <?php echo htmlspecialchars(substr($q['question_stem'], 0, 80)); ?>...
                                                    </h6>
                                                    <button class="btn btn-sm btn-outline-primary" 
                                                            onclick="runQualityAssessment(<?php echo $q['id']; ?>)">
                                                        <i class="fas fa-redo"></i>
                                                    </button>
                                                </div>
                                                <small class="text-muted">
                                                    <?php echo ucfirst($q['section']); ?> • 
                                                    <?php echo ucfirst($q['question_type']); ?> • 
                                                    Distractor: <?php echo round($q['distractor_quality_score']); ?> • 
                                                    Stem: <?php echo round($q['stem_clarity_score']); ?> • 
                                                    Cognitive: <?php echo round($q['cognitive_level_accuracy']); ?>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                                
                                <?php if ($total_pages > 1): ?>
                                    <nav class="mt-3">
                                        <ul class="pagination justify-content-center">
                                            <?php for ($i = 1; $i <= min($total_pages, 5); $i++): ?>
                                                <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                                    <a class="page-link" href="?page=<?php echo $i; ?>&section=<?php echo $section_filter; ?>&level=<?php echo $level_filter; ?>"><?php echo $i; ?></a>
                                                </li>
                                            <?php endfor; ?>
                                        </ul>
                                    </nav>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Recommendations -->
                <?php if (!empty($recommendations)): ?>
                <div class="row g-4 mt-2">
                    <div class="col-12">
                        <div class="quality-card border-warning">
                            <h5 class="mb-3 text-warning">
                                <i class="fas fa-lightbulb me-2"></i>Quality Improvement Recommendations
                            </h5>
                            <div class="row">
                                <?php foreach ($recommendations as $rec): ?>
                                    <?php if ($rec['count'] > 0): ?>
                                        <div class="col-md-4 mb-3">
                                            <div class="p-3 bg-light rounded">
                                                <h6><?php echo htmlspecialchars($rec['issue']); ?></h6>
                                                <p class="mb-1"><strong><?php echo $rec['count']; ?></strong> questions affected</p>
                                                <small class="text-muted"><?php echo htmlspecialchars($rec['suggestion']); ?></small>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function runQualityAssessment(questionId) {
            fetch('ajax_assessment_quality.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'question_id=' + questionId
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    alert('Quality assessment complete!\nScore: ' + data.score);
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            });
        }
    </script>
</body>

</html>
