<?php
/**
 * Administrator Authentication Guard
 */
declare(strict_types=1);

require_once __DIR__ . '/db.php';

if (empty($_SESSION['admin_id'])) {
    gc_flash('info', t('admin_login_subtitle'));
    gc_redirect('admin_login.php');
}
