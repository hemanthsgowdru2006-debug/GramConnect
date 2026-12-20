<?php
/**
 * Safe Profile Avatar Image Server
 * Strictly validates filename format, prevents path traversal, and sets nosniff.
 */
declare(strict_types=1);

define('GC_ALLOW_NO_DB', true);
require_once __DIR__ . '/includes/bootstrap.php';

$filename = (string)($_GET['f'] ?? '');
if (!gc_is_valid_avatar_filename($filename)) {
    http_response_code(404);
    exit;
}

$fullPath = GC_UPLOAD_AVATAR_DIR . DIRECTORY_SEPARATOR . basename($filename);
if (!is_file($fullPath) || !is_readable($fullPath)) {
    http_response_code(404);
    exit;
}

$ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
$mimeMap = [
    'jpg' => 'image/jpeg',
    'png' => 'image/png',
    'webp' => 'image/webp',
];
if (!isset($mimeMap[$ext])) {
    http_response_code(404);
    exit;
}

header('Content-Type: ' . $mimeMap[$ext]);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=86400');
header('Content-Length: ' . (string)filesize($fullPath));
readfile($fullPath);
exit;
