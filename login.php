<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

if (!empty($_SESSION['user_id'])) {
    gc_redirect('dashboard.php');
}

$error = '';
$emailValue = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emailValue = strtolower(trim((string)($_POST['email'] ?? '')));
    $pass = (string)($_POST['password'] ?? '');

    if (!gc_verify_csrf()) {
        $error = t('csrf_error');
    } elseif ($emailValue === '' || $pass === '') {
        $error = t('err_fill_all_fields');
    } elseif (gc_login_is_locked($pdo, 'citizen', $emailValue)) {
        $error = t('err_account_locked');
    } else {
        try {
            $cols = 'id, name, password';
            if (gc_has_column($pdo, 'users', 'preferred_lang')) {
                $cols .= ', preferred_lang';
            }
            $st = $pdo->prepare("SELECT {$cols} FROM users WHERE email = ? LIMIT 1");
            $st->execute([$emailValue]);
            $u = $st->fetch();

            if ($u && password_verify($pass, (string)$u['password'])) {
                gc_login_clear_failures($pdo, 'citizen', $emailValue);
                session_regenerate_id(true);
                unset($_SESSION['admin_id'], $_SESSION['admin_name']);
                $_SESSION['user_id'] = (int)$u['id'];
                $_SESSION['name'] = (string)$u['name'];
                if (empty($_SESSION['lang_explicit']) && !empty($u['preferred_lang']) && in_array($u['preferred_lang'], gc_supported_langs(), true)) {
                    $_SESSION['lang'] = $u['preferred_lang'];
                }
                gc_redirect('dashboard.php');
            }

            gc_login_record_failure($pdo, 'citizen', $emailValue);
            $error = t('err_invalid_credentials');
        } catch (Throwable $e) {
            error_log('login.php error: ' . $e->getMessage());
            $error = t('unexpected_error');
        }
    }
}

$pageTitle = t('login_title');
include __DIR__ . '/header.php';
?>

<div class="form-card">
    <p class="eyebrow"><?= e(t('app_tagline')) ?></p>
    <h1><?= e(t('login_title')) ?></h1>
    <p class="muted" style="margin-top:0;margin-bottom:20px;"><?= e(t('login_subtitle')) ?></p>

    <?php if (isset($_GET['registered']) && $error === ''): ?>
        <div class="alert alert-success" role="status"><span><?= e(t('msg_registered')) ?></span></div>
    <?php endif; ?>
    <?php if (isset($_GET['logged_out']) && $error === ''): ?>
        <div class="alert alert-info" role="status"><span><?= e(t('msg_logged_out')) ?></span></div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
        <div class="alert alert-error" role="alert"><span><?= e($error) ?></span></div>
    <?php endif; ?>

    <form method="post" action="login.php" novalidate>
        <?= gc_csrf_field() ?>
        <div class="form-group">
            <label for="login-email"><?= e(t('field_email')) ?></label>
            <input id="login-email" type="email" name="email" value="<?= e($emailValue) ?>" required autocomplete="email">
        </div>
        <div class="form-group">
            <label for="login-password"><?= e(t('field_password')) ?></label>
            <div class="password-wrap">
                <input id="login-password" type="password" name="password" required autocomplete="current-password">
                <button type="button" class="password-toggle" data-target="login-password" data-show="<?= e(t('show_password')) ?>" data-hide="<?= e(t('hide_password')) ?>" aria-pressed="false"><?= e(t('show_password')) ?></button>
            </div>
        </div>
        <button class="btn" type="submit" style="width:100%;"><?= e(t('btn_login')) ?></button>
    </form>

    <div class="form-footer">
        <?= e(t('link_no_account')) ?> <a href="register.php"><?= e(t('nav_register')) ?></a>
    </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>
