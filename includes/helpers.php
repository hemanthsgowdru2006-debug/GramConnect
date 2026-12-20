<?php
/**
 * GramConnect 2.0 Shared Helpers
 * Safe escaping, UTF-8 helpers (compatible even without mbstring),
 * CSRF protection, flash messages, PRG redirects, validation,
 * complaint status transitions, and safe avatar upload handling.
 */
declare(strict_types=1);

/** HTML output escaping (XSS defense) */
function gc_e(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Alias for concise templates */
function e(mixed $value): string
{
    return gc_e($value);
}

/** UTF-8 safe string length (works with or without mbstring) */
function gc_strlen(string $str): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($str, 'UTF-8');
    }
    $count = preg_match_all('/./us', $str);
    return $count === false ? strlen($str) : $count;
}

/** UTF-8 safe substring (works with or without mbstring) */
function gc_substr(string $str, int $start, ?int $length = null): string
{
    if (function_exists('mb_substr')) {
        return mb_substr($str, $start, $length, 'UTF-8');
    }
    if (preg_match_all('/./us', $str, $m) === false) {
        return $length === null ? substr($str, $start) : substr($str, $start, $length);
    }
    $slice = $length === null
        ? array_slice($m[0], $start)
        : array_slice($m[0], $start, $length);
    return implode('', $slice);
}

/** UTF-8 safe uppercase initials for avatar fallback */
function gc_initials(string $name): string
{
    $name = trim($name);
    if ($name === '') {
        return 'GC';
    }
    $parts = preg_split('/\s+/u', $name) ?: [$name];
    $first = gc_substr($parts[0], 0, 1);
    $second = count($parts) > 1 ? gc_substr($parts[count($parts) - 1], 0, 1) : '';
    $combined = $first . $second;
    return function_exists('mb_strtoupper') ? mb_strtoupper($combined, 'UTF-8') : strtoupper($combined);
}

