<?php
/**
 * GramConnect 2.0 Shared Header & Role-Aware Bilingual Navigation
 */
if (!defined('GC_BOOTSTRAPPED')) {
    require_once __DIR__ . '/includes/bootstrap.php';
}

$gcLang = gc_current_lang();
$gcCurrentPage = gc_current_page_name();
$gcIsAdmin = !empty($_SESSION['admin_id']);
$gcIsCitizen = !empty($_SESSION['user_id']) && !$gcIsAdmin;
$gcUnreadCount = 0;

if ($pdo instanceof PDO) {
    if ($gcIsAdmin) {
        $gcUnreadCount = gc_count_unread_admin_notifications($pdo, (int)$_SESSION['admin_id']);
    } elseif ($gcIsCitizen) {
        $gcUnreadCount = gc_count_unread_user_notifications($pdo, (int)$_SESSION['user_id']);
    }
}

$gcTitle = isset($pageTitle) && $pageTitle !== ''
    ? $pageTitle . ' | GramConnect'
    : 'GramConnect — ' . t('app_tagline');

$gcNavActive = static fn(array $pages): string => in_array($gcCurrentPage, $pages, true) ? ' active' : '';
$gcFlashes = gc_get_flashes();
?>
<!doctype html>
<html lang="<?= e($gcLang) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0b4635">
    <title><?= e($gcTitle) ?></title>
    <link rel="stylesheet" href="assets/css/app.css?v=2.0">
</head>
<body>
<a class="skip-link" href="#main-content"><?= e(t('skip_to_content')) ?></a>
<div class="tricolor-bar" aria-hidden="true"></div>
<div class="gov-strip">
    <div class="gov-strip-inner">
        <div class="gov-strip-meta">
            <span><?= e(t('gov_strip_text')) ?></span>
            <span class="gov-badge-ver"><?= e(t('gov_strip_version')) ?></span>
        </div>
        <div class="lang-switch" role="group" aria-label="<?= e(t('language')) ?>">
            <a href="<?= e(gc_lang_switch_url('en')) ?>" class="<?= $gcLang === 'en' ? 'active' : '' ?>" hreflang="en"><?= e(t('lang_en')) ?></a>
            <a href="<?= e(gc_lang_switch_url('kn')) ?>" class="<?= $gcLang === 'kn' ? 'active' : '' ?>" hreflang="kn"><?= e(t('lang_kn')) ?></a>
        </div>
    </div>
