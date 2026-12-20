<?php
declare(strict_types=1);

require_once __DIR__ . '/admin_auth.php';

$adminId = (int)$_SESSION['admin_id'];
$hasAvatar = gc_has_column($pdo, 'admins', 'avatar');
$adminCols = 'id, name, email, created_at' . ($hasAvatar ? ', avatar' : '');
$ast = $pdo->prepare("SELECT {$adminCols} FROM admins WHERE id = ? LIMIT 1");
$ast->execute([$adminId]);
$admin = $ast->fetch();
if (!$admin) {
    gc_destroy_session_completely();
    gc_redirect('admin_login.php');
}
$_SESSION['admin_name'] = (string)$admin['name'];

$stats = [
    'citizens' => (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
    'complaints' => (int)$pdo->query('SELECT COUNT(*) FROM complaints')->fetchColumn(),
    'Pending' => 0,
    'In Progress' => 0,
    'Resolved' => 0,
    'Rejected' => 0,
    'schemes' => (int)$pdo->query('SELECT COUNT(*) FROM schemes')->fetchColumn(),
    'announcements' => (int)$pdo->query('SELECT COUNT(*) FROM announcements')->fetchColumn(),
];

foreach ($pdo->query('SELECT status, COUNT(*) AS cnt FROM complaints GROUP BY status')->fetchAll() as $row) {
    $stName = (string)$row['status'];
    if (isset($stats[$stName])) {
        $stats[$stName] = (int)$row['cnt'];
    }
}

$recentComplaints = $pdo->query(
    'SELECT c.id, c.ticket_no, c.complaint_type, c.status, c.created_at, u.name, u.village
     FROM complaints c
     JOIN users u ON u.id = c.user_id
     ORDER BY c.created_at DESC, c.id DESC
     LIMIT 8'
)->fetchAll();

$recentCitizens = $pdo->query(
    'SELECT id, name, mobile, village, created_at FROM users ORDER BY created_at DESC, id DESC LIMIT 6'
)->fetchAll();

$migrationMissing = !gc_has_table($pdo, 'complaint_history')
    || !gc_has_table($pdo, 'notifications')
    || !gc_has_table($pdo, 'admin_activity_logs')
    || !gc_has_column($pdo, 'complaints', 'admin_remarks');

$pageTitle = t('admin_dash_title');
include __DIR__ . '/header.php';
?>

<section class="welcome-banner">
    <div class="welcome-user">
        <?= gc_render_avatar((string)$admin['name'], $admin['avatar'] ?? null, 'avatar-md') ?>
        <div>
            <p class="eyebrow"><?= e(t('admin_eyebrow')) ?></p>
            <h1><?= e(t('admin_dash_title')) ?></h1>
            <p><?= e(t('admin_dash_welcome', ['name' => $admin['name']])) ?></p>
        </div>
    </div>
    <div class="btn-group">
        <a class="btn btn-accent" href="admin_complaints.php"><?= e(t('nav_admin_complaints')) ?></a>
        <a class="btn btn-secondary" href="admin_profile.php"><?= e(t('nav_admin_profile')) ?></a>
    </div>
</section>

<?php if ($migrationMissing): ?>
    <div class="alert alert-warning" role="status">
        <span><?= e(t('admin_schema_banner')) ?></span>
    </div>
<?php endif; ?>

<section class="stats-grid">
    <div class="stat-card">
        <span class="stat-value"><?= $stats['citizens'] ?></span>
        <span class="stat-label"><?= e(t('admin_stat_citizens')) ?></span>
    </div>
    <div class="stat-card stat-accent">
        <span class="stat-value"><?= $stats['complaints'] ?></span>
        <span class="stat-label"><?= e(t('admin_stat_total_complaints')) ?></span>
    </div>
    <div class="stat-card stat-pending">
        <span class="stat-value"><?= $stats['Pending'] ?></span>
        <span class="stat-label"><?= e(t('admin_stat_pending')) ?></span>
    </div>
    <div class="stat-card stat-progress">
        <span class="stat-value"><?= $stats['In Progress'] ?></span>
        <span class="stat-label"><?= e(t('admin_stat_progress')) ?></span>
    </div>
    <div class="stat-card stat-resolved">
        <span class="stat-value"><?= $stats['Resolved'] ?></span>
        <span class="stat-label"><?= e(t('admin_stat_resolved')) ?></span>
    </div>
    <div class="stat-card stat-rejected">
        <span class="stat-value"><?= $stats['Rejected'] ?></span>
        <span class="stat-label"><?= e(t('admin_stat_rejected')) ?></span>
    </div>
</section>

<div class="grid-asymmetric">
    <section class="panel">
        <h2><?= e(t('admin_chart_title')) ?></h2>
        <?php if ($stats['complaints'] === 0): ?>
            <div class="empty-state"><?= e(t('admin_chart_empty')) ?></div>
        <?php else: ?>
            <?php
            $total = max(1, $stats['complaints']);
            $chartRows = [
                ['label' => t('status_pending'), 'count' => $stats['Pending'], 'cls' => 'bar-pending'],
                ['label' => t('status_in_progress'), 'count' => $stats['In Progress'], 'cls' => 'bar-progress'],
                ['label' => t('status_resolved'), 'count' => $stats['Resolved'], 'cls' => 'bar-resolved'],
                ['label' => t('status_rejected'), 'count' => $stats['Rejected'], 'cls' => 'bar-rejected'],
            ];
            ?>
            <div class="bar-chart" role="img" aria-label="<?= e(t('admin_chart_title')) ?>">
                <?php foreach ($chartRows as $cr): ?>
                    <?php $pct = round(($cr['count'] / $total) * 100, 1); ?>
                    <div class="bar-row">
                        <span><?= e($cr['label']) ?></span>
                        <div class="bar-track">
                            <div class="bar-fill <?= e($cr['cls']) ?>" style="width:<?= $pct ?>%;"></div>
                        </div>
                        <span class="bar-count"><?= $cr['count'] ?> (<?= $pct ?>%)</span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="panel">
        <h2><?= e(t('admin_quick_manage')) ?></h2>
        <div class="grid-2" style="margin-bottom:0;gap:12px;">
            <a class="card" href="admin_complaints.php" style="padding:14px;">
                <h3 style="font-size:15px;"><?= e(t('nav_admin_complaints')) ?> (<?= $stats['complaints'] ?>)</h3>
                <p class="small"><?= e(t('admin_manage_complaints_desc')) ?></p>
            </a>
            <a class="card" href="admin_schemes.php" style="padding:14px;">
                <h3 style="font-size:15px;"><?= e(t('nav_admin_schemes')) ?> (<?= $stats['schemes'] ?>)</h3>
                <p class="small"><?= e(t('admin_manage_schemes_desc')) ?></p>
            </a>
            <a class="card" href="admin_announcements.php" style="padding:14px;">
                <h3 style="font-size:15px;"><?= e(t('nav_admin_announcements')) ?> (<?= $stats['announcements'] ?>)</h3>
                <p class="small"><?= e(t('admin_manage_notices_desc')) ?></p>
            </a>
            <a class="card" href="admin_users.php" style="padding:14px;">
                <h3 style="font-size:15px;"><?= e(t('nav_admin_users')) ?> (<?= $stats['citizens'] ?>)</h3>
                <p class="small"><?= e(t('admin_manage_users_desc')) ?></p>
            </a>
        </div>
    </section>
</div>

<div class="grid-asymmetric">
    <section class="panel">
        <div class="section-head">
            <h2><?= e(t('admin_recent_complaints')) ?></h2>
            <a class="btn btn-secondary btn-sm" href="admin_complaints.php"><?= e(t('home_view_all')) ?></a>
        </div>
        <?php if (!$recentComplaints): ?>
            <div class="empty-state"><?= e(t('admin_chart_empty')) ?></div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th><?= e(t('complaint_ticket_no')) ?></th>
                            <th><?= e(t('admin_citizen_col')) ?></th>
                            <th><?= e(t('complaint_category')) ?></th>
                            <th><?= e(t('date')) ?></th>
                            <th><?= e(t('status')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($recentComplaints as $r): ?>
                        <tr>
                            <td><a href="admin_complaints.php?q=<?= e(rawurlencode((string)$r['ticket_no'])) ?>"><span class="ticket-code"><?= e($r['ticket_no']) ?></span></a></td>
                            <td><strong><?= e($r['name']) ?></strong><br><small class="muted"><?= e($r['village']) ?></small></td>
                            <td><?= e(gc_category_label((string)$r['complaint_type'])) ?></td>
                            <td class="small"><?= e(gc_format_datetime($r['created_at'], false)) ?></td>
                            <td><span class="badge <?= e(gc_status_badge_class((string)$r['status'])) ?>"><?= e(gc_status_label((string)$r['status'])) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="panel">
        <div class="section-head">
            <h2><?= e(t('admin_recent_citizens')) ?></h2>
            <a class="btn btn-secondary btn-sm" href="admin_users.php"><?= e(t('home_view_all')) ?></a>
        </div>
        <?php if (!$recentCitizens): ?>
            <div class="empty-state"><?= e(t('no_results')) ?></div>
        <?php else: ?>
            <div class="item-list">
                <?php foreach ($recentCitizens as $u): ?>
                    <div class="item-card" style="padding:12px 14px;display:flex;align-items:center;justify-content:space-between;gap:10px;">
                        <div>
                            <strong style="display:block;font-size:14px;"><?= e($u['name']) ?></strong>
                            <small class="muted"><?= e($u['village']) ?> · <?= e($u['mobile']) ?></small>
                        </div>
                        <small class="muted"><?= e(gc_format_datetime($u['created_at'], false)) ?></small>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php include __DIR__ . '/footer.php'; ?>
