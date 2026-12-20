<?php
/**
 * GramConnect 2.0 Centralized Internationalization (i18n) System
 * Supports English ('en') and Kannada ('kn' / ಕನ್ನಡ).
 * Persists preference via session, cookie, and DB (when migrated).
 */
declare(strict_types=1);

function gc_supported_langs(): array
{
    return ['en', 'kn'];
}

function gc_current_lang(): string
{
    if (!empty($_SESSION['lang']) && in_array($_SESSION['lang'], gc_supported_langs(), true)) {
        return $_SESSION['lang'];
    }
    if (!empty($_COOKIE['gc_lang']) && in_array($_COOKIE['gc_lang'], gc_supported_langs(), true)) {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['lang'] = $_COOKIE['gc_lang'];
        }
        return $_COOKIE['gc_lang'];
    }
    $default = strtolower((string)(getenv('GRAMCONNECT_DEFAULT_LANG') ?: 'en'));
    return in_array($default, gc_supported_langs(), true) ? $default : 'en';
}

function gc_load_translations(string $lang): array
{
    static $catalogs = [];
    if (isset($catalogs[$lang])) {
        return $catalogs[$lang];
    }
    $safeLang = in_array($lang, gc_supported_langs(), true) ? $lang : 'en';
    $file = __DIR__ . '/lang/' . $safeLang . '.php';
    if (!is_file($file)) {
        $file = __DIR__ . '/lang/en.php';
    }
    $data = require $file;
    $catalogs[$lang] = is_array($data) ? $data : [];
    return $catalogs[$lang];
}

/** Translate a key with optional {:param} placeholder substitution */
function t(string $key, array $params = []): string
{
    $lang = gc_current_lang();
    $catalog = gc_load_translations($lang);
    $text = $catalog[$key] ?? null;

    if ($text === null && $lang !== 'en') {
        $fallback = gc_load_translations('en');
        $text = $fallback[$key] ?? $key;
    }
    if ($text === null) {
        $text = $key;
    }

    foreach ($params as $pKey => $pVal) {
        $text = str_replace('{' . $pKey . '}', (string)$pVal, $text);
    }
    return $text;
}

/** Translate canonical DB complaint category without modifying stored DB value */
function gc_category_label(string $category): string
{
    $map = [
        'Water supply' => 'cat_water_supply',
        'Road damage' => 'cat_road_damage',
        'Streetlight' => 'cat_streetlight',
        'Drainage' => 'cat_drainage',
        'Garbage' => 'cat_garbage',
        'Other' => 'cat_other',
    ];
    return isset($map[$category]) ? t($map[$category]) : $category;
}

/** Translate canonical DB complaint status without modifying stored DB value */
function gc_status_label(string $status): string
{
    $map = [
        'Pending' => 'status_pending',
        'In Progress' => 'status_in_progress',
        'Resolved' => 'status_resolved',
        'Rejected' => 'status_rejected',
    ];
    return isset($map[$status]) ? t($map[$status]) : $status;
}

/** Build URL to switch language while preserving current page and query */
function gc_lang_switch_url(string $targetLang): string
{
    $targetLang = in_array($targetLang, gc_supported_langs(), true) ? $targetLang : 'en';
    $page = gc_current_page_name();
    $qs = (string)($_SERVER['QUERY_STRING'] ?? '');
    $returnTo = $qs !== '' ? "{$page}?{$qs}" : $page;
    return 'lang.php?lang=' . rawurlencode($targetLang) . '&next=' . rawurlencode($returnTo);
}
