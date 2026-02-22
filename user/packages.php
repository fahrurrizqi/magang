<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';
require_once '../includes/PackageHelper.php';
require_once '../includes/TripayHelper.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: ../login.php");
    exit();
}

$website_title = getWebsiteTitle();
$packages = getAvailablePackages(12);

// Check paid status for each package
$paidPackages = [];
foreach ($packages as $p) {
    if (TripayHelper::hasUserPaid($conn, $_SESSION['user_id'], $p['id'])) {
        $paidPackages[$p['id']] = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($website_title); ?> - Packages</title>
    <?php echo getFaviconHTML(); ?>
    <?php echo getHreflangTags(); ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="../includes/modern-theme.css" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .package-card{border:1px solid #e2e8f0;border-radius:16px;background:#fff;box-shadow:0 4px 12px rgba(0,0,0,.05);transition:.2s;overflow:hidden}
        .package-card:hover{transform:translateY(-4px);box-shadow:0 10px 25px rgba(0,0,0,.08)}
        .badge-soft{background:#eff6ff;border:1px solid #bfdbfe;color:#2563eb;font-weight:600;font-size:0.72rem}
        .hero{background:linear-gradient(135deg,#1e40af,#2563eb);color:#fff;padding:3rem 0;margin-bottom:2rem}
        .price-tag{font-size:1.4rem;font-weight:800;color:#1e40af}
        .price-tag small{font-size:0.7rem;font-weight:400;color:#64748b}
        .badge-free{background:#dcfce7;color:#16a34a;font-weight:700;font-size:0.75rem;padding:0.3rem 0.8rem;border-radius:6px}
        .badge-paid{background:#dbeafe;color:#1d4ed8;font-weight:700;font-size:0.75rem;padding:0.3rem 0.8rem;border-radius:6px}
    </style>
    </head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="../index.php">
                <i class="fas fa-graduation-cap me-2"></i><?php echo htmlspecialchars($website_title); ?>
            </a>
            <div class="ms-auto d-flex gap-2">
                <a href="index.php" class="btn btn-outline-primary btn-sm"><i class="fas fa-user me-1"></i>Dashboard</a>
            </div>
        </div>
    </nav>

    <section class="hero">
        <div class="container">
            <h1 class="h3 mb-2">Paket Simulasi</h1>
            <p class="mb-0">Full-length tests, predictive scoring, dan rekomendasi berbasis kelemahan.</p>
        </div>
    </section>

    <div class="container">
        <div class="row g-4">
            <?php foreach ($packages as $p): ?>
                <?php
                $price = (int)($p['price'] ?? 0);
                $isFree = $price <= 0;
                $hasPaid = isset($paidPackages[$p['id']]);
                $canAccess = $isFree || $hasPaid;
                ?>
                <div class="col-md-6 col-lg-4">
                    <div class="package-card h-100 d-flex flex-column">
                        <div class="p-4 flex-grow-1">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h5 class="mb-0 fw-bold"><?php echo htmlspecialchars($p['name']); ?></h5>
                                <span class="badge badge-soft text-capitalize"><?php echo htmlspecialchars($p['difficulty'] ?? 'standard'); ?></span>
                            </div>
                            <p class="text-muted mb-3" style="font-size: 0.9rem;"><?php echo htmlspecialchars($p['description']); ?></p>
                            
                            <?php if (!empty($p['tags'])): ?>
                                <div class="mb-3">
                                    <?php foreach (explode(',', $p['tags']) as $tag): ?>
                                        <span class="badge bg-light text-dark border me-1 mb-1" style="font-size:0.72rem"><?php echo htmlspecialchars(trim($tag)); ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <!-- Price -->
                            <div class="mb-3">
                                <?php if ($isFree): ?>
                                    <span class="badge-free"><i class="fas fa-gift me-1"></i>GRATIS</span>
                                <?php elseif ($hasPaid): ?>
                                    <span class="badge-paid"><i class="fas fa-check-circle me-1"></i>SUDAH DIBELI</span>
                                <?php else: ?>
                                    <div class="price-tag">Rp <?php echo number_format($price, 0, ',', '.'); ?></div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Actions -->
                        <div class="p-4 pt-0 d-grid gap-2">
                            <?php if ($canAccess): ?>
                                <a class="btn btn-primary" href="test.php?section=listening&start=1&type=exam&package=<?php echo urlencode($p['id']); ?>">
                                    <i class="fas fa-play me-2"></i>Mulai Full Simulation
                                </a>
                                <a class="btn btn-outline-primary" href="test.php?section=listening&start=1&type=trial">
                                    <i class="fas fa-flask me-2"></i>Coba Trial Listening
                                </a>
                            <?php else: ?>
                                <a class="btn btn-primary" href="checkout.php?package=<?php echo urlencode($p['id']); ?>">
                                    <i class="fas fa-shopping-cart me-2"></i>Beli Paket
                                </a>
                                <a class="btn btn-outline-primary" href="test.php?section=listening&start=1&type=trial">
                                    <i class="fas fa-flask me-2"></i>Coba Trial Gratis
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="my-4 text-center">
            <?php echo getComplianceDisclaimerHTML(); ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

