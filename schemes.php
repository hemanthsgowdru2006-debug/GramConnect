<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

$q = trim((string)($_GET['q'] ?? ''));

if ($q !== '') {
    $like = '%' . $q . '%';
    $st = $pdo->prepare(
        'SELECT * FROM schemes
         WHERE scheme_name LIKE ? OR description LIKE ? OR eligibility LIKE ?
         ORDER BY id DESC'
    );
    $st->execute([$like, $like, $like]);
    $rows = $st->fetchAll();
} else {
    $rows = $pdo->query('SELECT * FROM schemes ORDER BY id DESC')->fetchAll();
}

$pageTitle = t('schemes_title');
include __DIR__ . '/header.php';
?>

<div class="page-header">
    <div>
        <p class="eyebrow"><?= e(t('app_tagline')) ?></p>
        <h1><?= e(t('schemes_title')) ?></h1>
        <p><?= e(t('schemes_subtitle')) ?></p>
    </div>
</div>

<form method="get" action="schemes.php" class="filter-bar">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="<?= e(t('schemes_search_placeholder')) ?>" aria-label="<?= e(t('search')) ?>">
    <button type="submit" class="btn"><?= e(t('search')) ?></button>
    <?php if ($q !== ''): ?>
        <a href="schemes.php" class="btn btn-secondary"><?= e(t('clear')) ?></a>
    <?php endif; ?>
</form>

<div class="alert alert-info"><span><?= e(t('schemes_note')) ?></span></div>

<?php if (!$rows): ?>
    <div class="empty-state"><?= e($q !== '' ? t('no_results') : t('schemes_empty')) ?></div>
<?php else: ?>
    <div class="item-list">
        <?php foreach ($rows as $r): ?>
            <article class="item-card">
                <h3><?= e($r['scheme_name']) ?></h3>
                <p><?= nl2br(e($r['description'])) ?></p>
                <div class="elig-box">
                    <strong><?= e(t('schemes_eligibility')) ?>:</strong> <?= nl2br(e($r['eligibility'])) ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/footer.php'; ?>
