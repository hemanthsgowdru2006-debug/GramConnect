<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

if (!empty($_SESSION['admin_id'])) {
    gc_redirect('admin.php');
}

$error = '';
$emailValue = '';
$hasAdmin = true;

try {
    $hasAdmin = (int)$pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn() > 0;
} catch (Throwable $e) {
    $hasAdmin = true;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emailValue = strtolower(trim((string)($_POST['email'] ?? '')));
    $pass = (string)($_POST['password'] ?? '');

    if (!gc_verify_csrf()) {
        $error = t('csrf_error');
    } elseif ($emailValue === '' || $pass === '') {
        $error = t('err_fill_all_fields');
    } elseif (gc_login_is_locked($pdo, 'admin', $emailValue)) {
        $error = t('err_account_locked');
    } else {
        try {
            $cols = 'id, name, password';
            if (gc_has_column($pdo, 'admins', 'preferred_lang')) {
                $cols .= ', preferred_lang';
            }
            $st = $pdo->prepare("SELECT {$cols} FROM admins WHERE email = ? LIMIT 1");
            $st->execute([$emailValue]);
            $a = $st->fetch();

            if ($a && password_verify($pass, (string)$a['password'])) {
                gc_login_clear_failures($pdo, 'admin', $emailValue);
                session_regenerate_id(true);
                unset($_SESSION['user_id'], $_SESSION['name']);
                $_SESSION['admin_id'] = (int)$a['id'];
                $_SESSION['admin_name'] = (string)$a['name'];
                if (empty($_SESSION['lang_explicit']) && !empty($a['preferred_lang']) && in_array($a['preferred_lang'], gc_supported_langs(), true)) {
                    $_SESSION['lang'] = $a['preferred_lang'];
                }
                if (gc_has_column($pdo, 'admins', 'last_login_at')) {
                    $pdo->prepare('UPDATE admins SET last_login_at = CURRENT_TIMESTAMP WHERE id = ?')
                        ->execute([(int)$a['id']]);
                }
                gc_log_admin_activity($pdo, (int)$a['id'], 'login', 'admin', (int)$a['id'], 'Administrator signed in');
                gc_redirect('admin.php');
            }

            gc_login_record_failure($pdo, 'admin', $emailValue);
            $error = t('err_invalid_credentials');
        } catch (Throwable $e) {
            error_log('admin_login.php error: ' . $e->getMessage());
            $error = t('unexpected_error');
        }
    }
}

$pageTitle = t('admin_login_title');
include __DIR__ . '/header.php';
?>

<div class="form-card">
    <p class="eyebrow"><?= e(t('admin_eyebrow')) ?></p>
    <h1><?= e(t('admin_login_title')) ?></h1>
    <p class="muted" style="margin-top:0;margin-bottom:20px;"><?= e(t('admin_login_subtitle')) ?></p>

    <?php if (isset($_GET['created']) && $error === ''): ?>
        <div class="alert alert-success" role="status"><span><?= e(t('msg_admin_created')) ?></span></div>
    <?php endif; ?>
    <?php if (isset($_GET['logged_out']) && $error === ''): ?>
        <div class="alert alert-info" role="status"><span><?= e(t('msg_logged_out')) ?></span></div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
        <div class="alert alert-error" role="alert"><span><?= e($error) ?></span></div>
    <?php endif; ?>

    <form method="post" action="admin_login.php" novalidate>
        <?= gc_csrf_field() ?>
        <div class="form-group">
            <label for="admin-email"><?= e(t('field_email')) ?></label>
            <input id="admin-email" type="email" name="email" value="<?= e($emailValue) ?>" required autocomplete="email">
        </div>
        <div class="form-group">
            <label for="admin-password"><?= e(t('field_password')) ?></label>
            <div class="password-wrap">
                <input id="admin-password" type="password" name="password" required autocomplete="current-password">
                <button type="button" class="password-toggle" data-target="admin-password" data-show="<?= e(t('show_password')) ?>" data-hide="<?= e(t('hide_password')) ?>" aria-pressed="false"><?= e(t('show_password')) ?></button>
            </div>
        </div>
        <button class="btn" type="submit" style="width:100%;"><?= e(t('btn_login_admin')) ?></button>
    </form>

    <div class="form-footer">
        <?php if (!$hasAdmin): ?>
            <p style="margin:0 0 8px;"><?= e(t('link_first_time_admin')) ?> <a href="admin_setup.php"><?= e(t('btn_create_admin')) ?></a></p>
        <?php endif; ?>
        <a href="login.php"><?= e(t('link_citizen_login')) ?></a>
    </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>
