<?php
declare(strict_types=1);

require_once __DIR__ . '/admin_auth.php';

$adminId = (int)$_SESSION['admin_id'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!gc_verify_csrf()) {
        gc_flash('error', t('csrf_error'));
        gc_redirect('admin_announcements.php');
    }

    $action = (string)($_POST['action'] ?? '');
    $id = (int)($_POST['id'] ?? 0);

    try {
        if ($action === 'delete' && $id > 0) {
            $pdo->prepare('DELETE FROM announcements WHERE id = ?')->execute([$id]);
            gc_log_admin_activity($pdo, $adminId, 'announcement_delete', 'announcement', $id, "Deleted announcement #{$id}");
            gc_flash('success', t('admin_notice_deleted'));
            gc_redirect('admin_announcements.php');
        }

        $title = trim((string)($_POST['title'] ?? ''));
        $body = trim((string)($_POST['message'] ?? ''));

        if ($title === '' || $body === '' || gc_strlen($title) > 180) {
            $error = t('err_fill_all_fields');
        } elseif ($action === 'edit' && $id > 0) {
            $pdo->prepare('UPDATE announcements SET title = ?, message = ? WHERE id = ?')
                ->execute([$title, $body, $id]);
            gc_log_admin_activity($pdo, $adminId, 'announcement_update', 'announcement', $id, "Updated notice: {$title}");
            gc_flash('success', t('admin_notice_updated'));
            gc_redirect('admin_announcements.php');
        } elseif ($action === 'add') {
            $pdo->prepare('INSERT INTO announcements (title, message) VALUES (?, ?)')
                ->execute([$title, $body]);
            $newId = (int)$pdo->lastInsertId();
            gc_log_admin_activity($pdo, $adminId, 'announcement_add', 'announcement', $newId, "Published notice: {$title}");
            gc_notify_all_users(
                $pdo,
                'announcement_new',
                'notif_announcement_new_title',
                t('notif_announcement_new_title'),
                $title,
                'announcements.php'
            );
            gc_flash('success', t('admin_notice_added'));
            gc_redirect('admin_announcements.php');
        }
    } catch (Throwable $e) {
        error_log('admin_announcements error: ' . $e->getMessage());
        $error = t('unexpected_error');
    }
}

$edit = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    if ($editId > 0) {
        $st = $pdo->prepare('SELECT * FROM announcements WHERE id = ? LIMIT 1');
        $st->execute([$editId]);
        $edit = $st->fetch() ?: null;
    }
}

$q = trim((string)($_GET['q'] ?? ''));
if ($q !== '') {
    $like = '%' . $q . '%';
    $st = $pdo->prepare('SELECT * FROM announcements WHERE title LIKE ? OR message LIKE ? ORDER BY created_at DESC, id DESC');
    $st->execute([$like, $like]);
    $rows = $st->fetchAll();
} else {
    $rows = $pdo->query('SELECT * FROM announcements ORDER BY created_at DESC, id DESC')->fetchAll();
}

$pageTitle = t('admin_notices_title');
include __DIR__ . '/header.php';
?>

<div class="page-header">
    <div>
        <p class="eyebrow"><?= e(t('admin_eyebrow')) ?></p>
        <h1><?= e(t('admin_notices_title')) ?></h1>
        <p><?= e(t('admin_notices_subtitle')) ?></p>
    </div>
    <a class="btn btn-secondary" href="admin.php"><?= e(t('nav_admin_dashboard')) ?></a>
</div>

<?php if ($error !== ''): ?>
    <div class="alert alert-error" role="alert"><span><?= e($error) ?></span></div>
<?php endif; ?>

<section class="panel">
    <h2><?= e($edit ? t('admin_notice_edit') : t('admin_notice_add')) ?></h2>
    <form method="post" action="admin_announcements.php">
        <?= gc_csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
        <input type="hidden" name="action" value="<?= $edit ? 'edit' : 'add' ?>">
        <div class="form-group">
            <label for="notice_title"><?= e(t('admin_notice_title')) ?></label>
            <input id="notice_title" type="text" name="title" maxlength="180" value="<?= e($edit['title'] ?? '') ?>" required>
        </div>
        <div class="form-group">
            <label for="notice_body"><?= e(t('admin_notice_body')) ?></label>
            <textarea id="notice_body" name="message" required><?= e($edit['message'] ?? '') ?></textarea>
        </div>
        <div class="btn-group">
            <button type="submit" class="btn btn-accent"><?= e(t('admin_notice_save')) ?></button>
            <?php if ($edit): ?>
                <a class="btn btn-secondary" href="admin_announcements.php"><?= e(t('cancel')) ?></a>
            <?php endif; ?>
        </div>
    </form>
</section>

<form method="get" action="admin_announcements.php" class="filter-bar">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="<?= e(t('announcements_search_placeholder')) ?>" aria-label="<?= e(t('search')) ?>">
    <button type="submit" class="btn"><?= e(t('search')) ?></button>
    <?php if ($q !== ''): ?>
        <a href="admin_announcements.php" class="btn btn-secondary"><?= e(t('clear')) ?></a>
    <?php endif; ?>
</form>

<section class="panel">
    <h2><?= e(t('admin_notice_published')) ?> (<?= count($rows) ?>)</h2>
    <?php if (!$rows): ?>
        <div class="empty-state"><?= e(t('no_results')) ?></div>
    <?php else: ?>
        <div class="item-list">
            <?php foreach ($rows as $r): ?>
                <article class="item-card">
                    <h3><?= e($r['title']) ?></h3>
                    <p><?= nl2br(e($r['message'])) ?></p>
                    <div class="item-meta">
                        <span><?= e(t('announcements_posted_on')) ?>: <?= e(gc_format_datetime($r['created_at'])) ?></span>
                        <div class="btn-group">
                            <a class="btn btn-secondary btn-sm" href="admin_announcements.php?edit=<?= (int)$r['id'] ?>"><?= e(t('edit')) ?></a>
                            <form method="post" action="admin_announcements.php" class="inline-form" data-confirm="<?= e(t('admin_notice_confirm_delete')) ?>">
                                <?= gc_csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                <input type="hidden" name="action" value="delete">
                                <button type="submit" class="btn btn-danger btn-sm"><?= e(t('delete')) ?></button>
                            </form>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php include __DIR__ . '/footer.php'; ?>
