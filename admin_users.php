<?php
declare(strict_types=1);

require_once __DIR__ . '/admin_auth.php';

$q = trim((string)($_GET['q'] ?? ''));
$hasAvatar = gc_has_column($pdo, 'users', 'avatar');

$cols = 'u.id, u.name, u.mobile, u.email, u.village, u.created_at, COUNT(c.id) AS complaint_count';
if ($hasAvatar) $cols .= ', u.avatar';

$sql = "SELECT {$cols} FROM users u LEFT JOIN complaints c ON c.user_id = u.id";
$params = [];
if ($q !== '') {
    $like = '%' . $q . '%';
    $sql .= ' WHERE (u.name LIKE ? OR u.mobile LIKE ? OR u.email LIKE ? OR u.village LIKE ?)';
    $params = [$like, $like, $like, $like];
}
$sql .= ' GROUP BY u.id ORDER BY u.created_at DESC, u.id DESC';

$st = $pdo->prepare($sql);
$st->execute($params);
$users = $st->fetchAll();

$pageTitle = t('admin_users_title');
include __DIR__ . '/header.php';
?>

<div class="page-header">
    <div>
        <p class="eyebrow"><?= e(t('admin_eyebrow')) ?></p>
        <h1><?= e(t('admin_users_title')) ?></h1>
        <p><?= e(t('admin_users_subtitle')) ?></p>
    </div>
    <a class="btn btn-secondary" href="admin.php"><?= e(t('nav_admin_dashboard')) ?></a>
</div>

<form method="get" action="admin_users.php" class="filter-bar">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="<?= e(t('admin_users_search')) ?>" aria-label="<?= e(t('search')) ?>">
    <button type="submit" class="btn"><?= e(t('search')) ?></button>
    <?php if ($q !== ''): ?>
        <a href="admin_users.php" class="btn btn-secondary"><?= e(t('clear')) ?></a>
    <?php endif; ?>
</form>

<section class="panel">
    <?php if (!$users): ?>
        <div class="empty-state"><?= e(t('no_results')) ?></div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th><?= e(t('field_name')) ?></th>
                        <th><?= e(t('field_mobile')) ?></th>
                        <th><?= e(t('field_email')) ?></th>
                        <th><?= e(t('field_village')) ?></th>
                        <th><?= e(t('admin_users_complaints_count')) ?></th>
                        <th><?= e(t('admin_users_joined')) ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td>
                            <div style="display:flex;align-items:center;gap:10px;">
                                <?= gc_render_avatar((string)$u['name'], $u['avatar'] ?? null, 'avatar-sm') ?>
                                <strong><?= e($u['name']) ?></strong>
                            </div>
                        </td>
                        <td><?= e($u['mobile']) ?></td>
                        <td><?= e($u['email']) ?></td>
                        <td><?= e($u['village']) ?></td>
                        <td>
                            <?php if ((int)$u['complaint_count'] > 0): ?>
                                <a class="badge badge-progress" href="admin_complaints.php?q=<?= e(rawurlencode((string)$u['mobile'])) ?>">
                                    <?= (int)$u['complaint_count'] ?>
                                </a>
                            <?php else: ?>
                                <span class="badge badge-neutral">0</span>
                            <?php endif; ?>
                        </td>
                        <td class="small"><?= e(gc_format_datetime($u['created_at'], false)) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php include __DIR__ . '/footer.php'; ?>
