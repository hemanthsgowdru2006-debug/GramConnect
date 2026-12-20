<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

$q = trim((string)($_GET['q'] ?? ''));

if ($q !== '') {
    $like = '%' . $q . '%';
    $st = $pdo->prepare(
        'SELECT * FROM announcements
         WHERE title LIKE ? OR message LIKE ?
         ORDER BY created_at DESC, id DESC'
    );
    $st->execute([$like, $like]);
    $rows = $st->fetchAll();
} else {
    $rows = $pdo->query('SELECT * FROM announcements ORDER BY created_at DESC, id DESC')->fetchAll();
}

$pageTitle = t('announcements_title');
include __DIR__ . '/header.php';
?>

<div class="page-header">
    <div>
        <p class="eyebrow"><?= e(t('app_tagline')) ?></p>
        <h1><?= e(t('announcements_title')) ?></h1>
        <p><?= e(t('announcements_subtitle')) ?></p>
    </div>
</div>

<form method="get" action="announcements.php" class="filter-bar">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="<?= e(t('announcements_search_placeholder')) ?>" aria-label="<?= e(t('search')) ?>">
    <button type="submit" class="btn"><?= e(t('search')) ?></button>
    <?php if ($q !== ''): ?>
        <a href="announcements.php" class="btn btn-secondary"><?= e(t('clear')) ?></a>
    <?php endif; ?>
</form>

<?php if (!$rows): ?>
    <div class="empty-state"><?= e($q !== '' ? t('no_results') : t('announcements_empty')) ?></div>
<?php else: ?>
    <div class="item-list">
        <?php foreach ($rows as $r): ?>
            <article class="item-card">
                <h3><?= e($r['title']) ?></h3>
                <p><?= nl2br(e($r['message'])) ?></p>
                <div class="item-meta">
                    <span><?= e(t('announcements_posted_on')) ?>: <strong><?= e(gc_format_datetime($r['created_at'])) ?></strong></span>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/footer.php'; ?>
