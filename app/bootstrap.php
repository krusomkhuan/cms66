<?php
declare(strict_types=1);

const ROOT = __DIR__ . '/..';
const APP_VERSION = '1.2.0';
date_default_timezone_set('Asia/Bangkok'); // php.ini ของ XAMPP ตั้งเป็น Europe/Berlin
mb_internal_encoding('UTF-8');

if (!is_file(ROOT . '/config/config.php')) {
    http_response_code(503);
    header('Content-Type: text/plain; charset=utf-8');
    exit('ยังไม่มีไฟล์ config/config.php ให้คัดลอกจาก config/config.example.php');
}
$GLOBALS['config'] = require ROOT . '/config/config.php';
$debug = !empty($GLOBALS['config']['debug']);
ini_set('display_errors', $debug ? '1' : '0');
error_reporting(E_ALL);

// path ของเว็บ เช่น /cms66 ตรวจหาเองจึงย้ายโฟลเดอร์ได้
$dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
if (realpath(dirname($_SERVER['SCRIPT_FILENAME'] ?? '')) === realpath(ROOT . '/admin')) $dir = str_replace('\\', '/', dirname($dir));
define('BASE', rtrim($dir, '/'));

set_exception_handler(function (Throwable $e) use ($debug) {
    error_log((string)$e);
    while (ob_get_level()) ob_end_clean();
    if (!headers_sent()) http_response_code(500);
    echo '<!doctype html><html lang="th"><meta charset="utf-8"><title>ระบบขัดข้อง</title><p>ระบบขัดข้องชั่วคราว กรุณาลองใหม่อีกครั้ง</p>';
    if ($debug) echo '<pre>' . htmlspecialchars((string)$e) . '</pre>';
});

// เว็บจริง: ใส่ site_url ที่ขึ้นต้นด้วย https:// ใน config.php แล้วทุกหน้าจะถูกบังคับใช้ HTTPS
function is_https(): bool
{
    $h = strtolower((string)($_SERVER['HTTPS'] ?? ''));
    return ($h !== '' && $h !== 'off') || strtolower(trim(explode(',', $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')[0])) === 'https';
}
function site_origin(): string
{
    if (preg_match('~^https?://[^/?#\s]+~i', (string)($GLOBALS['config']['site_url'] ?? ''), $m)) return $m[0];
    $host = (string)($_SERVER['HTTP_HOST'] ?? '');
    return (is_https() ? 'https://' : 'http://') . (preg_match('/^[A-Za-z0-9.-]+(:\d+)?$|^\[[0-9a-fA-F:]+\](:\d+)?$/', $host) ? $host : 'localhost');
}
if (str_starts_with(strtolower((string)($GLOBALS['config']['site_url'] ?? '')), 'https://')) {
    if (!is_https()) {
        $path = preg_replace('/[\r\n]/', '', $_SERVER['REQUEST_URI'] ?? '/');
        header('Location: ' . site_origin() . '/' . ltrim($path, '/'), true, in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true) ? 301 : 303);
        exit;
    }
    header('Strict-Transport-Security: max-age=2592000');
}

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header_remove('X-Powered-By');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob:; style-src 'self' 'unsafe-inline'; frame-src https://www.youtube-nocookie.com; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");

require __DIR__ . '/db.php';
require __DIR__ . '/helpers.php';

function is_installed(): bool { return is_file(ROOT . '/config/installed.lock'); }
if (!defined('INSTALLING')) { if (!is_installed()) redirect('install.php'); db_upgrade(); }
