<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';
require_once '../includes/TripayHelper.php';
require_once '../includes/PackageHelper.php';
require_once '../includes/test_helper.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: ../login.php");
    exit();
}

$website_title = getWebsiteTitle();
$website_logo = getWebsiteLogo();
$user_id = $_SESSION['user_id'];

$all_packages = getAvailablePackages(100);
$my_packages = [];
foreach ($all_packages as $p) {
    $price = (int)($p['price'] ?? 0);
    $is_free = $price <= 0;
    $has_paid = TripayHelper::hasUserPaid($conn, $user_id, $p['id']);
    if ($is_free || $has_paid) {
        $p['_is_free'] = $is_free;
        $p['_has_paid'] = $has_paid;
        // get access info (retakes, expiry)
        $p['_access'] = isPackageAccessible($user_id, $p['id']);
        $my_packages[] = $p;
    }
}
$total_owned = count($my_packages);
$total_free = count(array_filter($my_packages, fn($p) => $p['_is_free']));
$total_purchased = $total_owned - $total_free;

// Count completed tests
$total_completed = 0;
try {
    $cstmt = $conn->prepare("SELECT COUNT(*) as c FROM test_sessions WHERE user_id = ? AND status = 'completed'");
    if ($cstmt) { $cstmt->bind_param("i", $user_id); $cstmt->execute(); $total_completed = (int)$cstmt->get_result()->fetch_assoc()['c']; }
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paket Saya - <?php echo htmlspecialchars($website_title); ?></title>
    <?php echo getFaviconHTML(); ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../includes/tg-theme.css" rel="stylesheet">
    <?php include __DIR__ . "/../includes/theme_loader.php"; ?>
    <style>
        body{background:#f0f4f8;}
        .page-hero{background:linear-gradient(135deg,#1e3a5f 0%,#2563eb 50%,#7c3aed 100%);padding:7rem 0 3rem;position:relative;overflow:hidden;}
        .page-hero::before{content:'';position:absolute;top:-30%;right:-5%;width:400px;height:400px;background:radial-gradient(circle,rgba(255,255,255,0.06) 0%,transparent 70%);border-radius:50%;}
        .page-hero h1{color:#fff;font-size:1.8rem;font-weight:800;margin:0;position:relative;z-index:1;}
        .page-hero p{color:rgba(255,255,255,0.8);font-size:0.88rem;margin-top:0.3rem;position:relative;z-index:1;}

        .stat-mini{background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:0.75rem 1rem;text-align:center;transition:all 0.2s;}
        .stat-mini:hover{border-color:#93c5fd;box-shadow:0 4px 12px rgba(0,0,0,0.04);}
        .stat-mini .val{font-size:1.2rem;font-weight:800;line-height:1.2;}
        .stat-mini .lbl{font-size:0.68rem;color:#64748b;font-weight:500;}
        .section-title{font-size:0.82rem;font-weight:700;color:#334155;display:flex;align-items:center;gap:0.4rem;}
        .section-title i{color:#2563eb;font-size:0.75rem;}

        /* ===== Package Card ===== */
        .mp-card{background:#fff;border:1px solid #e2e8f0;border-radius:16px;overflow:hidden;display:flex;flex-direction:column;height:100%;transition:all 0.3s cubic-bezier(0.4,0,0.2,1);position:relative;}
        .mp-card:hover{transform:translateY(-3px);box-shadow:0 12px 28px -8px rgba(0,0,0,0.1);border-color:#93c5fd;}
        .mp-accent{height:4px;width:100%;}
        .mp-accent-blue{background:linear-gradient(90deg,#3b82f6,#2563eb);}
        .mp-accent-green{background:linear-gradient(90deg,#22c55e,#16a34a);}
        .mp-accent-purple{background:linear-gradient(90deg,#8b5cf6,#7c3aed);}
        .mp-accent-amber{background:linear-gradient(90deg,#f59e0b,#d97706);}
        .mp-accent-red{background:linear-gradient(90deg,#ef4444,#dc2626);}

        .mp-head{padding:1rem 1rem 0.5rem;}
        .mp-name{font-size:0.92rem;font-weight:800;color:#0f172a;margin:0;line-height:1.3;}
        .mp-desc{font-size:0.72rem;color:#64748b;line-height:1.45;margin:0.25rem 0 0;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;}
        .mp-diff{font-size:0.58rem;font-weight:700;text-transform:uppercase;letter-spacing:0.5px;padding:0.12rem 0.4rem;border-radius:4px;white-space:nowrap;}
        .d-easy{background:#dcfce7;color:#15803d;}
        .d-medium{background:#fef3c7;color:#92400e;}
        .d-hard{background:#fee2e2;color:#b91c1c;}
        .d-standard{background:#f1f5f9;color:#475569;}

        .mp-body{padding:0.4rem 1rem 0.6rem;flex:1;}
        .mp-tags{display:flex;gap:0.25rem;flex-wrap:wrap;margin-top:0.35rem;}
        .mp-tag{font-size:0.6rem;font-weight:600;color:#64748b;background:#f1f5f9;padding:0.1rem 0.35rem;border-radius:3px;}
        .mp-features{list-style:none;padding:0;margin:0.5rem 0 0;}
        .mp-features li{display:flex;align-items:center;gap:0.35rem;font-size:0.7rem;color:#475569;padding:0.12rem 0;}
        .mp-features li i{color:#22c55e;font-size:0.55rem;flex-shrink:0;}
        .mp-meta{display:flex;gap:0.4rem;flex-wrap:wrap;margin-top:0.5rem;}
        .mp-chip{display:inline-flex;align-items:center;gap:0.2rem;font-size:0.62rem;font-weight:600;padding:0.15rem 0.4rem;border-radius:4px;background:#f8fafc;color:#64748b;border:1px solid #f1f5f9;}
        .mp-chip i{font-size:0.55rem;color:#94a3b8;}
        .mp-chip-free{background:#dcfce7;color:#15803d;border-color:#bbf7d0;}
        .mp-chip-paid{background:#dbeafe;color:#1d4ed8;border-color:#bfdbfe;}
        .mp-session{display:flex;align-items:center;gap:0.25rem;font-size:0.62rem;font-weight:700;color:#d97706;background:rgba(245,158,11,0.08);border:1px solid rgba(245,158,11,0.15);padding:0.2rem 0.45rem;border-radius:4px;margin-top:0.4rem;}
        .mp-blocked{font-size:0.65rem;color:#dc2626;font-weight:600;margin-top:0.35rem;}

        .mp-footer{padding:0.5rem 1rem 0.85rem;border-top:1px solid #f1f5f9;}
        .btn-mp{display:block;width:100%;text-align:center;font-size:0.78rem;font-weight:700;padding:0.42rem 0.75rem;border-radius:8px;text-decoration:none;transition:all 0.2s;border:none;}
        .btn-mp-start{background:linear-gradient(135deg,#2563eb,#1d4ed8);color:#fff;}
        .btn-mp-start:hover{color:#fff;transform:translateY(-1px);box-shadow:0 4px 12px rgba(37,99,235,0.25);}
        .btn-mp-resume{background:linear-gradient(135deg,#f59e0b,#d97706);color:#fff;}
        .btn-mp-resume:hover{color:#fff;transform:translateY(-1px);box-shadow:0 4px 12px rgba(217,119,6,0.25);}
        .btn-mp-disabled{background:#e2e8f0;color:#94a3b8;cursor:not-allowed;}

        .filter-tabs{display:flex;gap:0.4rem;flex-wrap:wrap;}
        .filter-tab{padding:0.3rem 0.85rem;border-radius:20px;font-size:0.72rem;font-weight:600;border:1px solid #e2e8f0;background:#fff;color:#64748b;cursor:pointer;transition:all 0.2s;}
        .filter-tab:hover,.filter-tab.active{background:#2563eb;color:#fff;border-color:#2563eb;}
    </style>
</head>
<body class="tg-body">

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
                <li><a href="index.php"><i class="fas fa-tachometer-alt me-1"></i> Dashboard</a></li>
                <li class="divider d-none d-md-block"></li>
                <li><a href="my_packages.php" class="active"><i class="fas fa-layer-group me-1"></i> My Packages</a></li>
                <li class="divider d-none d-md-block"></li>
                <li><a href="packages.php"><i class="fas fa-box-open me-1"></i> Paket</a></li>
                <li class="divider d-none d-md-block"></li>
                <li><a href="transactions.php"><i class="fas fa-receipt me-1"></i> Transaksi</a></li>
                <li class="divider d-none d-md-block"></li>
                <li><a href="profile.php"><i class="fas fa-user-circle me-1"></i> Profile</a></li>
                <li class="divider d-none d-md-block"></li>
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt me-1"></i> Logout</a></li>
            </ul>
        </div>
    </nav>

    <div class="page-hero">
        <div style="max-width:var(--tg-max-w); margin:0 auto; padding:0 1.5rem;">
            <h1>Paket Saya</h1>
            <p>Koleksi paket simulasi yang siap digunakan kapan saja.</p>
        </div>
    </div>

    <div class="tg-main with-hero">

        <!-- Quick Stats -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3">
                <div class="stat-mini">
                    <div class="val" style="color:#2563eb;"><?php echo $total_owned; ?></div>
                    <div class="lbl">Total Paket</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-mini">
                    <div class="val" style="color:#16a34a;"><?php echo $total_free; ?></div>
                    <div class="lbl">Gratis</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-mini">
                    <div class="val" style="color:#7c3aed;"><?php echo $total_purchased; ?></div>
                    <div class="lbl">Dibeli</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-mini">
                    <div class="val" style="color:#f59e0b;"><?php echo $total_completed; ?></div>
                    <div class="lbl">Tes Selesai</div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <div class="section-title mb-0"><i class="fas fa-layer-group"></i> Paket Tersedia</div>
            <div class="d-flex align-items-center gap-2">
                <div class="filter-tabs">
                    <div class="filter-tab active" onclick="filterMyPkgs('all',this)">Semua</div>
                    <div class="filter-tab" onclick="filterMyPkgs('free',this)">Gratis</div>
                    <div class="filter-tab" onclick="filterMyPkgs('purchased',this)">Dibeli</div>
                </div>
                <a href="packages.php" style="font-size:0.72rem; font-weight:600; color:#2563eb; text-decoration:none; white-space:nowrap;"><i class="fas fa-plus-circle me-1"></i>Beli Baru</a>
            </div>
        </div>

        <?php if (empty($my_packages)): ?>
            <div class="text-center py-5" style="background:#fff; border-radius:16px; border:1px solid #e2e8f0;">
                <div style="width:56px;height:56px;border-radius:16px;background:linear-gradient(135deg,#eff6ff,#dbeafe);display:flex;align-items:center;justify-content:center;margin:0 auto 1rem;color:#2563eb;font-size:1.5rem;">
                    <i class="fas fa-box-open"></i>
                </div>
                <p style="font-size:0.88rem;font-weight:600;color:#334155;margin:0 0 0.25rem;">Belum Ada Paket</p>
                <p style="font-size:0.75rem; color:#64748b; margin:0 0 1rem;">Mulai perjalanan TOEFL kamu dengan membeli paket simulasi.</p>
                <a href="packages.php" style="display:inline-block;font-size:0.78rem;font-weight:700;padding:0.45rem 1.25rem;border-radius:8px;background:linear-gradient(135deg,#2563eb,#1d4ed8);color:#fff;text-decoration:none;"><i class="fas fa-shopping-cart me-1"></i>Lihat Paket</a>
            </div>
        <?php else: ?>
            <div class="row g-3" id="mpGrid">
                <?php
                $accent_colors = ['mp-accent-blue','mp-accent-green','mp-accent-purple','mp-accent-amber','mp-accent-red'];
                $accent_i = 0;
                foreach ($my_packages as $p):
                    $activeSession = getActiveTestSessionRow($_SESSION['user_id'], $p['id']);
                    $resumeSection = $activeSession['current_section'] ?? 'listening';
                    $resumeQuestion = max(1, (int)($activeSession['current_question'] ?? 1));
                    $resumeType = $activeSession['test_type'] ?? 'exam';
                    $resumeUrl = "test.php?section=$resumeSection&q=$resumeQuestion&type=$resumeType&package=" . urlencode($p['id']);
                    $diff = strtolower($p['difficulty'] ?? 'standard');
                    $diffClass = match($diff) { 'easy'=>'d-easy','medium'=>'d-medium','hard'=>'d-hard', default=>'d-standard' };
                    $accent = $accent_colors[$accent_i % count($accent_colors)];
                    $accent_i++;
                    $access = $p['_access'] ?? ['allowed' => true, 'reason' => ''];
                    $retakes_used = $access['retakes_used'] ?? 0;
                    $max_retakes = $access['max_retakes'] ?? 0;
                    $is_blocked = !$access['allowed'] && $access['reason'] !== 'unpaid';
                    $expiry_days = (int)($p['expiry_days'] ?? 0);
                    $filterCat = $p['_is_free'] ? 'free' : 'purchased';
                ?>
                <div class="col-md-6 col-lg-4 mp-item" data-cat="<?php echo $filterCat; ?>">
                    <div class="mp-card">
                        <div class="mp-accent <?php echo $accent; ?>"></div>
                        <div class="mp-head">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div style="min-width:0;">
                                    <h5 class="mp-name"><?php echo htmlspecialchars($p['name']); ?></h5>
                                    <p class="mp-desc"><?php echo htmlspecialchars($p['description']); ?></p>
                                </div>
                                <span class="mp-diff <?php echo $diffClass; ?>"><?php echo ucfirst($diff); ?></span>
                            </div>
                        </div>
                        <div class="mp-body">
                            <!-- Tags -->
                            <?php if (!empty($p['tags'])): ?>
                            <div class="mp-tags">
                                <?php foreach (array_slice(explode(',', $p['tags']), 0, 3) as $tag): ?>
                                    <span class="mp-tag"><?php echo htmlspecialchars(trim($tag)); ?></span>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>

                            <!-- Features -->
                            <ul class="mp-features">
                                <li><i class="fas fa-check-circle"></i> 140 soal full simulation</li>
                                <li><i class="fas fa-check-circle"></i> Skor prediktif real-time</li>
                                <li><i class="fas fa-check-circle"></i> Analisis per section</li>
                            </ul>

                            <!-- Meta chips -->
                            <div class="mp-meta">
                                <span class="mp-chip <?php echo $p['_is_free'] ? 'mp-chip-free' : 'mp-chip-paid'; ?>">
                                    <i class="fas fa-<?php echo $p['_is_free'] ? 'gift' : 'check-circle'; ?>"></i>
                                    <?php echo $p['_is_free'] ? 'Gratis' : 'Dibeli'; ?>
                                </span>
                                <?php if ($max_retakes > 0): ?>
                                <span class="mp-chip"><i class="fas fa-redo"></i> <?php echo $retakes_used; ?>/<?php echo $max_retakes; ?></span>
                                <?php endif; ?>
                                <?php if ($expiry_days > 0): ?>
                                <span class="mp-chip"><i class="fas fa-calendar"></i> <?php echo $expiry_days; ?> hari</span>
                                <?php endif; ?>
                            </div>

                            <?php if ($activeSession): ?>
                            <div class="mp-session"><i class="fas fa-clock"></i> Sesi aktif — <?php echo ucfirst($resumeSection); ?> soal #<?php echo $resumeQuestion; ?></div>
                            <?php endif; ?>

                            <?php if ($is_blocked): ?>
                            <div class="mp-blocked"><i class="fas fa-ban me-1"></i><?php echo htmlspecialchars($access['reason']); ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="mp-footer">
                            <?php if ($is_blocked): ?>
                                <button class="btn-mp btn-mp-disabled" disabled><i class="fas fa-lock me-1"></i>Tidak Tersedia</button>
                            <?php elseif ($activeSession): ?>
                                <a class="btn-mp btn-mp-resume" href="<?php echo htmlspecialchars($resumeUrl); ?>"><i class="fas fa-play me-1"></i>Lanjutkan Tes</a>
                            <?php else: ?>
                                <a class="btn-mp btn-mp-start" href="test.php?section=listening&start=1&type=exam&package=<?php echo urlencode($p['id']); ?>"><i class="fas fa-rocket me-1"></i>Mulai Simulasi</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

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
                    <h6>My Account</h6>
                    <a href="my_packages.php">My Packages</a>
                    <a href="transactions.php">My Transactions</a>
                    <a href="profile.php">Profile Settings</a>
                </div>
            </div>
            <div class="tg-footer-copyright">
                <span>&copy; 2025 <?php echo htmlspecialchars($website_title); ?>. All rights reserved.</span>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        window.addEventListener('scroll', function() {
            document.getElementById('tgNavbar').classList.toggle('scrolled', window.scrollY > 30);
        });
        function filterMyPkgs(cat, btn) {
            document.querySelectorAll('.filter-tab').forEach(t => t.classList.remove('active'));
            btn.classList.add('active');
            document.querySelectorAll('.mp-item').forEach(card => {
                if (cat === 'all') { card.style.display = ''; return; }
                card.style.display = card.dataset.cat === cat ? '' : 'none';
            });
        }
    </script>
</body>
</html>
