<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

// Real statistics from database (never fabricated)
$stats = [
    'citizens' => 0,
    'complaints' => 0,
    'resolved' => 0,
    'schemes' => 0,
];
$latestNotices = [];
$latestSchemes = [];

try {
    $stats['citizens'] = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    $stats['complaints'] = (int)$pdo->query('SELECT COUNT(*) FROM complaints')->fetchColumn();
    $stats['resolved'] = (int)$pdo->query("SELECT COUNT(*) FROM complaints WHERE status = 'Resolved'")->fetchColumn();
    $stats['schemes'] = (int)$pdo->query('SELECT COUNT(*) FROM schemes')->fetchColumn();

    $latestNotices = $pdo->query(
        'SELECT id, title, message, created_at FROM announcements ORDER BY created_at DESC, id DESC LIMIT 3'
    )->fetchAll();
    $latestSchemes = $pdo->query(
        'SELECT id, scheme_name, description, eligibility FROM schemes ORDER BY id DESC LIMIT 3'
    )->fetchAll();
} catch (Throwable $e) {
    error_log('index.php query error: ' . $e->getMessage());
}

$pageTitle = t('nav_home');
include __DIR__ . '/header.php';
?>

<section class="hero">
    <div class="hero-inner">
        <p class="eyebrow"><?= e(t('home_eyebrow')) ?></p>
        <h1><?= e(t('home_hero_title')) ?></h1>
        <p><?= e(t('home_hero_desc')) ?></p>
        <div class="hero-actions">
            <?php if (!empty($_SESSION['admin_id'])): ?>
                <a class="btn btn-accent" href="admin.php"><?= e(t('home_cta_admin')) ?></a>
            <?php elseif (!empty($_SESSION['user_id'])): ?>
                <a class="btn btn-accent" href="dashboard.php"><?= e(t('home_cta_dashboard')) ?></a>
                <a class="btn btn-secondary" href="complaint.php"><?= e(t('nav_submit_complaint')) ?></a>
            <?php else: ?>
                <a class="btn btn-accent" href="register.php"><?= e(t('home_cta_register')) ?></a>
                <a class="btn btn-secondary" href="login.php"><?= e(t('home_cta_login')) ?></a>
                <a class="btn btn-secondary" href="track.php"><?= e(t('home_cta_track')) ?></a>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="stats-grid" aria-label="Portal statistics">
    <div class="stat-card">
        <span class="stat-value"><?= $stats['citizens'] ?></span>
        <span class="stat-label"><?= e(t('home_stats_citizens')) ?></span>
    </div>
    <div class="stat-card stat-pending">
        <span class="stat-value"><?= $stats['complaints'] ?></span>
        <span class="stat-label"><?= e(t('home_stats_complaints')) ?></span>
    </div>
    <div class="stat-card stat-resolved">
        <span class="stat-value"><?= $stats['resolved'] ?></span>
        <span class="stat-label"><?= e(t('home_stats_resolved')) ?></span>
    </div>
    <div class="stat-card stat-accent">
        <span class="stat-value"><?= $stats['schemes'] ?></span>
        <span class="stat-label"><?= e(t('home_stats_schemes')) ?></span>
    </div>
</section>

<section aria-labelledby="services-heading">
    <div class="section-head">
        <div>
            <h2 id="services-heading"><?= e(t('home_services_title')) ?></h2>
            <p class="muted small" style="margin:0;"><?= e(t('home_services_subtitle')) ?></p>
        </div>
    </div>
    <div class="grid">
        <a class="card" href="<?= !empty($_SESSION['user_id']) ? 'complaint.php' : 'login.php' ?>">
            <span class="card-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
            </span>
            <h3><?= e(t('home_service_complaint_title')) ?></h3>
            <p><?= e(t('home_service_complaint_desc')) ?></p>
        </a>
        <a class="card" href="track.php">
            <span class="card-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            </span>
            <h3><?= e(t('home_service_track_title')) ?></h3>
            <p><?= e(t('home_service_track_desc')) ?></p>
        </a>
        <a class="card" href="schemes.php">
            <span class="card-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/></svg>
            </span>
            <h3><?= e(t('home_service_schemes_title')) ?></h3>
            <p><?= e(t('home_service_schemes_desc')) ?></p>
        </a>
        <a class="card" href="announcements.php">
            <span class="card-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
            </span>
            <h3><?= e(t('home_service_notices_title')) ?></h3>
            <p><?= e(t('home_service_notices_desc')) ?></p>
        </a>
        <a class="card" href="scanner.php">
            <span class="card-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="5" height="5" x="3" y="3" rx="1"/><rect width="5" height="5" x="16" y="3" rx="1"/><rect width="5" height="5" x="3" y="16" rx="1"/><path d="M21 16h-3a2 2 0 0 0-2 2v3"/><path d="M12 7v3a2 2 0 0 1-2 2H7"/></svg>
            </span>
            <h3><?= e(t('home_service_qr_title')) ?></h3>
            <p><?= e(t('home_service_qr_desc')) ?></p>
        </a>
    </div>
