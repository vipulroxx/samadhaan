<?php
/*
 * Shared bootstrap: configuration, database connection, secure session,
 * security headers and small helpers used by every page.
 *
 * Configuration is read from environment variables, or from an optional
 * config.local.php (NOT committed) that returns an array, e.g.:
 *
 *   <?php return [
 *       'DB_HOST' => 'localhost',
 *       'DB_USER' => 'samadhaan',
 *       'DB_PASS' => 'a-strong-password',
 *       'DB_NAME' => 'samadhaan',
 *       'ADMIN_EMPLOYEE_IDS' => 'EMP99999',
 *   ];
 */

date_default_timezone_set('Asia/Kolkata');

$__local = [];
if (is_file(__DIR__ . '/config.local.php')) {
    $__local = require __DIR__ . '/config.local.php';
}

function cfg($key, $default = null)
{
    global $__local;
    if (is_array($__local) && array_key_exists($key, $__local)) {
        return $__local[$key];
    }
    $v = getenv($key);
    return ($v === false || $v === '') ? $default : $v;
}

// ---- Error handling: never show internals to visitors in production ----
$__debug = cfg('APP_DEBUG', '0') === '1';
ini_set('display_errors', $__debug ? '1' : '0');
ini_set('display_startup_errors', $__debug ? '1' : '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

set_exception_handler(function ($e) use ($__debug) {
    error_log('[samadhaan] ' . $e);
    if (!headers_sent()) {
        http_response_code(500);
    }
    echo $__debug ? '<pre>' . htmlspecialchars((string) $e) . '</pre>'
                  : 'Something went wrong. Please try again later.';
    exit();
});

// ---- HTTPS detection (works behind a reverse proxy / load balancer) ----
function is_https()
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443)
        || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');
}

// ---- Security headers ----
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
    if (is_https()) {
        header('Strict-Transport-Security: max-age=31536000');
    }
}

// ---- Secure session ----
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('SAMADHAANSESS');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// ---- Database ----
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn = mysqli_connect(
    cfg('DB_HOST', 'localhost'),
    cfg('DB_USER', 'root'),
    cfg('DB_PASS', ''),
    cfg('DB_NAME', 'samadhaan'),
    (int) cfg('DB_PORT', 3306)
);
mysqli_set_charset($conn, 'utf8mb4');

/** Run a prepared statement. Returns mysqli_result for SELECT, true otherwise. */
function db_query($sql, $types = '', array $params = [])
{
    global $conn;
    $stmt = mysqli_prepare($conn, $sql);
    if ($types !== '') {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    return $res === false ? true : $res;
}

// ---- Output escaping ----
// double_encode=false so legacy rows that were stored already-escaped
// don't render as "&amp;amp;". Still escapes < > " ' so it is XSS-safe.
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
}

function redirect($location)
{
    header('Location: ' . $location);
    exit();
}

// ---- Flash messages (instead of echoing ?error=... from the URL) ----
function flash($key, $value)
{
    $_SESSION['flash'][$key] = $value;
}

function get_flash($key, $default = null)
{
    if (!isset($_SESSION['flash'][$key])) {
        return $default;
    }
    $v = $_SESSION['flash'][$key];
    unset($_SESSION['flash'][$key]);
    return $v;
}

// ---- CSRF ----
function csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_verify()
{
    $sent = isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : '';
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SESSION['csrf_token'])
        || !hash_equals($_SESSION['csrf_token'], $sent)) {
        http_response_code(400);
        exit('Invalid or expired form. Please go back, reload the page and try again.');
    }
}

// ---- Authentication / authorization ----
function is_logged_in()
{
    return isset($_SESSION['id'], $_SESSION['employee_id']);
}

function is_admin()
{
    if (!is_logged_in()) {
        return false;
    }
    $admins = array_filter(array_map('trim', explode(',', (string) cfg('ADMIN_EMPLOYEE_IDS', 'EMP99999'))));
    return in_array($_SESSION['employee_id'], $admins, true);
}

function require_login()
{
    if (!is_logged_in()) {
        redirect('index.php');
    }
}

function require_admin()
{
    if (!is_admin()) {
        redirect('index.php');
    }
}

// ---- Image uploads ----
/**
 * Validates an uploaded image by its real content (not its file name) and
 * returns a data: URI, or null if missing/invalid.
 */
function read_uploaded_image($field, $maxBytes = 5242880)
{
    if (!isset($_FILES[$field]) || !is_array($_FILES[$field])
        || $_FILES[$field]['error'] !== UPLOAD_ERR_OK
        || !is_uploaded_file($_FILES[$field]['tmp_name'])
        || $_FILES[$field]['size'] <= 0 || $_FILES[$field]['size'] > $maxBytes) {
        return null;
    }
    $info = @getimagesize($_FILES[$field]['tmp_name']);
    $allowed = [IMAGETYPE_JPEG => 'image/jpeg', IMAGETYPE_PNG => 'image/png', IMAGETYPE_GIF => 'image/gif'];
    if ($info === false || !isset($allowed[$info[2]])) {
        return null;
    }
    return 'data:' . $allowed[$info[2]] . ';base64,' . base64_encode(file_get_contents($_FILES[$field]['tmp_name']));
}

/** Only allow our own base64 image data URIs to be placed in <img src>. */
function safe_image_src($value)
{
    $value = (string) $value;
    if (preg_match('#^data:image/(png|jpe?g|gif);base64,[A-Za-z0-9+/=]+$#', $value)) {
        return e($value);
    }
    return '';
}
