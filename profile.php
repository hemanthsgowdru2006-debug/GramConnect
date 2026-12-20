<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

$userId = (int)$_SESSION['user_id'];
$hasAvatar = gc_has_column($pdo, 'users', 'avatar');
$hasLang = gc_has_column($pdo, 'users', 'preferred_lang');
$hasRemarks = gc_has_column($pdo, 'complaints', 'admin_remarks');

$loadUser = static function () use ($pdo, $userId, $hasAvatar, $hasLang): ?array {
    $cols = 'id, name, mobile, email, village, created_at';
    if ($hasAvatar) $cols .= ', avatar';
    if ($hasLang) $cols .= ', preferred_lang';
    $st = $pdo->prepare("SELECT {$cols} FROM users WHERE id = ? LIMIT 1");
    $st->execute([$userId]);
    $row = $st->fetch();
    return $row ?: null;
};

$user = $loadUser();
if (!$user) {
    gc_destroy_session_completely();
    gc_redirect('login.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');
    if (!gc_verify_csrf()) {
        $error = t('csrf_error');
    } elseif ($action === 'update_profile') {
        $name = trim((string)($_POST['name'] ?? ''));
        $mobile = trim((string)($_POST['mobile'] ?? ''));
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $village = trim((string)($_POST['village'] ?? ''));
        $prefLang = (string)($_POST['preferred_lang'] ?? gc_current_lang());
        if (!in_array($prefLang, gc_supported_langs(), true)) {
            $prefLang = 'en';
        }
        $removeAvatar = !empty($_POST['remove_avatar']);

        if (gc_strlen($name) < 2 || gc_strlen($name) > 100) {
            $error = t('err_invalid_name');
        } elseif (!gc_is_valid_mobile($mobile)) {
            $error = t('err_invalid_mobile');
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || gc_strlen($email) > 150) {
            $error = t('err_invalid_email');
        } elseif (gc_strlen($village) < 2 || gc_strlen($village) > 120) {
            $error = t('err_invalid_village');
        } else {
            $newAvatar = $user['avatar'] ?? null;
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
                    $sets = ['name = ?', 'mobile = ?', 'email = ?', 'village = ?'];
                    $params = [$name, $mobile, $email, $village];
                    if ($hasAvatar) {
                        $sets[] = 'avatar = ?';
                        $params[] = $newAvatar;
                    }
                    if ($hasLang) {
                        $sets[] = 'preferred_lang = ?';
                        $params[] = $prefLang;
                    }
                    $params[] = $userId;
                    $st = $pdo->prepare('UPDATE users SET ' . implode(', ', $sets) . ' WHERE id = ?');
                    $st->execute($params);

                    $_SESSION['name'] = $name;
                    $_SESSION['lang'] = $prefLang;
                    $_SESSION['lang_explicit'] = true;

                    gc_notify_user($pdo, $userId, 'profile_updated', 'notif_profile_updated_title', t('notif_profile_updated_title'), t('notif_profile_updated_msg'), 'profile.php');
                    gc_flash('success', t('profile_updated_ok'));
                    gc_redirect('profile.php');
                } catch (PDOException $e) {
                    if ($uploadedNew) {
                        gc_delete_avatar($uploadedNew);
                    }
                    error_log('profile.php update error: ' . $e->getMessage());
                    $error = ((string)$e->getCode() === '23000') ? t('err_duplicate_user') : t('unexpected_error');
                }
            }
        }
    } elseif ($action === 'change_password') {
        $current = (string)($_POST['current_password'] ?? '');
        $newPass = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');

        if ($current === '' || $newPass === '' || $confirm === '') {
            $error = t('err_fill_all_fields');
        } elseif (strlen($newPass) < 8) {
            $error = t('err_password_short', ['min' => 8]);
        } elseif ($newPass !== $confirm) {
            $error = t('err_password_mismatch');
        } else {
            try {
                $pst = $pdo->prepare('SELECT password FROM users WHERE id = ? LIMIT 1');
                $pst->execute([$userId]);
                $hash = (string)$pst->fetchColumn();
                if (!password_verify($current, $hash)) {
                    $error = t('err_current_password');
                } else {
                    $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')
                        ->execute([password_hash($newPass, PASSWORD_DEFAULT), $userId]);
                    session_regenerate_id(true);
                    gc_notify_user($pdo, $userId, 'password_updated', 'notif_password_updated_title', t('notif_password_updated_title'), t('notif_password_updated_msg'), 'profile.php');
                    gc_flash('success', t('profile_password_ok'));
                    gc_redirect('profile.php');
                }
            } catch (Throwable $e) {
                error_log('profile.php password error: ' . $e->getMessage());
                $error = t('unexpected_error');
            }
        }
    }
    $user = $loadUser() ?: $user;
}

