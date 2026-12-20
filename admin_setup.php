<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

$adminCount = 0;
try {
    $adminCount = (int)$pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn();
} catch (Throwable $e) {
    error_log('admin_setup count error: ' . $e->getMessage());
    $adminCount = 1; // Fail closed
}

if ($adminCount > 0) {
    $pageTitle = t('admin_setup_locked_title');
    include __DIR__ . '/header.php';
    ?>
    <div class="form-card" style="text-align:center;">
        <div class="card-icon" style="margin:0 auto 14px;">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
        </div>
        <h1><?= e(t('admin_setup_locked_title')) ?></h1>
        <p class="muted"><?= e(t('admin_setup_locked_desc')) ?></p>
        <a class="btn" href="admin_login.php" style="margin-top:12px;"><?= e(t('nav_admin_login')) ?></a>
    </div>
    <?php
    include __DIR__ . '/footer.php';
    exit;
}

$error = '';
$form = ['name' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['name'] = trim((string)($_POST['name'] ?? ''));
    $form['email'] = strtolower(trim((string)($_POST['email'] ?? '')));
    $pass = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');

    if (!gc_verify_csrf()) {
        $error = t('csrf_error');
    } elseif (gc_strlen($form['name']) < 2 || gc_strlen($form['name']) > 100) {
        $error = t('err_invalid_name');
    } elseif (!filter_var($form['email'], FILTER_VALIDATE_EMAIL) || gc_strlen($form['email']) > 150) {
        $error = t('err_invalid_email');
    } elseif (strlen($pass) < 10) {
        $error = t('err_password_short', ['min' => 10]);
    } elseif ($pass !== $confirm) {
        $error = t('err_password_mismatch');
    } else {
        try {
            // Double-check count inside transaction to prevent race condition
            $pdo->beginTransaction();
            $check = (int)$pdo->query('SELECT COUNT(*) FROM admins FOR UPDATE')->fetchColumn();
            if ($check > 0) {
                $pdo->rollBack();
                gc_redirect('admin_setup.php');
            }
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            if (gc_has_column($pdo, 'admins', 'preferred_lang')) {
                $st = $pdo->prepare('INSERT INTO admins (name, email, preferred_lang, password) VALUES (?, ?, ?, ?)');
                $st->execute([$form['name'], $form['email'], gc_current_lang(), $hash]);
            } else {
                $st = $pdo->prepare('INSERT INTO admins (name, email, password) VALUES (?, ?, ?)');
                $st->execute([$form['name'], $form['email'], $hash]);
            }
            $pdo->commit();
            gc_flash('success', t('msg_admin_created'));
            gc_redirect('admin_login.php?created=1');
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('admin_setup insert error: ' . $e->getMessage());
            $error = ((string)$e->getCode() === '23000')
                ? t('err_duplicate_admin')
                : t('unexpected_error');
        }
    }
}

$pageTitle = t('admin_setup_title');
include __DIR__ . '/header.php';
?>

<div class="form-card">
    <p class="eyebrow"><?= e(t('admin_eyebrow')) ?></p>
    <h1><?= e(t('admin_setup_title')) ?></h1>
    <p class="muted" style="margin-top:0;margin-bottom:20px;"><?= e(t('admin_setup_subtitle')) ?></p>

    <?php if ($error !== ''): ?>
        <div class="alert alert-error" role="alert"><span><?= e($error) ?></span></div>
    <?php endif; ?>

    <form method="post" action="admin_setup.php" novalidate>
        <?= gc_csrf_field() ?>
        <div class="form-group">
            <label for="setup-name"><?= e(t('field_name')) ?></label>
            <input id="setup-name" type="text" name="name" maxlength="100" value="<?= e($form['name']) ?>" required>
        </div>
        <div class="form-group">
            <label for="setup-email"><?= e(t('field_email')) ?></label>
            <input id="setup-email" type="email" name="email" maxlength="150" value="<?= e($form['email']) ?>" required>
        </div>
        <div class="form-group">
            <label for="setup-password"><?= e(t('field_password_min10')) ?></label>
            <div class="password-wrap">
                <input id="setup-password" type="password" name="password" minlength="10" required autocomplete="new-password">
                <button type="button" class="password-toggle" data-target="setup-password" data-show="<?= e(t('show_password')) ?>" data-hide="<?= e(t('hide_password')) ?>" aria-pressed="false"><?= e(t('show_password')) ?></button>
            </div>
        </div>
        <div class="form-group">
            <label for="setup-confirm"><?= e(t('field_confirm_password')) ?></label>
            <div class="password-wrap">
                <input id="setup-confirm" type="password" name="confirm_password" minlength="10" required autocomplete="new-password">
                <button type="button" class="password-toggle" data-target="setup-confirm" data-show="<?= e(t('show_password')) ?>" data-hide="<?= e(t('hide_password')) ?>" aria-pressed="false"><?= e(t('show_password')) ?></button>
            </div>
        </div>
        <button class="btn btn-accent" type="submit" style="width:100%;"><?= e(t('btn_create_admin')) ?></button>
    </form>
</div>

<?php include __DIR__ . '/footer.php'; ?>
