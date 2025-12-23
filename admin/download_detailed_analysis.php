<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
require_once '../includes/config.php';
require_once '../includes/settings.php';
require_once '../includes/test_helper.php';
require_once '../includes/DetailedAnalysisHelper.php';

// Check if user is admin only
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$test_session = $_GET['session'] ?? '';
if (empty($test_session)) {
    header("Location: test_results.php");
    exit();
}

// Get test result basic info
$stmt = $conn->prepare("
    SELECT tr.*, u.full_name, u.username, u.id as student_id
    FROM test_results tr
    JOIN users u ON tr.id_user = u.id
    WHERE tr.test_session = ?
");
$stmt->bind_param("s", $test_session);
$stmt->execute();
$test_result = $stmt->get_result()->fetch_assoc();

if (!$test_result) {
    header("Location: test_results.php");
    exit();
}

// Get comprehensive detailed analysis
$analysis = getDetailedAnalysis($test_result['student_id'], $test_session);

if (!$analysis) {
    die("Unable to generate analysis. Please check if test data exists.");
}

$website_title = getWebsiteTitle();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detailed Strength & Weakness Analysis - <?php echo htmlspecialchars($analysis['student_info']['name']); ?>
    </title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">

    <style>
        :root {
            --primary: #1e40af;
            --secondary: #2563eb;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --text-main: #1f2937;
            --text-light: #6b7280;
            --border: #e5e7eb;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            line-height: 1.6;
            color: var(--text-main);
            background: #f9fafb;
            padding: 20px;
        }

        .report-container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            border: 3px solid var(--primary);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .report-header {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 40px;
            text-align: center;
        }

        .report-header h1 {
            font-size: 2rem;
            font-weight: 800;
            margin-bottom: 10px;
            letter-spacing: -0.5px;
        }

        .report-header p {
            opacity: 0.9;
            font-size: 1.1rem;
        }

        .report-content {
            padding: 40px;
        }

        .section {
            margin-bottom: 50px;
            page-break-inside: avoid;
        }

        .section-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 3px solid var(--primary);
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .info-item {
            background: #f9fafb;
            padding: 15px;
            border-radius: 8px;
            border-left: 4px solid var(--primary);
        }

        .info-label {
            font-size: 0.85rem;
            color: var(--text-light);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 5px;
        }

        .info-value {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--text-main);
        }

        .score-summary {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin: 30px 0;
        }

        .score-box {
            background: linear-gradient(135deg, #f9fafb, white);
            border: 2px solid var(--border);
            border-radius: 12px;
            padding: 20px;
            text-align: center;
        }

        .score-box.highlight {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            border-color: var(--primary);
        }

        .score-box h3 {
            font-size: 0.85rem;
            font-weight: 600;
            margin-bottom: 10px;
            opacity: 0.8;
        }

        .score-box .score {
            font-size: 2rem;
            font-weight: 800;
            margin-bottom: 5px;
        }

        .score-box small {
            opacity: 0.7;
            font-size: 0.9rem;
        }

        .weakness-grid {
            display: grid;
            gap: 15px;
        }

        .weakness-card {
            background: #fef2f2;
            border-left: 5px solid var(--danger);
            padding: 20px;
            border-radius: 0 8px 8px 0;
        }

        .weakness-card.severity-critical {
            background: #fef2f2;
            border-left-color: #dc2626;
        }

        .weakness-card.severity-high {
            background: #fef3c7;
            border-left-color: #f59e0b;
        }

        .weakness-card.severity-moderate {
            background: #dbeafe;
            border-left-color: #3b82f6;
        }

        .weakness-card.severity-low {
            background: #f0fdf4;
            border-left-color: #10b981;
        }

        .weakness-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        .weakness-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--text-main);
        }

        .severity-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .severity-badge.critical {
            background: #dc2626;
            color: white;
        }

        .severity-badge.high {
            background: #f59e0b;
            color: white;
        }

        .severity-badge.moderate {
            background: #3b82f6;
            color: white;
        }

        .severity-badge.low {
            background: #10b981;
            color: white;
        }

        .weakness-stats {
            display: flex;
            gap: 20px;
            margin-bottom: 10px;
            font-size: 0.9rem;
            color: var(--text-light);
        }

        .recommendation-box {
            background: white;
            border: 2px solid var(--primary);
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 20px;
        }

        .rec-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .rec-section {
            margin-bottom: 15px;
        }

        .rec-section h4 {
            font-size: 0.9rem;
            font-weight: 700;
            color: var(--text-light);
            text-transform: uppercase;
            margin-bottom: 8px;
            letter-spacing: 0.5px;
        }

        .rec-section p {
            color: var(--text-main);
            line-height: 1.7;
        }

        .syllabus-week {
            background: white;
            border: 2px solid var(--border);
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 25px;
            page-break-inside: avoid;
        }

        .week-header {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 15px 20px;
            margin: -25px -25px 20px -25px;
            border-radius: 10px 10px 0 0;
        }

        .week-number {
            font-size: 0.9rem;
            opacity: 0.9;
            margin-bottom: 5px;
        }

        .week-theme {
            font-size: 1.3rem;
            font-weight: 700;
        }

        .daily-plan {
            margin: 20px 0;
        }

        .day-item {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--border);
        }

        .day-item:last-child {
            border-bottom: none;
        }

        .day-label {
            font-weight: 700;
            color: var(--primary);
            min-width: 60px;
        }

        .day-activity {
            flex: 1;
            color: var(--text-main);
        }

        .goals-list {
            background: #f0f9ff;
            border-left: 4px solid var(--primary);
            padding: 15px 20px;
            border-radius: 0 8px 8px 0;
        }

        .goals-list h4 {
            font-size: 0.9rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 10px;
        }

        .goals-list ul {
            list-style: none;
            padding: 0;
        }

        .goals-list li {
            padding: 5px 0;
            color: var(--text-main);
        }

        .goals-list li:before {
            content: "✓ ";
            color: var(--success);
            font-weight: bold;
            margin-right: 8px;
        }

        .strength-card {
            background: #f0fdf4;
            border-left: 5px solid var(--success);
            padding: 15px 20px;
            border-radius: 0 8px 8px 0;
            margin-bottom: 10px;
        }

        .strength-title {
            font-weight: 700;
            color: var(--success);
            margin-bottom: 5px;
        }

        .actions {
            text-align: center;
            margin: 40px 0;
            padding: 30px;
            background: #f9fafb;
            border-radius: 12px;
        }

        .btn {
            display: inline-block;
            padding: 15px 35px;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            text-decoration: none;
            margin: 0 10px;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
        }

        .btn-print {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
        }

        .btn-print:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(30, 64, 175, 0.3);
        }

        .btn-back {
            background: white;
            color: var(--primary);
            border: 2px solid var(--primary);
        }

        .btn-back:hover {
            background: var(--primary);
            color: white;
        }

        @media print {
            body {
                background: white;
                padding: 0;
            }

            .report-container {
                border: none;
                box-shadow: none;
                max-width: 100%;
            }

            .actions {
                display: none;
            }

            .section {
                page-break-inside: avoid;
            }

            .syllabus-week {
                page-break-inside: avoid;
            }
        }

        @media (max-width: 768px) {
            .score-summary {
                grid-template-columns: repeat(2, 1fr);
            }

            .info-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>
    <div class="report-container">
        <div class="report-header">
            <h1><i class="fas fa-chart-line"></i> Comprehensive Strength & Weakness Analysis</h1>
            <p>Detailed Performance Report & Study Plan</p>
        </div>

        <div class="report-content">
            <!-- Student Information -->
            <div class="section">
                <h2 class="section-title">
                    <i class="fas fa-user"></i>
                    Student Information
                </h2>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Full Name</div>
                        <div class="info-value"><?php echo htmlspecialchars($analysis['student_info']['name']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Username</div>
                        <div class="info-value"><?php echo htmlspecialchars($analysis['student_info']['username']); ?>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Test Date</div>
                        <div class="info-value"><?php echo $analysis['student_info']['test_date']; ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Test Duration</div>
                        <div class="info-value"><?php echo $analysis['student_info']['duration']; ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Session ID</div>
                        <div class="info-value"><code><?php echo htmlspecialchars($test_session); ?></code></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Proficiency Level</div>
                        <div class="info-value"><?php echo $analysis['overall_performance']['level'][0]; ?></div>
                    </div>
                </div>
            </div>

            <!-- Overall Performance -->
            <div class="section">
                <h2 class="section-title">
                    <i class="fas fa-trophy"></i>
                    Overall Performance Summary
                </h2>
                <div class="score-summary">
                    <div class="score-box highlight">
                        <h3>TOTAL SCORE</h3>
                        <div class="score"><?php echo $analysis['overall_performance']['total_score']; ?></div>
                        <small>out of 677</small>
                    </div>
                    <div class="score-box">
                        <h3>LISTENING</h3>
                        <div class="score"><?php echo $analysis['overall_performance']['listening_score']; ?></div>
                        <small><?php echo $analysis['overall_performance']['listening_correct']; ?>/48
                            (<?php echo $analysis['overall_performance']['listening_percentage']; ?>%)</small>
                    </div>
                    <div class="score-box">
                        <h3>STRUCTURE</h3>
                        <div class="score"><?php echo $analysis['overall_performance']['structure_score']; ?></div>
                        <small><?php echo $analysis['overall_performance']['structure_correct']; ?>/40
                            (<?php echo $analysis['overall_performance']['structure_percentage']; ?>%)</small>
                    </div>
                    <div class="score-box">
                        <h3>READING</h3>
                        <div class="score"><?php echo $analysis['overall_performance']['reading_score']; ?></div>
                        <small><?php echo $analysis['overall_performance']['reading_correct']; ?>/50
                            (<?php echo $analysis['overall_performance']['reading_percentage']; ?>%)</small>
                    </div>
                </div>
            </div>

            <!-- Strength Areas -->
            <?php if (!empty($analysis['strength_areas'])): ?>
                <div class="section">
                    <h2 class="section-title">
                        <i class="fas fa-star"></i>
                        Strength Areas (80%+ Accuracy)
                    </h2>
                    <?php foreach ($analysis['strength_areas'] as $strength): ?>
                        <div class="strength-card">
                            <div class="strength-title">
                                <?php echo $strength['section']; ?>: <?php echo $strength['type']; ?>
                            </div>
                            <div style="color: #065f46; font-size: 0.9rem;">
                                <?php echo $strength['correct']; ?>/<?php echo $strength['total']; ?> correct
                                (<?php echo $strength['percentage_correct']; ?>% accuracy) - Excellent performance!
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Detailed Weaknesses -->
            <div class="section">
                <h2 class="section-title">
                    <i class="fas fa-exclamation-triangle"></i>
                    Detailed Weakness Analysis
                </h2>
                <?php if (empty($analysis['detailed_weaknesses'])): ?>
                    <div style="text-align: center; padding: 40px; background: #f0fdf4; border-radius: 12px;">
                        <i class="fas fa-check-circle"
                            style="font-size: 3rem; color: var(--success); margin-bottom: 15px;"></i>
                        <h3 style="color: var(--success);">Excellent Performance!</h3>
                        <p style="color: var(--text-light);">No significant weaknesses detected. Keep up the great work!</p>
                    </div>
                <?php else: ?>
                    <div class="weakness-grid">
                        <?php foreach ($analysis['detailed_weaknesses'] as $weakness): ?>
                            <div class="weakness-card severity-<?php echo strtolower($weakness['severity']); ?>">
                                <div class="weakness-header">
                                    <div class="weakness-title">
                                        <?php echo $weakness['section']; ?>: <?php echo $weakness['type']; ?>
                                    </div>
                                    <span class="severity-badge <?php echo strtolower($weakness['severity']); ?>">
                                        <?php echo $weakness['severity']; ?>
                                    </span>
                                </div>
                                <div class="weakness-stats">
                                    <span><strong>Incorrect:</strong>
                                        <?php echo $weakness['incorrect']; ?>/<?php echo $weakness['total']; ?></span>
                                    <span><strong>Error Rate:</strong> <?php echo $weakness['percentage_wrong']; ?>%</span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Comprehensive Recommendations -->
            <?php if (!empty($analysis['recommendations'])): ?>
                <div class="section">
                    <h2 class="section-title">
                        <i class="fas fa-lightbulb"></i>
                        Comprehensive Study Recommendations
                    </h2>
                    <?php foreach ($analysis['recommendations'] as $rec): ?>
                        <div class="recommendation-box">
                            <div class="rec-title">
                                <i class="fas fa-bullseye"></i>
                                <?php echo $rec['section']; ?>: <?php echo $rec['type']; ?>
                                <span class="severity-badge <?php echo strtolower($rec['severity']); ?>"
                                    style="margin-left: auto;">
                                    <?php echo $rec['severity']; ?> Priority
                                </span>
                            </div>
                            <div class="rec-section">
                                <h4><i class="fas fa-crosshairs"></i> Focus Area</h4>
                                <p><?php echo $rec['details']['focus']; ?></p>
                            </div>
                            <div class="rec-section">
                                <h4><i class="fas fa-chess"></i> Strategy</h4>
                                <p><?php echo $rec['details']['strategy']; ?></p>
                            </div>
                            <div class="rec-section">
                                <h4><i class="fas fa-dumbbell"></i> Practice Exercises</h4>
                                <p><?php echo $rec['details']['practice']; ?></p>
                            </div>
                            <div class="rec-section">
                                <h4><i class="fas fa-info-circle"></i> Pro Tip</h4>
                                <p><?php echo $rec['details']['tip']; ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Detailed Study Syllabus -->
            <div class="section">
                <h2 class="section-title">
                    <i class="fas fa-calendar-alt"></i>
                    Detailed <?php echo count($analysis['study_syllabus']); ?>-Week Study Syllabus
                </h2>
                <p style="margin-bottom: 30px; color: var(--text-light); line-height: 1.8;">
                    This personalized study plan is designed based on your specific weaknesses and current proficiency
                    level.
                    Follow this schedule consistently to improve your TOEFL ITP score significantly.
                </p>
                <?php foreach ($analysis['study_syllabus'] as $week): ?>
                    <div class="syllabus-week">
                        <div class="week-header">
                            <div class="week-number">Week <?php echo $week['week_number']; ?></div>
                            <div class="week-theme"><?php echo $week['theme']; ?></div>
                        </div>

                        <div class="daily-plan">
                            <?php foreach ($week['daily_activities'] as $day => $activity): ?>
                                <div class="day-item">
                                    <div class="day-label"><?php echo $day; ?></div>
                                    <div class="day-activity"><?php echo $activity; ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <?php if (!empty($week['goals'])): ?>
                            <div class="goals-list">
                                <h4>Week <?php echo $week['week_number']; ?> Goals:</h4>
                                <ul>
                                    <?php foreach ($week['goals'] as $goal): ?>
                                        <li><?php echo $goal; ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($week['practice_tests'])): ?>
                            <div
                                style="margin-top: 15px; padding: 12px; background: #fef3c7; border-radius: 8px; border-left: 4px solid #f59e0b;">
                                <strong style="color: #92400e;">
                                    <i class="fas fa-clipboard-check"></i> Practice Tests:
                                </strong>
                                <?php foreach ($week['practice_tests'] as $test): ?>
                                    <div style="color: #78350f; margin-top: 5px;">• <?php echo $test; ?></div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Report Footer -->
            <div
                style="margin-top: 50px; padding: 30px; background: #f9fafb; border-radius: 12px; text-align: center; border: 2px solid var(--border);">
                <p style="color: var(--text-light); margin-bottom: 10px;">
                    <i class="fas fa-info-circle"></i> This comprehensive report was generated by
                    <?php echo htmlspecialchars($website_title); ?>
                </p>
                <p style="font-size: 0.9rem; color: var(--text-light);">
                    Generated on <?php echo date('F j, Y g:i A'); ?> • For administrative use only
                </p>
            </div>
        </div>
    </div>

    <div class="actions">
        <button id="downloadBtn" onclick="downloadPDF()" class="btn btn-print">
            <i class="fas fa-file-pdf"></i> Download PDF
        </button>
        <a href="view_result.php?id=<?php echo $test_result['id']; ?>" class="btn btn-back">
            <i class="fas fa-arrow-left"></i> Back to Result
        </a>
        <a href="test_results.php" class="btn btn-back">
            <i class="fas fa-list"></i> All Results
        </a>
    </div>

    <!-- html2pdf.js library -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

    <script>
        function downloadPDF() {
            const element = document.querySelector('.report-container');
            const btn = document.getElementById('downloadBtn');
            const originalText = btn.innerHTML;
            
            // Show loading state
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating PDF...';
            btn.disabled = true;

            const opt = {
                margin: [10, 10, 10, 10], // top, left, bottom, right
                filename: 'TOEFL_Analysis_<?php echo preg_replace("/[^a-zA-Z0-9]/", "_", $analysis["student_info"]["name"]); ?>.pdf',
                image: { type: 'jpeg', quality: 0.98 },
                html2canvas: { 
                    scale: 2, 
                    useCORS: true,
                    logging: true
                },
                jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' },
                pagebreak: { mode: ['avoid-all', 'css', 'legacy'] }
            };

            // Use html2pdf to generate and save
            html2pdf().set(opt).from(element).save().then(function() {
                // Restore button state
                btn.innerHTML = originalText;
                btn.disabled = false;
            }).catch(function(err) {
                console.error('PDF generation error:', err);
                alert('Error generating PDF. Please try using the browser print function instead.');
                btn.innerHTML = originalText;
                btn.disabled = false;
            });
        }
        
        // Add smooth scroll for long reports
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth' });
                }
            });
        });
    </script>
</body>

</html>