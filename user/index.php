<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';
require_once '../includes/demo_data.php';
require_once '../includes/PackageHelper.php';
require_once '../includes/test_helper.php';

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

$recommended = getRecommendedPackageForUser($_SESSION['user_id']);

// Fetch stats and history for charts
$quick_stats = getUserQuickStats($_SESSION['user_id']);
$score_history = getUserScoreHistory($_SESSION['user_id'], 10);
$weak_count = 0;
try { $weak_count = getWeakQuestionCount($_SESSION['user_id']); } catch (Exception $e) {}

// Fetch ALL active sessions (not just latest)
$active_sessions_raw = getAllActiveSessions($_SESSION['user_id'], 5);
$active_sessions = [];
foreach ($active_sessions_raw as $as) {
    $pkg_name = 'Simulation Test';
    if (!empty($as['package_id'])) {
        $pkg_stmt = $conn->prepare("SELECT name FROM test_packages WHERE id = ?");
        $pkg_stmt->bind_param("s", $as['package_id']);
        $pkg_stmt->execute();
        $pkg_res = $pkg_stmt->get_result()->fetch_assoc();
        if ($pkg_res) $pkg_name = $pkg_res['name'];
    } elseif ($as['test_type'] == 'trial') {
        $section_label = ucfirst($as['current_section'] ?? 'listening');
        $pkg_name = "Trial $section_label";
    }
    $rs = $as['current_section'] ?? 'listening';
    $rq = max(1, (int)($as['current_question'] ?? 1));
    $rt = $as['test_type'] ?? 'exam';
    $rp = !empty($as['package_id']) ? "&package=" . urlencode($as['package_id']) : "";
    $active_sessions[] = [
        'name' => $pkg_name,
        'url' => "test.php?section=$rs&q=$rq&type=$rt$rp",
        'section' => $rs,
        'question' => $rq,
        'type' => $rt,
        'updated_at' => $as['updated_at'] ?? null,
    ];
}

