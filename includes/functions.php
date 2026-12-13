<?php
/**
 * functions.php - small helper functions used by every page.
 */

/** Escapes text before printing it in HTML (stops XSS). */
function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * The folder of the project in the URL, e.g. "/library-system" on XAMPP
 * or "" when the project is the web root. Detected once per request.
 */
function base_url(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    if (BASE_URL !== '') {
        return $base = rtrim(BASE_URL, '/');
    }
    $norm    = function ($path) { return rtrim(str_replace('\\', '/', (string) $path), '/'); };
    $appRoot = $norm(realpath(dirname(__DIR__)));
    $script  = $norm($_SERVER['SCRIPT_NAME'] ?? '');
    $file    = $norm(realpath($_SERVER['SCRIPT_FILENAME'] ?? '') ?: ($_SERVER['SCRIPT_FILENAME'] ?? ''));
    $base    = '';
    if ($appRoot !== '' && stripos($file, $appRoot) === 0) {
        $relative = substr($file, strlen($appRoot));               // e.g. /admin/index.php
        if ($relative !== '' && strcasecmp(substr($script, -strlen($relative)), $relative) === 0) {
            $base = substr($script, 0, -strlen($relative));
        }
    } else {
        $docRoot = $norm(realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
        if ($docRoot !== '' && stripos($appRoot, $docRoot) === 0) {
            $base = substr($appRoot, strlen($docRoot));
        }
    }
    $base = rtrim($base, '/');
    if ($base !== '' && $base[0] !== '/') {
        $base = '/' . $base;
    }
    return $base;
}

/** A link inside the project: url('list.php') -> /library-system/list.php */
/**
 * True when the page was opened over https: directly, or through the proxy of
 * a hosting service (Render, Cloudflare ...) that sends X-Forwarded-Proto.
 */
function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
}

function url(string $path = ''): string
{
    return base_url() . '/' . ltrim($path, '/');
}

/** A file in the assets folder, with a version number so the browser reloads changed CSS/JS. */
function asset(string $path): string
{
    $file = dirname(__DIR__) . '/assets/' . $path;
    $version = is_file($file) ? '?v=' . filemtime($file) : '';
    return url('assets/' . $path) . $version;
}

function redirect(string $path): void
{
    $target = preg_match('#^(https?:)?//#', $path) || strpos($path, '/') === 0 ? $path : url($path);
    header('Location: ' . $target);
    exit;
}

/** Shows an error page (403, 404, 500 ...) inside the normal layout and stops. */
/** True when JavaScript asked for the page (an Ajax request sent by assets/js/ajax.js). */
function is_ajax(): bool
{
    return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';
}

function abort(int $code, string $message = '', string $title = ''): void
{
    if (is_ajax()) {                     // an Ajax request gets the error as JSON, not as a page
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'message' => $message !== '' ? $message : 'Error ' . $code]);
        exit;
    }
    http_response_code($code);   // only standard codes: Apache turns unknown codes into 500
    $titles = [401 => 'Please log in', 403 => 'Access denied', 404 => 'Page not found', 500 => 'Something went wrong'];
    View::render('errors/error', [
        'pageTitle' => $title !== '' ? $title : ($titles[$code] ?? 'Error'),
        'errorCode' => $code,
        'errorText' => $message !== '' ? $message : 'The page you are looking for does not exist.',
    ]);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** A trimmed value from the query string. */
function query(string $key, string $default = ''): string
{
    $value = $_GET[$key] ?? $default;
    return is_array($value) ? $default : trim((string) $value);
}

function query_int(string $key, int $default = 0): int
{
    $value = filter_var($_GET[$key] ?? null, FILTER_VALIDATE_INT);
    return $value === false || $value === null ? $default : (int) $value;
}

function post_int(string $key, int $default = 0): int
{
    $value = filter_var($_POST[$key] ?? null, FILTER_VALIDATE_INT);
    return $value === false || $value === null ? $default : (int) $value;
}

/** Keeps what the user typed when a form is shown again with errors. */
function old(string $key, $default = ''): string
{
    $value = $_POST[$key] ?? $default;
    return is_array($value) ? '' : (string) $value;
}

function invalid(array $errors, string $field): string
{
    return isset($errors[$field]) ? ' is-invalid' : '';
}

