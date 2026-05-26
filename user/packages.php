<?php
session_start();
// Prevent browser caching of authenticated pages
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");

require_once '../includes/config.php';
require_once '../includes/settings.php';
require_once '../includes/PackageHelper.php';
require_once '../includes/TripayHelper.php';
require_once '../includes/test_helper.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: ../login.php");
    exit();
}
require_once __DIR__ . '/../includes/check_blocked.php';

$website_title = getWebsiteTitle();
$website_logo = getWebsiteLogo();
$packages = getAvailablePackages(12);

// Check paid status and access for each package
$paidPackages = [];
$packageAccess = [];
foreach ($packages as $p) {
    if (TripayHelper::hasUserPaid($conn, $_SESSION['user_id'], $p['id'])) {
        $paidPackages[$p['id']] = true;
    }
    $packageAccess[$p['id']] = isPackageAccessible($_SESSION['user_id'], $p['id']);
}

// Error message from redirect
$pkg_error = '';
if (isset($_GET['error']) && $_GET['error'] === 'no_package') {
    $pkg_error = 'Pilih paket terlebih dahulu sebelum memulai simulasi.';
} elseif (isset($_GET['error']) && $_GET['error'] === 'access_denied' && isset($_SESSION['package_error'])) {
    $pkg_error = $_SESSION['package_error'];
    unset($_SESSION['package_error']);
}

