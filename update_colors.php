<?php
// update_colors.php - Run this once to update all color themes
// Place this file in your root directory and access it via browser

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Define MoFPED official colors - EXACT MATCH from official website
$colors = [
    // Primary Colors (from official MoFPED site)
    'primary' => '#003366',          // Main brand blue (navigation bar)
    'primary-dark' => '#002244',      // Darker blue (footer)
    'primary-light' => '#004488',     // Lighter blue
    'primary-nav' => '#003366',       // Navigation bar color
    
    // Secondary Colors
    'secondary' => '#D4A017',         // Gold accent
    'secondary-light' => '#F5D742',   // Light gold
    'secondary-dark' => '#B8860B',    // Dark gold
    
    // Accent Colors
    'accent' => '#1a73e8',            // Link blue (from official)
    'accent-hover' => '#1557b0',      // Link hover
    
    // Background Colors
    'bg-light' => '#FFF8E7',          // Cream background (official)
    'bg-white' => '#FFFFFF',
    'bg-gray' => '#F5F5F5',
    'bg-section' => '#FFFDF5',        // Section background
    
    // Text Colors
    'text-dark' => '#1a1a2e',
    'text-gray' => '#4a4a4a',
    'text-light' => '#666666',
    
    // Status Colors
    'success' => '#28a745',
    'warning' => '#ffc107',
    'danger' => '#dc3545',
    'info' => '#17a2b8',
];

// Create the complete theme CSS
$theme_css = <<<CSS
/* ============================================================
   MoFPED Resource Centre - Official Theme
   Based on https://www.finance.go.ug
   ============================================================ */

/* ===== CSS VARIABLES ===== */
:root {
    /* MoFPED Official Colors */
    --mofped-primary: {$colors['primary']};
    --mofped-primary-dark: {$colors['primary-dark']};
    --mofped-primary-light: {$colors['primary-light']};
    --mofped-primary-nav: {$colors['primary-nav']};
    --mofped-secondary: {$colors['secondary']};
    --mofped-secondary-light: {$colors['secondary-light']};
    --mofped-secondary-dark: {$colors['secondary-dark']};
    --mofped-accent: {$colors['accent']};
    --mofped-accent-hover: {$colors['accent-hover']};
    --mofped-bg-light: {$colors['bg-light']};
    --mofped-bg-section: {$colors['bg-section']};
    --mofped-text-dark: {$colors['text-dark']};
    --mofped-text-gray: {$colors['text-gray']};
}

/* ===== GLOBAL STYLES ===== */
body {
    background-color: var(--mofped-bg-light);
    color: var(--mofped-text-dark);
}