function field_error(array $errors, string $field): string
{
    return isset($errors[$field]) ? '<div class="invalid-feedback">' . e($errors[$field]) . '</div>' : '';
}

function selected($a, $b): string
{
    return (string) $a === (string) $b ? ' selected' : '';
}

function format_date(?string $date, string $format = 'd M Y'): string
{
    return $date ? date($format, strtotime($date)) : '-';
}

function format_datetime(?string $date): string
{
    return $date ? date('d M Y, H:i', strtotime($date)) : '-';
}

function money($amount): string
{
    return number_format((float) $amount, 2) . ' ' . CURRENCY;
}

/** Coloured badge for any status in the system. */
function status_badge(string $status): string
{
    $map = [
        // copies
        'available'   => ['success', 'Available'],
        'reserved'    => ['warning', 'Held for pickup'],
        'on_loan'     => ['primary', 'On loan'],
        'maintenance' => ['secondary', 'Maintenance'],
        'lost'        => ['dark', 'Lost'],
        // loans
        'pending'     => ['warning', 'Waiting for pickup'],
        'active'      => ['primary', 'Borrowed'],
        'returned'    => ['success', 'Returned'],
        'cancelled'   => ['secondary', 'Cancelled'],
        // reservations
        'waiting'     => ['info', 'Waiting'],
        'fulfilled'   => ['success', 'Ready / done'],
        // fines
        'unpaid'      => ['danger', 'Unpaid'],
        'paid'        => ['success', 'Paid'],
        'waived'      => ['secondary', 'Waived'],
        // users
        'blocked'     => ['danger', 'Blocked'],
        'reader'      => ['light', 'Reader'],
        'librarian'   => ['info', 'Librarian'],
        'admin'       => ['dark', 'Admin'],
    ];
    [$color, $label] = $map[$status] ?? ['light', ucfirst($status)];
    return '<span class="badge badge-' . $color . ' status-badge">' . e($label) . '</span>';
}

/** Badge for a user account: Active (green) or Blocked (red). */
function account_badge(string $status): string
{
    return $status === 'active'
        ? '<span class="badge badge-success status-badge">Active</span>'
        : status_badge('blocked');
}

/** Cover image of a book, or a drawn placeholder with the title when there is no image. */
function book_cover(array $book, string $size = ''): string
{
    $title = $book['title'] ?? '';
    $cover = $book['cover'] ?? '';
    $class = 'book-cover' . ($size !== '' ? ' book-cover-' . $size : '');
    if ($cover !== '' && is_file(COVER_DIR . $cover)) {
        return '<img class="' . $class . '" src="' . e(asset('uploads/covers/' . $cover)) . '" alt="Cover of ' . e($title) . '" loading="lazy">';
    }
    $hue = ((int) ($book['id'] ?? 0) * 47) % 360;
    return '<div class="' . $class . ' book-cover-placeholder" style="--hue:' . $hue . '" role="img" aria-label="Cover of ' . e($title) . '">'
        . '<span>' . e(mb_strimwidth($title, 0, 60, '...')) . '</span></div>';
}

/** "active" class for the current menu item. */
function nav_active(string ...$files): string
{
    $current = basename($_SERVER['SCRIPT_NAME'] ?? '');
    $inAdmin = strpos(str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? ''), '/admin/') !== false;
    foreach ($files as $file) {
        $wantAdmin = strpos($file, 'admin/') === 0;
        if ($wantAdmin === $inAdmin && basename($file) === $current) {
            return ' active';
        }
    }
    return '';
}

/** plural(2, 'book') -> "2 books", plural(2, 'copy', 'copies') -> "2 copies" */
function plural(int $n, string $word, ?string $pluralWord = null): string
{
    return $n . ' ' . ($n === 1 ? $word : ($pluralWord ?? $word . 's'));
}

/** Where to go after login: the page the visitor wanted, or a default for the role. */
function after_login_target(array $user): string
{
    $intended = $_SESSION['intended'] ?? '';
    unset($_SESSION['intended']);
    if (is_string($intended) && $intended !== '' && $intended[0] === '/' && strpos($intended, '//') !== 0) {
        return $intended;
    }
    return in_array($user['role'], ['librarian', 'admin'], true) ? url('admin/index.php') : url('my.php');
}
