<?php
session_start();
require_once 'includes/settings.php';

$website_title = getWebsiteTitle();
$website_logo = getWebsiteLogo();

$is_logged_in = isset($_SESSION['user_id']);
$is_admin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
$is_user = isset($_SESSION['role']) && $_SESSION['role'] === 'student';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($website_title); ?> - Professional English Testing Platform</title>
    <?php echo getFaviconHTML(); ?>
    <?php echo getHreflangTags(); ?>
    <meta name="description"
        content="Latihan TOEFL ITP berbasis simulasi dengan paket beragam, predictive scoring, dan analisis performa cepat untuk belajar lebih terarah.">
    <meta name="keywords" content="TOEFL ITP, latihan TOEFL ITP, simulasi TOEFL, predictive score, paket soal TOEFL">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />
    <link href="includes/maroon-theme.css" rel="stylesheet">
    <?php include "includes/theme_loader.php"; ?>

    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: #f0f4ff;
            color: #1f2937;
            line-height: 1.6;
        }

        /* ===== NAVBAR ===== */
        .tg-navbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            background: rgba(255,255,255,0.97);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid #e5e7eb;
            padding: 0.6rem 0;
            transition: box-shadow 0.3s ease;
        }
        .tg-navbar.scrolled {
            box-shadow: 0 2px 20px rgba(0,0,0,0.08);
        }
        .tg-navbar .container {
            display: flex;
            align-items: center;
            justify-content: space-between;
            max-width: 1100px;
            margin: 0 auto;
            padding: 0 1.5rem;
        }
        .tg-brand {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
            color: #1e40af;
            font-weight: 700;
            font-size: 1.35rem;
        }
        .tg-brand img { height: 36px; }
        .tg-brand i { font-size: 1.5rem; }

        .tg-nav-links {
            display: flex;
            align-items: center;
            gap: 0.25rem;
            list-style: none;
            margin: 0;
            padding: 0;
        }
        .tg-nav-links a {
            text-decoration: none;
            color: #374151;
            font-weight: 500;
            font-size: 0.9rem;
            padding: 0.5rem 0.9rem;
            border-radius: 8px;
            transition: all 0.2s;
        }
        .tg-nav-links a:hover { background: #f3f4f6; color: #1e40af!important; }
        .tg-nav-links .divider {
            width: 1px;
            height: 20px;
            background: #d1d5db;
            margin: 0 0.25rem;
        }

        .btn-purchase {
            background: #1e40af;
            color: #fff !important;
            border-radius: 999px;
            padding: 0.5rem 1.25rem;
            font-weight: 600;
            font-size: 0.9rem;
            border: none;
            text-decoration: none;
            transition: all 0.2s;
        }
        .btn-purchase:hover { background: #1d4ed8; transform: translateY(-1px); }

        .btn-login-nav {
            background: #fff;
            color: #374151 !important;
            border-radius: 999px;
            padding: 0.5rem 1.25rem;
            font-weight: 500;
            font-size: 0.9rem;
            border: 1px solid #d1d5db;
            text-decoration: none;
            transition: all 0.2s;
        }
        .btn-login-nav:hover { border-color: #1e40af; color: #1e40af !important; }

        /* Mobile menu toggle */
        .tg-menu-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 1.5rem;
            color: #374151;
            cursor: pointer;
        }

        /* ===== MAIN CONTENT WRAPPER ===== */
        .tg-main {
            max-width: 1100px;
            margin: 0 auto;
            padding: 80px 1.5rem 0;
        }

        /* ===== NOTIFICATION BAR ===== */
        .tg-notif-bar {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 16px;
            padding: 0.75rem 1.25rem;
            margin: 1rem 0;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-size: 0.9rem;
            color: #6b7280;
            overflow: hidden;
        }
        .tg-notif-bar .notif-icon {
            color: #1e40af;
            font-size: 1.1rem;
            flex-shrink: 0;
        }
        .tg-notif-bar .notif-text {
            white-space: nowrap;
            animation: scrollNotif 12s linear infinite;
        }
        @keyframes scrollNotif {
            0% { transform: translateX(100%); }
            100% { transform: translateX(-100%); }
        }

        /* ===== HERO CAROUSEL ===== */
        .tg-hero-carousel {
            border-radius: 20px;
            overflow: hidden;
            margin-bottom: 1.5rem;
            position: relative;
        }
        .tg-hero-slide {
            position: relative;
            min-height: 320px;
            display: flex;
            align-items: center;
            padding: 2.5rem 3rem;
            background: linear-gradient(135deg, #0f172a 0%, #1e3a5f 50%, #1e40af 100%);
            color: #fff;
        }
        .tg-hero-slide.slide-2 {
            background: linear-gradient(135deg, #1e40af 0%, #7c3aed 50%, #a855f7 100%);
        }
        .tg-hero-text { max-width: 55%; position: relative; z-index: 2; }
        .tg-hero-kicker {
            font-size: 0.8rem;
            font-weight: 500;
            opacity: 0.8;
            margin-bottom: 0.5rem;
        }
        .tg-hero-title {
            font-size: 2rem;
            font-weight: 800;
            line-height: 1.2;
            margin-bottom: 0.5rem;
        }
        .tg-hero-title .emoji { font-size: 1.8rem; }
        .tg-hero-subtitle {
            font-size: 1.15rem;
            font-weight: 400;
            opacity: 0.9;
        }
        .tg-hero-visual {
            position: absolute;
            right: 2rem;
            top: 50%;
            transform: translateY(-50%);
            width: 280px;
            height: 200px;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1;
        }
        .tg-hero-visual .big-text {
            font-size: 5rem;
            font-weight: 900;
            opacity: 0.15;
            color: #fff;
            line-height: 1;
            text-align: center;
        }
        .swiper-pagination-fraction {
            background: rgba(0,0,0,0.4);
            color: #fff;
            border-radius: 999px;
            padding: 0.2rem 0.6rem;
            font-size: 0.8rem;
            width: auto;
            left: auto;
            right: 1rem;
            bottom: 1rem;
        }
        .swiper-button-next, .swiper-button-prev {
            color: #fff;
            background: rgba(0,0,0,0.3);
            border-radius: 50%;
            width: 36px;
            height: 36px;
        }
        .swiper-button-next::after, .swiper-button-prev::after { font-size: 14px; }

        /* ===== CATEGORY ICONS ===== */
        .tg-category-row {
            display: flex;
            justify-content: center;
            gap: 2rem;
            padding: 1.5rem 0;
            flex-wrap: wrap;
        }
        .tg-cat-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.4rem;
            text-decoration: none;
            color: #374151;
            transition: all 0.2s;
        }
        .tg-cat-item:hover { color: #1e40af; transform: translateY(-3px); }
        .tg-cat-icon {
            width: 52px;
            height: 52px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            color: #fff;
            font-weight: 700;
        }
        .tg-cat-icon.listening { background: #1e40af; }
        .tg-cat-icon.structure { background: #dc2626; }
        .tg-cat-icon.reading { background: #7c3aed; }
        .tg-cat-icon.trial { background: #059669; }
        .tg-cat-icon.packages { background: #ea580c; }
        .tg-cat-icon.dashboard { background: #0891b2; }
        .tg-cat-label { font-size: 0.8rem; font-weight: 500; }

        /* ===== STUDY LESSONS SECTION ===== */
        .tg-study-section {
            background: linear-gradient(135deg, #dcfce7 0%, #d1fae5 100%);
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 1.5rem;
        }
        .tg-study-header {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 0.25rem;
        }
        .tg-badge-new {
            background: #16a34a;
            color: #fff;
            border-radius: 999px;
            padding: 0.2rem 0.75rem;
            font-size: 0.75rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
        }
        .tg-badge-new .dot {
            width: 6px;
            height: 6px;
            background: #fff;
            border-radius: 50%;
            animation: pulse-dot 1.5s infinite;
        }
        @keyframes pulse-dot {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.3; }
        }
        .tg-study-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: #1f2937;
        }
        .tg-study-subtitle {
            font-size: 0.85rem;
            color: #6b7280;
            margin-bottom: 1rem;
        }
        .tg-study-see-more {
            color: #1f2937;
            font-weight: 600;
            font-size: 0.85rem;
            text-decoration: none;
            float: right;
            margin-top: -2rem;
        }
        .tg-study-see-more:hover { color: #1e40af; }

        .tg-lesson-cards {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.25rem;
            overflow-x: auto;
            padding-bottom: 0.5rem;
        }
        .tg-lesson-card {
            min-width: 180px;
            background: #fff;
            border-radius: 14px;
            overflow: hidden;
            text-decoration: none;
            color: #1f2937;
            transition: all 0.2s;
            border: 1px solid #e5e7eb;
            flex-shrink: 0;
        }
        .tg-lesson-card:hover { transform: translateY(-3px); box-shadow: 0 8px 20px rgba(0,0,0,0.1); color: #1f2937; }
        .tg-lesson-thumb {
            height: 100px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            color: #fff;
        }
        .tg-lesson-thumb.listening-bg { background: linear-gradient(135deg, #1e3a5f, #1e40af); }
        .tg-lesson-thumb.structure-bg { background: linear-gradient(135deg, #7f1d1d, #dc2626); }
        .tg-lesson-thumb.reading-bg { background: linear-gradient(135deg, #4c1d95, #7c3aed); }
        .tg-lesson-thumb.overview-bg { background: linear-gradient(135deg, #0f172a, #334155); }
        .tg-lesson-card-body { padding: 0.75rem; font-size: 0.82rem; font-weight: 600; }

        .tg-practice-links {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.75rem;
        }
        .tg-practice-link {
            background: #fff;
            border-radius: 14px;
            padding: 0.9rem 1rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            text-decoration: none;
            color: #1f2937;
            font-weight: 600;
            font-size: 0.9rem;
            border: 1px solid #e5e7eb;
            transition: all 0.2s;
        }
        .tg-practice-link:hover { border-color: #1e40af; color: #1e40af; transform: translateX(4px); }
        .tg-practice-link .link-icon { font-size: 1.1rem; flex-shrink: 0; }
        .tg-practice-link .chevron { margin-left: auto; color: #9ca3af; }

        /* ===== REVIEWS SECTION ===== */
        .tg-reviews-section {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 1.5rem;
        }
        .tg-reviews-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.25rem;
        }
        .tg-reviews-title { font-size: 1.1rem; font-weight: 700; }
        .tg-review-card {
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            padding: 1.25rem;
            margin-bottom: 1rem;
        }
        .tg-review-badge {
            background: #e5e7eb;
            border-radius: 6px;
            padding: 0.15rem 0.5rem;
            font-size: 0.75rem;
            font-weight: 600;
            color: #374151;
            display: inline-block;
            margin-right: 0.5rem;
        }
        .tg-review-score { font-weight: 700; font-size: 1.1rem; }
        .tg-review-text { font-size: 0.9rem; color: #4b5563; margin-top: 0.5rem; line-height: 1.6; }
        .tg-write-review {
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            padding: 1rem 1.25rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .tg-write-review span { display: flex; align-items: center; gap: 0.5rem; font-size: 0.9rem; color: #6b7280; }
        .btn-write-review {
            background: #1f2937;
            color: #fff;
            border-radius: 999px;
            padding: 0.45rem 1.1rem;
            font-size: 0.85rem;
            font-weight: 600;
            border: none;
            text-decoration: none;
            transition: all 0.2s;
        }
        .btn-write-review:hover { background: #374151; color: #fff; }

        /* ===== FEATURES SECTION (Key Features at a Glance) ===== */
        .tg-features-section {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 1.5rem;
        }
        .tg-features-title {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 1.15rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
        }
        .tg-features-title .icon {
            width: 28px;
            height: 28px;
            background: #1e40af;
            color: #fff;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
        }
        .tg-feature-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1.1rem 1.25rem;
            background: #f9fafb;
            border-radius: 14px;
            margin-bottom: 0.75rem;
            transition: all 0.2s;
        }
        .tg-feature-item:hover { background: #f0f4ff; transform: translateX(4px); }
        .tg-feature-icon {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            flex-shrink: 0;
            background: #e8efff;
        }
        .tg-feature-info h6 { font-weight: 600; margin: 0 0 0.15rem; font-size: 0.95rem; }
        .tg-feature-info p { margin: 0; font-size: 0.82rem; color: #6b7280; }

        /* ===== FAQ SECTION ===== */
        .tg-faq-section {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 1.5rem;
        }
        .tg-faq-title { font-size: 1.15rem; font-weight: 700; margin-bottom: 1.25rem; }
        .tg-faq-item {
            border-bottom: 1px solid #f3f4f6;
            padding: 1rem 0;
        }
        .tg-faq-item:last-child { border-bottom: none; }
        .tg-faq-question {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            cursor: pointer;
            width: 100%;
            background: none;
            border: none;
            text-align: left;
            font-size: 0.92rem;
            font-weight: 500;
            color: #1f2937;
            padding: 0;
        }
        .tg-faq-question .q-icon {
            width: 28px;
            height: 28px;
            background: #e8efff;
            color: #1e40af;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
            font-weight: 700;
            flex-shrink: 0;
        }
        .tg-faq-question .chevron {
            margin-left: auto;
            color: #9ca3af;
            transition: transform 0.3s;
        }
        .tg-faq-question.active .chevron { transform: rotate(180deg); }
        .tg-faq-answer {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease, padding 0.3s ease;
            font-size: 0.88rem;
            color: #6b7280;
            line-height: 1.7;
            padding-left: 3rem;
        }
        .tg-faq-answer.open { max-height: 200px; padding-top: 0.75rem; }

        /* ===== PACKAGES / LOGIN SECTION ===== */
        .tg-packages-section {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 1.5rem;
        }
        .tg-section-header {
            text-align: center;
            margin-bottom: 1.5rem;
        }
        .tg-section-header h2 {
            font-size: 1.4rem;
            font-weight: 700;
            margin-bottom: 0.35rem;
        }
        .tg-section-header p { color: #6b7280; font-size: 0.9rem; }

        .tg-package-card {
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 16px;
            padding: 1.75rem;
            text-align: center;
            transition: all 0.3s;
            height: 100%;
        }
        .tg-package-card:hover { border-color: #1e40af; transform: translateY(-5px); box-shadow: 0 12px 30px rgba(30,64,175,0.1); }
        .tg-package-icon {
            width: 60px;
            height: 60px;
            border-radius: 16px;
            background: linear-gradient(135deg, #1e40af, #3b82f6);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 1.5rem;
        }
        .tg-package-card h5 { font-weight: 700; margin-bottom: 0.5rem; font-size: 1.05rem; }
        .tg-package-card p { font-size: 0.85rem; color: #6b7280; margin-bottom: 1rem; }
        .btn-tg-primary {
            background: #1e40af;
            color: #fff;
            border-radius: 999px;
            padding: 0.5rem 1.25rem;
            font-size: 0.85rem;
            font-weight: 600;
            border: none;
            text-decoration: none;
            transition: all 0.2s;
            display: inline-block;
        }
        .btn-tg-primary:hover { background: #1d4ed8; color: #fff; transform: translateY(-1px); }
        .btn-tg-outline {
            background: #fff;
            color: #1e40af;
            border-radius: 999px;
            padding: 0.5rem 1.25rem;
            font-size: 0.85rem;
            font-weight: 600;
            border: 1px solid #1e40af;
            text-decoration: none;
            transition: all 0.2s;
            display: inline-block;
        }
        .btn-tg-outline:hover { background: #e8efff; color: #1e40af; }

        /* ===== FOOTER ===== */
        .tg-footer {
            background: #0f172a;
            color: #e2e8f0;
            padding: 3rem 0 1rem;
            margin-top: 2rem;
        }
        .tg-footer-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 2rem;
            max-width: 1100px;
            margin: 0 auto;
            padding: 0 1.5rem 2rem;
        }
        .tg-footer-col h6 {
            font-weight: 700;
            font-size: 0.85rem;
            color: #fff;
            margin-bottom: 0.75rem;
        }
        .tg-footer-col a {
            display: block;
            color: #94a3b8;
            text-decoration: none;
            font-size: 0.82rem;
            padding: 0.2rem 0;
            transition: color 0.2s;
        }
        .tg-footer-col a:hover { color: #fff; }

        .tg-footer-bottom {
            border-top: 1px solid #1e293b;
            max-width: 1100px;
            margin: 0 auto;
            padding: 1.25rem 1.5rem 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.75rem;
        }
        .tg-footer-brand {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: #fff;
            font-weight: 700;
            font-size: 1.1rem;
        }
        .tg-footer-brand i { font-size: 1.3rem; }
        .tg-footer-links a {
            color: #94a3b8;
            text-decoration: none;
            font-size: 0.8rem;
            margin-left: 1rem;
        }
        .tg-footer-links a:hover { color: #fff; }
        .tg-footer-disclaimer {
            max-width: 1100px;
            margin: 0 auto;
            padding: 1rem 1.5rem;
            font-size: 0.72rem;
            color: #64748b;
            line-height: 1.6;
        }
        .tg-footer-copyright {
            max-width: 1100px;
            margin: 0 auto;
            padding: 1rem 1.5rem;
            border-top: 1px solid #1e293b;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.5rem;
            font-size: 0.78rem;
            color: #64748b;
        }
        .tg-footer-copyright a { color: #94a3b8; text-decoration: none; }
        .tg-footer-copyright a:hover { color: #fff; }
        .tg-social-links { display: flex; gap: 0.75rem; }
        .tg-social-links a { color: #94a3b8; font-size: 1rem; }
        .tg-social-links a:hover { color: #fff; }

        /* ===== ANIMATIONS ===== */
        .tg-animate {
            opacity: 0;
            transform: translateY(20px);
            transition: opacity 0.6s ease, transform 0.6s ease;
        }
        .tg-animate.visible {
            opacity: 1;
            transform: translateY(0);
        }

        /* ===== RESPONSIVE — MOBILE ===== */
        @media (max-width: 768px) {
            /* --- Navbar --- */
            .tg-navbar .container { padding: 0 1rem; }
            .tg-brand { font-size: 1.15rem; }
            .tg-brand img { height: 30px; }
            .tg-nav-links { display: none; }
            .tg-menu-toggle {
                display: flex;
                align-items: center;
                justify-content: center;
                width: 40px;
                height: 40px;
                border-radius: 10px;
                transition: background 0.2s;
            }
            .tg-menu-toggle:hover { background: #f3f4f6; }

            /* --- Mobile Nav Dropdown (Polished) --- */
            .tg-nav-links.mobile-open {
                display: flex;
                flex-direction: column;
                position: absolute;
                top: 100%;
                left: 0;
                right: 0;
                background: #fff;
                border-bottom: 1px solid #e5e7eb;
                padding: 0.5rem 1rem 1rem;
                box-shadow: 0 12px 40px rgba(0,0,0,0.12);
                animation: mobileNavSlide 0.3s cubic-bezier(0.4,0,0.2,1);
                gap: 0;
                z-index: 999;
            }
            @keyframes mobileNavSlide {
                from { opacity: 0; transform: translateY(-8px); }
                to   { opacity: 1; transform: translateY(0); }
            }
            .tg-nav-links.mobile-open .divider { display: none; }
            .tg-nav-links.mobile-open li { width: 100%; }
            .tg-nav-links.mobile-open a {
                display: flex;
                align-items: center;
                gap: 0.5rem;
                width: 100%;
                padding: 0.85rem 1rem;
                border-radius: 12px;
                font-size: 0.95rem;
                font-weight: 500;
                color: #374151;
                transition: background 0.15s, color 0.15s;
            }
            .tg-nav-links.mobile-open a:hover,
            .tg-nav-links.mobile-open a:active {
                background: #f0f4ff;
                color: #1e40af !important;
            }
            .tg-nav-links.mobile-open .btn-purchase {
                background: #1e40af;
                color: #fff !important;
                border-radius: 12px;
                padding: 0.85rem 1rem;
                text-align: center;
                justify-content: center;
                margin-top: 0.25rem;
                font-weight: 600;
            }
            .tg-nav-links.mobile-open .btn-purchase:hover { background: #1d4ed8; }
            .tg-nav-links.mobile-open .btn-login-nav {
                border-radius: 12px;
                padding: 0.85rem 1rem;
                text-align: center;
                justify-content: center;
                border: 1.5px solid #d1d5db;
                margin-top: 0.25rem;
                font-weight: 600;
            }

            /* --- Main Wrapper --- */
            .tg-main { padding: 70px 1rem 0; }

            /* --- Notification Bar --- */
            .tg-notif-bar {
                border-radius: 12px;
                padding: 0.6rem 1rem;
                font-size: 0.82rem;
                margin: 0.75rem 0;
            }

            /* --- Hero Carousel --- */
            .tg-hero-carousel { border-radius: 16px; margin-bottom: 1.25rem; }
            .tg-hero-slide { padding: 1.75rem 1.25rem; min-height: 220px; }
            .tg-hero-text { max-width: 100%; }
            .tg-hero-visual { display: none; }
            .tg-hero-kicker { font-size: 0.72rem; letter-spacing: 0.5px; }
            .tg-hero-title { font-size: 1.35rem; margin-bottom: 0.4rem; }
            .tg-hero-title .emoji { font-size: 1.3rem; }
            .tg-hero-subtitle { font-size: 0.92rem; line-height: 1.5; }
            .swiper-button-next, .swiper-button-prev {
                width: 30px; height: 30px;
            }
            .swiper-button-next::after, .swiper-button-prev::after { font-size: 11px; }
            .swiper-pagination-fraction { font-size: 0.7rem; padding: 0.15rem 0.5rem; }

            /* --- Category Row --- */
            .tg-category-row {
                display: grid;
                grid-template-columns: repeat(3, 1fr);
                gap: 0.75rem;
                padding: 1rem 0;
            }
            .tg-cat-icon { width: 46px; height: 46px; border-radius: 14px; font-size: 1.1rem; }
            .tg-cat-label { font-size: 0.72rem; }

            /* --- Study Section --- */
            .tg-study-section { padding: 1.5rem 1rem; border-radius: 16px; margin-bottom: 1.25rem; }
            .tg-study-title { font-size: 1.05rem; }
            .tg-study-subtitle { font-size: 0.8rem; margin-bottom: 0.75rem; }
            .tg-study-see-more { font-size: 0.8rem; margin-top: -1.5rem; }

            /* Lesson Cards – snap scroll */
            .tg-lesson-cards {
                gap: 0.65rem;
                scroll-snap-type: x mandatory;
                -webkit-overflow-scrolling: touch;
                scrollbar-width: none;
                padding-bottom: 0.25rem;
            }
            .tg-lesson-cards::-webkit-scrollbar { display: none; }
            .tg-lesson-card {
                min-width: 150px;
                scroll-snap-align: start;
            }
            .tg-lesson-thumb { height: 85px; font-size: 2rem; }
            .tg-lesson-card-body { padding: 0.6rem; font-size: 0.75rem; }

            /* Practice Links */
            .tg-practice-links { grid-template-columns: 1fr; gap: 0.6rem; }
            .tg-practice-link {
                padding: 0.75rem 0.9rem;
                border-radius: 12px;
                font-size: 0.85rem;
            }

            /* --- Reviews Section --- */
            .tg-reviews-section { padding: 1.5rem 1rem; border-radius: 16px; margin-bottom: 1.25rem; }
            .tg-reviews-title { font-size: 1rem; }
            .tg-review-card { padding: 1rem; border-radius: 12px; margin-bottom: 0.75rem; }
            .tg-review-text { font-size: 0.82rem; }
            .tg-write-review { padding: 0.85rem 1rem; border-radius: 12px; flex-wrap: wrap; gap: 0.75rem; }
            .tg-write-review span { font-size: 0.82rem; }

            /* --- Features Section --- */
            .tg-features-section { padding: 1.5rem 1rem; border-radius: 16px; margin-bottom: 1.25rem; }
            .tg-features-title { font-size: 1rem; margin-bottom: 1rem; }
            .tg-feature-item { padding: 0.9rem 1rem; border-radius: 12px; gap: 0.75rem; margin-bottom: 0.6rem; }
            .tg-feature-icon { width: 42px; height: 42px; border-radius: 12px; font-size: 1.25rem; }
            .tg-feature-info h6 { font-size: 0.88rem; }
            .tg-feature-info p { font-size: 0.78rem; }

            /* --- FAQ Section --- */
            .tg-faq-section { padding: 1.5rem 1rem; border-radius: 16px; margin-bottom: 1.25rem; }
            .tg-faq-title { font-size: 1rem; margin-bottom: 1rem; }
            .tg-faq-question { font-size: 0.85rem; }
            .tg-faq-question .q-icon { width: 24px; height: 24px; font-size: 0.7rem; border-radius: 6px; }
            .tg-faq-answer { font-size: 0.82rem; padding-left: 2.4rem; }

            /* --- Packages Section --- */
            .tg-packages-section { padding: 1.5rem 1rem; border-radius: 16px; margin-bottom: 1.25rem; }
            .tg-section-header h2 { font-size: 1.2rem; }
            .tg-section-header p { font-size: 0.82rem; }
            .tg-package-card { padding: 1.5rem 1.25rem; border-radius: 14px; }
            .tg-package-icon { width: 52px; height: 52px; border-radius: 14px; font-size: 1.3rem; }
            .tg-package-card h5 { font-size: 0.95rem; }
            .tg-package-card p { font-size: 0.82rem; }

            /* --- Footer --- */
            .tg-footer { padding: 2rem 0 0.5rem; margin-top: 1.5rem; }
            .tg-footer-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 1.5rem;
                padding: 0 1rem 1.5rem;
            }
            .tg-footer-col h6 { font-size: 0.8rem; margin-bottom: 0.5rem; }
            .tg-footer-col a { font-size: 0.78rem; }
            .tg-footer-bottom {
                flex-direction: column;
                align-items: center;
                text-align: center;
                padding: 1rem 1rem 0;
            }
            .tg-footer-brand { font-size: 1rem; }
            .tg-footer-links { margin-top: 0.25rem; }
            .tg-footer-links a { margin-left: 0.75rem; font-size: 0.75rem; }
            .tg-footer-disclaimer { padding: 0.75rem 1rem; font-size: 0.68rem; }
            .tg-footer-copyright {
                flex-direction: column;
                align-items: center;
                text-align: center;
                padding: 0.75rem 1rem;
                font-size: 0.72rem;
                gap: 0.5rem;
            }

            /* --- Touch-friendly tap targets --- */
            .tg-cat-item,
            .tg-practice-link,
            .tg-faq-question,
            .tg-feature-item { min-height: 44px; }

            /* --- Smooth scroll offset for fixed navbar --- */
            html { scroll-padding-top: 70px; }
        }

        /* Extra small screens */
        @media (max-width: 380px) {
            .tg-hero-title { font-size: 1.2rem; }
            .tg-hero-subtitle { font-size: 0.85rem; }
            .tg-category-row { gap: 0.5rem; }
            .tg-cat-icon { width: 40px; height: 40px; font-size: 1rem; border-radius: 12px; }
            .tg-cat-label { font-size: 0.68rem; }
            .tg-footer-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>

<body>
    <!-- ===== NAVBAR ===== -->
    <nav class="tg-navbar" id="tgNavbar">
        <div class="container">
            <a class="tg-brand" href="#">
                <?php if (!empty($website_logo) && file_exists($website_logo)): ?>
                    <img src="<?php echo htmlspecialchars($website_logo); ?>" alt="Logo">
                <?php else: ?>
                    <i class="fas fa-graduation-cap"></i>
                <?php endif; ?>
                <?php echo htmlspecialchars($website_title); ?>
            </a>

            <button class="tg-menu-toggle" id="tgMenuToggle" onclick="toggleMobileNav()">
                <i class="fas fa-bars" id="tgMenuIcon"></i>
            </button>

            <ul class="tg-nav-links" id="tgNavLinks">
                <li><a href="#features">Features</a></li>
                <li class="divider"></li>
                <li><a href="#faq">FAQ</a></li>
                <li class="divider"></li>
                <li><a href="trial.php">Free Trial</a></li>
                <li class="divider"></li>
                <li><a href="verify.php"><i class="fas fa-qrcode me-1"></i>Verify</a></li>

                <?php if ($is_logged_in): ?>
                    <?php if ($is_admin): ?>
                        <li class="divider"></li>
                        <li><a href="admin/index.php"><i class="fas fa-tachometer-alt me-1"></i>Admin</a></li>
                    <?php elseif ($is_user): ?>
                        <li class="divider"></li>
                        <li><a href="user/index.php"><i class="fas fa-user me-1"></i>Dashboard</a></li>
                    <?php endif; ?>
                    <li class="divider"></li>
                    <li><a href="user/index.php" class="btn-purchase">Go to Dashboard</a></li>
                    <li><a href="logout.php" class="btn-login-nav">Logout</a></li>
                <?php else: ?>
                    <li class="divider"></li>
                    <li><a href="register.php" class="btn-purchase">Get Started</a></li>
                    <li><a href="login.php" class="btn-login-nav">Login</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>

    <!-- ===== MAIN CONTENT ===== -->
    <div class="tg-main">

        <!-- Notification Bar -->
        <div class="tg-notif-bar tg-animate">
            <div class="notif-icon"><i class="fas fa-volume-up"></i></div>
            <div class="notif-text">🎯 Simulasi TOEFL ITP baru tersedia! Coba paket latihan terbaru sekarang dan pantau progresmu.</div>
        </div>

        <!-- Hero Carousel -->
        <div class="tg-hero-carousel tg-animate">
            <div class="swiper heroSwiper">
                <div class="swiper-wrapper">
                    <div class="swiper-slide">
                        <div class="tg-hero-slide">
                            <div class="tg-hero-text">
                                <div class="tg-hero-kicker">Simulasi TOEFL ITP Terlengkap</div>
                                <h1 class="tg-hero-title">
                                    <span class="emoji">🎉</span> TOEFL ITP Practice<br>
                                    Full Simulation
                                </h1>
                                <p class="tg-hero-subtitle">Latihan lengkap 3 section dengan predictive scoring dan analisis performa instan.</p>
                            </div>
                            <div class="tg-hero-visual">
                                <div class="big-text">TOEFL<br>ITP</div>
                            </div>
                        </div>
                    </div>
                    <div class="swiper-slide">
                        <div class="tg-hero-slide slide-2">
                            <div class="tg-hero-text">
                                <div class="tg-hero-kicker">Paket Latihan Baru</div>
                                <h1 class="tg-hero-title">
                                    120+ Paket Simulasi<br>
                                    Siap Dikerjakan
                                </h1>
                                <p class="tg-hero-subtitle">Listening, Structure, Reading — pilih paket fokus atau full-length test.</p>
                            </div>
                            <div class="tg-hero-visual">
                                <div class="big-text">120+<br>Paket</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="swiper-pagination"></div>
                <div class="swiper-button-prev"></div>
                <div class="swiper-button-next"></div>
            </div>
        </div>

        <!-- Category Icons -->
        <div class="tg-category-row tg-animate">
            <a href="<?php echo $is_logged_in ? 'user/test.php?section=listening' : 'login.php'; ?>" class="tg-cat-item">
                <div class="tg-cat-icon listening"><i class="fas fa-headphones"></i></div>
                <span class="tg-cat-label">Listening</span>
            </a>
            <a href="<?php echo $is_logged_in ? 'user/test.php?section=structure' : 'login.php'; ?>" class="tg-cat-item">
                <div class="tg-cat-icon structure"><i class="fas fa-spell-check"></i></div>
                <span class="tg-cat-label">Structure</span>
            </a>
            <a href="<?php echo $is_logged_in ? 'user/test.php?section=reading' : 'login.php'; ?>" class="tg-cat-item">
                <div class="tg-cat-icon reading"><i class="fas fa-book-open"></i></div>
                <span class="tg-cat-label">Reading</span>
            </a>
            <a href="trial.php" class="tg-cat-item">
                <div class="tg-cat-icon trial"><i class="fas fa-flask"></i></div>
                <span class="tg-cat-label">Free Trial</span>
            </a>
            <a href="<?php echo $is_logged_in ? 'user/packages.php' : 'login.php'; ?>" class="tg-cat-item">
                <div class="tg-cat-icon packages"><i class="fas fa-layer-group"></i></div>
                <span class="tg-cat-label">Packages</span>
            </a>
            <a href="<?php echo $is_logged_in ? 'user/index.php' : 'login.php'; ?>" class="tg-cat-item">
                <div class="tg-cat-icon dashboard"><i class="fas fa-tachometer-alt"></i></div>
                <span class="tg-cat-label">Dashboard</span>
            </a>
        </div>

        <!-- Study Lessons Section -->
        <div class="tg-study-section tg-animate">
            <div class="tg-study-header">
                <span class="tg-badge-new">NEW <span class="dot"></span></span>
                <span class="tg-study-title">TOEFL ITP Study Lessons & Practice Questions</span>
            </div>
            <p class="tg-study-subtitle">*Paket simulasi terus ditambahkan</p>
            <a href="<?php echo $is_logged_in ? 'user/packages.php' : 'register.php'; ?>" class="tg-study-see-more">See More</a>

            <div class="tg-lesson-cards">
                <a href="<?php echo $is_logged_in ? 'user/packages.php' : 'register.php'; ?>" class="tg-lesson-card">
                    <div class="tg-lesson-thumb overview-bg"><i class="fas fa-clipboard-list"></i></div>
                    <div class="tg-lesson-card-body">TOEFL ITP<br>TEST OVERVIEW</div>
                </a>
                <a href="<?php echo $is_logged_in ? 'user/test.php?section=listening' : 'register.php'; ?>" class="tg-lesson-card">
                    <div class="tg-lesson-thumb listening-bg"><i class="fas fa-headphones-alt"></i></div>
                    <div class="tg-lesson-card-body">LISTENING<br>Section</div>
                </a>
                <a href="<?php echo $is_logged_in ? 'user/test.php?section=structure' : 'register.php'; ?>" class="tg-lesson-card">
                    <div class="tg-lesson-thumb structure-bg"><i class="fas fa-pen-nib"></i></div>
                    <div class="tg-lesson-card-body">STRUCTURE<br>Section</div>
                </a>
                <a href="<?php echo $is_logged_in ? 'user/test.php?section=reading' : 'register.php'; ?>" class="tg-lesson-card">
                    <div class="tg-lesson-thumb reading-bg"><i class="fas fa-book-reader"></i></div>
                    <div class="tg-lesson-card-body">READING<br>Section</div>
                </a>
            </div>

            <div class="tg-practice-links">
                <a href="<?php echo $is_logged_in ? 'user/test.php?section=listening' : 'login.php'; ?>" class="tg-practice-link">
                    <span class="link-icon">🎧</span> Listening Practice Questions
                    <i class="fas fa-chevron-right chevron"></i>
                </a>
                <a href="<?php echo $is_logged_in ? 'user/test.php?section=structure' : 'login.php'; ?>" class="tg-practice-link">
                    <span class="link-icon">✏️</span> Structure Practice Questions
                    <i class="fas fa-chevron-right chevron"></i>
                </a>
                <a href="<?php echo $is_logged_in ? 'user/test.php?section=reading' : 'login.php'; ?>" class="tg-practice-link">
                    <span class="link-icon">📖</span> Reading Practice Questions
                    <i class="fas fa-chevron-right chevron"></i>
                </a>
                <a href="trial.php" class="tg-practice-link">
                    <span class="link-icon">🆓</span> Free Trial Questions
                    <i class="fas fa-chevron-right chevron"></i>
                </a>
            </div>
        </div>

        <!-- Reviews Section -->
        <div class="tg-reviews-section tg-animate">
            <div class="tg-reviews-header">
                <span class="tg-reviews-title">Actual Test Reviews</span>
                <a href="#" style="font-size:0.85rem;color:#6b7280;text-decoration:none;font-weight:500;">View More</a>
            </div>

            <div class="tg-review-card">
                <span class="tg-review-badge">TOEFL ITP</span>
                <span class="tg-review-score">⭐ 4.8</span>
                <p class="tg-review-text">Simulasi ini sangat membantu persiapan saya. Soalnya mirip dengan format asli, dan predictive score-nya cukup akurat. Sangat direkomendasikan!</p>
            </div>
            <div class="tg-review-card">
                <span class="tg-review-badge">TOEFL ITP</span>
                <span class="tg-review-score">⭐ 4.5</span>
                <p class="tg-review-text">Platform yang bagus untuk latihan. Analisis performa per section sangat berguna untuk mengetahui kelemahan. Audio listening-nya juga jernih.</p>
            </div>

            <div class="tg-write-review">
                <span>💡 How was the test?</span>
                <?php if ($is_logged_in): ?>
                    <a href="user/index.php" class="btn-write-review">Write a Review</a>
                <?php else: ?>
                    <a href="login.php" class="btn-write-review">Write a Review</a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Key Features Section -->
        <div id="features" class="tg-features-section tg-animate">
            <div class="tg-features-title">
                <span class="icon"><i class="fas fa-star"></i></span>
                Key Features at a Glance
            </div>

            <div class="tg-feature-item">
                <div class="tg-feature-icon">🎯</div>
                <div class="tg-feature-info">
                    <h6>Adaptive-style Practice</h6>
                    <p>Paket dan latihan disusun agar tingkat kesulitan terasa naik bertahap sesuai performa.</p>
                </div>
            </div>
            <div class="tg-feature-item">
                <div class="tg-feature-icon">📊</div>
                <div class="tg-feature-info">
                    <h6>Predictive Scoring</h6>
                    <p>Skor simulasi membantu memetakan progres dan target belajar Anda.</p>
                </div>
            </div>
            <div class="tg-feature-item">
                <div class="tg-feature-icon">📋</div>
                <div class="tg-feature-info">
                    <h6>Practical Content</h6>
                    <p>Soal simulasi berbasis konteks akademik nyata untuk melatih strategi memahami informasi.</p>
                </div>
            </div>
            <div class="tg-feature-item">
                <div class="tg-feature-icon">🎧</div>
                <div class="tg-feature-info">
                    <h6>Clear Audio Quality</h6>
                    <p>Pemutaran listening berkualitas tinggi agar fokus tidak terganggu.</p>
                </div>
            </div>
            <div class="tg-feature-item">
                <div class="tg-feature-icon">⚡</div>
                <div class="tg-feature-info">
                    <h6>Faster Results</h6>
                    <p>Skor dan analisis langsung keluar setelah ujian selesai untuk evaluasi cepat.</p>
                </div>
            </div>
            <div class="tg-feature-item">
                <div class="tg-feature-icon">✅</div>
                <div class="tg-feature-info">
                    <h6>Simple Registration</h6>
                    <p>Daftar cepat, pilih paket, dan mulai simulasi tanpa langkah yang rumit.</p>
                </div>
            </div>
        </div>

        <!-- FAQ Section -->
        <div id="faq" class="tg-faq-section tg-animate">
            <div class="tg-faq-title">Frequently Asked Questions</div>

            <div class="tg-faq-item">
                <button class="tg-faq-question" onclick="toggleFaq(this)">
                    <span class="q-icon">Q</span>
                    Apakah ini skor resmi ETS?
                    <i class="fas fa-chevron-down chevron"></i>
                </button>
                <div class="tg-faq-answer">Tidak. Skor yang ditampilkan adalah predictive score dari simulasi untuk latihan.</div>
            </div>
            <div class="tg-faq-item">
                <button class="tg-faq-question" onclick="toggleFaq(this)">
                    <span class="q-icon">Q</span>
                    Apakah soal berasal dari ETS?
                    <i class="fas fa-chevron-down chevron"></i>
                </button>
                <div class="tg-faq-answer">Tidak. Semua soal adalah konten simulasi yang dibuat khusus untuk latihan.</div>
            </div>
            <div class="tg-faq-item">
                <button class="tg-faq-question" onclick="toggleFaq(this)">
                    <span class="q-icon">Q</span>
                    Berapa lama hasil simulasi keluar?
                    <i class="fas fa-chevron-down chevron"></i>
                </button>
                <div class="tg-faq-answer">Hasil muncul segera setelah simulasi selesai, termasuk ringkasan performa per section.</div>
            </div>
            <div class="tg-faq-item">
                <button class="tg-faq-question" onclick="toggleFaq(this)">
                    <span class="q-icon">Q</span>
                    Apakah bisa memilih paket tertentu?
                    <i class="fas fa-chevron-down chevron"></i>
                </button>
                <div class="tg-faq-answer">Ya. Anda bisa memilih paket simulasi atau fokus skill dari halaman Packages.</div>
            </div>
        </div>

        <!-- Packages / Login Section -->
        <div id="login" class="tg-packages-section tg-animate">
            <?php if ($is_logged_in): ?>
                <div class="tg-section-header">
                    <h2>Welcome Back!</h2>
                    <p>You are logged in as <?php echo htmlspecialchars($_SESSION['full_name']); ?></p>
                </div>
                <div class="row g-4 justify-content-center">
                    <?php if ($is_admin): ?>
                        <div class="col-lg-6 col-md-8">
                            <div class="tg-package-card">
                                <div class="tg-package-icon"><i class="fas fa-user-shield"></i></div>
                                <h5>Administrator Panel</h5>
                                <p>Manage questions, view test results, and configure system settings.</p>
                                <ul class="list-unstyled small text-start mb-3" style="max-width:250px;margin:0 auto;">
                                    <li><i class="fas fa-check me-2" style="color:#16a34a"></i>Question Management</li>
                                    <li><i class="fas fa-check me-2" style="color:#16a34a"></i>Student Analytics</li>
                                    <li><i class="fas fa-check me-2" style="color:#16a34a"></i>System Settings</li>
                                    <li><i class="fas fa-check me-2" style="color:#16a34a"></i>User Management</li>
                                </ul>
                                <a href="admin/index.php" class="btn-tg-primary"><i class="fas fa-tachometer-alt me-2"></i>Go to Admin Dashboard</a>
                            </div>
                        </div>
                    <?php elseif ($is_user): ?>
                        <div class="col-lg-6 col-md-8">
                            <div class="tg-package-card">
                                <div class="tg-package-icon"><i class="fas fa-user-graduate"></i></div>
                                <h5>Student Dashboard</h5>
                                <p>Continue your TOEFL preparation. Access tests, view progress, and track scores.</p>
                                <ul class="list-unstyled small text-start mb-3" style="max-width:250px;margin:0 auto;">
                                    <li><i class="fas fa-check me-2" style="color:#16a34a"></i>Practice Tests</li>
                                    <li><i class="fas fa-check me-2" style="color:#16a34a"></i>Score History</li>
                                    <li><i class="fas fa-check me-2" style="color:#16a34a"></i>Progress Tracking</li>
                                    <li><i class="fas fa-check me-2" style="color:#16a34a"></i>Certificates</li>
                                </ul>
                                <a href="user/index.php" class="btn-tg-primary"><i class="fas fa-user me-2"></i>Go to My Dashboard</a>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="tg-section-header">
                    <h2>Get Started Today</h2>
                    <p>Join thousands of students preparing for TOEFL success</p>
                </div>
                <div class="row g-4 justify-content-center">
                    <div class="col-lg-5 col-md-6">
                        <div class="tg-package-card">
                            <div class="tg-package-icon"><i class="fas fa-sign-in-alt"></i></div>
                            <h5>Login to Your Account</h5>
                            <p>Already have an account? Sign in to continue your TOEFL preparation.</p>
                            <a href="login.php" class="btn-tg-primary"><i class="fas fa-sign-in-alt me-2"></i>Login Now</a>
                        </div>
                    </div>
                    <div class="col-lg-5 col-md-6">
                        <div class="tg-package-card">
                            <div class="tg-package-icon" style="background:linear-gradient(135deg,#059669,#10b981)"><i class="fas fa-user-plus"></i></div>
                            <h5>Create New Account</h5>
                            <p>Register now to start your TOEFL preparation with personalized tests.</p>
                            <ul class="list-unstyled small text-start mb-3" style="max-width:220px;margin:0 auto;">
                                <li><i class="fas fa-check me-2" style="color:#16a34a"></i>Unlimited practice tests</li>
                                <li><i class="fas fa-check me-2" style="color:#16a34a"></i>Detailed score reports</li>
                                <li><i class="fas fa-check me-2" style="color:#16a34a"></i>Progress tracking</li>
                                <li><i class="fas fa-check me-2" style="color:#16a34a"></i>Practice certificates</li>
                            </ul>
                            <a href="register.php" class="btn-tg-primary" style="background:#059669"><i class="fas fa-user-plus me-2"></i>Register Free</a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

    </div><!-- end .tg-main -->

    <!-- ===== FOOTER ===== -->
    <footer class="tg-footer">
        <div class="tg-footer-grid">
            <div class="tg-footer-col">
                <h6>Simulation</h6>
                <a href="<?php echo $is_logged_in ? 'user/index.php' : 'login.php'; ?>">Home</a>
                <a href="<?php echo $is_logged_in ? 'user/packages.php' : 'login.php'; ?>">Packages</a>
                <a href="trial.php">Free Trial</a>
            </div>
            <div class="tg-footer-col">
                <h6>Practice</h6>
                <a href="<?php echo $is_logged_in ? 'user/test.php?section=listening' : 'login.php'; ?>">Listening</a>
                <a href="<?php echo $is_logged_in ? 'user/test.php?section=structure' : 'login.php'; ?>">Structure</a>
                <a href="<?php echo $is_logged_in ? 'user/test.php?section=reading' : 'login.php'; ?>">Reading</a>
            </div>
            <div class="tg-footer-col">
                <h6>Account</h6>
                <?php if ($is_logged_in): ?>
                    <a href="user/index.php">Dashboard</a>
                    <a href="logout.php">Logout</a>
                <?php else: ?>
                    <a href="login.php">Login</a>
                    <a href="register.php">Register</a>
                <?php endif; ?>
            </div>
            <div class="tg-footer-col">
                <h6>Support</h6>
                <a href="#faq">FAQ</a>
                <a href="contact.php">Contact</a>
                <a href="privacy.php">Privacy Policy</a>
                <a href="terms.php">Terms of Service</a>
            </div>
        </div>

        <div class="tg-footer-bottom">
            <div class="tg-footer-brand">
                <i class="fas fa-graduation-cap"></i>
                <?php echo htmlspecialchars($website_title); ?>
            </div>
            <div class="tg-footer-links">
                <a href="privacy.php">Privacy</a>
                <a href="terms.php">Terms</a>
                <a href="contact.php">Contact</a>
            </div>
        </div>

        <div class="tg-footer-disclaimer">
            <?php echo strip_tags(getComplianceDisclaimerHTML()); ?>
        </div>

        <div class="tg-footer-copyright">
            <span>&copy; 2025 <?php echo htmlspecialchars($website_title); ?>. All rights reserved. | Developed with ❤️ by <a href="https://google.com" target="_blank">Osee Digital</a></span>
            <div class="tg-social-links">
                <a href="#"><i class="fab fa-facebook"></i></a>
                <a href="#"><i class="fab fa-youtube"></i></a>
                <a href="#"><i class="fab fa-instagram"></i></a>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
    <script>
        // Hero Swiper
        new Swiper(".heroSwiper", {
            loop: true,
            autoplay: { delay: 5000, disableOnInteraction: false },
            pagination: { el: ".swiper-pagination", type: "fraction" },
            navigation: { nextEl: ".swiper-button-next", prevEl: ".swiper-button-prev" },
        });

        // Navbar scroll effect
        window.addEventListener('scroll', function() {
            document.getElementById('tgNavbar').classList.toggle('scrolled', window.scrollY > 30);
        });

        // Smooth scrolling
        document.querySelectorAll('a[href^="#"]').forEach(a => {
            a.addEventListener('click', function(e) {
                const t = document.querySelector(this.getAttribute('href'));
                if (t) { e.preventDefault(); t.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
            });
        });

        // FAQ toggle
        function toggleFaq(btn) {
            const answer = btn.nextElementSibling;
            const isOpen = answer.classList.contains('open');
            // Close all
            document.querySelectorAll('.tg-faq-answer').forEach(a => a.classList.remove('open'));
            document.querySelectorAll('.tg-faq-question').forEach(q => q.classList.remove('active'));
            // Open clicked
            if (!isOpen) { answer.classList.add('open'); btn.classList.add('active'); }
        }

        // Mobile nav toggle with icon animation
        function toggleMobileNav() {
            const nav = document.getElementById('tgNavLinks');
            const icon = document.getElementById('tgMenuIcon');
            nav.classList.toggle('mobile-open');
            if (nav.classList.contains('mobile-open')) {
                icon.className = 'fas fa-times';
            } else {
                icon.className = 'fas fa-bars';
            }
        }
        // Close mobile nav when a link is clicked
        document.querySelectorAll('#tgNavLinks a').forEach(link => {
            link.addEventListener('click', () => {
                const nav = document.getElementById('tgNavLinks');
                const icon = document.getElementById('tgMenuIcon');
                if (nav.classList.contains('mobile-open')) {
                    nav.classList.remove('mobile-open');
                    icon.className = 'fas fa-bars';
                }
            });
        });

        // Intersection Observer for animations
        const obs = new IntersectionObserver((entries) => {
            entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('visible'); obs.unobserve(e.target); } });
        }, { threshold: 0.1, rootMargin: '0px 0px -30px 0px' });
        document.querySelectorAll('.tg-animate').forEach(el => obs.observe(el));
    </script>
</body>

</html>
