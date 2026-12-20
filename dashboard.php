<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

$userId = (int)$_SESSION['user_id'];
$hasAvatar = gc_has_column($pdo, 'users', 'avatar');
$hasRemarks = gc_has_column($pdo, 'complaints', 'admin_remarks');

$userCols = 'id, name, email, village, mobile, created_at' . ($hasAvatar ? ', avatar' : '');
$st = $pdo->prepare("SELECT {$userCols} FROM users WHERE id = ? LIMIT 1");
$st->execute([$userId]);
$user = $st->fetch();
if (!$user) {
    gc_destroy_session_completely();
    gc_redirect('login.php');
}
$_SESSION['name'] = (string)$user['name'];

// Complaint counts scoped strictly to this citizen
$counts = ['total' => 0, 'Pending' => 0, 'In Progress' => 0, 'Resolved' => 0, 'Rejected' => 0];
$cst = $pdo->prepare('SELECT status, COUNT(*) AS cnt FROM complaints WHERE user_id = ? GROUP BY status');
$cst->execute([$userId]);
foreach ($cst->fetchAll() as $row) {
    $stName = (string)$row['status'];
    $c = (int)$row['cnt'];
    $counts['total'] += $c;
    if (isset($counts[$stName])) {
        $counts[$stName] = $c;
    }
}

$compCols = 'id, ticket_no, complaint_type, description, status, created_at' . ($hasRemarks ? ', admin_remarks' : '');
$rst = $pdo->prepare("SELECT {$compCols} FROM complaints WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 6");
$rst->execute([$userId]);
$recentComplaints = $rst->fetchAll();

$latestAnnouncements = $pdo->query(
    'SELECT id, title, message, created_at FROM announcements ORDER BY created_at DESC, id DESC LIMIT 3'
)->fetchAll();

$availableSchemes = $pdo->query(
    'SELECT id, scheme_name, eligibility FROM schemes ORDER BY id DESC LIMIT 3'
)->fetchAll();

$notifications = gc_get_user_notifications($pdo, $userId, 5);
$unreadCount = gc_count_unread_user_notifications($pdo, $userId);

$pageTitle = t('nav_dashboard');
include __DIR__ . '/header.php';
?>

<section class="welcome-banner">
    <div class="welcome-user">
        <?= gc_render_avatar((string)$user['name'], $user['avatar'] ?? null, 'avatar-md') ?>
        <div>
            <p class="eyebrow"><?= e(t('role_citizen')) ?> · <?= e($user['village']) ?></p>
            <h1><?= e(t('dash_welcome', ['name' => $user['name']])) ?></h1>
            <p><?= e(t('dash_subtitle')) ?></p>
        </div>
    </div>
    <div class="btn-group">
        <a class="btn btn-accent" href="complaint.php"><?= e(t('nav_submit_complaint')) ?></a>
        <a class="btn btn-secondary" href="profile.php"><?= e(t('nav_profile')) ?></a>
    </div>
</section>

<section class="stats-grid">
    <div class="stat-card">
        <span class="stat-value"><?= $counts['total'] ?></span>
        <span class="stat-label"><?= e(t('dash_stat_total')) ?></span>
    </div>
    <div class="stat-card stat-pending">
        <span class="stat-value"><?= $counts['Pending'] ?></span>
        <span class="stat-label"><?= e(t('dash_stat_pending')) ?></span>
    </div>
    <div class="stat-card stat-progress">
        <span class="stat-value"><?= $counts['In Progress'] ?></span>
        <span class="stat-label"><?= e(t('dash_stat_progress')) ?></span>
    </div>
    <div class="stat-card stat-resolved">
        <span class="stat-value"><?= $counts['Resolved'] ?></span>
        <span class="stat-label"><?= e(t('dash_stat_resolved')) ?></span>
    </div>
</section>

<section aria-labelledby="quick-actions-heading">
    <h2 id="quick-actions-heading" style="margin-bottom:12px;"><?= e(t('dash_quick_actions')) ?></h2>
    <div class="grid">
        <a class="card" href="complaint.php">
            <span class="card-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
            </span>
            <h3><?= e(t('nav_submit_complaint')) ?></h3>
            <p><?= e(t('home_service_complaint_desc')) ?></p>
        </a>
        <a class="card" href="track.php">
            <span class="card-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            </span>
            <h3><?= e(t('nav_track_complaint')) ?></h3>
            <p><?= e(t('home_service_track_desc')) ?></p>
        </a>
        <a class="card" href="schemes.php">
            <span class="card-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/></svg>
            </span>
            <h3><?= e(t('nav_schemes')) ?></h3>
            <p><?= e(t('home_service_schemes_desc')) ?></p>
        </a>
        <a class="card" href="scanner.php">
            <span class="card-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="5" height="5" x="3" y="3" rx="1"/><rect width="5" height="5" x="16" y="3" rx="1"/><rect width="5" height="5" x="3" y="16" rx="1"/><path d="M21 16h-3a2 2 0 0 0-2 2v3"/></svg>
            </span>
            <h3><?= e(t('nav_scanner')) ?></h3>
            <p><?= e(t('home_service_qr_desc')) ?></p>
        </a>
    </div>
