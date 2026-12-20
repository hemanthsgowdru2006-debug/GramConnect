<?php
declare(strict_types=1);

require_once __DIR__ . '/admin_auth.php';

$adminId = (int)$_SESSION['admin_id'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!gc_verify_csrf()) {
        gc_flash('error', t('csrf_error'));
        gc_redirect('admin_schemes.php');
    }

    $action = (string)($_POST['action'] ?? '');
    $id = (int)($_POST['id'] ?? 0);

    try {
        if ($action === 'delete' && $id > 0) {
            $pdo->prepare('DELETE FROM schemes WHERE id = ?')->execute([$id]);
            gc_log_admin_activity($pdo, $adminId, 'scheme_delete', 'scheme', $id, "Deleted scheme #{$id}");
            gc_flash('success', t('admin_scheme_deleted'));
            gc_redirect('admin_schemes.php');
        }

        $name = trim((string)($_POST['scheme_name'] ?? ''));
        $desc = trim((string)($_POST['description'] ?? ''));
        $elig = trim((string)($_POST['eligibility'] ?? ''));

        if ($name === '' || $desc === '' || $elig === '' || gc_strlen($name) > 180) {
            $error = t('err_fill_all_fields');
        } elseif ($action === 'edit' && $id > 0) {
            $pdo->prepare('UPDATE schemes SET scheme_name = ?, description = ?, eligibility = ? WHERE id = ?')
                ->execute([$name, $desc, $elig, $id]);
            gc_log_admin_activity($pdo, $adminId, 'scheme_update', 'scheme', $id, "Updated scheme: {$name}");
            gc_flash('success', t('admin_scheme_updated'));
            gc_redirect('admin_schemes.php');
        } elseif ($action === 'add') {
            $pdo->prepare('INSERT INTO schemes (scheme_name, description, eligibility) VALUES (?, ?, ?)')
                ->execute([$name, $desc, $elig]);
            $newId = (int)$pdo->lastInsertId();
            gc_log_admin_activity($pdo, $adminId, 'scheme_add', 'scheme', $newId, "Added scheme: {$name}");
            gc_flash('success', t('admin_scheme_added'));
            gc_redirect('admin_schemes.php');
        }
    } catch (Throwable $e) {
        error_log('admin_schemes error: ' . $e->getMessage());
        $error = t('unexpected_error');
    }
}

$edit = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    if ($editId > 0) {
        $st = $pdo->prepare('SELECT * FROM schemes WHERE id = ? LIMIT 1');
        $st->execute([$editId]);
        $edit = $st->fetch() ?: null;
    }
}

$q = trim((string)($_GET['q'] ?? ''));
if ($q !== '') {
    $like = '%' . $q . '%';
    $st = $pdo->prepare('SELECT * FROM schemes WHERE scheme_name LIKE ? OR description LIKE ? OR eligibility LIKE ? ORDER BY id DESC');
    $st->execute([$like, $like, $like]);
    $rows = $st->fetchAll();
} else {
    $rows = $pdo->query('SELECT * FROM schemes ORDER BY id DESC')->fetchAll();
}

$pageTitle = t('admin_schemes_title');
include __DIR__ . '/header.php';
?>

<div class="page-header">
    <div>
        <p class="eyebrow"><?= e(t('admin_eyebrow')) ?></p>
        <h1><?= e(t('admin_schemes_title')) ?></h1>
        <p><?= e(t('admin_schemes_subtitle')) ?></p>
    </div>
    <a class="btn btn-secondary" href="admin.php"><?= e(t('nav_admin_dashboard')) ?></a>
</div>

<?php if ($error !== ''): ?>
    <div class="alert alert-error" role="alert"><span><?= e($error) ?></span></div>
<?php endif; ?>

<section class="panel">
    <h2><?= e($edit ? t('admin_scheme_edit') : t('admin_scheme_add')) ?></h2>
    <form method="post" action="admin_schemes.php">
        <?= gc_csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
        <input type="hidden" name="action" value="<?= $edit ? 'edit' : 'add' ?>">
        <div class="form-group">
            <label for="scheme_name"><?= e(t('admin_scheme_name')) ?></label>
            <input id="scheme_name" type="text" name="scheme_name" maxlength="180" value="<?= e($edit['scheme_name'] ?? '') ?>" required>
        </div>
        <div class="form-group">
            <label for="scheme_desc"><?= e(t('admin_scheme_desc')) ?></label>
            <textarea id="scheme_desc" name="description" required><?= e($edit['description'] ?? '') ?></textarea>
        </div>
        <div class="form-group">
            <label for="scheme_elig"><?= e(t('admin_scheme_elig')) ?></label>
            <textarea id="scheme_elig" name="eligibility" required><?= e($edit['eligibility'] ?? '') ?></textarea>
        </div>
        <div class="btn-group">
            <button type="submit" class="btn btn-accent"><?= e(t('admin_scheme_save')) ?></button>
            <?php if ($edit): ?>
                <a class="btn btn-secondary" href="admin_schemes.php"><?= e(t('cancel')) ?></a>
            <?php endif; ?>
        </div>
    </form>
</section>

<form method="get" action="admin_schemes.php" class="filter-bar">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="<?= e(t('schemes_search_placeholder')) ?>" aria-label="<?= e(t('search')) ?>">
    <button type="submit" class="btn"><?= e(t('search')) ?></button>
    <?php if ($q !== ''): ?>
        <a href="admin_schemes.php" class="btn btn-secondary"><?= e(t('clear')) ?></a>
    <?php endif; ?>
</form>

<section class="panel">
    <h2><?= e(t('admin_scheme_published')) ?> (<?= count($rows) ?>)</h2>
    <?php if (!$rows): ?>
        <div class="empty-state"><?= e(t('no_results')) ?></div>
    <?php else: ?>
        <div class="item-list">
            <?php foreach ($rows as $r): ?>
                <article class="item-card">
                    <h3><?= e($r['scheme_name']) ?></h3>
                    <p><?= nl2br(e($r['description'])) ?></p>
                    <div class="elig-box"><strong><?= e(t('schemes_eligibility')) ?>:</strong> <?= nl2br(e($r['eligibility'])) ?></div>
                    <div class="btn-group" style="margin-top:12px;">
                        <a class="btn btn-secondary btn-sm" href="admin_schemes.php?edit=<?= (int)$r['id'] ?>"><?= e(t('edit')) ?></a>
                        <form method="post" action="admin_schemes.php" class="inline-form" data-confirm="<?= e(t('admin_scheme_confirm_delete')) ?>">
                            <?= gc_csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <input type="hidden" name="action" value="delete">
                            <button type="submit" class="btn btn-danger btn-sm"><?= e(t('delete')) ?></button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php include __DIR__ . '/footer.php'; ?>