$compCols = 'id, ticket_no, complaint_type, description, status, created_at' . ($hasRemarks ? ', admin_remarks' : '');
$cst = $pdo->prepare("SELECT {$compCols} FROM complaints WHERE user_id = ? ORDER BY created_at DESC, id DESC");
$cst->execute([$userId]);
$complaints = $cst->fetchAll();

$notifications = gc_get_user_notifications($pdo, $userId, 15);
$unreadCount = gc_count_unread_user_notifications($pdo, $userId);

$pageTitle = t('profile_title');
include __DIR__ . '/header.php';
?>

<div class="page-header">
    <div>
        <p class="eyebrow"><?= e(t('role_citizen')) ?></p>
        <h1><?= e(t('profile_title')) ?></h1>
        <p><?= e(t('profile_subtitle')) ?></p>
    </div>
    <a class="btn btn-secondary" href="dashboard.php"><?= e(t('nav_dashboard')) ?></a>
</div>

<?php if ($error !== ''): ?>
    <div class="alert alert-error" role="alert"><span><?= e($error) ?></span></div>
<?php endif; ?>

<div class="profile-grid">
    <aside class="panel profile-summary">
        <?= gc_render_avatar((string)$user['name'], $user['avatar'] ?? null, 'avatar-lg') ?>
        <h2 style="margin-bottom:4px;"><?= e($user['name']) ?></h2>
        <span class="badge badge-resolved"><?= e(t('role_citizen')) ?></span>

        <div class="profile-meta">
            <h3 style="font-size:14px;margin-bottom:8px;"><?= e(t('profile_account_info')) ?></h3>
            <div class="profile-meta-row">
                <span><?= e(t('field_mobile')) ?></span>
                <strong><?= e($user['mobile']) ?></strong>
            </div>
            <div class="profile-meta-row">
                <span><?= e(t('field_email')) ?></span>
                <strong><?= e($user['email']) ?></strong>
            </div>
            <div class="profile-meta-row">
                <span><?= e(t('field_village')) ?></span>
                <strong><?= e($user['village']) ?></strong>
            </div>
            <div class="profile-meta-row">
                <span><?= e(t('profile_member_since')) ?></span>
                <strong><?= e(gc_format_datetime($user['created_at'], false)) ?></strong>
            </div>
            <div class="profile-meta-row">
                <span><?= e(t('dash_stat_total')) ?></span>
                <strong><?= count($complaints) ?></strong>
            </div>
        </div>
    </aside>

    <div>
        <section class="panel">
            <h2><?= e(t('profile_edit_title')) ?></h2>
            <form method="post" action="profile.php" enctype="multipart/form-data" novalidate>
                <?= gc_csrf_field() ?>
                <input type="hidden" name="action" value="update_profile">

                <div class="grid-2" style="margin-bottom:0;gap:14px;">
                    <div class="form-group">
                        <label for="prof-name"><?= e(t('field_name')) ?></label>
                        <input id="prof-name" type="text" name="name" maxlength="100" value="<?= e($user['name']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="prof-mobile"><?= e(t('field_mobile')) ?></label>
                        <input id="prof-mobile" type="tel" name="mobile" maxlength="10" pattern="[0-9]{10}" value="<?= e($user['mobile']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="prof-email"><?= e(t('field_email')) ?></label>
                        <input id="prof-email" type="email" name="email" maxlength="150" value="<?= e($user['email']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="prof-village"><?= e(t('field_village')) ?></label>
                        <input id="prof-village" type="text" name="village" maxlength="120" value="<?= e($user['village']) ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="prof-lang"><?= e(t('profile_lang_pref')) ?></label>
                    <select id="prof-lang" name="preferred_lang">
                        <option value="en" <?= gc_current_lang() === 'en' ? 'selected' : '' ?>><?= e(t('lang_en')) ?></option>
                        <option value="kn" <?= gc_current_lang() === 'kn' ? 'selected' : '' ?>><?= e(t('lang_kn')) ?></option>
                    </select>
                </div>

                <?php if ($hasAvatar): ?>
                    <div class="form-group">
                        <label for="prof-avatar"><?= e(t('profile_photo')) ?></label>
                        <input id="prof-avatar" type="file" name="avatar" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                        <span class="form-hint"><?= e(t('profile_photo_hint')) ?></span>
                        <?php if (!empty($user['avatar'])): ?>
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
            <form method="post" action="profile.php" novalidate>
                <?= gc_csrf_field() ?>
                <input type="hidden" name="action" value="change_password">
                <div class="form-group">
                    <label for="cp-current"><?= e(t('field_current_password')) ?></label>
                    <div class="password-wrap">
                        <input id="cp-current" type="password" name="current_password" required autocomplete="current-password">
                        <button type="button" class="password-toggle" data-target="cp-current" data-show="<?= e(t('show_password')) ?>" data-hide="<?= e(t('hide_password')) ?>"><?= e(t('show_password')) ?></button>
                    </div>
                </div>
                <div class="grid-2" style="margin-bottom:0;gap:14px;">
                    <div class="form-group">
                        <label for="cp-new"><?= e(t('field_new_password')) ?></label>
                        <div class="password-wrap">
                            <input id="cp-new" type="password" name="new_password" minlength="8" required autocomplete="new-password">
                            <button type="button" class="password-toggle" data-target="cp-new" data-show="<?= e(t('show_password')) ?>" data-hide="<?= e(t('hide_password')) ?>"><?= e(t('show_password')) ?></button>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="cp-confirm"><?= e(t('field_confirm_password')) ?></label>
                        <div class="password-wrap">
                            <input id="cp-confirm" type="password" name="confirm_password" minlength="8" required autocomplete="new-password">
                            <button type="button" class="password-toggle" data-target="cp-confirm" data-show="<?= e(t('show_password')) ?>" data-hide="<?= e(t('hide_password')) ?>"><?= e(t('show_password')) ?></button>
                        </div>
                    </div>
                </div>
                <button class="btn btn-secondary" type="submit"><?= e(t('profile_password_btn')) ?></button>
            </form>
        </section>
    </div>
