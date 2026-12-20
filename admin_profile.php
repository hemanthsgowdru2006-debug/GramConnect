<?php
declare(strict_types=1);

require_once __DIR__ . '/admin_auth.php';

$adminId = (int)$_SESSION['admin_id'];
$hasAvatar = gc_has_column($pdo, 'admins', 'avatar');
$hasLang = gc_has_column($pdo, 'admins', 'preferred_lang');
$hasLastLogin = gc_has_column($pdo, 'admins', 'last_login_at');

$loadAdmin = static function () use ($pdo, $adminId, $hasAvatar, $hasLang, $hasLastLogin): ?array {
    $cols = 'id, name, email, created_at';
    if ($hasAvatar) $cols .= ', avatar';
    if ($hasLang) $cols .= ', preferred_lang';
    if ($hasLastLogin) $cols .= ', last_login_at';
    $st = $pdo->prepare("SELECT {$cols} FROM admins WHERE id = ? LIMIT 1");
    $st->execute([$adminId]);
    $row = $st->fetch();
    return $row ?: null;
};

$admin = $loadAdmin();
if (!$admin) {
    gc_destroy_session_completely();
    gc_redirect('admin_login.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');
    if (!gc_verify_csrf()) {
        $error = t('csrf_error');
    } elseif ($action === 'update_profile') {
        $name = trim((string)($_POST['name'] ?? ''));
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $prefLang = (string)($_POST['preferred_lang'] ?? gc_current_lang());
        if (!in_array($prefLang, gc_supported_langs(), true)) {
            $prefLang = 'en';
        }
        $removeAvatar = !empty($_POST['remove_avatar']);

        if (gc_strlen($name) < 2 || gc_strlen($name) > 100) {
            $error = t('err_invalid_name');
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || gc_strlen($email) > 150) {
            $error = t('err_invalid_email');
        } else {
            $newAvatar = $admin['avatar'] ?? null;
            $uploadedNew = null;

            if ($hasAvatar && $removeAvatar && $newAvatar) {
                gc_delete_avatar((string)$newAvatar);
                $newAvatar = null;
            }
            if ($hasAvatar && isset($_FILES['avatar']) && ($_FILES['avatar']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $up = gc_handle_avatar_upload($_FILES['avatar']);
                if (!$up['ok']) {
                    $error = (string)$up['error'];
                } else {
                    $uploadedNew = $up['filename'];
                    if ($newAvatar) {
                        gc_delete_avatar((string)$newAvatar);
                    }
                    $newAvatar = $uploadedNew;
                }
            }

            if ($error === '') {
                try {
                    $sets = ['name = ?', 'email = ?'];
                    $params = [$name, $email];
                    if ($hasAvatar) {
                        $sets[] = 'avatar = ?';
                        $params[] = $newAvatar;
                    }
                    if ($hasLang) {
                        $sets[] = 'preferred_lang = ?';
                        $params[] = $prefLang;
                    }
                    $params[] = $adminId;
                    $pdo->prepare('UPDATE admins SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($params);

                    $_SESSION['admin_name'] = $name;
                    $_SESSION['lang'] = $prefLang;
                    $_SESSION['lang_explicit'] = true;

                    gc_log_admin_activity($pdo, $adminId, 'profile_update', 'admin', $adminId, 'Updated administrator profile');
                    gc_flash('success', t('profile_updated_ok'));
                    gc_redirect('admin_profile.php');
                } catch (PDOException $e) {
                    if ($uploadedNew) {
                        gc_delete_avatar($uploadedNew);
                    }
                    error_log('admin_profile update error: ' . $e->getMessage());
                    $error = ((string)$e->getCode() === '23000') ? t('err_duplicate_admin') : t('unexpected_error');
                }
            }
        }
    } elseif ($action === 'change_password') {
        $current = (string)($_POST['current_password'] ?? '');
        $newPass = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');

        if ($current === '' || $newPass === '' || $confirm === '') {
            $error = t('err_fill_all_fields');
        } elseif (strlen($newPass) < 10) {
            $error = t('err_password_short', ['min' => 10]);
        } elseif ($newPass !== $confirm) {
            $error = t('err_password_mismatch');
        } else {
            try {
                $pst = $pdo->prepare('SELECT password FROM admins WHERE id = ? LIMIT 1');
                $pst->execute([$adminId]);
                $hash = (string)$pst->fetchColumn();
                if (!password_verify($current, $hash)) {
                    $error = t('err_current_password');
                } else {
                    $pdo->prepare('UPDATE admins SET password = ? WHERE id = ?')
                        ->execute([password_hash($newPass, PASSWORD_DEFAULT), $adminId]);
                    session_regenerate_id(true);
                    gc_log_admin_activity($pdo, $adminId, 'password_change', 'admin', $adminId, 'Changed administrator password');
                    gc_flash('success', t('profile_password_ok'));
                    gc_redirect('admin_profile.php');
                }
            } catch (Throwable $e) {
                error_log('admin_profile password error: ' . $e->getMessage());
                $error = t('unexpected_error');
            }
        }
    }
    $admin = $loadAdmin() ?: $admin;
}

$activities = gc_get_admin_activity($pdo, $adminId, 20);
$notifications = gc_get_admin_notifications($pdo, $adminId, 12);
$unreadCount = gc_count_unread_admin_notifications($pdo, $adminId);

$pageTitle = t('admin_profile_title');
include __DIR__ . '/header.php';
?>

<div class="page-header">
    <div>
        <p class="eyebrow"><?= e(t('admin_eyebrow')) ?></p>
        <h1><?= e(t('admin_profile_title')) ?></h1>
        <p><?= e(t('admin_profile_subtitle')) ?></p>
    </div>
    <a class="btn btn-secondary" href="admin.php"><?= e(t('nav_admin_dashboard')) ?></a>
</div>

<?php if ($error !== ''): ?>
    <div class="alert alert-error" role="alert"><span><?= e($error) ?></span></div>
<?php endif; ?>

<div class="profile-grid">
    <aside class="panel profile-summary">
        <?= gc_render_avatar((string)$admin['name'], $admin['avatar'] ?? null, 'avatar-lg') ?>
        <h2 style="margin-bottom:4px;"><?= e($admin['name']) ?></h2>
        <span class="badge badge-progress"><?= e(t('role_admin')) ?></span>

        <div class="profile-meta">
            <h3 style="font-size:14px;margin-bottom:8px;"><?= e(t('profile_account_info')) ?></h3>
            <div class="profile-meta-row">
                <span><?= e(t('field_email')) ?></span>
                <strong><?= e($admin['email']) ?></strong>
            </div>
            <div class="profile-meta-row">
                <span><?= e(t('profile_member_since')) ?></span>
                <strong><?= e(gc_format_datetime($admin['created_at'], false)) ?></strong>
            </div>
            <?php if ($hasLastLogin && !empty($admin['last_login_at'])): ?>
                <div class="profile-meta-row">
                    <span><?= e(t('profile_last_login')) ?></span>
                    <strong><?= e(gc_format_datetime($admin['last_login_at'])) ?></strong>
                </div>
            <?php endif; ?>
        </div>
    </aside>

    <div>
        <section class="panel">
            <h2><?= e(t('profile_edit_title')) ?></h2>
            <form method="post" action="admin_profile.php" enctype="multipart/form-data" novalidate>
                <?= gc_csrf_field() ?>
                <input type="hidden" name="action" value="update_profile">
                <div class="grid-2" style="margin-bottom:0;gap:14px;">
                    <div class="form-group">
                        <label for="ap-name"><?= e(t('field_name')) ?></label>
                        <input id="ap-name" type="text" name="name" maxlength="100" value="<?= e($admin['name']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="ap-email"><?= e(t('field_email')) ?></label>
                        <input id="ap-email" type="email" name="email" maxlength="150" value="<?= e($admin['email']) ?>" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="ap-lang"><?= e(t('profile_lang_pref')) ?></label>
                    <select id="ap-lang" name="preferred_lang">
                        <option value="en" <?= gc_current_lang() === 'en' ? 'selected' : '' ?>><?= e(t('lang_en')) ?></option>
                        <option value="kn" <?= gc_current_lang() === 'kn' ? 'selected' : '' ?>><?= e(t('lang_kn')) ?></option>
                    </select>
                </div>
                <?php if ($hasAvatar): ?>
                    <div class="form-group">
                        <label for="ap-avatar"><?= e(t('profile_photo')) ?></label>
                        <input id="ap-avatar" type="file" name="avatar" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                        <span class="form-hint"><?= e(t('profile_photo_hint')) ?></span>
                        <?php if (!empty($admin['avatar'])): ?>
                            <label class="checkbox-row">
                                <input type="checkbox" name="remove_avatar" value="1">
                                <span><?= e(t('profile_remove_photo')) ?></span>
                            </label>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info"><span><?= e(t('avatar_migration_note')) ?></span></div>
                <?php endif; ?>
                <button class="btn" type="submit"><?= e(t('profile_update_btn')) ?></button>
            </form>
        </section>

        <section class="panel">
            <h2><?= e(t('profile_change_password')) ?></h2>
            <form method="post" action="admin_profile.php" novalidate>
                <?= gc_csrf_field() ?>
                <input type="hidden" name="action" value="change_password">
                <div class="form-group">
                    <label for="acp-current"><?= e(t('field_current_password')) ?></label>
                    <div class="password-wrap">
                        <input id="acp-current" type="password" name="current_password" required autocomplete="current-password">
                        <button type="button" class="password-toggle" data-target="acp-current" data-show="<?= e(t('show_password')) ?>" data-hide="<?= e(t('hide_password')) ?>"><?= e(t('show_password')) ?></button>
                    </div>
                </div>
                <div class="grid-2" style="margin-bottom:0;gap:14px;">
                    <div class="form-group">
                        <label for="acp-new"><?= e(t('field_new_password')) ?></label>
                        <div class="password-wrap">
                            <input id="acp-new" type="password" name="new_password" minlength="10" required autocomplete="new-password">
                            <button type="button" class="password-toggle" data-target="acp-new" data-show="<?= e(t('show_password')) ?>" data-hide="<?= e(t('hide_password')) ?>"><?= e(t('show_password')) ?></button>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="acp-confirm"><?= e(t('field_confirm_password')) ?></label>
                        <div class="password-wrap">
                            <input id="acp-confirm" type="password" name="confirm_password" minlength="10" required autocomplete="new-password">
                            <button type="button" class="password-toggle" data-target="acp-confirm" data-show="<?= e(t('show_password')) ?>" data-hide="<?= e(t('hide_password')) ?>"><?= e(t('show_password')) ?></button>
                        </div>
                    </div>
                </div>
                <button class="btn btn-secondary" type="submit"><?= e(t('profile_password_btn')) ?></button>
            </form>
        </section>
    </div>
</div>

<div class="grid-2" style="margin-top:20px;">
    <section class="panel">
        <div class="section-head">
            <h2><?= e(t('notif_title')) ?></h2>
            <?php if ($unreadCount > 0): ?>
                <form method="post" action="notifications_action.php" class="inline-form">
                    <?= gc_csrf_field() ?>
                    <input type="hidden" name="scope" value="admin">
                    <input type="hidden" name="next" value="admin_profile.php">
                    <button type="submit" class="btn btn-secondary btn-sm"><?= e(t('nav_mark_all_read')) ?></button>
                </form>
            <?php endif; ?>
        </div>
        <?php if (!$notifications): ?>
            <div class="empty-state"><?= e(t('notif_empty')) ?></div>
        <?php else: ?>
            <?php foreach ($notifications as $n): ?>
                <div class="notif-item<?= empty($n['is_read']) ? ' unread' : '' ?>">
                    <strong><?= e($n['title_text']) ?></strong>
                    <p><?= e($n['message_text']) ?></p>
                    <small><?= e(gc_format_datetime($n['created_at'])) ?></small>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>

    <section class="panel">
        <h2><?= e(t('activity_history')) ?></h2>
        <?php if (!$activities): ?>
            <div class="empty-state"><?= e(t('activity_empty')) ?></div>
        <?php else: ?>
            <ul class="timeline">
                <?php foreach ($activities as $act): ?>
                    <li>
                        <strong><?= e($act['action']) ?></strong>
                        <p class="small muted" style="margin:2px 0;"><?= e($act['details'] ?? '') ?></p>
                        <small class="muted"><?= e(gc_format_datetime($act['created_at'])) ?><?= !empty($act['ip_address']) ? ' · ' . e($act['ip_address']) : '' ?></small>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<?php include __DIR__ . '/footer.php'; ?>
