<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

$allowed = gc_complaint_categories();
$error = '';
$selectedType = '';
$description = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $selectedType = (string)($_POST['complaint_type'] ?? '');
    $description = trim((string)($_POST['description'] ?? ''));

    if (!gc_verify_csrf()) {
        $error = t('csrf_error');
    } elseif (!in_array($selectedType, $allowed, true)) {
        $error = t('complaint_err_category');
    } elseif (gc_strlen($description) < 10 || gc_strlen($description) > 3000) {
        $error = t('complaint_err_desc');
    } else {
        try {
            $ticket = '';
            $complaintId = 0;
            for ($attempt = 0; $attempt < 5; $attempt++) {
                $candidate = gc_generate_ticket_no();
                try {
                    $st = $pdo->prepare(
                        'INSERT INTO complaints (user_id, ticket_no, complaint_type, description) VALUES (?, ?, ?, ?)'
                    );
                    $st->execute([(int)$_SESSION['user_id'], $candidate, $selectedType, $description]);
                    $ticket = $candidate;
                    $complaintId = (int)$pdo->lastInsertId();
                    break;
                } catch (PDOException $e) {
                    if ((string)$e->getCode() !== '23000') {
                        throw $e;
                    }
                }
            }

            if ($ticket === '') {
                throw new RuntimeException('Could not generate unique ticket number');
            }

            if (gc_has_table($pdo, 'complaint_history')) {
                $pdo->prepare(
                    'INSERT INTO complaint_history (complaint_id, old_status, new_status, remarks, changed_by_role)
                     VALUES (?, NULL, ?, ?, ?)'
                )->execute([$complaintId, 'Pending', 'Complaint submitted by citizen', 'citizen']);
            }

            gc_notify_user(
                $pdo,
                (int)$_SESSION['user_id'],
                'complaint_submitted',
                'notif_complaint_submitted_title',
                t('notif_complaint_submitted_title'),
                t('notif_complaint_submitted_msg', [
                    'ticket' => $ticket,
                    'category' => gc_category_label($selectedType),
                ]),
                'track.php?ticket=' . rawurlencode($ticket)
            );

            gc_notify_all_admins(
                $pdo,
                'complaint_new',
                'notif_complaint_new_admin_title',
                t('notif_complaint_new_admin_title'),
                t('notif_complaint_new_admin_msg', [
                    'ticket' => $ticket,
                    'category' => gc_category_label($selectedType),
                    'name' => (string)($_SESSION['name'] ?? 'Citizen'),
                ]),
                'admin_complaints.php?q=' . rawurlencode($ticket)
            );

            gc_flash('success', t('complaint_submitted_ok', ['ticket' => $ticket]));
            gc_redirect('track.php?ticket=' . rawurlencode($ticket));
        } catch (Throwable $e) {
            error_log('complaint.php error: ' . $e->getMessage());
            $error = t('unexpected_error');
        }
    }
}

$pageTitle = t('complaint_submit_title');
include __DIR__ . '/header.php';
?>

<div class="form-card form-card-wide">
    <p class="eyebrow"><?= e(t('nav_dashboard')) ?></p>
    <h1><?= e(t('complaint_submit_title')) ?></h1>
    <p class="muted" style="margin-top:0;margin-bottom:20px;"><?= e(t('complaint_submit_subtitle')) ?></p>

    <?php if ($error !== ''): ?>
        <div class="alert alert-error" role="alert"><span><?= e($error) ?></span></div>
    <?php endif; ?>

    <form method="post" action="complaint.php" novalidate>
        <?= gc_csrf_field() ?>
        <div class="form-group">
            <label for="complaint_type"><?= e(t('complaint_category')) ?></label>
            <select id="complaint_type" name="complaint_type" required>
                <option value=""><?= e(t('complaint_choose_category')) ?></option>
                <?php foreach ($allowed as $cat): ?>
                    <option value="<?= e($cat) ?>" <?= $selectedType === $cat ? 'selected' : '' ?>>
                        <?= e(gc_category_label($cat)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="description"><?= e(t('complaint_description')) ?></label>
            <textarea id="description" name="description" minlength="10" maxlength="3000" required placeholder="<?= e(t('complaint_description_hint')) ?>"><?= e($description) ?></textarea>
            <span class="form-hint"><?= e(t('complaint_description_hint')) ?></span>
        </div>
        <div class="btn-group">
            <button class="btn btn-accent" type="submit"><?= e(t('complaint_submit_btn')) ?></button>
            <a class="btn btn-secondary" href="dashboard.php"><?= e(t('cancel')) ?></a>
        </div>
    </form>
</div>

<?php include __DIR__ . '/footer.php'; ?>
