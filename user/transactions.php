<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';
require_once '../includes/TripayHelper.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: ../login.php");
    exit();
}
require_once __DIR__ . '/../includes/check_blocked.php';

$website_title = getWebsiteTitle();
$website_logo = getWebsiteLogo();
$user_id = $_SESSION['user_id'];

$query = "
    SELECT p.*, tp.name AS package_name 
    FROM payments p 
    LEFT JOIN test_packages tp ON p.package_id = tp.id 
    WHERE p.user_id = ? 
    ORDER BY p.created_at DESC
";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$transactions = $stmt->get_result();

// Quick stats
$total_tx = 0; $total_paid = 0; $total_unpaid = 0; $total_amount = 0;
$transactions->data_seek(0);
while ($r = $transactions->fetch_assoc()) {
    $total_tx++;
    if ($r['status'] === 'PAID') { $total_paid++; $total_amount += (int)$r['amount']; }
    if ($r['status'] === 'UNPAID') { $total_unpaid++; }
}
$transactions->data_seek(0);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaksi - <?php echo htmlspecialchars($website_title); ?></title>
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

        /* ===== Transaction Item ===== */
        .tx-card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;overflow:hidden;margin-bottom:0.6rem;transition:all 0.2s;display:flex;}
        .tx-card:hover{border-color:#93c5fd;box-shadow:0 6px 16px -4px rgba(0,0,0,0.06);}
        .tx-accent{width:4px;flex-shrink:0;}
        .tx-accent-paid{background:linear-gradient(180deg,#22c55e,#16a34a);}
        .tx-accent-unpaid{background:linear-gradient(180deg,#f59e0b,#d97706);}
        .tx-accent-failed{background:linear-gradient(180deg,#ef4444,#dc2626);}
        .tx-accent-other{background:linear-gradient(180deg,#94a3b8,#64748b);}
        .tx-body{flex:1;padding:0.85rem 1rem;display:flex;justify-content:space-between;align-items:center;gap:1rem;}
        .tx-left{min-width:0;flex:1;}
        .tx-name{font-size:0.88rem;font-weight:700;color:#0f172a;margin:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
        .tx-meta{font-size:0.68rem;color:#94a3b8;display:flex;gap:0.6rem;margin-top:0.15rem;flex-wrap:wrap;align-items:center;}
        .tx-meta i{font-size:0.55rem;margin-right:0.15rem;}
        .tx-right{text-align:right;flex-shrink:0;display:flex;flex-direction:column;align-items:flex-end;gap:0.25rem;}
        .tx-amount{font-size:0.95rem;font-weight:800;color:#0f172a;}
        .tx-badge{display:inline-flex;align-items:center;gap:0.2rem;font-size:0.58rem;font-weight:700;padding:0.12rem 0.45rem;border-radius:20px;letter-spacing:0.3px;text-transform:uppercase;}
        .tx-badge i{font-size:0.5rem;}
        .tx-paid{background:#dcfce7;color:#15803d;}
        .tx-unpaid{background:#fef3c7;color:#92400e;}
        .tx-failed{background:#fee2e2;color:#b91c1c;}
        .tx-expired{background:#f1f5f9;color:#64748b;}
        .btn-tx{display:inline-flex;align-items:center;gap:0.25rem;font-size:0.68rem;font-weight:700;padding:0.28rem 0.65rem;border-radius:6px;text-decoration:none;transition:all 0.2s;white-space:nowrap;}
        .btn-tx-pay{background:linear-gradient(135deg,#f59e0b,#d97706);color:#fff;}
        .btn-tx-pay:hover{color:#fff;transform:translateY(-1px);box-shadow:0 3px 8px rgba(217,119,6,0.3);}
        .btn-tx-start{background:linear-gradient(135deg,#22c55e,#16a34a);color:#fff;}
        .btn-tx-start:hover{color:#fff;transform:translateY(-1px);box-shadow:0 3px 8px rgba(22,163,74,0.3);}

        .filter-tabs{display:flex;gap:0.4rem;flex-wrap:wrap;}
        .filter-tab{padding:0.3rem 0.85rem;border-radius:20px;font-size:0.72rem;font-weight:600;border:1px solid #e2e8f0;background:#fff;color:#64748b;cursor:pointer;transition:all 0.2s;}
        .filter-tab:hover,.filter-tab.active{background:#2563eb;color:#fff;border-color:#2563eb;}

        @media(max-width:768px){
            .tx-body{flex-direction:column;align-items:flex-start;gap:0.5rem;}
            .tx-right{text-align:left;width:100%;flex-direction:row;align-items:center;justify-content:space-between;padding-top:0.5rem;border-top:1px solid #f1f5f9;}
        }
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
                <li><a href="my_packages.php"><i class="fas fa-layer-group me-1"></i> My Packages</a></li>
                <li class="divider d-none d-md-block"></li>
                <li><a href="packages.php"><i class="fas fa-box-open me-1"></i> Paket</a></li>
                <li class="divider d-none d-md-block"></li>
                <li><a href="transactions.php" class="active"><i class="fas fa-receipt me-1"></i> Transaksi</a></li>
                <li class="divider d-none d-md-block"></li>
                <li><a href="profile.php"><i class="fas fa-user-circle me-1"></i> Profile</a></li>
                <li class="divider d-none d-md-block"></li>
                <li><a href="../logout.php"><i class="fas fa-sign-out-alt me-1"></i> Logout</a></li>
            </ul>
        </div>
    </nav>

    <div class="page-hero">
        <div style="max-width:var(--tg-max-w); margin:0 auto; padding:0 1.5rem;">
            <h1>Riwayat Transaksi</h1>
            <p>Kelola invoice dan riwayat pembayaran paket simulasi Anda.</p>
        </div>
    </div>

    <div class="tg-main with-hero">

        <!-- Quick Stats -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3">
                <div class="stat-mini">
                    <div class="val" style="color:#2563eb;"><?php echo $total_tx; ?></div>
                    <div class="lbl">Total Transaksi</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-mini">
                    <div class="val" style="color:#16a34a;"><?php echo $total_paid; ?></div>
                    <div class="lbl">Berhasil</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-mini">
                    <div class="val" style="color:#d97706;"><?php echo $total_unpaid; ?></div>
                    <div class="lbl">Menunggu</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-mini">
                    <div class="val" style="color:#0f172a; font-size:1rem;">Rp <?php echo number_format($total_amount, 0, ',', '.'); ?></div>
                    <div class="lbl">Total Dibayar</div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <div class="section-title mb-0"><i class="fas fa-file-invoice-dollar"></i> Daftar Transaksi</div>
            <div class="filter-tabs">
                <div class="filter-tab active" onclick="filterTx('all',this)">Semua</div>
                <div class="filter-tab" onclick="filterTx('PAID',this)">Berhasil</div>
                <div class="filter-tab" onclick="filterTx('UNPAID',this)">Menunggu</div>
            </div>
        </div>

        <?php if ($transactions->num_rows > 0): ?>
            <?php 
            $tripayHelper = new TripayHelper();
            while ($tx = $transactions->fetch_assoc()):
                $status = $tx['status'];
                
                // Real-time Check for UNPAID Tripay Transactions
                if ($status === 'UNPAID' && !empty($tx['tripay_reference'])) {
                    $shouldExpire = false;
                    
                    // Method 1: Check live status via Tripay API
                    $liveDetail = $tripayHelper->getTransactionDetail($tx['tripay_reference']);
                    
                    if (isset($liveDetail['success']) && $liveDetail['success'] && isset($liveDetail['data']['status'])) {
                        $liveStatus = $liveDetail['data']['status'];
                        
                        // If Tripay says it's expired/failed/paid, update our DB
                        if ($liveStatus !== 'UNPAID' && in_array($liveStatus, ['PAID', 'EXPIRED', 'FAILED'])) {
                            TripayHelper::updatePaymentStatus($conn, $tx['tripay_reference'], $liveStatus, json_encode($liveDetail));
                            $status = $liveStatus;
                        }
                        
                        // Check expired_time from API response
                        if ($status === 'UNPAID' && isset($liveDetail['data']['expired_time'])) {
                            if (time() > (int)$liveDetail['data']['expired_time']) {
                                $shouldExpire = true;
                            }
                        }
                    } else {
                        // API failed (e.g. prod reference on sandbox key) — fall back to local check
                        $shouldExpire = true;
                    }
                    
                    // Method 2: Fallback — check local expired_time column
                    if ($status === 'UNPAID' && $shouldExpire) {
                        // Also check local DB expired_time
                        if (!empty($tx['expired_time'])) {
                            $expTs = is_numeric($tx['expired_time']) ? (int)$tx['expired_time'] : strtotime($tx['expired_time']);
                            if ($expTs > 0 && time() > $expTs) {
                                TripayHelper::updatePaymentStatus($conn, $tx['tripay_reference'], 'EXPIRED', null);
                                $status = 'EXPIRED';
                            }
                        } else {
                            // No expired_time stored, but API also failed — mark expired
                            TripayHelper::updatePaymentStatus($conn, $tx['tripay_reference'], 'EXPIRED', null);
                            $status = 'EXPIRED';
                        }
                    }
                }
                
                $badge_class = match($status) { 'PAID'=>'tx-paid','UNPAID'=>'tx-unpaid','FAILED'=>'tx-failed', default=>'tx-expired' };
                $accent_class = match($status) { 'PAID'=>'tx-accent-paid','UNPAID'=>'tx-accent-unpaid','FAILED'=>'tx-accent-failed', default=>'tx-accent-other' };
                $status_icon = match($status) { 'PAID'=>'check-circle','UNPAID'=>'clock','FAILED'=>'times-circle', default=>'minus-circle' };
                $status_label = match($status) { 'PAID'=>'Lunas','UNPAID'=>'Menunggu','FAILED'=>'Gagal', default=>$status };
                $tx_date = date('d M Y, H:i', strtotime($tx['created_at']));
                $paid_date = !empty($tx['paid_at']) ? date('d M Y', strtotime($tx['paid_at'])) : null;
            ?>
                <div class="tx-card tx-filter-item" data-status="<?php echo $status; ?>">
                    <div class="tx-accent <?php echo $accent_class; ?>"></div>
                    <div class="tx-body">
                        <div class="tx-left">
                            <div class="tx-name"><?php echo htmlspecialchars($tx['package_name'] ?? 'Unknown Package'); ?></div>
                            <div class="tx-meta">
                                <span><i class="fas fa-hashtag"></i><?php echo htmlspecialchars($tx['reference']); ?></span>
                                <span><i class="fas fa-calendar-alt"></i><?php echo $tx_date; ?></span>
                                <?php if ($paid_date && $status === 'PAID'): ?>
                                <span><i class="fas fa-check"></i>Dibayar <?php echo $paid_date; ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="tx-right">
                            <div class="tx-amount">
                                <?php if ((int)$tx['amount'] === 0): ?>
                                    <span style="color: #16a34a;"><i class="fas fa-gift me-1"></i>GRATIS</span>
                                <?php else: ?>
                                    Rp <?php echo number_format($tx['amount'], 0, ',', '.'); ?>
                                <?php endif; ?>
                            </div>
                            <span class="tx-badge <?php echo $badge_class; ?>"><i class="fas fa-<?php echo $status_icon; ?>"></i> <?php echo $status_label; ?></span>
                            <?php if ($status === 'UNPAID'): ?>
                                <a href="<?php echo htmlspecialchars($tx['checkout_url']); ?>" class="btn-tx btn-tx-pay" target="_blank"><i class="fas fa-credit-card"></i> Bayar Sekarang</a>
                            <?php elseif ($status === 'PAID'): ?>
                                <a href="test.php?section=listening&start=1&type=exam&package=<?php echo urlencode($tx['package_id']); ?>" class="btn-tx btn-tx-start"><i class="fas fa-play"></i> Mulai Tes</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="text-center py-5" style="background:#fff; border-radius:16px; border:1px solid #e2e8f0;">
                <div style="width:56px;height:56px;border-radius:16px;background:linear-gradient(135deg,#eff6ff,#dbeafe);display:flex;align-items:center;justify-content:center;margin:0 auto 1rem;color:#2563eb;font-size:1.5rem;">
                    <i class="fas fa-receipt"></i>
                </div>
                <p style="font-size:0.88rem;font-weight:600;color:#334155;margin:0 0 0.25rem;">Belum Ada Transaksi</p>
                <p style="font-size:0.75rem; color:#64748b; margin:0 0 1rem;">Beli paket simulasi untuk mulai latihan TOEFL ITP.</p>
                <a href="packages.php" style="display:inline-block;font-size:0.78rem;font-weight:700;padding:0.45rem 1.25rem;border-radius:8px;background:linear-gradient(135deg,#2563eb,#1d4ed8);color:#fff;text-decoration:none;"><i class="fas fa-shopping-cart me-1"></i>Lihat Paket</a>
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
        function filterTx(status, btn) {
            document.querySelectorAll('.filter-tab').forEach(t => t.classList.remove('active'));
            btn.classList.add('active');
            document.querySelectorAll('.tx-filter-item').forEach(item => {
                if (status === 'all') { item.style.display = ''; return; }
                item.style.display = item.dataset.status === status ? '' : 'none';
            });
        }
    </script>
</body>
</html>