</div>

<section class="panel" id="complaints" style="margin-top:20px;">
    <div class="section-head">
        <h2><?= e(t('complaint_history_title')) ?></h2>
        <a class="btn btn-accent btn-sm" href="complaint.php"><?= e(t('nav_submit_complaint')) ?></a>
    </div>
    <?php if (!$complaints): ?>
        <div class="empty-state"><?= e(t('dash_no_complaints')) ?></div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th><?= e(t('complaint_ticket_no')) ?></th>
                        <th><?= e(t('complaint_category')) ?></th>
                        <th><?= e(t('details')) ?></th>
                        <th><?= e(t('date')) ?></th>
                        <th><?= e(t('status')) ?></th>
                        <th><?= e(t('actions')) ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($complaints as $c): ?>
                    <tr>
                        <td><span class="ticket-code"><?= e($c['ticket_no']) ?></span></td>
                        <td><strong><?= e(gc_category_label((string)$c['complaint_type'])) ?></strong></td>
                        <td>
                            <div class="small"><?= e(gc_substr((string)$c['description'], 0, 120)) ?><?= gc_strlen((string)$c['description']) > 120 ? '…' : '' ?></div>
                            <?php if (!empty($c['admin_remarks'])): ?>
                                <div class="small muted" style="margin-top:4px;"><strong><?= e(t('complaint_admin_remarks')) ?>:</strong> <?= e($c['admin_remarks']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="small"><?= e(gc_format_datetime($c['created_at'], false)) ?></td>
                        <td><span class="badge <?= e(gc_status_badge_class((string)$c['status'])) ?>"><?= e(gc_status_label((string)$c['status'])) ?></span></td>
                        <td><a class="btn btn-secondary btn-sm" href="track.php?ticket=<?= e(rawurlencode((string)$c['ticket_no'])) ?>"><?= e(t('complaint_view_track')) ?></a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="panel" id="notifications">
    <div class="section-head">
        <h2><?= e(t('notif_title')) ?></h2>
        <?php if ($unreadCount > 0): ?>
            <form method="post" action="notifications_action.php" class="inline-form">
                <?= gc_csrf_field() ?>
                <input type="hidden" name="scope" value="citizen">
                <input type="hidden" name="next" value="profile.php#notifications">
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
                <div class="item-meta" style="margin-top:4px;">
                    <small><?= e(gc_format_datetime($n['created_at'])) ?></small>
                    <?php if (!empty($n['link']) && gc_is_safe_local_path((string)$n['link'])): ?>
                        <a class="small" href="<?= e($n['link']) ?>"><?= e(t('view')) ?></a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</section>

<?php include __DIR__ . '/footer.php'; ?>