</section>

<div class="grid-2">
    <section class="panel">
        <div class="section-head">
            <h2><?= e(t('home_latest_notices')) ?></h2>
            <a class="btn btn-secondary btn-sm" href="announcements.php"><?= e(t('home_view_all')) ?></a>
        </div>
        <?php if (!$latestNotices): ?>
            <div class="empty-state"><?= e(t('announcements_empty')) ?></div>
        <?php else: ?>
            <div class="item-list">
                <?php foreach ($latestNotices as $n): ?>
                    <article class="item-card" style="padding:14px 16px;">
                        <h3 style="font-size:15.5px;margin-bottom:4px;"><?= e($n['title']) ?></h3>
                        <p class="small"><?= e(gc_substr($n['message'], 0, 140)) ?><?= gc_strlen($n['message']) > 140 ? '…' : '' ?></p>
                        <div class="item-meta"><span><?= e(gc_format_datetime($n['created_at'], false)) ?></span></div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="panel">
        <div class="section-head">
            <h2><?= e(t('home_latest_schemes')) ?></h2>
            <a class="btn btn-secondary btn-sm" href="schemes.php"><?= e(t('home_view_all')) ?></a>
        </div>
        <?php if (!$latestSchemes): ?>
            <div class="empty-state"><?= e(t('schemes_empty')) ?></div>
        <?php else: ?>
            <div class="item-list">
                <?php foreach ($latestSchemes as $s): ?>
                    <article class="item-card" style="padding:14px 16px;">
                        <h3 style="font-size:15.5px;margin-bottom:4px;"><?= e($s['scheme_name']) ?></h3>
                        <p class="small"><?= e(gc_substr($s['description'], 0, 140)) ?><?= gc_strlen($s['description']) > 140 ? '…' : '' ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<section class="panel">
    <h2><?= e(t('home_how_title')) ?></h2>
    <div class="steps-grid">
        <div class="step-card">
            <div class="step-num">1</div>
            <h3><?= e(t('home_step_1_title')) ?></h3>
            <p class="muted small"><?= e(t('home_step_1_desc')) ?></p>
        </div>
        <div class="step-card">
            <div class="step-num">2</div>
            <h3><?= e(t('home_step_2_title')) ?></h3>
            <p class="muted small"><?= e(t('home_step_2_desc')) ?></p>
        </div>
        <div class="step-card">
            <div class="step-num">3</div>
            <h3><?= e(t('home_step_3_title')) ?></h3>
            <p class="muted small"><?= e(t('home_step_3_desc')) ?></p>
        </div>
    </div>
</section>

<section class="panel" style="display:flex;align-items:center;justify-content:space-between;gap:24px;flex-wrap:wrap;">
    <div style="flex:1 1 300px;">
        <h2><?= e(t('home_qr_title')) ?></h2>
        <p class="muted"><?= e(t('home_qr_desc')) ?></p>
        <p id="qr-fallback" class="small muted" style="display:none;"><?= e(t('home_qr_fallback')) ?> <a id="qr-fallback-link" href="index.php">index.php</a></p>
    </div>
    <div class="qr-box" id="qrcode" aria-label="QR Code"></div>
</section>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<script>
(function () {
    const el = document.getElementById('qrcode');
    if (window.QRCode && el) {
        new QRCode(el, {
            text: location.href,
            width: 156,
            height: 156,
            colorDark: '#0b4635',
            colorLight: '#ffffff'
        });
    } else {
        const fb = document.getElementById('qr-fallback');
        const lnk = document.getElementById('qr-fallback-link');
        if (el) el.style.display = 'none';
        if (fb) fb.style.display = 'block';
        if (lnk) { lnk.href = location.href; lnk.textContent = location.href; }
    }
})();
</script>

<?php include __DIR__ . '/footer.php'; ?>