// Fetch user's purchased packages for discovery
$user_packages = [];
try {
    $pkg_sql = "SELECT tp.id, tp.name, tp.description, tp.difficulty, tp.price, tp.max_retakes, tp.expiry_days
                FROM payments p 
                JOIN test_packages tp ON p.package_id = tp.id 
                WHERE p.user_id = ? AND p.status = 'PAID' AND tp.status = 'active'
                GROUP BY tp.id ORDER BY p.paid_at DESC LIMIT 4";
    $pkg_stmt = $conn->prepare($pkg_sql);
    if ($pkg_stmt) {
        $pkg_stmt->bind_param("i", $_SESSION['user_id']);
        $pkg_stmt->execute();
        $pkg_result = $pkg_stmt->get_result();
        while ($row = $pkg_result->fetch_assoc()) $user_packages[] = $row;
    }
} catch (Exception $e) {}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($website_title); ?> - Student Dashboard</title>
    <?php echo getFaviconHTML(); ?>
    <?php echo getHreflangTags(); ?>
    <!-- Modern Fonts & Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Custom Theme -->
    <link href="../includes/tg-theme.css" rel="stylesheet">
    <?php include __DIR__ . "/../includes/theme_loader.php"; ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

    <style>
        :root { --glass: rgba(255,255,255,0.72); --glass-border: rgba(255,255,255,0.35); }
        body { background: #f0f4f8; }
        .dash-hero { background: linear-gradient(135deg,#1e3a5f 0%,#2563eb 50%,#7c3aed 100%); padding: 7rem 0 3.5rem; position:relative; overflow:hidden; }
        .dash-hero::before { content:''; position:absolute; top:-40%; right:-10%; width:500px; height:500px; background:radial-gradient(circle,rgba(255,255,255,0.08) 0%,transparent 70%); border-radius:50%; }
        .dash-hero::after { content:''; position:absolute; bottom:-30%; left:-5%; width:400px; height:400px; background:radial-gradient(circle,rgba(124,58,237,0.15) 0%,transparent 70%); border-radius:50%; }
        .dash-hero h1 { color:#fff; font-size:2rem; font-weight:800; margin:0; position:relative; z-index:1; }
        .dash-hero p { color:rgba(255,255,255,0.85); font-size:1.05rem; margin-top:0.4rem; position:relative; z-index:1; }
        .dash-hero .greeting { color:rgba(255,255,255,0.6); font-size:0.85rem; text-transform:uppercase; letter-spacing:1.5px; font-weight:600; margin-bottom:0.25rem; position:relative; z-index:1; }
        .stat-card { background:var(--glass); backdrop-filter:blur(12px); border:1px solid var(--glass-border); border-radius:16px; padding:1.25rem; text-align:center; transition:all 0.3s cubic-bezier(0.4,0,0.2,1); position:relative; overflow:hidden; }
        .stat-card:hover { transform:translateY(-4px); box-shadow:0 20px 40px -12px rgba(0,0,0,0.1); }
        .stat-card .stat-value { font-size:1.8rem; font-weight:800; line-height:1.2; }
        .stat-card .stat-label { font-size:0.75rem; color:#64748b; font-weight:600; text-transform:uppercase; letter-spacing:0.5px; margin-top:0.25rem; }
        .stat-card .stat-icon-bg { position:absolute; top:-8px; right:-8px; width:60px; height:60px; border-radius:50%; opacity:0.08; }
        .section-title { font-size:1.1rem; font-weight:700; color:#0f172a; margin-bottom:1rem; display:flex; align-items:center; gap:0.5rem; }
        .section-title i { color:#2563eb; font-size:0.95rem; }
        .glass-card { background:var(--glass); backdrop-filter:blur(12px); border:1px solid var(--glass-border); border-radius:16px; transition:all 0.3s ease; }
        .glass-card:hover { box-shadow:0 12px 28px -8px rgba(0,0,0,0.1); transform:translateY(-2px); }
        .learn-card { border-radius:16px; padding:1.5rem; text-align:center; text-decoration:none !important; display:block; transition:all 0.3s cubic-bezier(0.4,0,0.2,1); border:1px solid transparent; position:relative; overflow:hidden; }
        .learn-card:hover { transform:translateY(-5px); box-shadow:0 20px 40px -12px rgba(0,0,0,0.12); }
        .learn-card .lc-icon { width:56px; height:56px; border-radius:14px; display:flex; align-items:center; justify-content:center; margin:0 auto 0.75rem; font-size:1.5rem; }
        .learn-card h6 { font-weight:700; font-size:0.9rem; margin-bottom:0.25rem; }
        .learn-card p { font-size:0.78rem; margin:0; }
        .lc-practice { background:linear-gradient(135deg,#eff6ff,#dbeafe); }
        .lc-practice .lc-icon { background:linear-gradient(135deg,#3b82f6,#2563eb); color:#fff; }
        .lc-practice:hover { border-color:#93c5fd; }
        .lc-learn { background:linear-gradient(135deg,#f0fdf4,#dcfce7); }
        .lc-learn .lc-icon { background:linear-gradient(135deg,#22c55e,#16a34a); color:#fff; }
        .lc-learn:hover { border-color:#86efac; }
        .lc-weak { background:linear-gradient(135deg,#fffbeb,#fef3c7); }
        .lc-weak .lc-icon { background:linear-gradient(135deg,#f59e0b,#d97706); color:#fff; }
        .lc-weak:hover { border-color:#fcd34d; }
        .resume-banner { background:linear-gradient(135deg,#fef3c7,#fde68a); border:1px solid #fbbf24; border-radius:16px; padding:1.25rem 1.5rem; }
        .action-card { border-radius:16px; overflow:hidden; border:1px solid #e2e8f0; background:#fff; }
        .action-card:hover { box-shadow:0 16px 32px -8px rgba(0,0,0,0.1); transform:translateY(-3px); }
        .action-card .ac-header { padding:1.25rem 1.5rem; }
        .action-card .ac-body { padding:0 1.5rem 1.5rem; }
        .history-item { background:#fff; border:1px solid #e2e8f0; border-radius:14px; padding:1rem 1.25rem; margin-bottom:0.75rem; transition:all 0.2s; }
        .history-item:hover { border-color:#93c5fd; box-shadow:0 4px 12px rgba(37,99,235,0.08); }
        .section-row { display:flex; gap:0.75rem; margin-top:0.75rem; }
        .section-row .sec-chip { flex:1; text-align:center; background:#f8fafc; border-radius:8px; padding:0.4rem 0; }
        .sec-chip small { display:block; font-size:0.65rem; color:#94a3b8; text-transform:uppercase; font-weight:600; letter-spacing:0.3px; }
        .sec-chip strong { font-size:0.95rem; color:#0f172a; }
    </style>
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
                <i class="fas fa-bars fs-4"></i>
            </button>
            <ul class="tg-nav-links" id="tgNavLinks">
                <li><a href="index.php" class="active text-decoration-none"><i class="fas fa-tachometer-alt me-1"></i> Dashboard</a></li>
                <li class="divider d-none d-md-block"></li>
                <li><a href="my_packages.php" class="text-decoration-none"><i class="fas fa-layer-group me-1"></i> My Packages</a></li>
                <li class="divider d-none d-md-block"></li>
                <li><a href="packages.php" class="text-decoration-none"><i class="fas fa-box-open me-1"></i> Buy Packages</a></li>
                <li class="divider d-none d-md-block"></li>
                <li><a href="transactions.php" class="text-decoration-none"><i class="fas fa-receipt me-1"></i> Transactions</a></li>
                <li class="divider d-none d-md-block"></li>
                <li><a href="profile.php" class="text-decoration-none"><i class="fas fa-user-circle me-1"></i> Profile</a></li>
                <li class="divider d-none d-md-block"></li>
                <li><a href="../logout.php" class="text-decoration-none"><i class="fas fa-sign-out-alt me-1"></i> Logout</a></li>
            </ul>
        </div>
    </nav>

    <!-- ===== HERO ===== -->
    <?php
    $hour = (int)date('H');
    $greet = $hour < 12 ? 'Selamat Pagi' : ($hour < 17 ? 'Selamat Siang' : 'Selamat Malam');
    $user_name = $_SESSION['full_name'] ?? $_SESSION['username'] ?? 'Student';
    ?>
    <div class="dash-hero">
        <div style="max-width:var(--tg-max-w); margin:0 auto; padding:0 1.5rem;">
            <div class="greeting"><?php echo $greet; ?> 👋</div>
            <h1><?php echo htmlspecialchars($user_name); ?></h1>
            <p>Track your progress, identify weaknesses, and achieve your target TOEFL score.</p>
        </div>
    </div>

    <div class="tg-main with-hero">

        <div class="row g-4">

            <!-- Main Content Area -->
            <div class="col-lg-8">

                <?php if (!empty($active_sessions)): ?>
                <!-- Resume Banners -->
                <div class="mb-4">
                    <div class="section-title mb-2"><i class="fas fa-clock"></i> Sesi Tertunda <span class="badge" style="background:#f59e0b;color:#fff;font-size:0.7rem;vertical-align:middle;"><?php echo count($active_sessions); ?></span></div>
                    <?php foreach ($active_sessions as $i => $as): ?>
                    <div class="resume-banner d-flex align-items-center justify-content-between flex-wrap gap-2 <?php echo $i > 0 ? 'mt-2' : ''; ?>" style="<?php echo $i > 0 ? 'background:linear-gradient(135deg,#e0f2fe,#bae6fd); border-color:#7dd3fc;' : ''; ?>">
                        <div class="d-flex align-items-center gap-3">
                            <div style="width:40px;height:40px;border-radius:10px;background:linear-gradient(135deg,<?php echo $as['type']=='trial' ? '#8b5cf6,#6d28d9' : '#f59e0b,#d97706'; ?>);display:flex;align-items:center;justify-content:center;color:#fff;font-size:1rem;flex-shrink:0;">
                                <i class="fas fa-<?php echo $as['type']=='trial' ? 'flask' : 'play'; ?>"></i>
                            </div>
                            <div>
                                <div class="fw-bold text-dark" style="font-size:0.88rem;"><?php echo htmlspecialchars($as['name']); ?></div>
                                <div style="font-size:0.75rem; color:#64748b;">Section: <?php echo ucfirst($as['section']); ?> • Soal #<?php echo $as['question']; ?></div>
                            </div>
                        </div>
                        <a href="<?php echo htmlspecialchars($as['url']); ?>" class="btn btn-sm fw-bold px-3" style="border-radius:8px; background:<?php echo $as['type']=='trial' ? '#7c3aed' : '#d97706'; ?>; color:#fff; font-size:0.8rem;">
                            <i class="fas fa-play me-1" style="font-size:0.7rem;"></i> Lanjutkan
                        </a>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <!-- Quick Stats -->
                <?php if ($quick_stats['total_tests'] > 0): ?>
                <div class="row g-3 mb-4">
                    <div class="col-6 col-md-3">
                        <div class="stat-card">
                            <div class="stat-icon-bg" style="background:#3b82f6;"></div>
                            <div class="stat-value" style="color:#2563eb;"><?php echo $quick_stats['total_tests']; ?></div>
                            <div class="stat-label">Tests Taken</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="stat-card">
                            <div class="stat-icon-bg" style="background:#22c55e;"></div>
                            <div class="stat-value" style="color:#16a34a;"><?php echo $quick_stats['best_score']; ?></div>
                            <div class="stat-label">Best Score</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="stat-card">
                            <div class="stat-icon-bg" style="background:#8b5cf6;"></div>
                            <div class="stat-value" style="color:#7c3aed;"><?php echo $quick_stats['avg_score']; ?></div>
                            <div class="stat-label">Average</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="stat-card">
                            <div class="stat-icon-bg" style="background:<?php echo $quick_stats['improvement'] >= 0 ? '#22c55e' : '#ef4444'; ?>;"></div>
                            <div class="stat-value" style="color:<?php echo $quick_stats['improvement'] >= 0 ? '#16a34a' : '#dc2626'; ?>;">
                                <?php echo ($quick_stats['improvement'] >= 0 ? '+' : '') . $quick_stats['improvement']; ?>
                            </div>
                            <div class="stat-label">Improvement</div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Learning Center -->
                <div class="section-title"><i class="fas fa-brain"></i> Learning Center</div>
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <a href="practice.php" class="learn-card lc-practice">
                            <div class="lc-icon"><i class="fas fa-crosshairs"></i></div>
                            <h6 class="text-dark">Practice per Skill</h6>
                            <p class="text-muted">Fokus latihan per micro-skill</p>
                        </a>
                    </div>
                    <div class="col-md-4">
                        <a href="learn.php?section=listening&start=1&mode=practice" class="learn-card lc-learn">
                            <div class="lc-icon"><i class="fas fa-lightbulb"></i></div>
                            <h6 class="text-dark">Learn Mode</h6>
                            <p class="text-muted">Feedback langsung per soal</p>
                        </a>
                    </div>
                    <div class="col-md-4">
                        <?php if ($weak_count > 0): ?>
                        <a href="learn.php?section=listening&start=1&mode=weak" class="learn-card lc-weak">
                            <div class="lc-icon"><i class="fas fa-redo-alt"></i></div>
                            <h6 class="text-dark">Review Kelemahan</h6>
                            <p class="text-muted"><span class="badge" style="background:#d97706;color:#fff;"><?php echo $weak_count; ?></span> soal perlu diulang</p>
                        </a>
                        <?php else: ?>
                        <div class="learn-card" style="background:#f8fafc; opacity:0.7;">
                            <div class="lc-icon" style="background:#e2e8f0; color:#94a3b8;"><i class="fas fa-check"></i></div>
                            <h6>Belum Ada</h6>
                            <p class="text-muted">Ikuti tes untuk mulai tracking</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Action Cards -->
                <div class="section-title"><i class="fas fa-play-circle"></i> Mulai Berlatih</div>
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <div class="action-card h-100" style="transition:all 0.3s;">
                            <div class="ac-header d-flex align-items-center gap-3" style="background:linear-gradient(135deg,#eff6ff,#dbeafe);">
                                <div style="width:42px;height:42px;border-radius:10px;background:linear-gradient(135deg,#3b82f6,#1d4ed8);display:flex;align-items:center;justify-content:center;color:#fff;"><i class="fas fa-certificate"></i></div>
                                <div>
                                    <div class="fw-bold" style="font-size:0.95rem;">Full Simulation</div>
                                    <div style="font-size:0.75rem;color:#64748b;">140 soal • 115 menit</div>
                                </div>
                            </div>
                            <div class="ac-body">
                                <ul class="list-unstyled mb-3 small text-muted" style="margin-top:0.75rem;">
                                    <li class="mb-1"><i class="fas fa-check text-success me-2" style="font-size:0.7rem;"></i>Timer per section</li>
                                    <li class="mb-1"><i class="fas fa-check text-success me-2" style="font-size:0.7rem;"></i>Skor seperti tes resmi</li>
                                    <li><i class="fas fa-check text-success me-2" style="font-size:0.7rem;"></i>Analisis & rekomendasi</li>
                                </ul>
                                <a href="packages.php" class="btn btn-primary btn-sm w-100" style="border-radius:8px;">Pilih Paket</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="action-card h-100" style="transition:all 0.3s;">
                            <div class="ac-header d-flex align-items-center gap-3" style="background:linear-gradient(135deg,#f0fdf4,#dcfce7);">
                                <div style="width:42px;height:42px;border-radius:10px;background:linear-gradient(135deg,#22c55e,#15803d);display:flex;align-items:center;justify-content:center;color:#fff;"><i class="fas fa-dumbbell"></i></div>
                                <div>
                                    <div class="fw-bold" style="font-size:0.95rem;">Practice Mode</div>
                                    <div style="font-size:0.75rem;color:#64748b;">15 soal • Gratis</div>
                                </div>
                            </div>
                            <div class="ac-body">
                                <ul class="list-unstyled mb-3 small text-muted" style="margin-top:0.75rem;">
                                    <li class="mb-1"><i class="fas fa-check text-success me-2" style="font-size:0.7rem;"></i>Simulasi singkat per section</li>
                                    <li class="mb-1"><i class="fas fa-check text-success me-2" style="font-size:0.7rem;"></i>15 soal acak</li>
                                    <li><i class="fas fa-check text-success me-2" style="font-size:0.7rem;"></i>Kenali format tes</li>
                                </ul>
                                <div class="dropdown">
                                    <button class="btn btn-outline-success btn-sm w-100 dropdown-toggle" style="border-radius:8px;" data-bs-toggle="dropdown">Mulai Practice</button>
                                    <ul class="dropdown-menu w-100 border-0 shadow-sm" style="border-radius:10px;">
                                        <li><a class="dropdown-item py-2" href="test.php?section=listening&start=1&type=trial"><i class="fas fa-headphones me-2 text-primary"></i> Listening</a></li>
                                        <li><a class="dropdown-item py-2" href="test.php?section=structure&start=1&type=trial"><i class="fas fa-pencil-alt me-2 text-warning"></i> Structure</a></li>
                                        <li><a class="dropdown-item py-2" href="test.php?section=reading&start=1&type=trial"><i class="fas fa-book-open me-2 text-success"></i> Reading</a></li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Test Structure -->
                <div class="section-title"><i class="fas fa-layer-group"></i> Struktur TOEFL ITP</div>
                <div class="glass-card p-3 mb-4">
                    <div class="d-flex align-items-center gap-3 p-2 mb-2" style="border-radius:10px; background:#eff6ff;">
                        <div style="width:38px;height:38px;border-radius:10px;background:linear-gradient(135deg,#3b82f6,#2563eb);display:flex;align-items:center;justify-content:center;color:#fff;flex-shrink:0;"><i class="fas fa-headphones"></i></div>
                        <div class="flex-grow-1">
                            <div class="fw-bold" style="font-size:0.88rem;">Section 1: Listening</div>
                            <div class="text-muted" style="font-size:0.75rem;">50 soal • 35 menit</div>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-3 p-2 mb-2" style="border-radius:10px; background:#fffbeb;">
                        <div style="width:38px;height:38px;border-radius:10px;background:linear-gradient(135deg,#f59e0b,#d97706);display:flex;align-items:center;justify-content:center;color:#fff;flex-shrink:0;"><i class="fas fa-pencil-alt"></i></div>
                        <div class="flex-grow-1">
                            <div class="fw-bold" style="font-size:0.88rem;">Section 2: Structure</div>
                            <div class="text-muted" style="font-size:0.75rem;">40 soal • 25 menit</div>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-3 p-2" style="border-radius:10px; background:#f0fdf4;">
                        <div style="width:38px;height:38px;border-radius:10px;background:linear-gradient(135deg,#22c55e,#16a34a);display:flex;align-items:center;justify-content:center;color:#fff;flex-shrink:0;"><i class="fas fa-book-open"></i></div>
                        <div class="flex-grow-1">
                            <div class="fw-bold" style="font-size:0.88rem;">Section 3: Reading</div>
                            <div class="text-muted" style="font-size:0.75rem;">50 soal • 55 menit</div>
                        </div>
                    </div>
                </div>

                <!-- Score Trend Chart -->
                <?php if (count($score_history) >= 2): ?>
                <div class="section-title mt-4"><i class="fas fa-chart-line"></i> Score Trend</div>
                <div class="glass-card p-3 mb-4">
                    <canvas id="scoreTrendChart" height="180"></canvas>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <div class="glass-card p-3">
                            <div class="text-center fw-bold mb-2" style="font-size:0.85rem; color:#64748b;"><i class="fas fa-bullseye me-1"></i>Section Balance</div>
                            <canvas id="radarChart" height="220"></canvas>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="glass-card p-3">
                            <div class="text-center fw-bold mb-2" style="font-size:0.85rem; color:#64748b;"><i class="fas fa-chart-bar me-1"></i>Latest Scores</div>
                            <canvas id="sectionBarChart" height="220"></canvas>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

            </div>

            <!-- Sidebar -->
            <div class="col-lg-4">

                <!-- Package Discovery -->
                <?php if (!empty($user_packages)): ?>
                <div class="section-title"><i class="fas fa-box-open"></i> Paket Saya</div>
                <?php foreach ($user_packages as $up): ?>
                <div class="glass-card p-3 mb-2">
                    <div class="d-flex align-items-center justify-content-between">
                        <div style="min-width:0;">
                            <div class="fw-bold text-truncate" style="font-size:0.88rem;"><?php echo htmlspecialchars($up['name']); ?></div>
                            <div style="font-size:0.72rem; color:#64748b;">
                                <?php echo ucfirst($up['difficulty'] ?? 'standard'); ?>
                                <?php if ((int)($up['max_retakes'] ?? 0) > 0): ?>
                                    • Max <?php echo $up['max_retakes']; ?>x
                                <?php endif; ?>
                            </div>
                        </div>
                        <a href="test.php?section=listening&start=1&type=exam&package=<?php echo urlencode($up['id']); ?>" class="btn btn-sm btn-primary" style="border-radius:8px; font-size:0.75rem; white-space:nowrap;"><i class="fas fa-play me-1"></i>Mulai</a>
                    </div>
                </div>
                <?php endforeach; ?>
                <a href="packages.php" class="d-block text-center mb-4" style="font-size:0.8rem; color:#2563eb; font-weight:600; text-decoration:none;"><i class="fas fa-plus-circle me-1"></i>Lihat Semua Paket</a>
                <?php else: ?>
                <div class="glass-card p-3 mb-4 text-center">
                    <div style="font-size:1.5rem; margin-bottom:0.5rem;">📦</div>
                    <div class="fw-bold" style="font-size:0.9rem;">Belum Ada Paket</div>
                    <p style="font-size:0.78rem; color:#64748b; margin:0.25rem 0 0.75rem;">Beli paket untuk akses Full Simulation dengan skor resmi.</p>
                    <a href="packages.php" class="btn btn-sm btn-primary w-100" style="border-radius:8px;"><i class="fas fa-shopping-cart me-1"></i>Lihat Paket</a>
                </div>
                <?php endif; ?>

                <div class="section-title"><i class="fas fa-history"></i> Riwayat Tes</div>

                <?php
                if ($test_history->num_rows > 0) {
                    while ($test = $test_history->fetch_assoc()) {
                        $level = getScoreLevel($test['total_score']);
                        ?>
                        <div class="history-item">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span style="font-size:0.72rem; color:#94a3b8; font-weight:600;"><?php echo date('d M Y', strtotime($test['completed_at'])); ?></span>
                                <?php
                                $is_exam = $test['test_type'] == 'exam';
                                $badge_bg = $is_exam ? '#2563eb' : '#d97706';
                                $badge_label = $is_exam ? 'Simulation' : 'Practice';
                                ?>
                                <span style="font-size:0.65rem; font-weight:700; padding:0.15rem 0.5rem; border-radius:20px; color:#fff; background:<?php echo $badge_bg; ?>;"><?php echo $badge_label; ?></span>
                            </div>
                            <div class="d-flex justify-content-between align-items-end">
                                <div>
                                    <div class="fw-bold" style="font-size:1.5rem; color:#0f172a; line-height:1.2;"><?php echo $test['total_score']; ?></div>
                                    <div style="font-size:0.72rem; color:#64748b;"><?php echo $level[0]; ?> • <?php echo $level[1]; ?></div>
                                </div>
                                <a href="result.php?type=<?php echo $test['test_type']; ?>&session=<?php echo $test['test_session']; ?>" class="btn btn-sm btn-outline-primary" style="border-radius:8px; font-size:0.75rem; padding:0.3rem 0.75rem;">Detail</a>
                            </div>
                            <div class="section-row">
                                <div class="sec-chip"><small>List</small><strong><?php echo $test['listening_score']; ?></strong></div>
                                <div class="sec-chip"><small>Struc</small><strong><?php echo $test['structure_score']; ?></strong></div>
                                <div class="sec-chip"><small>Read</small><strong><?php echo $test['reading_score']; ?></strong></div>
                            </div>
                        </div>
                        <?php
                    }
                } else {
                    ?>
                    <div class="text-center py-5">
                        <i class="fas fa-clipboard-list fa-2x mb-3" style="color:#cbd5e1;"></i>
                        <p class="text-muted" style="font-size:0.88rem;">Belum ada riwayat tes.</p>
                        <a href="packages.php" class="btn btn-sm btn-primary" style="border-radius:8px;">Mulai Tes Pertama</a>
                    </div>
                    <?php
                }
                ?>
            </div>
        </div>
    </div>

    <!-- ===== FOOTER ===== -->
    <footer class="tg-footer mt-5">
        <div class="container">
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
                <span>Developed with <span style="color:#ef4444">❤️</span> by <a href="https://google.com" target="_blank">Osee Digital</a></span>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Navbar scroll
        window.addEventListener('scroll', function() {
            document.getElementById('tgNavbar').classList.toggle('scrolled', window.scrollY > 30);
        });

        // Intersection Observer for animations
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver(function (entries) {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);

        // Observe all animated elements
        document.querySelectorAll('.animate-fade-in-up').forEach(el => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(30px)';
            el.style.transition = 'opacity 0.8s ease, transform 0.8s ease';
            observer.observe(el);
        });
    </script>

    <?php if (count($score_history) >= 2): ?>
    <script>
        // Score Trend Chart
        const trendCtx = document.getElementById('scoreTrendChart').getContext('2d');
        new Chart(trendCtx, {
            type: 'line',
            data: {
                labels: [<?php echo implode(',', array_map(fn($h) => "'" . date('M d', strtotime($h['completed_at'])) . "'", $score_history)); ?>],
                datasets: [{
                    label: 'Total Score',
                    data: [<?php echo implode(',', array_column($score_history, 'total_score')); ?>],
                    borderColor: '#3b82f6',
                    backgroundColor: 'rgba(59,130,246,0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointRadius: 5,
                    pointBackgroundColor: '#3b82f6'
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: {
                    y: { min: 200, max: 680, grid: { color: '#f1f5f9' } },
                    x: { grid: { display: false } }
                }
            }
        });

        // Radar Chart (latest result)
        <?php $latest = end($score_history); ?>
        const radarCtx = document.getElementById('radarChart').getContext('2d');
        new Chart(radarCtx, {
            type: 'radar',
            data: {
                labels: ['Listening', 'Structure', 'Reading'],
                datasets: [{
                    label: 'Latest Score',
                    data: [<?php echo $latest['listening_score'] . ',' . $latest['structure_score'] . ',' . $latest['reading_score']; ?>],
                    borderColor: '#3b82f6',
                    backgroundColor: 'rgba(59,130,246,0.2)',
                    borderWidth: 2,
                    pointRadius: 4,
                    pointBackgroundColor: '#3b82f6'
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: {
                    r: { min: 20, max: 68, ticks: { stepSize: 10, display: false }, grid: { color: '#e2e8f0' } }
                }
            }
        });

        // Section Bar Chart
        const barCtx = document.getElementById('sectionBarChart').getContext('2d');
        new Chart(barCtx, {
            type: 'bar',
            data: {
                labels: ['Listening', 'Structure', 'Reading'],
                datasets: [{
                    data: [<?php echo $latest['listening_score'] . ',' . $latest['structure_score'] . ',' . $latest['reading_score']; ?>],
                    backgroundColor: ['rgba(59,130,246,0.7)', 'rgba(245,158,11,0.7)', 'rgba(34,197,94,0.7)'],
                    borderRadius: 8,
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: {
                    y: { min: 20, max: 68, grid: { color: '#f1f5f9' } },
                    x: { grid: { display: false } }
                }
            }
        });
    </script>
    <?php endif; ?>
</body>
</html>