</div>
<header class="site-header">
    <div class="header-inner">
        <a class="brand" href="<?= $gcIsAdmin ? 'admin.php' : 'index.php' ?>">
            <span class="brand-mark" aria-hidden="true">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 21h18"/>
                    <path d="M5 21V10l7-6 7 6v11"/>
                    <path d="M9 21v-6h6v6"/>
                    <circle cx="12" cy="10" r="1.3" fill="currentColor"/>
                </svg>
            </span>
            <span class="brand-text">
                <strong><?= e(t('app_name')) ?></strong>
                <small><?= e(t('app_tagline')) ?></small>
            </span>
        </a>

        <button type="button" id="nav-toggle" class="nav-toggle" aria-expanded="false" aria-controls="site-nav">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
                <line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>
            </svg>
            <?= e(t('menu')) ?>
        </button>

        <nav id="site-nav" class="site-nav" aria-label="Main navigation">
            <?php if ($gcIsAdmin): ?>
                <a href="admin.php" class="<?= $gcNavActive(['admin.php']) ?>"><?= e(t('nav_admin_dashboard')) ?></a>
                <a href="admin_complaints.php" class="<?= $gcNavActive(['admin_complaints.php']) ?>"><?= e(t('nav_admin_complaints')) ?></a>
                <a href="admin_schemes.php" class="<?= $gcNavActive(['admin_schemes.php']) ?>"><?= e(t('nav_admin_schemes')) ?></a>
                <a href="admin_announcements.php" class="<?= $gcNavActive(['admin_announcements.php']) ?>"><?= e(t('nav_admin_announcements')) ?></a>
                <a href="admin_users.php" class="<?= $gcNavActive(['admin_users.php']) ?>"><?= e(t('nav_admin_users')) ?></a>
                <a href="admin_profile.php" class="nav-bell<?= $gcNavActive(['admin_profile.php']) ?>">
                    <?= e(t('nav_admin_profile')) ?>
                    <?php if ($gcUnreadCount > 0): ?><span class="nav-badge" aria-label="<?= e((string)$gcUnreadCount) ?>"><?= $gcUnreadCount > 99 ? '99+' : $gcUnreadCount ?></span><?php endif; ?>
                </a>
                <a href="admin_logout.php" class="nav-logout"><?= e(t('nav_logout')) ?></a>
            <?php elseif ($gcIsCitizen): ?>
                <a href="index.php" class="<?= $gcNavActive(['index.php']) ?>"><?= e(t('nav_home')) ?></a>
                <a href="schemes.php" class="<?= $gcNavActive(['schemes.php']) ?>"><?= e(t('nav_schemes')) ?></a>
                <a href="announcements.php" class="<?= $gcNavActive(['announcements.php']) ?>"><?= e(t('nav_announcements')) ?></a>
                <a href="complaint.php" class="<?= $gcNavActive(['complaint.php']) ?>"><?= e(t('nav_submit_complaint')) ?></a>
                <a href="track.php" class="<?= $gcNavActive(['track.php']) ?>"><?= e(t('nav_track_complaint')) ?></a>
                <a href="dashboard.php" class="<?= $gcNavActive(['dashboard.php']) ?>"><?= e(t('nav_dashboard')) ?></a>
                <a href="profile.php" class="nav-bell<?= $gcNavActive(['profile.php']) ?>">
                    <?= e(t('nav_profile')) ?>
                    <?php if ($gcUnreadCount > 0): ?><span class="nav-badge" aria-label="<?= e((string)$gcUnreadCount) ?>"><?= $gcUnreadCount > 99 ? '99+' : $gcUnreadCount ?></span><?php endif; ?>
                </a>
                <a href="logout.php" class="nav-logout"><?= e(t('nav_logout')) ?></a>
            <?php else: ?>
                <a href="index.php" class="<?= $gcNavActive(['index.php']) ?>"><?= e(t('nav_home')) ?></a>
                <a href="schemes.php" class="<?= $gcNavActive(['schemes.php']) ?>"><?= e(t('nav_schemes')) ?></a>
                <a href="announcements.php" class="<?= $gcNavActive(['announcements.php']) ?>"><?= e(t('nav_announcements')) ?></a>
                <a href="track.php" class="<?= $gcNavActive(['track.php']) ?>"><?= e(t('nav_track_complaint')) ?></a>
                <a href="scanner.php" class="<?= $gcNavActive(['scanner.php']) ?>"><?= e(t('nav_scanner')) ?></a>
                <a href="login.php" class="<?= $gcNavActive(['login.php']) ?>"><?= e(t('nav_login')) ?></a>
                <a href="register.php" class="nav-cta<?= $gcNavActive(['register.php']) ?>"><?= e(t('nav_register')) ?></a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main id="main-content" class="container">
<?php if ($gcFlashes): ?>
    <?php foreach ($gcFlashes as $fl): ?>
        <?php
        $fType = in_array($fl['type'] ?? '', ['success', 'error', 'warning', 'info'], true)
            ? $fl['type'] : 'info';
        ?>
        <div class="alert alert-<?= e($fType) ?>" role="<?= $fType === 'error' ? 'alert' : 'status' ?>">
            <span><?= e($fl['message'] ?? '') ?></span>
            <button type="button" class="alert-close" aria-label="<?= e(t('close')) ?>">&times;</button>
        </div>
    <?php endforeach; ?>
<?php endif; ?>
