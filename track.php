<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

$ticket = strtoupper(trim((string)($_GET['ticket'] ?? '')));
$complaint = null;
$history = [];
$error = '';
$canViewFull = false;

$hasRemarks = gc_has_column($pdo, 'complaints', 'admin_remarks');
$hasUpdated = gc_has_column($pdo, 'complaints', 'updated_at');

if ($ticket !== '') {
    if (!preg_match('/^[A-Z0-9\-]{6,30}$/', $ticket)) {
        $error = t('track_err_format');
    } else {
        try {
            $cols = 'c.id, c.user_id, c.ticket_no, c.complaint_type, c.description, c.status, c.created_at, u.name AS citizen_name, u.village, u.mobile';
            if ($hasRemarks) $cols .= ', c.admin_remarks';
            if ($hasUpdated) $cols .= ', c.updated_at';

            $st = $pdo->prepare(
                "SELECT {$cols} FROM complaints c JOIN users u ON u.id = c.user_id WHERE c.ticket_no = ? LIMIT 1"
            );
            $st->execute([$ticket]);
            $found = $st->fetch();

            if (!$found) {
                $error = t('complaint_err_not_found');
            } else {
                $complaint = $found;
                $isAdmin = !empty($_SESSION['admin_id']);
                $isOwner = !empty($_SESSION['user_id']) && (int)$_SESSION['user_id'] === (int)$found['user_id'];
                $canViewFull = $isAdmin || $isOwner;

                if (gc_has_table($pdo, 'complaint_history')) {
                    $hst = $pdo->prepare(
                        'SELECT old_status, new_status, remarks, changed_by_role, created_at
                         FROM complaint_history
                         WHERE complaint_id = ?
                         ORDER BY created_at DESC, id DESC'
                    );
                    $hst->execute([(int)$found['id']]);
                    $history = $hst->fetchAll();
                }
            }
        } catch (Throwable $e) {
            error_log('track.php error: ' . $e->getMessage());
            $error = t('unexpected_error');
        }
    }
}

$pageTitle = t('track_title');
include __DIR__ . '/header.php';
?>

<div class="page-header">
    <div>
        <p class="eyebrow"><?= e(t('app_tagline')) ?></p>
        <h1><?= e(t('track_title')) ?></h1>
        <p><?= e(t('track_subtitle')) ?></p>
    </div>
    <?php if ($complaint): ?>
        <button type="button" class="btn btn-secondary no-print" data-print><?= e(t('print')) ?></button>
    <?php endif; ?>
</div>

<form method="get" action="track.php" class="filter-bar no-print">
    <label for="ticket" class="skip-link"><?= e(t('track_input_label')) ?></label>
    <input id="ticket" type="text" name="ticket" value="<?= e($ticket) ?>" placeholder="<?= e(t('track_input_placeholder')) ?>" required maxlength="30">
    <button type="submit" class="btn btn-accent"><?= e(t('track_btn')) ?></button>
    <?php if ($ticket !== ''): ?>
        <a href="track.php" class="btn btn-secondary"><?= e(t('clear')) ?></a>
    <?php endif; ?>
</form>

<?php if ($error !== ''): ?>
    <div class="alert alert-error" role="alert"><span><?= e($error) ?></span></div>
<?php endif; ?>

<?php if ($complaint): ?>
    <section class="panel">
        <div class="section-head">
            <div>
                <span class="ticket-code" style="font-size:15px;"><?= e($complaint['ticket_no']) ?></span>
                <h2 style="margin-top:8px;margin-bottom:0;"><?= e(gc_category_label((string)$complaint['complaint_type'])) ?></h2>
            </div>
            <span class="badge <?= e(gc_status_badge_class((string)$complaint['status'])) ?>" style="font-size:14px;padding:6px 14px;">
                <?= e(gc_status_label((string)$complaint['status'])) ?>
            </span>
        </div>

        <div class="grid-2" style="margin-top:16px;margin-bottom:12px;">
            <div>
                <div class="profile-meta" style="margin-top:0;padding-top:0;border-top:0;">
                    <div class="profile-meta-row">
                        <span><?= e(t('complaint_created_at')) ?></span>
                        <strong><?= e(gc_format_datetime($complaint['created_at'])) ?></strong>
                    </div>
                    <?php if ($hasUpdated && !empty($complaint['updated_at'])): ?>
                        <div class="profile-meta-row">
                            <span><?= e(t('complaint_updated_at')) ?></span>
                            <strong><?= e(gc_format_datetime($complaint['updated_at'])) ?></strong>
                        </div>
                    <?php endif; ?>
                    <div class="profile-meta-row">
                        <span><?= e(t('field_village')) ?></span>
                        <strong><?= e($complaint['village']) ?></strong>
                    </div>
                    <?php if ($canViewFull): ?>
                        <div class="profile-meta-row">
                            <span><?= e(t('admin_citizen_col')) ?></span>
                            <strong><?= e($complaint['citizen_name']) ?></strong>
                        </div>
                        <div class="profile-meta-row">
                            <span><?= e(t('field_mobile')) ?></span>
                            <strong><?= e($complaint['mobile']) ?></strong>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <div>
                <h3 style="margin-bottom:6px;"><?= e(t('complaint_admin_remarks')) ?></h3>
                <div class="elig-box" style="margin-top:0;">
                    <?php if (!empty($complaint['admin_remarks'])): ?>
                        <?= nl2br(e($complaint['admin_remarks'])) ?>
                    <?php else: ?>
                        <span class="muted"><?= e(t('complaint_no_remarks')) ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if ($canViewFull): ?>
            <div style="margin-top:14px;padding-top:14px;border-top:1px solid var(--line);">
                <h3 style="margin-bottom:6px;"><?= e(t('details')) ?></h3>
                <p style="margin:0;"><?= nl2br(e($complaint['description'])) ?></p>
            </div>
        <?php else: ?>
            <div class="alert alert-info" style="margin-top:14px;margin-bottom:0;">
                <span><?= e(t('track_privacy_note')) ?></span>
            </div>
        <?php endif; ?>
    </section>

    <?php if ($history): ?>
        <section class="panel">
            <h2><?= e(t('complaint_status_timeline')) ?></h2>
            <ul class="timeline">
                <?php foreach ($history as $h): ?>
                    <li>
                        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                            <span class="badge <?= e(gc_status_badge_class((string)$h['new_status'])) ?>"><?= e(gc_status_label((string)$h['new_status'])) ?></span>
                            <small class="muted"><?= e(gc_format_datetime($h['created_at'])) ?></small>
                        </div>
                        <?php if (!empty($h['remarks'])): ?>
                            <p class="small" style="margin:5px 0 0;"><?= e($h['remarks']) ?></p>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>
<?php else: ?>
    <section class="panel">
        <p class="muted" style="margin:0;"><?= e(t('track_privacy_note')) ?></p>
    </section>
<?php endif; ?>

<?php include __DIR__ . '/footer.php'; ?>
