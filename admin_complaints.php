<?php
declare(strict_types=1);

require_once __DIR__ . '/admin_auth.php';

$adminId = (int)$_SESSION['admin_id'];
$statuses = gc_complaint_statuses();
$categories = gc_complaint_categories();
$hasRemarks = gc_has_column($pdo, 'complaints', 'admin_remarks');
$hasResolvedAt = gc_has_column($pdo, 'complaints', 'resolved_at');
$hasHistory = gc_has_table($pdo, 'complaint_history');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!gc_verify_csrf()) {
        gc_flash('error', t('csrf_error'));
        gc_redirect('admin_complaints.php');
    }

    $id = (int)($_POST['id'] ?? 0);
    $newStatus = (string)($_POST['status'] ?? '');
    $remarks = trim((string)($_POST['admin_remarks'] ?? ''));
    if (gc_strlen($remarks) > 2000) {
        $remarks = gc_substr($remarks, 0, 2000);
    }

    $returnQuery = trim((string)($_POST['return_query'] ?? ''));
    $redirectUrl = 'admin_complaints.php' . ($returnQuery !== '' ? '?' . $returnQuery : '');

    if ($id <= 0 || !in_array($newStatus, $statuses, true)) {
        gc_flash('error', t('unexpected_error'));
        gc_redirect($redirectUrl);
    }

    try {
        $st = $pdo->prepare('SELECT id, user_id, ticket_no, status FROM complaints WHERE id = ? LIMIT 1');
        $st->execute([$id]);
        $existing = $st->fetch();

        if (!$existing) {
            gc_flash('error', t('complaint_err_not_found'));
            gc_redirect($redirectUrl);
        }

        $oldStatus = (string)$existing['status'];
        if (!gc_is_valid_status_transition($oldStatus, $newStatus)) {
            gc_flash('error', t('admin_status_invalid_transition', [
                'from' => gc_status_label($oldStatus),
                'to' => gc_status_label($newStatus),
            ]));
            gc_redirect($redirectUrl);
        }

        $sets = ['status = ?'];
        $params = [$newStatus];
        if ($hasRemarks) {
            $sets[] = 'admin_remarks = ?';
            $params[] = $remarks !== '' ? $remarks : null;
        }
        if ($hasResolvedAt && $newStatus === 'Resolved') {
            $sets[] = 'resolved_at = CURRENT_TIMESTAMP';
        } elseif ($hasResolvedAt && $newStatus !== 'Resolved') {
            $sets[] = 'resolved_at = NULL';
        }
        $params[] = $id;

        $pdo->prepare('UPDATE complaints SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($params);

        if ($hasHistory) {
            $pdo->prepare(
                'INSERT INTO complaint_history (complaint_id, old_status, new_status, remarks, changed_by_admin_id, changed_by_role)
                 VALUES (?, ?, ?, ?, ?, ?)'
            )->execute([$id, $oldStatus, $newStatus, $remarks !== '' ? $remarks : null, $adminId, 'admin']);
        }

        gc_notify_user(
            $pdo,
            (int)$existing['user_id'],
            'complaint_updated',
            'notif_complaint_updated_title',
            t('notif_complaint_updated_title'),
            t('notif_complaint_updated_msg', [
                'ticket' => (string)$existing['ticket_no'],
                'status' => gc_status_label($newStatus),
            ]) . ($remarks !== '' ? ' ' . $remarks : ''),
            'track.php?ticket=' . rawurlencode((string)$existing['ticket_no'])
        );

        gc_log_admin_activity(
            $pdo,
            $adminId,
            'complaint_status_update',
            'complaint',
            $id,
            "Ticket {$existing['ticket_no']}: {$oldStatus} -> {$newStatus}"
        );

        gc_flash('success', t('admin_status_updated', [
            'ticket' => (string)$existing['ticket_no'],
            'status' => gc_status_label($newStatus),
        ]));
    } catch (Throwable $e) {
        error_log('admin_complaints update error: ' . $e->getMessage());
        gc_flash('error', t('unexpected_error'));
    }
    gc_redirect($redirectUrl);
}

// Filters
$q = trim((string)($_GET['q'] ?? ''));
$filterStatus = (string)($_GET['status'] ?? '');
$filterCategory = (string)($_GET['category'] ?? '');

$where = [];
$params = [];
if ($q !== '') {
    $like = '%' . $q . '%';
    $where[] = '(c.ticket_no LIKE ? OR u.name LIKE ? OR u.mobile LIKE ? OR u.village LIKE ? OR c.description LIKE ?)';
    array_push($params, $like, $like, $like, $like, $like);
}
if (in_array($filterStatus, $statuses, true)) {
    $where[] = 'c.status = ?';
    $params[] = $filterStatus;
}
if (in_array($filterCategory, $categories, true)) {
    $where[] = 'c.complaint_type = ?';
    $params[] = $filterCategory;
}

