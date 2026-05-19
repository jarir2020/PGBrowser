<?php
// Load .env
$envPath = __DIR__ . '/.env';
if (file_exists($envPath)) {
    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if (empty($line) || $line[0] === '#') continue;
        if (strpos($line, '=') !== false) {
            [$key, $value] = explode('=', $line, 2);
            $_ENV[trim($key)] = trim($value);
        }
    }
}

define('PG_HOST',      $_ENV['PG_HOST']      ?? '127.0.0.1');
define('PG_PORT',      $_ENV['PG_PORT']      ?? '5433');
define('PG_USER',      $_ENV['PG_USER']      ?? 'postgres');
define('PG_PASSWORD',  $_ENV['PG_PASSWORD']  ?? '');
define('APP_USERNAME', $_ENV['APP_USERNAME'] ?? 'admin');
define('APP_PASSWORD', $_ENV['APP_PASSWORD'] ?? 'admin');
define('APP_SECRET',   $_ENV['APP_SECRET']   ?? 'default_secret');
define('APP_NAME',     'PG Browser');
define('ROWS_PER_PAGE', 25);

if (session_status() === PHP_SESSION_NONE) {
    session_name('pgbrowser_sess');
    session_start();
}

function url(string $page, array $params = []): string {
    static $base = null;
    if ($base === null) {
        $base = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');
    }
    $path = $base . '/' . ltrim($page, '/');
    // Embed db/schema/table as path segments for DB-scoped pages
    static $pathPages = ['tables','query','import','export','data','structure'];
    if (in_array($page, $pathPages) && isset($params['db'])) {
        $path .= '/' . rawurlencode($params['db']);
        unset($params['db']);
        if (isset($params['schema']) && isset($params['table'])) {
            $path .= '/' . rawurlencode($params['schema'])
                  . '/' . rawurlencode($params['table']);
            unset($params['schema'], $params['table']);
        }
    }
    if ($params) $path .= '?' . http_build_query($params);
    return $path;
}

function isLoggedIn(): bool {
    return isset($_SESSION['pgb_auth']) && $_SESSION['pgb_auth'] === true;
}

function requireAuth(): void {
    if (!isLoggedIn()) {
        header('Location: ' . url('login'));
        exit;
    }
}

function doLogin(string $u, string $p): bool {
    if ($u === APP_USERNAME && $p === APP_PASSWORD) {
        session_regenerate_id(true);
        $_SESSION['pgb_auth'] = true;
        $_SESSION['pgb_user'] = $u;
        return true;
    }
    return false;
}

function doLogout(): void {
    session_unset();
    session_destroy();
}

function redirect(string $url): void {
    header('Location: ' . $url);
    exit;
}

function h(mixed $val): string {
    return htmlspecialchars((string)$val, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

function flash(string $msg, string $type = 'success'): void {
    $_SESSION['pgb_flash'] = ['msg' => $msg, 'type' => $type];
}

function getFlash(): ?array {
    if (isset($_SESSION['pgb_flash'])) {
        $f = $_SESSION['pgb_flash'];
        unset($_SESSION['pgb_flash']);
        return $f;
    }
    return null;
}

function currentDb(): string {
    if (isset($_GET['db']) && $_GET['db'] !== '') {
        $_SESSION['pgb_db'] = $_GET['db'];
    }
    return $_SESSION['pgb_db'] ?? 'postgres';
}

function currentSchema(): string {
    return $_GET['schema'] ?? 'public';
}
