<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';
require_once '../includes/TripayHelper.php';

// Check if user is logged in and is student
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: ../login.php");
    exit();
}

$website_title = getWebsiteTitle();
$website_logo = getWebsiteLogo();
$user_id = $_SESSION['user_id'];

// Fetch transaction history for this user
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Transactions - <?php echo htmlspecialchars($website_title); ?></title>
    <?php echo getFaviconHTML(); ?>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../includes/tg-theme.css" rel="stylesheet">
    <style>
        .badge-unpaid { background: #fee2e2; color: #b91c1c; }
        .badge-paid { background: #dcfce7; color: #15803d; }
        .badge-expired { background: #f3f4f6; color: #4b5563; }
        .badge-failed { background: #fee2e2; color: #991b1b; }
        
        .transaction-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            border: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: 0.2s;
        }
        .transaction-card:hover {
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            border-color: #cbd5e1;
        }
        .transaction-info h4 {
            margin: 0 0 0.5rem 0;
            font-size: 1.1rem;
            font-weight: 600;
            color: #1e293b;
        }
        .transaction-meta {
            font-size: 0.85rem;
            color: #64748b;
            display: flex;
            gap: 1.5rem;
        }
        .transaction-meta i {
            margin-right: 0.4rem;
        }
        .transaction-action {
            text-align: right;
            min-width: 150px;
        }
        .transaction-price {
            font-weight: 700;
            font-size: 1.2rem;
            color: #0f172a;
            margin-bottom: 0.5rem;
        }
        
        @media (max-width: 768px) {
            .transaction-card {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
            .transaction-action {
                text-align: left;
                width: 100%;
                display: flex;
                justify-content: space-between;
                align-items: center;
                border-top: 1px solid #f1f5f9;
                padding-top: 1rem;
            }
            .transaction-meta {
                flex-direction: column;
                gap: 0.5rem;
            }
        }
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
                <i class="fas fa-bars"></i>
            </button>

            <ul class="tg-nav-links" id="tgNavLinks">
                <li><a href="index.php"><i class="fas fa-tachometer-alt" style="margin-right:4px"></i> Dashboard</a></li>
                <li class="divider"></li>
                <li><a href="my_packages.php"><i class="fas fa-layer-group" style="margin-right:4px"></i> My Packages</a></li>
                <li class="divider"></li>
                <li><a href="packages.php"><i class="fas fa-box-open" style="margin-right:4px"></i> Buy Packages</a></li>
                <li class="divider"></li>
                <li><a href="transactions.php" class="active"><i class="fas fa-receipt" style="margin-right:4px"></i> Transactions</a></li>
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
            <h1>My Transactions</h1>
            <p style="opacity: 0.9;">Manage your invoices and payment history.</p>
        </div>
    </div>

    <!-- ===== MAIN CONTENT ===== -->
    <div class="tg-main with-hero">
        <div style="max-width: 900px; margin: 0 auto;">
            
            <div class="d-flex justify-content-between align-items-center mb-4" style="margin-bottom: 1.5rem;">
                <h3 class="m-0"><i class="fas fa-file-invoice-dollar text-primary me-2"></i> Payment History</h3>
                <a href="my_packages.php" class="btn-tg-outline"><i class="fas fa-archive me-2"></i> View My Packages</a>
            </div>

            <?php if ($transactions->num_rows > 0): ?>
                <?php while ($tx = $transactions->fetch_assoc()): 
                    $status_class = 'badge-expired';
                    $status_text = $tx['status'];
                    
                    if ($tx['status'] == 'PAID') {
                        $status_class = 'badge-paid';
                    } elseif ($tx['status'] == 'UNPAID') {
                        $status_class = 'badge-unpaid';
                    } elseif ($tx['status'] == 'FAILED') {
                        $status_class = 'badge-failed';
                    }
                    
                    $tx_date = date('d M Y, H:i', strtotime($tx['created_at']));
                ?>
                    <div class="transaction-card">
                        <div class="transaction-info">
                            <h4><?php echo htmlspecialchars($tx['package_name'] ?? 'Unknown Package'); ?></h4>
                            <div class="transaction-meta">
                                <span><i class="fas fa-hashtag"></i> <?php echo htmlspecialchars($tx['reference']); ?></span>
                                <span><i class="fas fa-calendar-alt"></i> <?php echo $tx_date; ?></span>
                                <span><span class="tg-badge <?php echo $status_class; ?>"><?php echo $status_text; ?></span></span>
                            </div>
                        </div>
                        <div class="transaction-action">
                            <div class="transaction-price">Rp <?php echo number_format($tx['amount'], 0, ',', '.'); ?></div>
                            <?php if ($tx['status'] == 'UNPAID'): ?>
                                <a href="<?php echo htmlspecialchars($tx['checkout_url']); ?>" class="btn-tg-primary btn-sm w-100" target="_blank">
                                    <i class="fas fa-credit-card me-1"></i> Pay Now
                                </a>
                            <?php elseif ($tx['status'] == 'PAID'): ?>
                                <a href="test.php?section=listening&start=1&type=exam&package=<?php echo urlencode($tx['package_id']); ?>" class="btn-tg-primary btn-sm w-100">
                                    <i class="fas fa-play-circle me-1"></i> Start Test
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="tg-card-flat text-center py-5">
                    <div style="font-size: 3rem; color: #cbd5e1; margin-bottom: 1rem;">
                        <i class="fas fa-receipt"></i>
                    </div>
                    <h4 style="color: #475569;">No Transactions Found</h4>
                    <p style="color: #64748b; margin-bottom: 1.5rem;">You haven't made any package purchases yet.</p>
                    <a href="packages.php" class="btn-tg-primary">Browse Packages</a>
                </div>
            <?php endif; ?>

        </div>
    </div>

    <!-- ===== FOOTER ===== -->
    <footer class="tg-footer" style="margin-top: 4rem;">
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

    <script>
        window.addEventListener('scroll', function() {
            document.getElementById('tgNavbar').classList.toggle('scrolled', window.scrollY > 30);
        });
    </script>
</body>
</html>
