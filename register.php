<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

if (!empty($_SESSION['user_id'])) {
    gc_redirect('dashboard.php');
}

$error = '';
$form = ['name' => '', 'mobile' => '', 'email' => '', 'village' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['name'] = trim((string)($_POST['name'] ?? ''));
    $form['mobile'] = trim((string)($_POST['mobile'] ?? ''));
    $form['email'] = strtolower(trim((string)($_POST['email'] ?? '')));
    $form['village'] = trim((string)($_POST['village'] ?? ''));
    $pass = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');

    if (!gc_verify_csrf()) {
        $error = t('csrf_error');
    } elseif (gc_strlen($form['name']) < 2 || gc_strlen($form['name']) > 100) {
        $error = t('err_invalid_name');
    } elseif (!gc_is_valid_mobile($form['mobile'])) {
        $error = t('err_invalid_mobile');
    } elseif (!filter_var($form['email'], FILTER_VALIDATE_EMAIL) || gc_strlen($form['email']) > 150) {
        $error = t('err_invalid_email');
    } elseif (gc_strlen($form['village']) < 2 || gc_strlen($form['village']) > 120) {
        $error = t('err_invalid_village');
    } elseif (strlen($pass) < 8) {
        $error = t('err_password_short', ['min' => 8]);
    } elseif ($pass !== $confirm) {
        $error = t('err_password_mismatch');
    } else {
        try {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            if (gc_has_column($pdo, 'users', 'preferred_lang')) {
                $st = $pdo->prepare(
                    'INSERT INTO users (name, mobile, email, village, preferred_lang, password) VALUES (?, ?, ?, ?, ?, ?)'
                );
                $st->execute([$form['name'], $form['mobile'], $form['email'], $form['village'], gc_current_lang(), $hash]);
            } else {
                $st = $pdo->prepare(
                    'INSERT INTO users (name, mobile, email, village, password) VALUES (?, ?, ?, ?, ?)'
                );
                $st->execute([$form['name'], $form['mobile'], $form['email'], $form['village'], $hash]);
            }
            gc_flash('success', t('msg_registered'));
            gc_redirect('login.php?registered=1');
        } catch (PDOException $e) {
            error_log('register.php error: ' . $e->getMessage());
            $error = ((string)$e->getCode() === '23000')
                ? t('err_duplicate_user')
                : t('unexpected_error');
        }
    }
}

$pageTitle = t('register_title');
include __DIR__ . '/header.php';
?>

<div class="form-card">
    <p class="eyebrow"><?= e(t('app_tagline')) ?></p>
    <h1><?= e(t('register_title')) ?></h1>
    <p class="muted" style="margin-top:0;margin-bottom:20px;"><?= e(t('register_subtitle')) ?></p>

    <?php if ($error !== ''): ?>
        <div class="alert alert-error" role="alert">
            <span><?= e($error) ?></span>
        </div>
    <?php endif; ?>

    <form method="post" action="register.php" novalidate>
        <?= gc_csrf_field() ?>
        <div class="form-group">
            <label for="reg-name"><?= e(t('field_name')) ?></label>
            <input id="reg-name" type="text" name="name" maxlength="100" value="<?= e($form['name']) ?>" required autocomplete="name">
        </div>
        <div class="form-group">
            <label for="reg-mobile"><?= e(t('field_mobile')) ?></label>
            <input id="reg-mobile" type="tel" name="mobile" maxlength="10" pattern="[0-9]{10}" inputmode="numeric" value="<?= e($form['mobile']) ?>" required autocomplete="tel">
        </div>
        <div class="form-group">
            <label for="reg-email"><?= e(t('field_email')) ?></label>
            <input id="reg-email" type="email" name="email" maxlength="150" value="<?= e($form['email']) ?>" required autocomplete="email">
        </div>
        <div class="form-group">
            <label for="reg-village"><?= e(t('field_village')) ?></label>
            <input id="reg-village" type="text" name="village" maxlength="120" value="<?= e($form['village']) ?>" required>
        </div>
        <div class="form-group">
            <label for="reg-password"><?= e(t('field_password_min8')) ?></label>
            <div class="password-wrap">
                <input id="reg-password" type="password" name="password" minlength="8" required autocomplete="new-password">
                <button type="button" class="password-toggle" data-target="reg-password" data-show="<?= e(t('show_password')) ?>" data-hide="<?= e(t('hide_password')) ?>" aria-pressed="false"><?= e(t('show_password')) ?></button>
            </div>
        </div>
        <div class="form-group">
            <label for="reg-confirm"><?= e(t('field_confirm_password')) ?></label>
            <div class="password-wrap">
                <input id="reg-confirm" type="password" name="confirm_password" minlength="8" required autocomplete="new-password">
                <button type="button" class="password-toggle" data-target="reg-confirm" data-show="<?= e(t('show_password')) ?>" data-hide="<?= e(t('hide_password')) ?>" aria-pressed="false"><?= e(t('show_password')) ?></button>
            </div>
        </div>
        <button class="btn btn-accent" type="submit" style="width:100%;"><?= e(t('btn_register')) ?></button>
    </form>

    <div class="form-footer">
        <?= e(t('link_have_account')) ?> <a href="login.php"><?= e(t('nav_login')) ?></a>
    </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>