$cols = 'c.id, c.ticket_no, c.complaint_type, c.description, c.status, c.created_at, u.name, u.mobile, u.village';
if ($hasRemarks) $cols .= ', c.admin_remarks';

$sql = "SELECT {$cols} FROM complaints c JOIN users u ON u.id = c.user_id";
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY c.created_at DESC, c.id DESC';

$st = $pdo->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll();

$returnQs = http_build_query(array_filter([
    'q' => $q,
    'status' => $filterStatus,
    'category' => $filterCategory,
], static fn($v) => $v !== ''));

$pageTitle = t('admin_complaints_title');
include __DIR__ . '/header.php';
?>

<div class="page-header">
    <div>
        <p class="eyebrow"><?= e(t('admin_eyebrow')) ?></p>
        <h1><?= e(t('admin_complaints_title')) ?></h1>
        <p><?= e(t('admin_complaints_subtitle')) ?></p>
    </div>
    <a class="btn btn-secondary" href="admin.php"><?= e(t('nav_admin_dashboard')) ?></a>
</div>

<form method="get" action="admin_complaints.php" class="filter-bar">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="<?= e(t('admin_filter_search')) ?>" aria-label="<?= e(t('search')) ?>">
    <select name="status" aria-label="<?= e(t('status')) ?>">
        <option value=""><?= e(t('admin_filter_status')) ?></option>
        <?php foreach ($statuses as $s): ?>
            <option value="<?= e($s) ?>" <?= $filterStatus === $s ? 'selected' : '' ?>><?= e(gc_status_label($s)) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="category" aria-label="<?= e(t('complaint_category')) ?>">
        <option value=""><?= e(t('admin_filter_category')) ?></option>
        <?php foreach ($categories as $cat): ?>
            <option value="<?= e($cat) ?>" <?= $filterCategory === $cat ? 'selected' : '' ?>><?= e(gc_category_label($cat)) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn"><?= e(t('filter')) ?></button>
    <?php if ($q !== '' || $filterStatus !== '' || $filterCategory !== ''): ?>
        <a class="btn btn-secondary" href="admin_complaints.php"><?= e(t('clear')) ?></a>
    <?php endif; ?>
</form>

<section class="panel">
    <?php if (!$rows): ?>
        <div class="empty-state"><?= e(t('no_results')) ?></div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th><?= e(t('complaint_ticket_no')) ?></th>
                        <th><?= e(t('admin_citizen_col')) ?></th>
                        <th><?= e(t('admin_issue_col')) ?></th>
                        <th><?= e(t('status')) ?></th>
                        <th><?= e(t('admin_update_col')) ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $r): ?>
                    <?php $nextAllowed = gc_allowed_status_transitions((string)$r['status']); ?>
                    <tr>
                        <td>
                            <a href="track.php?ticket=<?= e(rawurlencode((string)$r['ticket_no'])) ?>"><span class="ticket-code"><?= e($r['ticket_no']) ?></span></a>
                            <div class="small muted" style="margin-top:4px;"><?= e(gc_format_datetime($r['created_at'])) ?></div>
                        </td>
                        <td>
                            <strong><?= e($r['name']) ?></strong>
                            <div class="small muted"><?= e($r['mobile']) ?></div>
                            <div class="small muted"><?= e($r['village']) ?></div>
                        </td>
                        <td style="max-width:300px;">
                            <strong><?= e(gc_category_label((string)$r['complaint_type'])) ?></strong>
                            <p class="small" style="margin:4px 0 0;"><?= nl2br(e($r['description'])) ?></p>
                            <?php if (!empty($r['admin_remarks'])): ?>
                                <div class="elig-box small" style="margin-top:6px;">
                                    <strong><?= e(t('admin_remarks_label')) ?>:</strong> <?= nl2br(e($r['admin_remarks'])) ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge <?= e(gc_status_badge_class((string)$r['status'])) ?>"><?= e(gc_status_label((string)$r['status'])) ?></span>
                        </td>
                        <td>
                            <form method="post" action="admin_complaints.php" class="complaint-update-form">
                                <?= gc_csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                <input type="hidden" name="return_query" value="<?= e($returnQs) ?>">
                                <select name="status" aria-label="<?= e(t('status')) ?>">
                                    <?php foreach ($nextAllowed as $v): ?>
                                        <option value="<?= e($v) ?>" <?= $r['status'] === $v ? 'selected' : '' ?>><?= e(gc_status_label($v)) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if ($hasRemarks): ?>
                                    <textarea name="admin_remarks" maxlength="2000" placeholder="<?= e(t('admin_remarks_placeholder')) ?>"><?= e($r['admin_remarks'] ?? '') ?></textarea>
                                <?php endif; ?>
                                <button type="submit" class="btn btn-sm"><?= e(t('save')) ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php include __DIR__ . '/footer.php'; ?>
