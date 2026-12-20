<?php
/**
 * Citizen Authentication Guard
 */
declare(strict_types=1);

require_once __DIR__ . '/db.php';

if (empty($_SESSION['user_id'])) {
    gc_flash('info', t('login_subtitle'));
    gc_redirect('login.php');
}
