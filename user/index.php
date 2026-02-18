<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';
require_once '../includes/demo_data.php';
require_once '../includes/PackageHelper.php';

// Check if user is logged in and is student
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: ../login.php");
    exit();
}

// Fetch dynamic website settings
$website_title = getWebsiteTitle();
$website_logo = getWebsiteLogo();

// Get user's test history
$stmt = $conn->prepare("SELECT * FROM test_results WHERE id_user = ? ORDER BY completed_at DESC LIMIT 5");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$test_history = $stmt->get_result();

// If no test history, create demo data for display
$demo_tests = [];
if ($test_history->num_rows == 0) {
    // Create 3 demo test results
    $demo_data = getDemoTestData($_SESSION['user_id'], 'DEMO_SESSION_1');
    $demo_tests[] = [
        'total_score' => $demo_data['total_score'],
        'listening_score' => $demo_data['listening_score'],
        'structure_score' => $demo_data['structure_score'],
        'reading_score' => $demo_data['reading_score'],
        'test_session' => 'DEMO_001',
        'completed_at' => date('Y-m-d H:i:s', strtotime('-2 days')),
        'test_type' => 'exam'
    ];
 
$recommended = getRecommendedPackageForUser($_SESSION['user_id']);

    // Slightly different scores for variety
    $demo_tests[] = [
        'total_score' => 545,
        'listening_score' => 55,
        'structure_score' => 54,
        'reading_score' => 59,
        'test_session' => 'DEMO_002',
        'completed_at' => date('Y-m-d H:i:s', strtotime('-1 week')),
        'test_type' => 'exam'
    ];

    $demo_tests[] = [
        'total_score' => 512,
        'listening_score' => 52,
        'structure_score' => 50,
        'reading_score' => 55,
        'test_session' => 'DEMO_003',
        'completed_at' => date('Y-m-d H:i:s', strtotime('-2 weeks')),
        'test_type' => 'exam'
    ];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($website_title); ?> - Student Dashboard</title>
    <?php echo getFaviconHTML(); ?>
    <?php echo getHreflangTags(); ?>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../includes/tg-theme.css" rel="stylesheet">
</head>

<body class="tg-body">

    <!-- ===== NAVBAR ===== -->
    <nav class="tg-navbar" id="tgNavbar">
        <div class="container">
            <a class="tg-brand" href="../index.php">
                <?php if (!empty($website_logo) && file_exists('../' . $website_logo)): ?>
                    <img src="../<?php echo htmlspecialchars($website_logo); ?>" alt="Logo">
                <?php else: ?>
                    <i class="fas fa-graduation-cap"></i>
                <?php endif; ?>
                <?php echo htmlspecialchars($website_title); ?>
            </a>

            <button class="tg-menu-toggle" onclick="document.getElementById('tgNavLinks').classList.toggle('mobile-open')">
                <i class="fas fa-bars"></i>
            </button>

            <ul class="tg-nav-links" id="tgNavLinks">
                <li><a href="index.php" class="active"><i class="fas fa-tachometer-alt" style="margin-right:4px"></i> Dashboard</a></li>
                <li class="divider"></li>
                <li><a href="packages.php"><i class="fas fa-box-open" style="margin-right:4px"></i> Packages</a></li>
                <li class="divider"></li>
                <li><a href="profile.php"><i class="fas fa-user-circle" style="margin-right:4px"></i> Profile</a></li>
                <li class="divider"></li>
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt" style="margin-right:4px"></i> Logout</a></li>
            </ul>
        </div>
    </nav>

    <!-- ===== HERO ===== -->
    <div class="tg-hero">
        <div style="max-width:var(--tg-max-w); margin:0 auto; padding:0 1.5rem;">
            <div class="tg-avatar">
                <?php echo strtoupper(substr($_SESSION['full_name'] ?? 'S', 0, 2)); ?>
            </div>
            <h1>Welcome, <?php echo htmlspecialchars($_SESSION['full_name'] ?? 'Student'); ?></h1>
            <p>Track your progress, identify weaknesses, and practice effectively to achieve your target score.</p>
        </div>
    </div>

    <!-- ===== MAIN CONTENT ===== -->
    <div class="tg-main with-hero">
        <div class="tg-row">

            <!-- ===== LEFT COLUMN (8) ===== -->
            <div class="tg-col-8">

                <!-- Start Practicing -->
                <div class="tg-section-title tg-mb-md">
                    <span class="icon"><i class="fas fa-play"></i></span>
                    Start Practicing
                </div>

                <div class="tg-grid-2 tg-mb-xl">
                    <!-- Exam Mode Card -->
                    <div class="tg-card tg-d-flex tg-flex-col tg-h-full">
                        <div class="tg-d-flex tg-align-center tg-mb-md" style="gap:0.75rem">
                            <div class="tg-icon-circle solid-blue">
                                <i class="fas fa-certificate"></i>
                            </div>
                            <div style="font-size:1.05rem; font-weight:700;">Full Simulation</div>
                        </div>
                        <p class="tg-text-muted tg-text-sm tg-mb-md">Full 2-hour simulation with predictive scoring and session logging.</p>
                        <ul style="list-style:none; padding:0; margin:0 0 1.25rem; font-size:0.85rem; color:var(--tg-text-muted);">
                            <li style="margin-bottom:0.4rem"><i class="fas fa-check" style="color:#16a34a; margin-right:0.5rem"></i>Real-time 115 min timer</li>
                            <li style="margin-bottom:0.4rem"><i class="fas fa-check" style="color:#16a34a; margin-right:0.5rem"></i>Complete all 3 sections</li>
                            <li><i class="fas fa-check" style="color:#16a34a; margin-right:0.5rem"></i>Download Completion Certificate</li>
                        </ul>
                        <div class="tg-mt-auto">
                            <a href="test.php?section=listening&start=1&type=exam" class="btn-tg-primary tg-w-full" style="display:block; text-align:center">
                                <i class="fas fa-play" style="margin-right:0.4rem"></i> Start Exam
                            </a>
                        </div>
                    </div>

                    <!-- Practice Mode Card -->
                    <div class="tg-card tg-d-flex tg-flex-col tg-h-full">
                        <div class="tg-d-flex tg-align-center tg-mb-md" style="gap:0.75rem">
                            <div class="tg-icon-circle blue">
                                <i class="fas fa-dumbbell"></i>
                            </div>
                            <div style="font-size:1.05rem; font-weight:700;">Practice Mode</div>
                        </div>
                        <p class="tg-text-muted tg-text-sm tg-mb-md">Interactive training with instant feedback and strength analysis.</p>
                        <ul style="list-style:none; padding:0; margin:0 0 1.25rem; font-size:0.85rem; color:var(--tg-text-muted);">
                            <li style="margin-bottom:0.4rem"><i class="fas fa-check" style="color:#16a34a; margin-right:0.5rem"></i>No time limit</li>
                            <li style="margin-bottom:0.4rem"><i class="fas fa-check" style="color:#16a34a; margin-right:0.5rem"></i>Strength & Weakness Analysis</li>
                            <li><i class="fas fa-check" style="color:#16a34a; margin-right:0.5rem"></i>Immediate corrections</li>
                        </ul>
                        <div class="tg-mt-auto tg-dropdown" style="width:100%">
                            <button class="btn-tg-outline tg-w-full" onclick="this.nextElementSibling.classList.toggle('show')">
                                <i class="fas fa-dumbbell" style="margin-right:0.4rem"></i> Start Practice <i class="fas fa-chevron-down" style="margin-left:0.4rem; font-size:0.7rem"></i>
                            </button>
                            <div class="tg-dropdown-menu">
                                <a class="tg-dropdown-item" href="test.php?section=listening&start=1&type=trial">
                                    <i class="fas fa-headphones" style="color:var(--tg-blue)"></i> Listening
                                </a>
                                <a class="tg-dropdown-item" href="test.php?section=structure&start=1&type=trial">
                                    <i class="fas fa-pencil-alt" style="color:#d97706"></i> Structure
                                </a>
                                <a class="tg-dropdown-item" href="test.php?section=reading&start=1&type=trial">
                                    <i class="fas fa-book-open" style="color:#16a34a"></i> Reading
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Packages Banner -->
                <div class="tg-list-item tg-mb-xl" style="cursor:pointer" onclick="location.href='packages.php'">
                    <div class="tg-icon-circle blue">
                        <i class="fas fa-box-open"></i>
                    </div>
                    <div class="tg-flex-1">
                        <h6 style="font-weight:700; margin:0 0 0.15rem; font-size:0.95rem;">Paket Simulasi</h6>
                        <p style="margin:0; font-size:0.82rem; color:var(--tg-text-muted);">Pilih paket siap pakai dengan fokus skill dan tingkat kesulitan.</p>
                    </div>
                    <a href="packages.php" class="btn-tg-outline btn-tg-sm">Lihat Packages</a>
                </div>

                <!-- Test Structure -->
                <div class="tg-section-title tg-mb-md">
                    <span class="icon"><i class="fas fa-layer-group"></i></span>
                    Test Structure
                </div>

                <div class="tg-list-item">
                    <div class="tg-icon-circle blue"><i class="fas fa-headphones"></i></div>
                    <div>
                        <h6 style="font-weight:700; margin:0 0 0.1rem; font-size:0.95rem;">Section 1: Listening</h6>
                        <p style="margin:0; font-size:0.82rem; color:var(--tg-text-muted);">50 Questions • 35 Minutes</p>
                    </div>
                </div>
                <div class="tg-list-item">
                    <div class="tg-icon-circle amber"><i class="fas fa-pencil-alt"></i></div>
                    <div>
                        <h6 style="font-weight:700; margin:0 0 0.1rem; font-size:0.95rem;">Section 2: Structure</h6>
                        <p style="margin:0; font-size:0.82rem; color:var(--tg-text-muted);">40 Questions • 25 Minutes</p>
                    </div>
                </div>
                <div class="tg-list-item">
                    <div class="tg-icon-circle green"><i class="fas fa-book-open"></i></div>
                    <div>
                        <h6 style="font-weight:700; margin:0 0 0.1rem; font-size:0.95rem;">Section 3: Reading</h6>
                        <p style="margin:0; font-size:0.82rem; color:var(--tg-text-muted);">50 Questions • 55 Minutes</p>
                    </div>
                </div>

            </div>

            <!-- ===== RIGHT COLUMN (4) ===== -->
            <div class="tg-col-4">
                <div class="tg-section-title tg-mb-md">
                    <span class="icon"><i class="fas fa-history"></i></span>
                    Recent History
                </div>

                <?php
                if ($test_history->num_rows > 0) {
                    while ($test = $test_history->fetch_assoc()) {
                        $level = getScoreLevel($test['total_score']);
                        ?>
                        <!-- Recommended Package -->
                        <div class="tg-list-item tg-mb-md" style="cursor:pointer" onclick="location.href='packages.php'">
                            <div class="tg-icon-circle purple"><i class="fas fa-magic"></i></div>
                            <div class="tg-flex-1">
                                <div class="tg-text-xs tg-text-muted">Recommended Package</div>
                                <div style="font-weight:700; font-size:0.92rem;"><?php echo htmlspecialchars($recommended['name'] ?? 'Focus Structure'); ?></div>
                            </div>
                            <a href="packages.php" class="btn-tg-outline btn-tg-sm">View</a>
                        </div>

                        <!-- Score Card -->
                        <div class="tg-card tg-mb-md">
                            <div class="tg-d-flex tg-justify-between tg-align-center tg-mb-sm">
                                <span class="tg-badge gray"><?php echo date('M d, Y', strtotime($test['completed_at'])); ?></span>
                                <?php
                                $is_exam = $test['test_type'] == 'exam';
                                $badge_class = $is_exam ? 'blue' : 'amber';
                                $label = $is_exam ? 'Simulation Test' : 'Practice Test';
                                ?>
                                <span class="tg-badge <?php echo $badge_class; ?>"><?php echo $label; ?></span>
                            </div>
                            <div class="tg-d-flex tg-justify-between tg-align-center">
                                <div>
                                    <div style="font-size:1.75rem; font-weight:800; color:var(--tg-blue); line-height:1;"><?php echo $test['total_score']; ?></div>
                                    <div class="tg-text-xs tg-text-muted"><?php echo $level[0]; ?></div>
                                </div>
                                <a href="result.php?type=<?php echo $test['test_type']; ?>&session=<?php echo $test['test_session']; ?>"
                                    class="btn-tg-outline btn-tg-sm">View Report</a>
                            </div>
                            <hr style="border:none; border-top:1px solid var(--tg-border); margin:0.75rem 0;">
                            <div class="tg-d-flex tg-text-center" style="gap:0">
                                <div style="flex:1; border-right:1px solid var(--tg-border);">
                                    <div class="tg-text-xs tg-text-muted" style="text-transform:uppercase">List</div>
                                    <div style="font-weight:700"><?php echo $test['listening_score']; ?></div>
                                </div>
                                <div style="flex:1; border-right:1px solid var(--tg-border);">
                                    <div class="tg-text-xs tg-text-muted" style="text-transform:uppercase">Struc</div>
                                    <div style="font-weight:700"><?php echo $test['structure_score']; ?></div>
                                </div>
                                <div style="flex:1;">
                                    <div class="tg-text-xs tg-text-muted" style="text-transform:uppercase">Read</div>
                                    <div style="font-weight:700"><?php echo $test['reading_score']; ?></div>
                                </div>
                            </div>
                        </div>
                        <?php
                    }
                } else {
                    ?>
                    <div class="tg-card tg-text-center" style="padding:3rem 1.5rem;">
                        <i class="fas fa-clipboard-list" style="font-size:2.5rem; color:#d1d5db; margin-bottom:1rem; display:block;"></i>
                        <p class="tg-text-muted">No test history yet.</p>
                        <a href="test.php?section=listening&start=1&type=exam" class="btn-tg-primary btn-tg-sm" style="margin-top:0.5rem">Start First Test</a>
                    </div>
                    <?php
                }
                ?>
            </div>
        </div>

        <!-- Compliance Disclaimer -->
        <div class="tg-mb-lg" style="margin-top:2rem;">
            <?php echo getComplianceDisclaimerHTML(); ?>
        </div>
    </div>

    <!-- ===== FOOTER ===== -->
    <footer class="tg-footer">
        <div class="tg-footer-grid">
            <div class="tg-footer-col">
                <h6>Quick Links</h6>
                <a href="../index.php">Home</a>
                <a href="index.php">Dashboard</a>
                <a href="packages.php">Packages</a>
            </div>
            <div class="tg-footer-col">
                <h6>Practice</h6>
                <a href="test.php?section=listening&start=1&type=trial">Listening</a>
                <a href="test.php?section=structure&start=1&type=trial">Structure</a>
                <a href="test.php?section=reading&start=1&type=trial">Reading</a>
            </div>
            <div class="tg-footer-col">
                <h6>Account</h6>
                <a href="profile.php">Profile Settings</a>
                <a href="../logout.php">Logout</a>
            </div>
        </div>
        <div class="tg-footer-copyright">
            <span>&copy; 2025 <?php echo htmlspecialchars($website_title); ?>. All rights reserved.</span>
            <span>Developed with <span style="color:#ef4444">❤️</span> by <a href="https://frans.web.id" target="_blank">Frans Creative Studio</a></span>
        </div>
    </footer>

    <script>
        // Navbar scroll effect
        window.addEventListener('scroll', function() {
            const navbar = document.getElementById('tgNavbar');
            navbar.classList.toggle('scrolled', window.scrollY > 30);
        });

        // Close dropdown when clicking outside
        document.addEventListener('click', function(e) {
            if (!e.target.closest('.tg-dropdown')) {
                document.querySelectorAll('.tg-dropdown-menu').forEach(m => m.classList.remove('show'));
            }
        });

        // Animate elements on scroll
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('visible');
                }
            });
        }, { threshold: 0.1, rootMargin: '0px 0px -50px 0px' });

        document.querySelectorAll('.tg-animate').forEach(el => observer.observe(el));
    </script>
</body>

</html>