// Count total users for social proof
$total_users = 0;
try {
    $cnt = $conn->query("SELECT COUNT(*) as c FROM users WHERE role='student'");
    if ($cnt) $total_users = (int)$cnt->fetch_assoc()['c'];
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($website_title); ?> - Paket Simulasi</title>
    <?php echo getFaviconHTML(); ?>
    <?php echo getHreflangTags(); ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="../includes/tg-theme.css" rel="stylesheet">
    <?php include __DIR__ . "/../includes/theme_loader.php"; ?>
    <style>
        body{background:#f0f4f8;}
        .pkg-hero{background:linear-gradient(135deg,#1e3a5f 0%,#2563eb 50%,#7c3aed 100%);padding:7rem 0 3rem;position:relative;overflow:hidden;}
        .pkg-hero::before{content:'';position:absolute;top:-30%;right:-5%;width:500px;height:500px;background:radial-gradient(circle,rgba(255,255,255,0.06) 0%,transparent 70%);border-radius:50%;}
        .pkg-hero h1{color:#fff;font-size:1.8rem;font-weight:800;margin:0;position:relative;z-index:1;}
        .pkg-hero p{color:rgba(255,255,255,0.8);font-size:0.92rem;margin-top:0.4rem;position:relative;z-index:1;max-width:550px;}
        .trust-pills{display:flex;gap:1rem;flex-wrap:wrap;margin-top:0.75rem;position:relative;z-index:1;}
        .trust-pill{display:flex;align-items:center;gap:0.3rem;color:rgba(255,255,255,0.7);font-size:0.75rem;font-weight:500;}
        .trust-pill i{color:#fbbf24;font-size:0.7rem;}

        .pkg-card{background:#fff;border:1px solid #e2e8f0;border-radius:16px;overflow:hidden;transition:all 0.3s cubic-bezier(0.4,0,0.2,1);position:relative;display:flex;flex-direction:column;height:100%;}
        .pkg-card:hover{transform:translateY(-3px);box-shadow:0 12px 28px -8px rgba(0,0,0,0.1);border-color:#93c5fd;}
        .pkg-card.popular{border:2px solid #2563eb;box-shadow:0 4px 12px rgba(37,99,235,0.1);}
        .pkg-card.popular:hover{box-shadow:0 12px 28px -8px rgba(37,99,235,0.15);}
        .pkg-ribbon{position:absolute;top:12px;right:-6px;background:linear-gradient(135deg,#f59e0b,#d97706);color:#fff;font-size:0.6rem;font-weight:800;padding:0.15rem 0.7rem 0.15rem 0.6rem;border-radius:4px 0 0 4px;letter-spacing:0.5px;text-transform:uppercase;z-index:2;box-shadow:0 2px 6px rgba(217,119,6,0.25);}
        .pkg-ribbon::after{content:'';position:absolute;right:0;bottom:-6px;border:3px solid transparent;border-top-color:#92400e;border-right-color:#92400e;}
        .pkg-header{padding:1rem 1rem 0;}
        .pkg-body{padding:0.5rem 1rem;flex:1;}
        .pkg-footer{padding:0 1rem 1rem;}
        .pkg-difficulty{display:inline-flex;align-items:center;gap:0.2rem;font-size:0.62rem;font-weight:700;text-transform:uppercase;letter-spacing:0.5px;border-radius:4px;padding:0.15rem 0.45rem;}
        .diff-easy{background:#dcfce7;color:#15803d;}
        .diff-medium{background:#fef3c7;color:#92400e;}
        .diff-hard{background:#fee2e2;color:#b91c1c;}
        .diff-standard{background:#f1f5f9;color:#475569;}
        .pkg-name{font-size:0.95rem;font-weight:800;color:#0f172a;margin:0.4rem 0 0.2rem;line-height:1.3;}
        .pkg-desc{font-size:0.75rem;color:#64748b;line-height:1.5;margin:0;}
        .pkg-price{display:flex;align-items:baseline;gap:0.2rem;margin:0.6rem 0 0.4rem;}
        .pkg-price .amount{font-size:1.25rem;font-weight:800;color:#1e3a5f;}
        .pkg-price .currency{font-size:0.72rem;font-weight:600;color:#64748b;}
        .pkg-free{display:inline-flex;align-items:center;gap:0.3rem;background:linear-gradient(135deg,#dcfce7,#bbf7d0);color:#15803d;font-size:0.72rem;font-weight:800;padding:0.25rem 0.6rem;border-radius:6px;}
        .pkg-owned{display:inline-flex;align-items:center;gap:0.3rem;background:linear-gradient(135deg,#dbeafe,#bfdbfe);color:#1d4ed8;font-size:0.7rem;font-weight:700;padding:0.2rem 0.6rem;border-radius:6px;}
        .pkg-features{list-style:none;padding:0;margin:0.3rem 0 0;}
        .pkg-features li{display:flex;align-items:flex-start;gap:0.4rem;font-size:0.72rem;color:#475569;padding:0.15rem 0;}
        .pkg-features li i{color:#22c55e;margin-top:2px;flex-shrink:0;font-size:0.6rem;}
        .pkg-meta{display:flex;gap:0.5rem;margin:0.4rem 0 0;flex-wrap:wrap;}
        .pkg-meta-item{font-size:0.65rem;color:#64748b;display:flex;align-items:center;gap:0.2rem;background:#f8fafc;padding:0.15rem 0.4rem;border-radius:4px;}
        .pkg-meta-item i{font-size:0.58rem;color:#94a3b8;}
        .pkg-session-badge{display:inline-flex;align-items:center;gap:0.25rem;font-size:0.65rem;font-weight:700;color:#d97706;background:rgba(245,158,11,0.1);border:1px solid rgba(245,158,11,0.2);padding:0.2rem 0.5rem;border-radius:4px;margin-top:0.35rem;}
        .pkg-blocked{font-size:0.68rem;color:#dc2626;font-weight:600;margin-top:0.35rem;}

        .btn-buy{background:linear-gradient(135deg,#22c55e,#16a34a);border:none;color:#fff;font-weight:700;border-radius:8px;padding:0.45rem 0.75rem;font-size:0.8rem;transition:all 0.3s;width:100%;text-align:center;display:block;text-decoration:none;}
        .btn-buy:hover{background:linear-gradient(135deg,#16a34a,#15803d);color:#fff;transform:translateY(-1px);box-shadow:0 4px 12px rgba(22,163,74,0.25);}
        .btn-start{background:linear-gradient(135deg,#2563eb,#1d4ed8);border:none;color:#fff;font-weight:700;border-radius:8px;padding:0.45rem 0.75rem;font-size:0.8rem;transition:all 0.3s;width:100%;text-align:center;display:block;text-decoration:none;}
        .btn-start:hover{background:linear-gradient(135deg,#1d4ed8,#1e40af);color:#fff;transform:translateY(-1px);box-shadow:0 4px 12px rgba(37,99,235,0.25);}
        .btn-resume{background:linear-gradient(135deg,#f59e0b,#d97706);border:none;color:#fff;font-weight:700;border-radius:8px;padding:0.45rem 0.75rem;font-size:0.8rem;transition:all 0.3s;width:100%;text-align:center;display:block;text-decoration:none;}
        .btn-resume:hover{background:linear-gradient(135deg,#d97706,#b45309);color:#fff;transform:translateY(-1px);box-shadow:0 4px 12px rgba(217,119,6,0.25);}
        .btn-restart{border:1px solid #e2e8f0;background:#fff;color:#64748b;font-weight:600;border-radius:8px;padding:0.35rem 0.75rem;font-size:0.72rem;width:100%;margin-top:0.4rem;transition:all 0.2s;text-align:center;display:block;text-decoration:none;}
        .btn-restart:hover{border-color:#2563eb;color:#2563eb;background:#eff6ff;}
        .btn-trial{border:1px solid #e2e8f0;background:#fff;color:#64748b;font-weight:600;border-radius:8px;padding:0.35rem 0.75rem;font-size:0.72rem;width:100%;margin-top:0.4rem;transition:all 0.2s;text-align:center;display:block;text-decoration:none;}
        .btn-trial:hover{border-color:#2563eb;color:#2563eb;background:#eff6ff;}
        .btn-disabled{background:#e2e8f0;border:none;color:#94a3b8;font-weight:600;border-radius:8px;padding:0.45rem 0.75rem;font-size:0.8rem;width:100%;cursor:not-allowed;}

        .filter-tabs{display:flex;gap:0.4rem;flex-wrap:wrap;margin-bottom:1.25rem;}
        .filter-tab{padding:0.3rem 0.85rem;border-radius:20px;font-size:0.75rem;font-weight:600;border:1px solid #e2e8f0;background:#fff;color:#64748b;cursor:pointer;transition:all 0.2s;}
        .filter-tab:hover,.filter-tab.active{background:#2563eb;color:#fff;border-color:#2563eb;}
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
                <li><a href="index.php" class="text-decoration-none"><i class="fas fa-tachometer-alt me-1"></i> Dashboard</a></li>
                <li class="divider d-none d-md-block"></li>
                <li><a href="my_packages.php" class="text-decoration-none"><i class="fas fa-layer-group me-1"></i> My Packages</a></li>
                <li class="divider d-none d-md-block"></li>
                <li><a href="packages.php" class="active text-decoration-none"><i class="fas fa-box-open me-1"></i> Paket</a></li>
                <li class="divider d-none d-md-block"></li>
                <li><a href="transactions.php" class="text-decoration-none"><i class="fas fa-receipt me-1"></i> Transaksi</a></li>
                <li class="divider d-none d-md-block"></li>
                <li><a href="profile.php" class="text-decoration-none"><i class="fas fa-user-circle me-1"></i> Profile</a></li>
                <li class="divider d-none d-md-block"></li>
                <li><a href="../logout.php" class="text-decoration-none"><i class="fas fa-sign-out-alt me-1"></i> Logout</a></li>
            </ul>
        </div>
    </nav>

    <!-- ===== HERO ===== -->
    <div class="pkg-hero">
        <div style="max-width:var(--tg-max-w); margin:0 auto; padding:0 1.5rem;">
            <h1>Pilih Paket Simulasi Anda</h1>
            <p>Latihan soal TOEFL ITP dengan skor prediktif, analisis kelemahan, dan rekomendasi belajar berbasis AI.</p>
            <div class="trust-pills">
                <div class="trust-pill"><i class="fas fa-shield-alt"></i> Soal Terverifikasi</div>
                <div class="trust-pill"><i class="fas fa-chart-line"></i> Skor Real-time</div>
                <?php if ($total_users > 10): ?>
                <div class="trust-pill"><i class="fas fa-users"></i> <?php echo number_format($total_users); ?>+ Pengguna</div>
                <?php endif; ?>
                <div class="trust-pill"><i class="fas fa-brain"></i> Analisis AI</div>
            </div>
        </div>
    </div>

    <div class="tg-main with-hero">

        <?php if ($pkg_error): ?>
            <div class="alert alert-warning alert-dismissible fade show" role="alert" style="border-radius:12px; border:1px solid #fbbf24;">
                <i class="fas fa-exclamation-triangle me-2"></i><?php echo htmlspecialchars($pkg_error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Filter Tabs -->
        <div class="filter-tabs">
            <div class="filter-tab active" onclick="filterPkgs('all',this)">Semua</div>
            <div class="filter-tab" onclick="filterPkgs('free',this)">Gratis</div>
            <div class="filter-tab" onclick="filterPkgs('paid',this)">Berbayar</div>
            <div class="filter-tab" onclick="filterPkgs('owned',this)">Sudah Dibeli</div>
        </div>

        <div class="row g-4" id="pkgGrid">
            <?php $idx = 0; foreach ($packages as $p): ?>
                <?php
                $price = (int)($p['price'] ?? 0);
                $isFree = $price <= 0;
                $hasPaid = isset($paidPackages[$p['id']]);
                $canAccess = $isFree || $hasPaid;
                $access = $packageAccess[$p['id']] ?? ['allowed' => true, 'reason' => ''];
                $retakes_used = $access['retakes_used'] ?? 0;
                $max_retakes = $access['max_retakes'] ?? 0;
                $is_blocked = !$access['allowed'] && $access['reason'] !== 'unpaid';
                $activeSession = ($canAccess && !$is_blocked) ? getActiveTestSessionRow($_SESSION['user_id'], $p['id']) : null;
                $resumeSection = $activeSession['current_section'] ?? 'listening';
                $resumeQuestion = max(1, (int)($activeSession['current_question'] ?? 1));
                $resumeType = $activeSession['test_type'] ?? 'exam';
                $resumeUrl = "test.php?section=$resumeSection&q=$resumeQuestion&type=$resumeType&package=" . urlencode($p['id']);
                $diff = strtolower($p['difficulty'] ?? 'standard');
                $diffClass = match($diff) { 'easy'=>'diff-easy','medium'=>'diff-medium','hard'=>'diff-hard', default=>'diff-standard' };
                $isPopular = $idx === 0 && !$isFree; // first paid is "popular"
                $filterCat = $isFree ? 'free' : ($hasPaid ? 'owned' : 'paid');
                if ($hasPaid) $filterCat .= ' paid'; // owned is also paid
                $expiry_days = (int)($p['expiry_days'] ?? 0);
                ?>
                <div class="col-md-6 col-lg-3 pkg-item" data-cat="<?php echo $filterCat; ?>">
                    <div class="pkg-card <?php echo $isPopular ? 'popular' : ''; ?>">
                        <?php if ($isPopular): ?>
                            <div class="pkg-ribbon">★ Populer</div>
                        <?php elseif ($isFree): ?>
                            <div class="pkg-ribbon" style="background:linear-gradient(135deg,#22c55e,#16a34a);box-shadow:0 2px 8px rgba(22,163,74,0.3);">Gratis</div>
                        <?php endif; ?>

                        <div class="pkg-header">
                            <span class="pkg-difficulty <?php echo $diffClass; ?>"><?php echo htmlspecialchars(ucfirst($diff)); ?></span>
                            <h3 class="pkg-name"><?php echo htmlspecialchars($p['name']); ?></h3>
                            <p class="pkg-desc"><?php echo htmlspecialchars($p['description']); ?></p>
                        </div>

                        <div class="pkg-body">
                            <!-- Price -->
                            <div class="pkg-price">
                                <?php if ($isFree): ?>
                                    <span class="pkg-free"><i class="fas fa-gift"></i> GRATIS</span>
                                <?php elseif ($hasPaid): ?>
                                    <span class="pkg-owned"><i class="fas fa-check-circle"></i> Sudah Dibeli</span>
                                <?php else: ?>
                                    <span class="currency">Rp</span>
                                    <span class="amount"><?php echo number_format($price, 0, ',', '.'); ?></span>
                                <?php endif; ?>
                            </div>

                            <!-- Features -->
                            <?php
                            $pkgTags = strtolower($p['tags'] ?? '');
                            $pkgName = strtolower($p['name'] ?? '');
                            $isListeningPkg = strpos($pkgTags, 'listening') !== false || strpos($pkgName, 'listening') !== false;
                            $isStructurePkg = strpos($pkgTags, 'structure') !== false || strpos($pkgName, 'structure') !== false;
                            $isReadingPkg = strpos($pkgTags, 'reading') !== false || strpos($pkgName, 'reading') !== false;
                            $isFullPkg = strpos($pkgTags, 'full') !== false || strpos($pkgTags, 'simulation') !== false;
                            ?>
                            <ul class="pkg-features">
                                <?php if ($isFullPkg): ?>
                                <li><i class="fas fa-check-circle"></i> 140 soal (Listening + Structure + Reading)</li>
                                <li><i class="fas fa-check-circle"></i> Timer per section sesuai format resmi</li>
                                <li><i class="fas fa-check-circle"></i> Skor prediktif & analisis kelemahan</li>
                                <li><i class="fas fa-check-circle"></i> Rekomendasi belajar berbasis AI</li>
                                <?php elseif ($isListeningPkg): ?>
                                <li><i class="fas fa-check-circle"></i> 50 soal Listening Comprehension</li>
                                <li><i class="fas fa-check-circle"></i> Part A, B, C (Short & Long Conversation, Talk)</li>
                                <li><i class="fas fa-check-circle"></i> Audio berkualitas tinggi</li>
                                <li><i class="fas fa-check-circle"></i> Analisis kelemahan per tipe soal</li>
                                <?php elseif ($isStructurePkg): ?>
                                <li><i class="fas fa-check-circle"></i> 40 soal Structure & Written Expression</li>
                                <li><i class="fas fa-check-circle"></i> Sentence Completion & Error Recognition</li>
                                <li><i class="fas fa-check-circle"></i> Penguatan grammar akademik</li>
                                <li><i class="fas fa-check-circle"></i> Penjelasan jawaban detail</li>
                                <?php elseif ($isReadingPkg): ?>
                                <li><i class="fas fa-check-circle"></i> 50 soal Reading Comprehension</li>
                                <li><i class="fas fa-check-circle"></i> Main idea, inference, vocabulary in context</li>
                                <li><i class="fas fa-check-circle"></i> Bacaan akademik autentik</li>
                                <li><i class="fas fa-check-circle"></i> Strategi membaca efektif</li>
                                <?php else: ?>
                                <li><i class="fas fa-check-circle"></i> Soal simulasi berkualitas</li>
                                <li><i class="fas fa-check-circle"></i> Timer sesuai format resmi</li>
                                <li><i class="fas fa-check-circle"></i> Skor prediktif & analisis</li>
                                <?php endif; ?>
                            </ul>

                            <!-- Tags -->
                            <?php if (!empty($p['tags'])): ?>
                            <div style="margin-top:0.6rem;">
                                <?php foreach (explode(',', $p['tags']) as $tag): ?>
                                    <span style="display:inline-block;font-size:0.68rem;font-weight:600;color:#64748b;background:#f1f5f9;padding:0.15rem 0.5rem;border-radius:4px;margin:0.1rem 0.15rem 0.1rem 0;"><?php echo htmlspecialchars(trim($tag)); ?></span>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>

                            <!-- Meta info -->
                            <div class="pkg-meta">
                                <?php if ($max_retakes > 0): ?>
                                <div class="pkg-meta-item"><i class="fas fa-redo"></i> <?php echo $retakes_used; ?>/<?php echo $max_retakes; ?> retake</div>
                                <?php endif; ?>
                                <?php if ($expiry_days > 0): ?>
                                <div class="pkg-meta-item"><i class="fas fa-calendar"></i> <?php echo $expiry_days; ?> hari</div>
                                <?php endif; ?>
                            </div>

                            <?php if ($activeSession): ?>
                                <div class="pkg-session-badge"><i class="fas fa-clock"></i> Sesi berjalan — <?php echo ucfirst($resumeSection); ?> #<?php echo $resumeQuestion; ?></div>
                            <?php endif; ?>

                            <?php if ($is_blocked): ?>
                                <div class="pkg-blocked"><i class="fas fa-ban me-1"></i><?php echo htmlspecialchars($access['reason']); ?></div>
                            <?php endif; ?>
                        </div>

                        <!-- CTA -->
                        <div class="pkg-footer">
                            <?php if ($is_blocked): ?>
                                <button class="btn-disabled" disabled><i class="fas fa-lock me-1"></i>Akses Tidak Tersedia</button>
                            <?php elseif ($canAccess): ?>
                                <?php if ($activeSession): ?>
                                    <a class="btn-resume" href="<?php echo $resumeUrl; ?>"><i class="fas fa-play me-2"></i>Lanjutkan Tes</a>
                                    <?php
                                    // Restart button is only safe for free or unlimited-retake packages.
                                    // For paid packages with a retake limit, restarting would abandon the
                                    // active session WITHOUT consuming a retake (retake counter only counts
                                    // 'completed' sessions). This allows infinite abuse.
                                    $show_restart = $isFree || $max_retakes == 0;
                                    if ($show_restart):
                                    ?>
                                        <a class="btn-restart" href="test.php?section=listening&start=1&type=exam&package=<?php echo urlencode($p['id']); ?>" onclick="return confirm('Progres tes aktif akan dihapus dan dimulai dari awal. Lanjutkan?')"><i class="fas fa-redo me-2"></i>Mulai Ulang</a>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <a class="btn-start" href="test.php?section=listening&start=1&type=exam&package=<?php echo urlencode($p['id']); ?>"><i class="fas fa-rocket me-2"></i>Mulai Simulasi</a>
                                <?php endif; ?>
                            <?php else: ?>
                                <a class="btn-buy" href="checkout.php?package=<?php echo urlencode($p['id']); ?>"><i class="fas fa-shopping-cart me-2"></i>Beli Sekarang</a>
                                <a class="btn-trial" href="test.php?section=listening&start=1&type=trial"><i class="fas fa-flask me-2"></i>Coba Trial Gratis Dulu</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php $idx++; endforeach; ?>
        </div>

        <?php if (empty($packages)): ?>
        <div class="text-center py-5">
            <i class="fas fa-box-open fa-3x mb-3" style="color:#cbd5e1;"></i>
            <p class="text-muted">Belum ada paket tersedia saat ini.</p>
        </div>
        <?php endif; ?>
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
        window.addEventListener('scroll', function() {
            document.getElementById('tgNavbar').classList.toggle('scrolled', window.scrollY > 30);
        });

        function filterPkgs(cat, btn) {
            document.querySelectorAll('.filter-tab').forEach(t => t.classList.remove('active'));
            btn.classList.add('active');
            document.querySelectorAll('.pkg-item').forEach(card => {
                if (cat === 'all') { card.style.display = ''; return; }
                card.style.display = card.dataset.cat.includes(cat) ? '' : 'none';
            });
        }
    </script>
</body>
</html>
