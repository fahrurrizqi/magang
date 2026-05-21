<?php
require_once 'includes/config.php';
require_once 'includes/settings.php';
require_once 'includes/test_helper.php';

$website_title = getWebsiteTitle();
$website_logo = getWebsiteLogo();

$session = $_GET['session'] ?? '';
$search_name = trim($_GET['name'] ?? $_POST['name'] ?? '');
$result = null;
$metric = null;
$level = null;
$searched = false;

if ($session) {
    $stmt = $conn->prepare("
        SELECT tr.*, u.full_name 
        FROM test_results tr 
        JOIN users u ON tr.id_user = u.id_user 
        WHERE tr.test_session = ?
    ");
    $stmt->bind_param("s", $session);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    if ($result) {
        $metric = calculatePracticeMetric($result['total_score']);
        $level = getScoreLevel($result['total_score']);
    }
} elseif ($search_name) {
    $searched = true;
    $like = '%' . $search_name . '%';
    $stmt = $conn->prepare("
        SELECT tr.*, u.full_name 
        FROM test_results tr 
        JOIN users u ON tr.id_user = u.id_user 
        WHERE u.full_name LIKE ? 
        ORDER BY tr.completed_at DESC 
        LIMIT 10
    ");
    $stmt->bind_param("s", $like);
    $stmt->execute();
    $results = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$base_url = $protocol . '://' . $host . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Results - <?php echo htmlspecialchars($website_title); ?></title>
    <meta name="description" content="Verify TOEFL ITP practice assessment results. Search by name or use a direct session link to confirm scores.">
    <?php echo getFaviconHTML(); ?>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="includes/tg-theme.css" rel="stylesheet">
    <?php include "includes/theme_loader.php"; ?>
    <style>
        /* ===== PAGE BASE ===== */
        * { box-sizing: border-box; }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--tg-bg, #f0f4ff);
            min-height: 100vh;
            margin: 0;
            padding: 0;
            color: var(--tg-text, #1f2937);
        }

        /* ===== HERO BANNER ===== */
        .verify-hero {
            background: linear-gradient(135deg, var(--tg-dark, #0f172a) 0%, #1e3a5f 50%, var(--tg-blue, #1e40af) 100%);
            padding: 3rem 1.5rem 5rem;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        .verify-hero::before {
            content: '';
            position: absolute;
            inset: 0;
            background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.03'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
            pointer-events: none;
        }
        .verify-hero::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            right: 0;
            height: 40px;
            background: var(--tg-bg, #f0f4ff);
            border-radius: 50% 50% 0 0 / 100% 100% 0 0;
        }
        .verify-hero .hero-icon {
            width: 72px;
            height: 72px;
            border-radius: 50%;
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255,255,255,0.18);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.25rem;
            font-size: 1.75rem;
            color: #fff;
            animation: heroIconPulse 2.5s ease-in-out infinite;
        }
        @keyframes heroIconPulse {
            0%, 100% { box-shadow: 0 0 0 0 rgba(255,255,255,0.15); }
            50% { box-shadow: 0 0 0 14px rgba(255,255,255,0); }
        }
        .verify-hero h1 {
            font-size: 1.85rem;
            font-weight: 800;
            color: #fff;
            margin: 0 0 0.5rem;
            letter-spacing: -0.025em;
        }
        .verify-hero p {
            color: rgba(255,255,255,0.7);
            font-size: 0.95rem;
            margin: 0;
            max-width: 440px;
            margin-inline: auto;
            line-height: 1.5;
        }

        /* ===== MAIN CONTAINER ===== */
        .verify-container {
            max-width: 700px;
            margin: -2.5rem auto 0;
            padding: 0 1.25rem 3rem;
            position: relative;
            z-index: 2;
        }

        /* ===== CARD ===== */
        .verify-card {
            background: #fff;
            border-radius: 20px;
            border: 1px solid var(--tg-border, #e5e7eb);
            box-shadow: 0 4px 32px rgba(0,0,0,0.06), 0 1px 4px rgba(0,0,0,0.03);
            overflow: hidden;
            animation: cardSlideUp 0.5s cubic-bezier(0.22, 1, 0.36, 1);
        }
        @keyframes cardSlideUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .card-body {
            padding: 2rem 2.25rem 2.25rem;
        }

        /* ===== SEARCH FORM ===== */
        .search-section {
            padding: 2rem 2.25rem 0;
        }
        .search-label {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.78rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #64748b;
            margin-bottom: 0.75rem;
        }
        .search-label i {
            font-size: 0.7rem;
            color: #94a3b8;
        }
        .search-form {
            display: flex;
            gap: 0.6rem;
            align-items: stretch;
        }
        .search-input-wrapper {
            flex: 1;
            position: relative;
        }
        .search-input-wrapper .search-icon-inside {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 0.85rem;
            pointer-events: none;
            transition: color 0.25s ease;
        }
        .search-input {
            width: 100%;
            padding: 0.85rem 1rem 0.85rem 2.75rem;
            border: 2px solid var(--tg-border, #e5e7eb);
            border-radius: 14px;
            font-size: 0.95rem;
            font-family: 'Inter', sans-serif;
            color: var(--tg-text, #1f2937);
            background: var(--tg-surface-alt, #f8fafc);
            transition: all 0.25s ease;
            outline: none;
        }
        .search-input::placeholder {
            color: #a0aec0;
        }
        .search-input:focus {
            border-color: var(--tg-blue, #1e40af);
            background: #fff;
            box-shadow: 0 0 0 4px rgba(30,64,175,0.08);
        }
        .search-input:focus + .search-icon-inside {
            color: var(--tg-blue, #1e40af);
        }
        .search-btn {
            padding: 0.85rem 1.6rem;
            background: linear-gradient(135deg, var(--tg-blue, #1e40af), var(--tg-blue-light, #3b82f6));
            color: #fff;
            border: none;
            border-radius: 14px;
            font-weight: 600;
            font-size: 0.9rem;
            font-family: 'Inter', sans-serif;
            cursor: pointer;
            transition: all 0.25s ease;
            white-space: nowrap;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .search-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 20px rgba(30,64,175,0.35);
        }
        .search-btn:active {
            transform: translateY(0);
        }

        /* ===== DIVIDER ===== */
        .results-divider {
            height: 1px;
            background: linear-gradient(90deg, transparent, var(--tg-border, #e5e7eb), transparent);
            margin: 1.75rem 0 0;
        }

        /* ===== RESULTS HEADER ===== */
        .results-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1.25rem 2.25rem 0.75rem;
        }
        .results-header h3 {
            font-size: 0.78rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #64748b;
            margin: 0;
        }
        .results-count {
            font-size: 0.72rem;
            font-weight: 600;
            color: var(--tg-blue, #1e40af);
            background: #eff6ff;
            padding: 0.2rem 0.65rem;
            border-radius: 999px;
        }

        /* ===== RESULTS LIST ===== */
        .results-list {
            padding: 0.25rem 2.25rem 2rem;
        }

        /* ===== RESULT ITEM (Search Mode) ===== */
        .result-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem 1.25rem;
            background: var(--tg-surface-alt, #f8fafc);
            border: 1px solid var(--tg-border, #e5e7eb);
            border-radius: 14px;
            margin-bottom: 0.6rem;
            transition: all 0.25s ease;
            text-decoration: none;
            animation: itemFadeIn 0.4s cubic-bezier(0.22, 1, 0.36, 1) backwards;
        }
        .result-item:nth-child(1) { animation-delay: 0.04s; }
        .result-item:nth-child(2) { animation-delay: 0.08s; }
        .result-item:nth-child(3) { animation-delay: 0.12s; }
        .result-item:nth-child(4) { animation-delay: 0.16s; }
        .result-item:nth-child(5) { animation-delay: 0.20s; }
        .result-item:nth-child(6) { animation-delay: 0.24s; }
        .result-item:nth-child(7) { animation-delay: 0.28s; }
        .result-item:nth-child(8) { animation-delay: 0.32s; }
        .result-item:nth-child(9) { animation-delay: 0.36s; }
        .result-item:nth-child(10) { animation-delay: 0.40s; }
        @keyframes itemFadeIn {
            from { opacity: 0; transform: translateY(8px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .result-item:hover {
            border-color: #c7d2fe;
            background: #fff;
            box-shadow: 0 4px 16px rgba(0,0,0,0.06);
            transform: translateY(-1px);
        }

        /* Score Badge */
        .result-score-badge {
            width: 56px;
            height: 56px;
            border-radius: 14px;
            background: linear-gradient(135deg, var(--tg-blue, #1e40af), var(--tg-blue-light, #3b82f6));
            color: #fff;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            line-height: 1;
        }
        .result-score-badge .score-num {
            font-size: 1.15rem;
            font-weight: 800;
            letter-spacing: -0.02em;
        }
        .result-score-badge .score-max {
            font-size: 0.55rem;
            font-weight: 500;
            opacity: 0.75;
            margin-top: 1px;
        }

        /* Result Info */
        .result-info {
            flex: 1;
            min-width: 0;
        }
        .result-info .name {
            font-weight: 700;
            font-size: 0.95rem;
            color: var(--tg-text, #1f2937);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            margin-bottom: 0.3rem;
        }
        .result-meta {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            flex-wrap: wrap;
        }
        .meta-tag {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            font-size: 0.75rem;
            color: #94a3b8;
        }
        .meta-tag i { font-size: 0.65rem; }
        .meta-separator {
            width: 3px;
            height: 3px;
            border-radius: 50%;
            background: #cbd5e1;
            flex-shrink: 0;
        }

        /* Level Badge */
        .level-badge {
            font-size: 0.65rem;
            font-weight: 700;
            padding: 0.15rem 0.5rem;
            border-radius: 999px;
            letter-spacing: 0.02em;
            flex-shrink: 0;
            white-space: nowrap;
            text-transform: uppercase;
        }
        .level-badge.advanced { background: #dcfce7; color: #15803d; }
        .level-badge.good { background: #dbeafe; color: #1d4ed8; }
        .level-badge.intermediate { background: #fef3c7; color: #b45309; }
        .level-badge.basic { background: #e0f2fe; color: #0369a1; }
        .level-badge.limited, .level-badge.weak, .level-badge.elementary, .level-badge.novice { background: #fee2e2; color: #b91c1c; }
        .level-badge.fair { background: #fef3c7; color: #b45309; }

        /* Result Actions */
        .result-actions {
            flex-shrink: 0;
        }
        .btn-cert {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--tg-blue, #1e40af);
            text-decoration: none;
            padding: 0.4rem 0.85rem;
            border-radius: 10px;
            border: 1.5px solid #dbeafe;
            background: #eff6ff;
            transition: all 0.2s ease;
            white-space: nowrap;
        }
        .btn-cert:hover {
            background: var(--tg-blue, #1e40af);
            color: #fff;
            border-color: var(--tg-blue, #1e40af);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(30,64,175,0.2);
        }
        .btn-cert i {
            font-size: 0.72rem;
        }

        /* ===== EMPTY STATE ===== */
        .empty-state {
            text-align: center;
            padding: 2.5rem 1.5rem;
        }
        .empty-state .empty-icon {
            width: 68px;
            height: 68px;
            border-radius: 50%;
            background: #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.15rem;
            color: #cbd5e1;
            font-size: 1.6rem;
        }
        .empty-state h4 {
            font-size: 1.05rem;
            font-weight: 700;
            color: var(--tg-text, #1f2937);
            margin: 0 0 0.4rem;
        }
        .empty-state p {
            font-size: 0.88rem;
            color: #64748b;
            margin: 0;
            line-height: 1.5;
        }

        /* ===== VERIFIED RESULT (Direct Session View) ===== */
        .verified-banner {
            background: linear-gradient(135deg, #dcfce7 0%, #bbf7d0 100%);
            padding: 0.85rem 2.25rem;
            display: flex;
            align-items: center;
            gap: 0.6rem;
            border-bottom: 1px solid #a7f3d0;
        }
        .verified-banner.error-banner {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            border-bottom-color: #fca5a5;
        }
        .verified-badge {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            background: #16a34a;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
            flex-shrink: 0;
        }
        .verified-badge.error-badge {
            background: #dc2626;
        }
        .verified-text {
            font-size: 0.82rem;
            font-weight: 600;
            color: #166534;
        }
        .verified-text.error-text {
            color: #991b1b;
        }

        .direct-result {
            text-align: center;
            padding: 0.5rem 0 0;
        }
        .result-user-name {
            font-size: 1.4rem;
            font-weight: 800;
            color: var(--tg-text, #1f2937);
            margin: 0 0 0.15rem;
            letter-spacing: -0.015em;
        }
        .result-user-sub {
            font-size: 0.85rem;
            color: #64748b;
            margin: 0 0 1.5rem;
        }

        /* Score Ring */
        .score-ring-wrapper {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1.25rem;
        }
        .score-ring-svg {
            width: 150px;
            height: 150px;
            transform: rotate(-90deg);
            filter: drop-shadow(0 2px 8px rgba(30,64,175,0.15));
        }
        .score-ring-bg {
            fill: none;
            stroke: #e2e8f0;
            stroke-width: 8;
        }
        .score-ring-progress {
            fill: none;
            stroke: url(#scoreGradient);
            stroke-width: 8;
            stroke-linecap: round;
            stroke-dasharray: 377;
            stroke-dashoffset: 377;
            animation: ringFill 1.2s ease-out 0.3s forwards;
        }
        @keyframes ringFill {
            to { stroke-dashoffset: var(--ring-offset); }
        }
        .score-ring-center {
            position: absolute;
            text-align: center;
        }
        .score-ring-center .score-value {
            font-size: 2.6rem;
            font-weight: 900;
            background: linear-gradient(135deg, var(--tg-blue, #1e40af), var(--tg-blue-light, #3b82f6));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            line-height: 1;
            letter-spacing: -0.03em;
        }
        .score-ring-center .score-label {
            font-size: 0.72rem;
            font-weight: 600;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 0.08em;
        }

        /* Details Grid */
        .result-details {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 0.75rem;
            margin-bottom: 1.5rem;
        }
        .detail-card {
            background: var(--tg-surface-alt, #f8fafc);
            border: 1px solid var(--tg-border, #e5e7eb);
            border-radius: 14px;
            padding: 1rem;
            text-align: center;
            transition: all 0.25s ease;
        }
        .detail-card:hover {
            border-color: #c7d2fe;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }
        .detail-card .detail-label {
            font-size: 0.68rem;
            font-weight: 600;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            margin-bottom: 0.35rem;
        }
        .detail-card .detail-value {
            font-size: 0.92rem;
            font-weight: 700;
            color: var(--tg-text, #1f2937);
        }
        .detail-card .detail-value i {
            margin-right: 0.3rem;
            font-size: 0.78rem;
            color: #64748b;
        }

        /* Session Stamp */
        .session-stamp {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            font-size: 0.72rem;
            color: #94a3b8;
            background: #f1f5f9;
            padding: 0.35rem 0.85rem;
            border-radius: 999px;
            font-family: 'SF Mono', 'Fira Code', 'Consolas', monospace;
            border: 1px solid #e2e8f0;
        }
        .session-stamp i {
            font-size: 0.62rem;
            color: #16a34a;
        }

        /* ===== DISCLAIMER BAR ===== */
        .disclaimer-bar {
            background: var(--tg-surface-alt, #f8fafc);
            border-top: 1px solid var(--tg-border, #e5e7eb);
            padding: 1rem 2.25rem;
        }
        .disclaimer-text {
            font-size: 0.72rem;
            color: #94a3b8;
            line-height: 1.6;
            text-align: center;
            margin: 0;
        }
        .disclaimer-text i {
            margin-right: 0.3rem;
            color: #cbd5e1;
        }

        /* ===== FOOTER ===== */
        .verify-footer {
            text-align: center;
            padding: 1.75rem 0 0;
        }
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            color: #64748b;
            font-size: 0.88rem;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.2s ease;
            padding: 0.55rem 1.1rem;
            border-radius: 12px;
            border: 1px solid transparent;
        }
        .back-link:hover {
            color: var(--tg-blue, #1e40af);
            background: #eff6ff;
            border-color: #dbeafe;
        }
        .verify-footer .compliance-disclaimer {
            margin-top: 1.25rem;
            font-size: 0.7rem;
            color: #94a3b8;
            line-height: 1.6;
            max-width: 540px;
            margin-inline: auto;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 640px) {
            .verify-hero {
                padding: 2.25rem 1.25rem 4rem;
            }
            .verify-hero h1 {
                font-size: 1.4rem;
            }
            .verify-hero p {
                font-size: 0.88rem;
            }
            .verify-container {
                padding: 0 0.85rem 2rem;
            }
            .card-body,
            .search-section,
            .results-header,
            .disclaimer-bar {
                padding-left: 1.5rem;
                padding-right: 1.5rem;
            }
            .results-list {
                padding-left: 1.5rem;
                padding-right: 1.5rem;
            }
            .search-form {
                flex-direction: column;
            }
            .search-btn {
                justify-content: center;
                padding: 0.9rem;
            }
            .result-item {
                flex-wrap: wrap;
                gap: 0.75rem;
                padding: 1rem;
            }
            .result-info {
                flex: 1 1 calc(100% - 72px);
                min-width: 0;
            }
            .result-actions {
                width: 100%;
            }
            .btn-cert {
                width: 100%;
                justify-content: center;
                padding: 0.55rem;
            }
            .result-details {
                grid-template-columns: 1fr;
            }
            .result-user-name {
                font-size: 1.15rem;
            }
            .verified-banner {
                padding-left: 1.5rem;
                padding-right: 1.5rem;
            }
            .score-ring-svg {
                width: 130px;
                height: 130px;
            }
            .score-ring-center .score-value {
                font-size: 2.2rem;
            }
        }

        @media (max-width: 380px) {
            .result-item {
                padding: 0.85rem;
            }
            .result-score-badge {
                width: 48px;
                height: 48px;
                border-radius: 12px;
            }
            .result-score-badge .score-num {
                font-size: 1rem;
            }
        }
    </style>
</head>
<body>

    <!-- Hero Banner -->
    <div class="verify-hero">
        <div class="hero-icon">
            <?php if ($session && $result): ?>
                <i class="fas fa-shield-halved"></i>
            <?php elseif ($session && !$result): ?>
                <i class="fas fa-triangle-exclamation"></i>
            <?php else: ?>
                <i class="fas fa-magnifying-glass-chart"></i>
            <?php endif; ?>
        </div>
        <h1>
            <?php if ($session && $result): ?>
                Result Verified
            <?php elseif ($session && !$result): ?>
                Verification Failed
            <?php else: ?>
                Verify Practice Results
            <?php endif; ?>
        </h1>
        <p>
            <?php if ($session && $result): ?>
                This practice assessment result has been verified as authentic.
            <?php elseif ($session && !$result): ?>
                The requested session could not be found in our records.
            <?php else: ?>
                Search by name to find and verify practice assessment results.
            <?php endif; ?>
        </p>
    </div>

    <div class="verify-container">

        <?php if ($session && $result): ?>
            <!-- ===== VERIFIED DIRECT RESULT ===== -->
            <div class="verify-card">
                <div class="verified-banner">
                    <div class="verified-badge"><i class="fas fa-check"></i></div>
                    <span class="verified-text">Verified Practice Assessment Result</span>
                </div>
                <div class="card-body">
                    <div class="direct-result">
                        <h2 class="result-user-name"><?php echo htmlspecialchars($result['full_name']); ?></h2>
                        <p class="result-user-sub">Practice Assessment Certificate</p>

                        <!-- Score Ring -->
                        <?php
                            $percent = ($metric / 90) * 100;
                            $circumference = 2 * 3.14159 * 60;
                            $offset = $circumference - ($percent / 100) * $circumference;
                        ?>
                        <div class="score-ring-wrapper">
                            <svg class="score-ring-svg" viewBox="0 0 140 140">
                                <defs>
                                    <linearGradient id="scoreGradient" x1="0%" y1="0%" x2="100%" y2="0%">
                                        <stop offset="0%" stop-color="var(--tg-blue, #1e40af)" />
                                        <stop offset="100%" stop-color="var(--tg-blue-light, #3b82f6)" />
                                    </linearGradient>
                                </defs>
                                <circle class="score-ring-bg" cx="70" cy="70" r="60" />
                                <circle class="score-ring-progress" cx="70" cy="70" r="60"
                                    style="--ring-offset: <?php echo round($offset); ?>;" />
                            </svg>
                            <div class="score-ring-center">
                                <div class="score-value"><?php echo $metric; ?></div>
                                <div class="score-label">of 90</div>
                            </div>
                        </div>

                        <!-- Level Badge -->
                        <div style="margin-bottom: 1.5rem;">
                            <span class="level-badge <?php echo strtolower($level[0]); ?>" style="font-size: 0.82rem; padding: 0.35rem 1.1rem; text-transform: none;">
                                <?php echo $level[0]; ?> — <?php echo $level[1]; ?>
                            </span>
                        </div>

                        <!-- Details Grid -->
                        <div class="result-details">
                            <div class="detail-card">
                                <div class="detail-label">Date</div>
                                <div class="detail-value">
                                    <i class="far fa-calendar"></i>
                                    <?php echo date('j M Y', strtotime($result['completed_at'])); ?>
                                </div>
                            </div>
                            <div class="detail-card">
                                <div class="detail-label">Level</div>
                                <div class="detail-value">
                                    <i class="fas fa-medal"></i>
                                    <?php echo $level[0]; ?>
                                </div>
                            </div>
                            <div class="detail-card">
                                <div class="detail-label">Session</div>
                                <div class="detail-value">
                                    <i class="fas fa-fingerprint"></i>
                                    #<?php echo htmlspecialchars(substr($result['test_session'], -8)); ?>
                                </div>
                            </div>
                        </div>

                        <!-- Session Stamp -->
                        <div class="session-stamp">
                            <i class="fas fa-circle-check"></i>
                            Verified on <?php echo date('j M Y, H:i'); ?>
                        </div>
                    </div>
                </div>
                <div class="disclaimer-bar">
                    <p class="disclaimer-text">
                        <i class="fas fa-info-circle"></i>
                        This is a practice assessment result. It is not an official TOEFL&reg; ITP score report.
                        TOEFL&reg; is a registered trademark of ETS.
                    </p>
                </div>
            </div>

        <?php elseif ($session && !$result): ?>
            <!-- ===== SESSION NOT FOUND ===== -->
            <div class="verify-card">
                <div class="verified-banner error-banner">
                    <div class="verified-badge error-badge"><i class="fas fa-xmark"></i></div>
                    <span class="verified-text error-text">Session could not be verified</span>
                </div>
                <div class="card-body">
                    <div class="empty-state">
                        <div class="empty-icon" style="background: #fee2e2; color: #f87171;">
                            <i class="fas fa-file-circle-xmark"></i>
                        </div>
                        <h4>Result Not Found</h4>
                        <p>The session ID does not match any record in our system.<br>Please double-check the link and try again.</p>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <!-- ===== SEARCH MODE ===== -->
            <div class="verify-card">
                <div class="search-section">
                    <div class="search-label">
                        <i class="fas fa-search"></i>
                        Search by Participant Name
                    </div>
                    <form method="GET" class="search-form" id="searchForm">
                        <div class="search-input-wrapper">
                            <input 
                                type="text" 
                                name="name" 
                                class="search-input"
                                id="searchInput"
                                placeholder="Enter full name to search…" 
                                value="<?php echo htmlspecialchars($search_name); ?>" 
                                autofocus
                                autocomplete="off"
                            >
                            <i class="fas fa-user search-icon-inside"></i>
                        </div>
                        <button type="submit" class="search-btn" id="searchBtn">
                            <i class="fas fa-arrow-right"></i>
                            <span>Search</span>
                        </button>
                    </form>
                </div>

                <?php if ($searched): ?>
                    <div class="results-divider"></div>

                    <?php if (!empty($results)): ?>
                        <div class="results-header">
                            <h3>Search Results</h3>
                            <span class="results-count"><?php echo count($results); ?> found</span>
                        </div>
                        <div class="results-list">
                            <?php foreach ($results as $r):
                                $m = calculatePracticeMetric($r['total_score']);
                                $l = getScoreLevel($r['total_score']);
                            ?>
                                <div class="result-item">
                                    <div class="result-score-badge">
                                        <span class="score-num"><?php echo $m; ?></span>
                                        <span class="score-max">/ 90</span>
                                    </div>
                                    <div class="result-info">
                                        <div class="name"><?php echo htmlspecialchars($r['full_name']); ?></div>
                                        <div class="result-meta">
                                            <span class="meta-tag">
                                                <i class="far fa-calendar"></i>
                                                <?php echo date('j M Y', strtotime($r['completed_at'])); ?>
                                            </span>
                                            <span class="meta-separator"></span>
                                            <span class="level-badge <?php echo strtolower($l[0]); ?>">
                                                <?php echo $l[0]; ?>
                                            </span>
                                            <span class="meta-separator"></span>
                                            <span class="meta-tag" style="font-family: 'SF Mono', monospace; font-size: 0.68rem;">
                                                #<?php echo htmlspecialchars(substr($r['test_session'], -8)); ?>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="result-actions">
                                        <a href="user/export_pdf.php?session=<?php echo urlencode($r['test_session']); ?>" 
                                           target="_blank" 
                                           class="btn-cert">
                                            <i class="fas fa-certificate"></i>
                                            Certificate
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                    <?php else: ?>
                        <div class="card-body" style="padding-top: 0;">
                            <div class="empty-state">
                                <div class="empty-icon">
                                    <i class="fas fa-user-slash"></i>
                                </div>
                                <h4>No Results Found</h4>
                                <p>No practice results match "<strong><?php echo htmlspecialchars($search_name); ?></strong>".<br>Try using a different spelling or the full name.</p>
                            </div>
                        </div>
                    <?php endif; ?>

                <?php else: ?>
                    <!-- Initial state hints -->
                    <div class="card-body" style="padding-top: 0.5rem;">
                        <div class="empty-state" style="padding: 1.75rem 1.5rem;">
                            <div class="empty-icon" style="background: #eff6ff; color: var(--tg-blue-light, #3b82f6);">
                                <i class="fas fa-user-check"></i>
                            </div>
                            <h4>Search for a Participant</h4>
                            <p>Enter the full name to look up practice test results and certificates.</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- Footer -->
        <div class="verify-footer">
            <a href="index.php" class="back-link">
                <i class="fas fa-arrow-left"></i>
                Back to Home
            </a>
            <div class="compliance-disclaimer">
                <?php echo strip_tags(getComplianceDisclaimerHTML()); ?>
            </div>
        </div>
    </div>

    <script>
    // Smooth score ring animation
    document.addEventListener('DOMContentLoaded', function() {
        const ring = document.querySelector('.score-ring-progress');
        if (ring) {
            // Force reflow then animate
            ring.getBoundingClientRect();
        }
    });
    </script>
</body>
</html>