/* ===== BACKGROUND CLASSES ===== */
.bg-mofped-primary { background-color: var(--mofped-primary) !important; }
.bg-mofped-primary-dark { background-color: var(--mofped-primary-dark) !important; }
.bg-mofped-primary-light { background-color: var(--mofped-primary-light) !important; }
.bg-mofped-secondary { background-color: var(--mofped-secondary) !important; }
.bg-mofped-secondary-light { background-color: var(--mofped-secondary-light) !important; }
.bg-mofped-light { background-color: var(--mofped-bg-light) !important; }
.bg-mofped-section { background-color: var(--mofped-bg-section) !important; }
.bg-mofped-white { background-color: #ffffff !important; }

/* ===== TEXT COLORS ===== */
.text-mofped-primary { color: var(--mofped-primary) !important; }
.text-mofped-primary-dark { color: var(--mofped-primary-dark) !important; }
.text-mofped-secondary { color: var(--mofped-secondary) !important; }
.text-mofped-secondary-light { color: var(--mofped-secondary-light) !important; }
.text-mofped-accent { color: var(--mofped-accent) !important; }
.text-mofped-dark { color: var(--mofped-text-dark) !important; }
.text-mofped-gray { color: var(--mofped-text-gray) !important; }

/* ===== BORDER CLASSES ===== */
.border-mofped-primary { border-color: var(--mofped-primary) !important; }
.border-mofped-secondary { border-color: var(--mofped-secondary) !important; }
.border-mofped-light { border-color: #e5e5e5 !important; }

/* ===== BUTTONS ===== */
.btn-mofped-primary {
    background-color: var(--mofped-primary) !important;
    border-color: var(--mofped-primary) !important;
    color: #ffffff !important;
    transition: all 0.3s ease;
}
.btn-mofped-primary:hover {
    background-color: var(--mofped-primary-dark) !important;
    border-color: var(--mofped-primary-dark) !important;
    color: #ffffff !important;
}

.btn-mofped-secondary {
    background-color: var(--mofped-secondary) !important;
    border-color: var(--mofped-secondary) !important;
    color: #ffffff !important;
    transition: all 0.3s ease;
}
.btn-mofped-secondary:hover {
    background-color: var(--mofped-secondary-dark) !important;
    border-color: var(--mofped-secondary-dark) !important;
    color: #ffffff !important;
}

.btn-mofped-outline-primary {
    background-color: transparent !important;
    border: 2px solid var(--mofped-primary) !important;
    color: var(--mofped-primary) !important;
    transition: all 0.3s ease;
}
.btn-mofped-outline-primary:hover {
    background-color: var(--mofped-primary) !important;
    color: #ffffff !important;
}

.btn-mofped-outline-secondary {
    background-color: transparent !important;
    border: 2px solid var(--mofped-secondary) !important;
    color: var(--mofped-secondary) !important;
    transition: all 0.3s ease;
}
.btn-mofped-outline-secondary:hover {
    background-color: var(--mofped-secondary) !important;
    color: #ffffff !important;
}

/* ===== LINKS ===== */
a {
    color: var(--mofped-accent);
    text-decoration: none;
    transition: color 0.3s ease;
}
a:hover {
    color: var(--mofped-accent-hover);
    text-decoration: underline;
}

/* ===== NAVIGATION ===== */
.navbar-mofped {
    background-color: var(--mofped-primary-nav) !important;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}
.navbar-mofped .navbar-brand {
    color: #ffffff !important;
    font-weight: 700;
}
.navbar-mofped .nav-link {
    color: rgba(255,255,255,0.9) !important;
    transition: all 0.3s ease;
    font-weight: 500;
}
.navbar-mofped .nav-link:hover {
    color: var(--mofped-secondary-light) !important;
}
.navbar-mofped .nav-link.active {
    color: var(--mofped-secondary) !important;
    border-bottom: 2px solid var(--mofped-secondary);
}
.navbar-mofped .nav-link.active:hover {
    color: var(--mofped-secondary-light) !important;
}
.navbar-mofped .dropdown-menu {
    background-color: #ffffff;
    border: none;
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}
.navbar-mofped .dropdown-item {
    color: var(--mofped-text-dark);
}
.navbar-mofped .dropdown-item:hover {
    background-color: var(--mofped-primary);
    color: #ffffff;
}

/* Top Bar (like official site) */
.topbar-mofped {
    background-color: #f8f9fa;
    border-bottom: 1px solid #e9ecef;
    padding: 5px 0;
    font-size: 13px;
}
.topbar-mofped a {
    color: var(--mofped-text-gray);
    margin: 0 10px;
}
.topbar-mofped a:hover {
    color: var(--mofped-primary);
    text-decoration: none;
}

/* ===== HEADERS & HERO ===== */
.header-mofped {
    background: linear-gradient(135deg, var(--mofped-primary) 0%, var(--mofped-primary-dark) 100%);
    color: #ffffff;
    padding: 20px 0;
}
.header-mofped h1,
.header-mofped h2,
.header-mofped h3 {
    color: #ffffff;
}

.hero-mofped {
    background: linear-gradient(135deg, var(--mofped-primary) 0%, #001a33 100%);
    color: #ffffff;
    padding: 60px 0;
}
.hero-mofped .hero-title {
    color: #ffffff;
    font-size: 2.5rem;
    font-weight: 700;
}
.hero-mofped .hero-subtitle {
    color: rgba(255,255,255,0.9);
    font-size: 1.2rem;
}
.hero-mofped .hero-btn {
    background-color: var(--mofped-secondary);
    color: #ffffff;
    padding: 12px 30px;
    border: none;
    border-radius: 5px;
    font-weight: 600;
    transition: all 0.3s ease;
}
.hero-mofped .hero-btn:hover {
    background-color: var(--mofped-secondary-dark);
    color: #ffffff;
    text-decoration: none;
}

/* ===== CARDS ===== */
.card-mofped {
    background: #ffffff;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.08);
    border-top: 4px solid var(--mofped-primary);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}
.card-mofped:hover {
    transform: translateY(-5px);
    box-shadow: 0 5px 20px rgba(0,0,0,0.12);
}
.card-mofped .card-header {
    background-color: var(--mofped-primary);
    color: #ffffff;
    padding: 15px 20px;
    border-radius: 8px 8px 0 0;
}
.card-mofped .card-footer {
    background-color: var(--mofped-bg-light);
    border-top: 1px solid #e5e5e5;
}

/* ===== STATS / NUMBERS ===== */
.stat-number {
    color: var(--mofped-primary);
    font-size: 2.5rem;
    font-weight: 700;
}
.stat-label {
    color: var(--mofped-text-gray);
    font-size: 0.9rem;
}

/* ===== BADGES ===== */
.badge-mofped-primary {
    background-color: var(--mofped-primary);
    color: #ffffff;
    padding: 5px 12px;
    border-radius: 20px;
    font-weight: 500;
}
.badge-mofped-secondary {
    background-color: var(--mofped-secondary);
    color: #ffffff;
    padding: 5px 12px;
    border-radius: 20px;
    font-weight: 500;
}
.badge-mofped-light {
    background-color: var(--mofped-bg-light);
    color: var(--mofped-text-dark);
    padding: 5px 12px;
    border-radius: 20px;
}

/* ===== FOOTER ===== */
.footer-mofped {
    background-color: var(--mofped-primary-dark);
    color: rgba(255,255,255,0.9);
    padding: 40px 0 20px;
}
.footer-mofped h4,
.footer-mofped h5 {
    color: #ffffff;
    font-weight: 600;
}
.footer-mofped a {
    color: var(--mofped-secondary-light);
    text-decoration: none;
    transition: color 0.3s ease;
}
.footer-mofped a:hover {
    color: #ffffff;
    text-decoration: none;
}
.footer-mofped .footer-bottom {
    border-top: 1px solid rgba(255,255,255,0.1);
    padding-top: 20px;
    margin-top: 30px;
    font-size: 14px;
}

/* ===== TABLES ===== */
.table-mofped thead {
    background-color: var(--mofped-primary);
    color: #ffffff;
}
.table-mofped tbody tr:hover {
    background-color: var(--mofped-bg-light);
}

/* ===== FORMS ===== */
.form-control-mofped:focus {
    border-color: var(--mofped-primary);
    box-shadow: 0 0 0 0.2rem rgba(0, 51, 102, 0.25);
}

/* ===== SECTION DIVIDERS ===== */
.section-title-mofped {
    color: var(--mofped-primary);
    font-weight: 700;
    position: relative;
    padding-bottom: 15px;
}
.section-title-mofped::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    width: 60px;
    height: 3px;
    background-color: var(--mofped-secondary);
}

.section-title-mofped.text-center::after {
    left: 50%;
    transform: translateX(-50%);
}

/* ============================================================
   OFFICIAL SITE COMPONENTS (from finance.go.ug)
   ============================================================ */

/* Top Bar Links */
.topbar-links {
    list-style: none;
    padding: 0;
    margin: 0;
}
.topbar-links li {
    display: inline-block;
    margin: 0 8px;
}
.topbar-links li:not(:last-child)::after {
    content: '|';
    margin-left: 10px;
    color: #ccc;
}
.topbar-links a {
    color: #666;
    font-size: 13px;
}
.topbar-links a:hover {
    color: var(--mofped-primary);
    text-decoration: none;
}

/* News & Updates Cards */
.news-card {
    background: #ffffff;
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
    transition: all 0.3s ease;
}
.news-card:hover {
    box-shadow: 0 4px 16px rgba(0,0,0,0.12);
}
.news-card .news-image {
    width: 100%;
    height: 180px;
    object-fit: cover;
}
.news-card .news-content {
    padding: 15px 20px;
}
.news-card .news-date {
    font-size: 12px;
    color: #999;
}
.news-card .news-title {
    font-size: 16px;
    font-weight: 600;
    color: var(--mofped-text-dark);
    margin: 8px 0;
}
.news-card .news-category {
    display: inline-block;
    background: var(--mofped-bg-light);
    padding: 2px 12px;
    border-radius: 12px;
    font-size: 11px;
    color: var(--mofped-primary);
    font-weight: 500;
}

/* Report List */
.report-list {
    list-style: none;
    padding: 0;
}
.report-list li {
    padding: 10px 0;
    border-bottom: 1px solid #eee;
}
.report-list li:last-child {
    border-bottom: none;
}
.report-list a {
    color: var(--mofped-text-dark);
    font-weight: 500;
}
.report-list a:hover {
    color: var(--mofped-primary);
}

/* Strategic Outcomes */
.outcome-item {
    padding: 12px 0;
    border-bottom: 1px solid #eee;
}
.outcome-item:last-child {
    border-bottom: none;
}
.outcome-item .outcome-icon {
    color: var(--mofped-secondary);
    margin-right: 10px;
}
.outcome-item a {
    color: var(--mofped-text-dark);
    font-weight: 500;
}
.outcome-item a:hover {
    color: var(--mofped-primary);
}

/* MOFPED Times */
.times-item {
    background: #f8f9fa;
    border-radius: 8px;
    padding: 15px;
    text-align: center;
    transition: all 0.3s ease;
}
.times-item:hover {
    background: #f0f0f0;
}
.times-item .times-image {
    width: 100%;
    max-height: 200px;
    object-fit: cover;
    border-radius: 4px;
}
.times-item .times-title {
    font-size: 14px;
    font-weight: 600;
    color: var(--mofped-text-dark);
    margin-top: 10px;
}

/* ============================================================
   OVERRIDE EXISTING CLASSES (Tailwind compatibility)
   ============================================================ */

.bg-blue-600 { background-color: var(--mofped-primary) !important; }
.bg-blue-700 { background-color: var(--mofped-primary-dark) !important; }
.bg-blue-50 { background-color: var(--mofped-bg-light) !important; }
.text-blue-600 { color: var(--mofped-primary) !important; }
.text-blue-700 { color: var(--mofped-primary-dark) !important; }
.border-blue-600 { border-color: var(--mofped-primary) !important; }
.hover\:bg-blue-700:hover { background-color: var(--mofped-primary-dark) !important; }
.hover\:text-blue-600:hover { color: var(--mofped-primary) !important; }
.hover\:text-blue-800:hover { color: var(--mofped-primary-dark) !important; }

/* Yellow/Gold overrides */
.bg-yellow-500 { background-color: var(--mofped-secondary) !important; }
.bg-yellow-600 { background-color: var(--mofped-secondary-dark) !important; }
.text-yellow-500 { color: var(--mofped-secondary) !important; }
.text-yellow-600 { color: var(--mofped-secondary-dark) !important; }
.hover\:bg-yellow-600:hover { background-color: var(--mofped-secondary-dark) !important; }

/* Gradient backgrounds */
.bg-gradient-primary {
    background: linear-gradient(135deg, var(--mofped-primary) 0%, var(--mofped-primary-dark) 100%) !important;
}
.bg-gradient-secondary {
    background: linear-gradient(135deg, var(--mofped-secondary) 0%, var(--mofped-secondary-dark) 100%) !important;
}
.bg-gradient-hero {
    background: linear-gradient(135deg, var(--mofped-primary) 0%, #001a33 100%) !important;
}

/* ============================================================
   RESPONSIVE ADJUSTMENTS
   ============================================================ */
@media (max-width: 992px) {
    .navbar-mofped .nav-link.active {
        border-bottom: none;
        background-color: rgba(255,255,255,0.1);
        border-radius: 4px;
    }
    .hero-mofped .hero-title {
        font-size: 1.8rem;
    }
}

@media (max-width: 768px) {
    .topbar-mofped {
        font-size: 11px;
        text-align: center;
    }
    .topbar-mofped .topbar-links li {
        margin: 0 4px;
    }
    .hero-mofped .hero-title {
        font-size: 1.5rem;
    }
    .stat-number {
        font-size: 1.8rem;
    }
}

/* ============================================================
   PRINT STYLES
   ============================================================ */
@media print {
    .bg-mofped-primary,
    .bg-mofped-primary-dark,
    .bg-mofped-secondary,
    .bg-blue-600,
    .bg-blue-700 {
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
}
CSS;

// Create the CSS file
$css_dir = 'assets/css';
if (!file_exists($css_dir)) {
    mkdir($css_dir, 0777, true);
}

$theme_css_path = $css_dir . '/mofped-theme.css';
file_put_contents($theme_css_path, $theme_css);

// Also create a custom.css for additional styling
$custom_css = <<<CSS
/* ============================================================
   MoFPED Custom Styles
   ============================================================ */

/* Top Navigation Bar - Official Style */
.navbar-official {
    background-color: #003366 !important;
    padding: 0 0;
}
.navbar-official .navbar-nav .nav-link {
    color: rgba(255,255,255,0.9) !important;
    padding: 12px 18px !important;
    font-size: 14px;
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.navbar-official .navbar-nav .nav-link:hover {
    color: #F5D742 !important;
}
.navbar-official .navbar-nav .nav-link.active {
    color: #F5D742 !important;
    border-bottom: 2px solid #F5D742;
}

/* Top Bar - Official Style */
.topbar-official {
    background-color: #f8f9fa;
    border-bottom: 1px solid #e9ecef;
    padding: 5px 0;
    font-size: 12px;
}
.topbar-official a {
    color: #555;
    margin: 0 8px;
    text-decoration: none;
}
.topbar-official a:hover {
    color: #003366;
}
.topbar-official .separator {
    color: #ccc;
    margin: 0 5px;
}

/* Logo Text */
.logo-text {
    color: #003366;
    font-weight: 700;
    font-size: 20px;
    line-height: 1.2;
}
.logo-text small {
    display: block;
    font-size: 12px;
    font-weight: 400;
    color: #666;
}

/* Section Titles */
.section-title {
    color: #003366;
    font-weight: 700;
    font-size: 24px;
    position: relative;
    padding-bottom: 15px;
}
.section-title:after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    width: 60px;
    height: 3px;
    background: #D4A017;
}
.section-title.text-center:after {
    left: 50%;
    transform: translateX(-50%);
}

/* News Cards */
.news-grid .news-item {
    background: #fff;
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 2px 10px rgba(0,0,0,0.06);
    transition: all 0.3s ease;
}
.news-grid .news-item:hover {
    box-shadow: 0 5px 20px rgba(0,0,0,0.12);
    transform: translateY(-3px);
}
.news-grid .news-item .news-image {
    height: 200px;
    object-fit: cover;
    width: 100%;
}
.news-grid .news-item .news-body {
    padding: 15px 20px;
}
.news-grid .news-item .news-date {
    font-size: 12px;
    color: #999;
}
.news-grid .news-item .news-title {
    font-size: 16px;
    font-weight: 600;
    margin: 8px 0;
    color: #1a1a2e;
}
.news-grid .news-item .news-category {
    display: inline-block;
    background: #FFF8E7;
    padding: 2px 14px;
    border-radius: 12px;
    font-size: 11px;
    color: #003366;
    font-weight: 500;
}
.news-grid .news-item .read-more {
    color: #1a73e8;
    font-weight: 500;
    font-size: 14px;
}
.news-grid .news-item .read-more:hover {
    color: #1557b0;
}

/* Footer - Official Style */
.footer-official {
    background-color: #001a33;
    color: rgba(255,255,255,0.8);
    padding: 40px 0 20px;
}
.footer-official h4 {
    color: #fff;
    font-weight: 600;
    font-size: 16px;
    margin-bottom: 20px;
}
.footer-official ul {
    list-style: none;
    padding: 0;
}
.footer-official ul li {
    padding: 5px 0;
}
.footer-official ul li a {
    color: rgba(255,255,255,0.7);
    text-decoration: none;
    font-size: 14px;
}
.footer-official ul li a:hover {
    color: #F5D742;
}
.footer-official .footer-bottom {
    border-top: 1px solid rgba(255,255,255,0.08);
    padding-top: 20px;
    margin-top: 30px;
    font-size: 13px;
    color: rgba(255,255,255,0.5);
}

/* Buttons - Official Style */
.btn-gold {
    background-color: #D4A017;
    color: #fff;
    border: none;
    padding: 10px 25px;
    border-radius: 5px;
    font-weight: 600;
    transition: all 0.3s ease;
}
.btn-gold:hover {
    background-color: #B8860B;
    color: #fff;
}

.btn-outline-gold {
    background: transparent;
    border: 2px solid #D4A017;
    color: #D4A017;
    padding: 8px 20px;
    border-radius: 5px;
    font-weight: 600;
    transition: all 0.3s ease;
}
.btn-outline-gold:hover {
    background: #D4A017;
    color: #fff;
}

.btn-outline-primary-official {
    background: transparent;
    border: 2px solid #003366;
    color: #003366;
    padding: 8px 20px;
    border-radius: 5px;
    font-weight: 600;
    transition: all 0.3s ease;
}
.btn-outline-primary-official:hover {
    background: #003366;
    color: #fff;
}

/* MOFPED Times Magazine */
.times-magazine {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 8px;
    text-align: center;
}
.times-magazine .cover {
    max-height: 250px;
    object-fit: cover;
    border-radius: 4px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}
.times-magazine .issue-title {
    font-weight: 600;
    color: #003366;
    margin-top: 10px;
}

/* Report Links */
.report-link {
    display: block;
    padding: 8px 0;
    color: #1a1a2e;
    border-bottom: 1px solid #eee;
    text-decoration: none;
    font-weight: 500;
}
.report-link:hover {
    color: #003366;
    text-decoration: none;
}
.report-link:last-child {
    border-bottom: none;
}

/* Partner Logos */
.partner-logos {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    align-items: center;
    gap: 30px;
    padding: 20px 0;
}
.partner-logos img {
    max-height: 60px;
    opacity: 0.7;
    transition: opacity 0.3s ease;
}
.partner-logos img:hover {
    opacity: 1;
}

/* ============================================================
   RESPONSIVE
   ============================================================ */
@media (max-width: 768px) {
    .navbar-official .navbar-nav .nav-link {
        padding: 8px 15px !important;
        font-size: 12px;
    }
    .section-title {
        font-size: 20px;
    }
    .partner-logos {
        gap: 15px;
    }
    .partner-logos img {
        max-height: 40px;
    }
}
CSS;

$custom_css_path = $css_dir . '/custom-official.css';
file_put_contents($custom_css_path, $custom_css);

// Generate HTML output
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MoFPED Color Theme Update</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f0f2f5;
            padding: 20px;
            max-width: 1100px;
            margin: 0 auto;
        }
        .container { background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #003366; border-bottom: 3px solid #D4A017; padding-bottom: 10px; }
        h2 { color: #003366; margin-top: 30px; }
        .color-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 12px; margin: 20px 0; }
        .color-swatch { border-radius: 8px; padding: 12px; text-align: center; color: white; font-weight: 600; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .color-swatch .hex { font-size: 11px; opacity: 0.8; margin-top: 4px; }
        .color-swatch .name { font-size: 13px; }
        .success { color: #28a745; }
        .warning { color: #ffc107; }
        .error { color: #dc3545; }
        .result-table { width: 100%; border-collapse: collapse; margin: 15px 0; }
        .result-table th, .result-table td { padding: 10px; border: 1px solid #ddd; text-align: left; }
        .result-table th { background: #003366; color: white; }
        .instructions { background: #e8f4fd; padding: 15px; border-left: 4px solid #003366; border-radius: 4px; margin: 20px 0; }
        .instructions code { background: #f0f0f0; padding: 2px 8px; border-radius: 3px; font-size: 13px; }
        .preview-section { margin-top: 30px; padding: 20px; border: 1px solid #ddd; border-radius: 8px; background: #FFF8E7; }
        .btn-preview { display: inline-block; padding: 8px 20px; margin: 3px; border-radius: 5px; border: none; cursor: pointer; font-weight: 600; font-size: 14px; }
        .btn-primary-preview { background: #003366; color: white; }
        .btn-primary-preview:hover { background: #002244; }
        .btn-secondary-preview { background: #D4A017; color: white; }
        .btn-secondary-preview:hover { background: #B8860B; }
        .preview-nav { background: #003366; padding: 12px 20px; border-radius: 6px; color: white; display: flex; flex-wrap: wrap; gap: 10px; align-items: center; }
        .preview-nav a { color: rgba(255,255,255,0.9); margin: 0 8px; text-decoration: none; font-size: 14px; }
        .preview-nav a:hover { color: #F5D742; }
        .preview-nav .active { color: #F5D742; border-bottom: 2px solid #F5D742; padding-bottom: 3px; }
        .preview-hero { background: linear-gradient(135deg, #003366, #001a33); color: white; padding: 40px; border-radius: 6px; text-align: center; margin: 15px 0; }
        .preview-hero h1 { color: white; border: none; font-size: 28px; }
        .preview-footer { background: #001a33; color: rgba(255,255,255,0.7); padding: 20px; border-radius: 6px; text-align: center; margin-top: 15px; }
        .preview-footer a { color: #F5D742; }
        .preview-footer a:hover { color: white; }
        .preview-card { background: white; border-radius: 8px; padding: 15px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); border-top: 3px solid #003366; }
        .preview-card h3 { color: #003366; }
        .badge-preview { display: inline-block; padding: 2px 12px; border-radius: 12px; font-size: 11px; font-weight: 600; }
        .badge-primary-preview { background: #003366; color: white; }
        .badge-secondary-preview { background: #D4A017; color: white; }
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin: 15px 0; }
        .stats-grid .stat-item { background: white; padding: 15px; border-radius: 6px; text-align: center; }
        .stats-grid .stat-number { font-size: 24px; font-weight: 700; color: #003366; }
        .stats-grid .stat-label { color: #666; font-size: 13px; }
        .code-block { background: #f4f4f4; padding: 12px; border-radius: 4px; font-family: monospace; font-size: 13px; overflow-x: auto; }
        .css-classes { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
        .css-classes .class-item { padding: 4px 0; font-family: monospace; font-size: 13px; border-bottom: 1px solid #f0f0f0; }
        .css-classes .class-name { color: #003366; font-weight: 600; }
        @media (max-width: 768px) {
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
            .css-classes { grid-template-columns: 1fr; }
            .preview-nav { flex-direction: column; align-items: stretch; }
            .preview-nav a { display: inline-block; padding: 5px 0; }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🎨 MoFPED Color Theme Update</h1>
        <p style="font-size: 16px; color: #555;">
            This script updates your website's color scheme to match the official 
            <strong>Ministry of Finance, Planning and Economic Development</strong> website 
            (<a href="https://www.finance.go.ug" target="_blank">finance.go.ug</a>).
        </p>
        
        <!-- Color Palette -->
        <h2>📋 Official MoFPED Color Palette</h2>
        <div class="color-grid">
            <div class="color-swatch" style="background: #003366;">
                <div class="name">Primary Dark Blue</div>
                <div class="hex">#003366</div>
            </div>
            <div class="color-swatch" style="background: #002244;">
                <div class="name">Dark Blue (Footer)</div>
                <div class="hex">#002244</div>
            </div>
            <div class="color-swatch" style="background: #004488;">
                <div class="name">Primary Light</div>
                <div class="hex">#004488</div>
            </div>
            <div class="color-swatch" style="background: #D4A017;">
                <div class="name">Gold Accent</div>
                <div class="hex">#D4A017</div>
            </div>
            <div class="color-swatch" style="background: #F5D742;">
                <div class="name">Light Gold</div>
                <div class="hex">#F5D742</div>
            </div>
            <div class="color-swatch" style="background: #B8860B;">
                <div class="name">Dark Gold</div>
                <div class="hex">#B8860B</div>
            </div>
            <div class="color-swatch" style="background: #1a73e8;">
                <div class="name">Accent Blue (Links)</div>
                <div class="hex">#1a73e8</div>
            </div>
            <div class="color-swatch" style="background: #FFF8E7; color: #333;">
                <div class="name">Cream Background</div>
                <div class="hex">#FFF8E7</div>
            </div>
        </div>
        
        <!-- File Status -->
        <h2>📁 Files Created</h2>
        <table class="result-table">
            <thead>
                <tr><th>File</th><th>Status</th></tr>
            </thead>
            <tbody>
                <tr>
                    <td><code>assets/css/mofped-theme.css</code></td>
                    <td class="success">✅ Created</td>
                </tr>
                <tr>
                    <td><code>assets/css/custom-official.css</code></td>
                    <td class="success">✅ Created</td>
                </tr>
            </tbody>
        </table>
        
        <!-- Instructions -->
        <div class="instructions">
            <h3>📌 Next Steps</h3>
            <ol>
                <li><strong>Include the theme files</strong> in your HTML <code>&lt;head&gt;</code>:
                    <br><code>&lt;link rel="stylesheet" href="assets/css/mofped-theme.css"&gt;</code>
                    <br><code>&lt;link rel="stylesheet" href="assets/css/custom-official.css"&gt;</code>
                </li>
                <li><strong>Update your HTML classes</strong> - Replace <code>bg-blue-600</code> with <code>bg-mofped-primary</code> or use the new CSS classes</li>
                <li><strong>Test your pages</strong> to ensure the new colors display correctly</li>
                <li><strong>Clear your browser cache</strong> (Ctrl+Shift+R or Cmd+Shift+R)</li>
            </ol>
        </div>
        
        <!-- Theme Preview -->
        <h2>👁️ Official Theme Preview</h2>
        <div class="preview-section">
            <!-- Top Bar -->
            <div style="background: #f8f9fa; border-bottom: 1px solid #e9ecef; padding: 5px 15px; font-size: 12px; color: #666; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center;">
                <div>
                    <a href="#" style="color: #666; margin-right: 10px;">IFMS</a>
                    <span style="color: #ccc;">|</span>
                    <a href="#" style="color: #666; margin: 0 10px;">Procurements on eGP</a>
                    <span style="color: #ccc;">|</span>
                    <a href="#" style="color: #666; margin: 0 10px;">PBS</a>
                    <span style="color: #ccc;">|</span>
                    <a href="#" style="color: #666; margin-left: 10px;">CFP</a>
                </div>
                <div>
                    <span style="color: #003366; font-weight: 600;">MOFPED</span>
                </div>
            </div>
            
            <!-- Navigation -->
            <div class="preview-nav" style="margin-top: 0; border-radius: 0;">
                <div style="display: flex; flex-wrap: wrap; gap: 5px; align-items: center; width: 100%;">
                    <a href="#" class="active">HOME</a>
                    <a href="#">ABOUT US</a>
                    <a href="#">INFORMATION HUB</a>
                    <a href="#">PUBLICATIONS</a>
                    <a href="#">MEDIA</a>
                    <a href="#">CONTACT US</a>
                    <span style="margin-left: auto; color: #F5D742; font-size: 13px;">MoFPED #DoingMore</span>
                </div>
            </div>
            
            <!-- Hero -->
            <div class="preview-hero">
                <h1 style="font-size: 28px; margin-bottom: 10px;">EAC Finance Ministers Agree On Regional Budget Reading Date</h1>
                <p style="font-size: 16px; opacity: 0.9;">Common Budget Theme and Tax Harmonisation</p>
                <button class="btn-preview btn-secondary-preview" style="margin-top: 15px;">Read More</button>
            </div>
            
            <!-- News & Stats -->
            <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 15px;">
                <div>
                    <h3 style="color: #003366; font-size: 18px;">News & Updates</h3>
                    <div style="background: white; padding: 15px; border-radius: 6px; margin-bottom: 10px; border-left: 3px solid #D4A017;">
                        <div style="font-size: 12px; color: #999;">17 JUN</div>
                        <div style="font-weight: 600; color: #1a1a2e;">New Leadership: Kasaija Hands Over Office to Musasizi</div>
                        <div><span style="background: #FFF8E7; padding: 2px 12px; border-radius: 12px; font-size: 11px; color: #003366; font-weight: 500;">Stories</span></div>
                        <a href="#" style="font-size: 13px; font-weight: 500;">READ MORE →</a>
                    </div>
                    <div style="background: white; padding: 15px; border-radius: 6px; border-left: 3px solid #D4A017;">
                        <div style="font-size: 12px; color: #999;">17 JUN</div>
                        <div style="font-weight: 600; color: #1a1a2e;">Launch of the National Budget Month FY 2026/27</div>
                        <div><span style="background: #FFF8E7; padding: 2px 12px; border-radius: 12px; font-size: 11px; color: #003366; font-weight: 500;">Stories</span></div>
                        <a href="#" style="font-size: 13px; font-weight: 500;">READ MORE →</a>
                    </div>
                </div>
                <div>
                    <h3 style="color: #003366; font-size: 18px;">Reports</h3>
                    <ul style="list-style: none; padding: 0;">
                        <li style="padding: 8px 0; border-bottom: 1px solid #eee;"><a href="#" style="color: #1a1a2e; font-weight: 500;">Performance of the Economy Report May 2026</a></li>
                        <li style="padding: 8px 0; border-bottom: 1px solid #eee;"><a href="#" style="color: #1a1a2e; font-weight: 500;">Quarterly Debt Statistical Bulletin March 2026</a></li>
                        <li style="padding: 8px 0;"><a href="#" style="color: #1a1a2e; font-weight: 500;">Embedding Adaptation Resilience into Uganda's Sovereign Debt</a></li>
                    </ul>
                    <a href="#" style="color: #003366; font-weight: 600;">VIEW REPORTS →</a>
                </div>
            </div>
            
            <!-- Stats -->
            <div class="stats-grid">
                <div class="stat-item"><div class="stat-number">12,450</div><div class="stat-label">Resources Available</div></div>
                <div class="stat-item"><div class="stat-number">8,920</div><div class="stat-label">Total Downloads</div></div>
                <div class="stat-item"><div class="stat-number">3,456</div><div class="stat-label">Active Users</div></div>
                <div class="stat-item"><div class="stat-number">1,234</div><div class="stat-label">Requests Fulfilled</div></div>
            </div>
            
            <!-- Buttons -->
            <div style="display: flex; flex-wrap: wrap; gap: 10px; padding: 10px 0;">
                <button class="btn-preview btn-primary-preview">Primary Button</button>
                <button class="btn-preview btn-secondary-preview">Gold Button</button>
                <button class="btn-preview" style="background: transparent; border: 2px solid #003366; color: #003366;">Outline Primary</button>
                <button class="btn-preview" style="background: transparent; border: 2px solid #D4A017; color: #D4A017;">Outline Gold</button>
            </div>
            
            <!-- Footer -->
            <div class="preview-footer">
                <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; text-align: left; margin-bottom: 20px;">
                    <div>
                        <h4 style="color: white; font-size: 16px;">Useful Links</h4>
                        <ul style="list-style: none; padding: 0;">
                            <li><a href="#">Bank of Uganda</a></li>
                            <li><a href="#">Uganda Revenue Authority</a></li>
                            <li><a href="#">Office of the Auditor General</a></li>
                            <li><a href="#">PPDA</a></li>
                            <li><a href="#">Uganda Bureau of Statistics</a></li>
                        </ul>
                    </div>
                    <div>
                        <h4 style="color: white; font-size: 16px;">Location</h4>
                        <p style="font-size: 14px; color: rgba(255,255,255,0.7);">Plot 2-8 Apollo Kaggwa Road<br>P.O.Box 8147, Kampala, Uganda</p>
                        <a href="#" style="color: #F5D742;">Map Location</a>
                    </div>
                    <div>
                        <h4 style="color: white; font-size: 16px;">Contact</h4>
                        <p style="font-size: 14px; color: rgba(255,255,255,0.7);">
                            (+256) 0414 235054<br>
                            (+256) 0414 707000<br>
                            Hotline: 0800 229 229
                        </p>
                        <a href="#" style="color: #F5D742;">finance@finance.go.ug</a>
                    </div>
                </div>
                <div style="border-top: 1px solid rgba(255,255,255,0.08); padding-top: 15px; font-size: 13px; color: rgba(255,255,255,0.5);">
                    © Copyright MoFPED 2024. All Rights Reserved. Powered by NITA-U
                </div>
            </div>
        </div>
        
        <!-- CSS Classes Reference -->
        <h2>📚 CSS Classes Reference</h2>
        <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; overflow-x: auto;">
            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 5px;">
                <div><span style="color: #003366; font-weight: 600;">.bg-mofped-primary</span> - Primary blue background</div>
                <div><span style="color: #003366; font-weight: 600;">.bg-mofped-secondary</span> - Gold background</div>
                <div><span style="color: #003366; font-weight: 600;">.text-mofped-primary</span> - Primary blue text</div>
                <div><span style="color: #003366; font-weight: 600;">.text-mofped-secondary</span> - Gold text</div>
                <div><span style="color: #003366; font-weight: 600;">.btn-mofped-primary</span> - Primary blue button</div>
                <div><span style="color: #003366; font-weight: 600;">.btn-mofped-secondary</span> - Gold button</div>
                <div><span style="color: #003366; font-weight: 600;">.navbar-mofped</span> - Navigation bar</div>
                <div><span style="color: #003366; font-weight: 600;">.footer-mofped</span> - Footer</div>
                <div><span style="color: #003366; font-weight: 600;">.hero-mofped</span> - Hero section</div>
                <div><span style="color: #003366; font-weight: 600;">.card-mofped</span> - Card with top border</div>
                <div><span style="color: #003366; font-weight: 600;">.badge-mofped-primary</span> - Primary badge</div>
                <div><span style="color: #003366; font-weight: 600;">.stat-number</span> - Statistics number</div>
            </div>
        </div>
        
        <div style="margin-top: 20px; padding: 15px; background: #e8f5e9; border-radius: 8px;">
            <p style="margin: 0; color: #2e7d32;">
                ✅ <strong>Theme update complete!</strong> The official MoFPED color scheme has been applied.
                <br>🎨 Primary: #003366 | Gold: #D4A017 | Background: #FFF8E7
            </p>
        </div>
    </div>
</body>
</html>