</section>

<div class="grid-asymmetric">
    <section class="panel">
        <div class="section-head">
            <h2><?= e(t('dash_recent_complaints')) ?></h2>
            <a class="btn btn-secondary btn-sm" href="profile.php#complaints"><?= e(t('home_view_all')) ?></a>
        </div>
        <?php if (!$recentComplaints): ?>
            <div class="empty-state">
                <p style="margin-top:0;"><?= e(t('dash_no_complaints')) ?></p>
                <a class="btn btn-accent btn-sm" href="complaint.php"><?= e(t('dash_file_first')) ?></a>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th><?= e(t('complaint_ticket_no')) ?></th>
                            <th><?= e(t('complaint_category')) ?></th>
                            <th><?= e(t('date')) ?></th>
                            <th><?= e(t('status')) ?></th>
                            <th><?= e(t('actions')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($recentComplaints as $r): ?>
                        <tr>
                            <td><span class="ticket-code"><?= e($r['ticket_no']) ?></span></td>
                            <td>
                                <strong><?= e(gc_category_label((string)$r['complaint_type'])) ?></strong>
                                <?php if (!empty($r['admin_remarks'])): ?>
                                    <div class="small muted" style="margin-top:4px;"><?= e(gc_substr((string)$r['admin_remarks'], 0, 80)) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="small"><?= e(gc_format_datetime($r['created_at'], false)) ?></td>
                            <td><span class="badge <?= e(gc_status_badge_class((string)$r['status'])) ?>"><?= e(gc_status_label((string)$r['status'])) ?></span></td>
                            <td><a class="btn btn-secondary btn-sm" href="track.php?ticket=<?= e(rawurlencode((string)$r['ticket_no'])) ?>"><?= e(t('complaint_view_track')) ?></a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="panel">
        <div class="section-head">
            <h2><?= e(t('dash_notifications')) ?></h2>
            <?php if ($unreadCount > 0): ?>
                <form method="post" action="notifications_action.php" class="inline-form">
                    <?= gc_csrf_field() ?>
                    <input type="hidden" name="scope" value="citizen">
                    <input type="hidden" name="next" value="dashboard.php">
                    <button type="submit" class="btn btn-secondary btn-sm"><?= e(t('nav_mark_all_read')) ?></button>
                </form>
            <?php endif; ?>
        </div>
        <?php if (!$notifications): ?>
            <div class="empty-state"><?= e(t('dash_no_notifications')) ?></div>
        <?php else: ?>
            <?php foreach ($notifications as $n): ?>
                <div class="notif-item<?= empty($n['is_read']) ? ' unread' : '' ?>">
                    <strong><?= e($n['title_text']) ?></strong>
                    <p><?= e($n['message_text']) ?></p>
                    <small><?= e(gc_format_datetime($n['created_at'])) ?></small>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
</div>

<div class="grid-2">
    <section class="panel">
        <div class="section-head">
            <h2><?= e(t('dash_latest_announcements')) ?></h2>
            <a class="btn btn-secondary btn-sm" href="announcements.php"><?= e(t('home_view_all')) ?></a>
        </div>
        <?php if (!$latestAnnouncements): ?>
            <div class="empty-state"><?= e(t('announcements_empty')) ?></div>
        <?php else: ?>
            <div class="item-list">
                <?php foreach ($latestAnnouncements as $a): ?>
                    <article class="item-card" style="padding:14px 16px;">
                        <h3 style="font-size:15px;margin-bottom:4px;"><?= e($a['title']) ?></h3>
                        <p class="small"><?= e(gc_substr((string)$a['message'], 0, 120)) ?><?= gc_strlen((string)$a['message']) > 120 ? '…' : '' ?></p>
                        <div class="item-meta"><span><?= e(gc_format_datetime($a['created_at'], false)) ?></span></div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="panel">
        <div class="section-head">
            <h2><?= e(t('dash_available_schemes')) ?></h2>
            <a class="btn btn-secondary btn-sm" href="schemes.php"><?= e(t('home_view_all')) ?></a>
        </div>
        <?php if (!$availableSchemes): ?>
            <div class="empty-state"><?= e(t('schemes_empty')) ?></div>
        <?php else: ?>
            <div class="item-list">
                <?php foreach ($availableSchemes as $s): ?>
                    <article class="item-card" style="padding:14px 16px;">
                        <h3 style="font-size:15px;margin-bottom:4px;"><?= e($s['scheme_name']) ?></h3>
                        <p class="small muted"><?= e(gc_substr((string)$s['eligibility'], 0, 120)) ?><?= gc_strlen((string)$s['eligibility']) > 120 ? '…' : '' ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php include __DIR__ . '/footer.php'; ?>