/** Generate or return session CSRF token */
function gc_csrf_token(): string
{
    if (empty($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf_token'];
}

/** Render hidden CSRF input field */
function gc_csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . gc_e(gc_csrf_token()) . '">';
}

/** Verify CSRF token from POST request using constant-time comparison */
function gc_verify_csrf(?string $token = null): bool
{
    $submitted = $token ?? ($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($submitted) || $submitted === '') {
        return false;
    }
    $expected = $_SESSION['_csrf_token'] ?? '';
    if (!is_string($expected) || $expected === '') {
        return false;
    }
    return hash_equals($expected, $submitted);
}

/** Set a one-time flash message stored in session */
function gc_flash(string $type, string $message): void
{
    if (!isset($_SESSION['_flash']) || !is_array($_SESSION['_flash'])) {
        $_SESSION['_flash'] = [];
    }
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

/** Retrieve and clear all queued flash messages */
function gc_get_flashes(): array
{
    $messages = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return is_array($messages) ? $messages : [];
}

/** Safe local redirect helper (prevents open redirects) */
function gc_redirect(string $path): never
{
    if (!gc_is_safe_local_path($path)) {
        $path = 'index.php';
    }
    header('Location: ' . $path);
    exit;
}

/** Validate a relative local path to prevent open redirects */
function gc_is_safe_local_path(string $path): bool
{
    $path = trim($path);
    if ($path === '' || str_contains($path, "\r") || str_contains($path, "\n") || str_contains($path, "\0")) {
        return false;
    }
    if (preg_match('#^(https?:|//|javascript:|data:|vbscript:)#i', $path)) {
        return false;
    }
    if (str_starts_with($path, '\\')) {
        return false;
    }
    return true;
}

/** Return client IP address safely */
function gc_client_ip(): string
{
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

/** Canonical complaint categories stored in DB (never translate DB values) */
function gc_complaint_categories(): array
{
    return ['Water supply', 'Road damage', 'Streetlight', 'Drainage', 'Garbage', 'Other'];
}

/** Canonical complaint statuses stored in DB (never translate DB values) */
function gc_complaint_statuses(): array
{
    return ['Pending', 'In Progress', 'Resolved', 'Rejected'];
}

/** Allowed complaint status transitions map */
function gc_allowed_status_transitions(string $current): array
{
    return match ($current) {
        'Pending' => ['Pending', 'In Progress', 'Resolved', 'Rejected'],
        'In Progress' => ['In Progress', 'Resolved', 'Rejected', 'Pending'],
        'Resolved' => ['Resolved', 'In Progress'],
        'Rejected' => ['Rejected', 'Pending'],
        default => gc_complaint_statuses(),
    };
}

/** Check if a status transition is allowed */
function gc_is_valid_status_transition(string $from, string $to): bool
{
    if (!in_array($to, gc_complaint_statuses(), true)) {
        return false;
    }
    return in_array($to, gc_allowed_status_transitions($from), true);
}

/** CSS badge modifier class for a complaint status */
function gc_status_badge_class(string $status): string
{
    return match ($status) {
        'Pending' => 'badge-pending',
        'In Progress' => 'badge-progress',
        'Resolved' => 'badge-resolved',
        'Rejected' => 'badge-rejected',
        default => 'badge-neutral',
    };
}

/** Format timestamp cleanly for display */
function gc_format_datetime(?string $ts, bool $withTime = true): string
{
    if (!$ts) {
        return '—';
    }
    $parsed = strtotime($ts);
    if ($parsed === false) {
        return gc_e($ts);
    }
    return date($withTime ? 'd M Y, h:i A' : 'd M Y', $parsed);
}

/** Validate avatar filename strictly (32 hex chars + allowed extension) */
function gc_is_valid_avatar_filename(?string $filename): bool
{
    if (!$filename) {
        return false;
    }
    return (bool)preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $filename);
}

/** Return avatar serving URL if valid and file exists on disk */
function gc_avatar_url(?string $filename): ?string
{
    if (!gc_is_valid_avatar_filename($filename)) {
        return null;
    }
    $full = GC_UPLOAD_AVATAR_DIR . DIRECTORY_SEPARATOR . $filename;
    if (!is_file($full)) {
        return null;
    }
    return 'avatar.php?f=' . rawurlencode($filename);
}

/** Delete an old avatar file safely */
function gc_delete_avatar(?string $filename): void
{
    if (!gc_is_valid_avatar_filename($filename)) {
        return;
    }
    $full = GC_UPLOAD_AVATAR_DIR . DIRECTORY_SEPARATOR . $filename;
    if (is_file($full)) {
        @unlink($full);
    }
}

/**
 * Validate and store an uploaded profile avatar safely without requiring fileinfo/gd.
 * Uses magic byte checks + getimagesize() (built into PHP core).
 * Returns ['ok' => true, 'filename' => '...'] or ['ok' => false, 'error' => '...'].
 */
function gc_handle_avatar_upload(array $file): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'filename' => null];
    }
    if (($file['error'] ?? UPLOAD_ERR_CANT_WRITE) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => t('avatar_upload_error')];
    }
    $size = (int)($file['size'] ?? 0);
    if ($size <= 0 || $size > 2 * 1024 * 1024) {
        return ['ok' => false, 'error' => t('avatar_size_error')];
    }
    $tmp = (string)($file['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        return ['ok' => false, 'error' => t('avatar_upload_error')];
    }

    // Read header magic bytes
    $fh = @fopen($tmp, 'rb');
    if (!$fh) {
        return ['ok' => false, 'error' => t('avatar_upload_error')];
    }
    $header = fread($fh, 16);
    fclose($fh);
    if (!is_string($header) || strlen($header) < 12) {
        return ['ok' => false, 'error' => t('avatar_type_error')];
    }

    $ext = null;
    if (str_starts_with($header, "\xFF\xD8\xFF")) {
        $ext = 'jpg';
    } elseif (str_starts_with($header, "\x89PNG\r\n\x1A\n")) {
        $ext = 'png';
    } elseif (substr($header, 0, 4) === 'RIFF' && substr($header, 8, 4) === 'WEBP') {
        $ext = 'webp';
    } else {
        return ['ok' => false, 'error' => t('avatar_type_error')];
    }

    // Double check image dimensions and type via core getimagesize()
    $imgInfo = @getimagesize($tmp);
    if ($imgInfo === false) {
        return ['ok' => false, 'error' => t('avatar_type_error')];
    }
    $allowedTypes = [
        'jpg' => IMAGETYPE_JPEG,
        'png' => IMAGETYPE_PNG,
        'webp' => IMAGETYPE_WEBP,
    ];
    if (($imgInfo[2] ?? 0) !== $allowedTypes[$ext]) {
        return ['ok' => false, 'error' => t('avatar_type_error')];
    }
    $w = (int)($imgInfo[0] ?? 0);
    $h = (int)($imgInfo[1] ?? 0);
    if ($w < 16 || $h < 16 || $w > 4096 || $h > 4096) {
        return ['ok' => false, 'error' => t('avatar_dimension_error')];
    }

    // Ensure upload directory exists
    if (!is_dir(GC_UPLOAD_AVATAR_DIR)) {
        if (!@mkdir(GC_UPLOAD_AVATAR_DIR, 0750, true) && !is_dir(GC_UPLOAD_AVATAR_DIR)) {
            return ['ok' => false, 'error' => t('avatar_upload_error')];
        }
    }

    $newName = bin2hex(random_bytes(16)) . '.' . $ext;
    $dest = GC_UPLOAD_AVATAR_DIR . DIRECTORY_SEPARATOR . $newName;
    if (!@move_uploaded_file($tmp, $dest)) {
        return ['ok' => false, 'error' => t('avatar_upload_error')];
    }
    @chmod($dest, 0644);
    return ['ok' => true, 'filename' => $newName];
}

/** Generate unique complaint ticket number */
function gc_generate_ticket_no(): string
{
    return 'GC' . date('ymd') . strtoupper(bin2hex(random_bytes(3)));
}

/** Validate 10-digit Indian mobile number */
function gc_is_valid_mobile(string $mobile): bool
{
    return (bool)preg_match('/^[0-9]{10}$/', $mobile);
}

/** Render avatar circle (image or initials fallback) */
function gc_render_avatar(string $name, ?string $avatarFilename, string $sizeClass = 'avatar-md'): string
{
    $url = gc_avatar_url($avatarFilename);
    if ($url !== null) {
        return '<span class="avatar ' . gc_e($sizeClass) . '"><img src="' . gc_e($url) . '" alt="' . gc_e($name) . '"></span>';
    }
    return '<span class="avatar ' . gc_e($sizeClass) . ' avatar-initials" aria-hidden="true">' . gc_e(gc_initials($name)) . '</span>';
}

/** Build a safe pagination / query-string URL keeping allowed params */
function gc_current_page_name(): string
{
    $name = basename((string)($_SERVER['SCRIPT_NAME'] ?? 'index.php'));
    return preg_match('/^[a-zA-Z0-9_\-]+\.php$/', $name) ? $name : 'index.php';
}

/** Safe URL check for QR scanner or external links */
function gc_is_http_url(string $url): bool
{
    $parts = parse_url($url);
    if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
        return false;
    }
    return in_array(strtolower($parts['scheme']), ['http', 'https'], true);
}

/** Destroy PHP session and clear cookie completely */
function gc_destroy_session_completely(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'] ?? '/',
            $params['domain'] ?? '',
            (bool)($params['secure'] ?? false),
            (bool)($params['httponly'] ?? true)
        );
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}
