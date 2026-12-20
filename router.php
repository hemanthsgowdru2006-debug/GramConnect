<?php
/**
 * Safe router for PHP built-in development server:
 *   php -S 127.0.0.1:8000 router.php
 *
 * Blocks direct HTTP access to internal directories, backups, SQL scripts,
 * .env files, and direct script execution inside uploads/.
 */
declare(strict_types=1);

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if (!is_string($uri)) {
    http_response_code(400);
    exit('Bad Request');
}

// Normalize traversal attempts
$decoded = rawurldecode($uri);
if (str_contains($decoded, "\0") || str_contains($decoded, '..')) {
    http_response_code(403);
    exit('Forbidden');
}

$trimmed = ltrim($decoded, '/');

// Block private directories and sensitive file types
$blockedPrefixes = ['includes/', 'database/', 'backups/', 'uploads/', '.git/', '.env'];
foreach ($blockedPrefixes as $prefix) {
    if (stripos($trimmed, $prefix) === 0 || $trimmed === rtrim($prefix, '/')) {
        http_response_code(403);
        exit('Forbidden');
    }
}

$blockedExt = ['sql', 'env', 'bak', 'log', 'ini', 'sh', 'bat', 'ps1'];
$ext = strtolower(pathinfo($trimmed, PATHINFO_EXTENSION));
if ($ext !== '' && in_array($ext, $blockedExt, true)) {
    http_response_code(403);
    exit('Forbidden');
}

$fullPath = __DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $trimmed);

// Serve existing static files or PHP entrypoints inside web root
if ($trimmed !== '' && is_file($fullPath)) {
    if ($ext === 'php') {
        return false; // Let PHP built-in server execute entrypoint
    }
    return false; // Let PHP built-in server serve static asset (css, js, svg, etc.)
}

// Directory root -> index.php
if ($trimmed === '' || is_dir($fullPath)) {
    $index = rtrim($fullPath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'index.php';
    if (is_file($index)) {
        require $index;
        return true;
    }
}

http_response_code(404);
header('Content-Type: text/plain; charset=UTF-8');
echo '404 Not Found';
return true;
