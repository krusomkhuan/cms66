<?php
declare(strict_types=1);

// เปิด session เฉพาะหลังบ้าน ผู้เข้าชมทั่วไปจึงไม่ได้รับคุกกี้
function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $dir = ROOT . '/storage/sessions';
    if (is_dir($dir) && is_writable($dir)) session_save_path(realpath($dir));
    ini_set('session.gc_maxlifetime', '14400');
    ini_set('session.use_strict_mode', '1');
    session_name('cms66_admin');
    session_set_cookie_params(['path' => BASE . '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => is_https()]);
    session_start();
    if (isset($_SESSION['seen']) && time() - $_SESSION['seen'] > 14400) $_SESSION = [];
    $_SESSION['seen'] = time();
    header('Cache-Control: no-store');
}

function csrf_token(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function verify_csrf(): void
{
    if (hash_equals(csrf_token(), post('csrf'))) return;
    http_response_code(403);
    // ไฟล์รวมใหญ่เกิน post_max_size จะทำให้ PHP ทิ้งข้อมูลทั้งฟอร์ม
    $big = !$_POST && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0;
    admin_message($big ? 'ไฟล์ใหญ่เกินกว่าที่เซิร์ฟเวอร์รับได้ (สูงสุด ' . ini_get('post_max_size') . ') กรุณาย่อไฟล์แล้วลองใหม่' : 'แบบฟอร์มหมดอายุ กรุณาย้อนกลับ รีเฟรชหน้า แล้วลองใหม่');
}
function admin_message(string $msg): never
{
    echo '<!doctype html><html lang="th"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>แจ้งเตือน</title><link rel="stylesheet" href="' . asset('css/base.css') . '"><main style="padding:48px 24px"><h1>ดำเนินการไม่ได้</h1><p>' . e($msg) . '</p><p><a href="' . url('admin/') . '">กลับหลังบ้าน</a></p></main>';
    exit;
}

function flash(string $msg, string $type = 'ok'): void { $_SESSION['flash'] = [$type, $msg]; }

function session_mark(string $hash): string { return hash('sha256', $hash); }
function current_user(): ?array
{
    static $u = false;
    if ($u !== false) return $u;
    $u = empty($_SESSION['uid']) ? null : db_one('SELECT * FROM users WHERE id = ? AND is_active = 1', [$_SESSION['uid']]);
    // เปลี่ยนรหัสผ่านแล้ว session เดิมในเครื่องอื่นใช้ต่อไม่ได้
    if ($u && !hash_equals(session_mark($u['password_hash']), $_SESSION['mark'] ?? '')) $u = null;
    return $u;
}
function require_login(): array
{
    start_session();
    $u = current_user();
    if (!$u) redirect('admin/login.php');
    if (is_post()) verify_csrf();
    return $u;
}
function require_owner(): array
{
    $u = require_login();
    if ($u['role'] !== 'owner') { http_response_code(403); admin_message('หน้านี้ใช้ได้เฉพาะเจ้าของเว็บ'); }
    return $u;
}
function sign_in(array $u): void
{
    session_regenerate_id(true);
    unset($_SESSION['csrf']);
    $_SESSION['uid'] = (int)$u['id'];
    $_SESSION['mark'] = session_mark($u['password_hash']);
}

// คืนข้อความผิดพลาด หรือ null เมื่อเข้าสู่ระบบสำเร็จ
function attempt_login(string $username, string $password): ?string
{
    $ip = inet_pton($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1') ?: inet_pton('127.0.0.1');
    $name = mb_substr($username, 0, 50);
    db_exec('DELETE FROM login_attempts WHERE attempted_at < NOW() - INTERVAL 1 DAY');
    $n = db_one('SELECT COALESCE(SUM(username = ?), 0) AS pair, COUNT(*) AS ip FROM login_attempts WHERE ip = ? AND attempted_at > NOW() - INTERVAL 15 MINUTE', [$name, $ip]);
    if ($n['pair'] >= 5 || $n['ip'] >= 20) return 'ลองผิดหลายครั้ง กรุณารอ 15 นาทีแล้วลองใหม่';

    $u = db_one('SELECT * FROM users WHERE username = ? AND is_active = 1', [$name]);
    // ตรวจ hash เสมอ เพื่อไม่ให้เวลาตอบกลับบอกใบ้ว่ามีชื่อผู้ใช้นี้หรือไม่
    $ok = password_verify($password, $u['password_hash'] ?? password_hash('x', PASSWORD_DEFAULT));
    if (!$u || !$ok) {
        db_insert('login_attempts', ['username' => $name, 'ip' => $ip]);
        return 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง';
    }
    if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
        $u['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        db_update('users', (int)$u['id'], ['password_hash' => $u['password_hash']]);
    }
    db_exec('DELETE FROM login_attempts WHERE username = ? AND ip = ?', [$name, $ip]);
    db_exec('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$u['id']]);
    sign_in($u);
    return null;
}

function password_error(string $p, string $confirm): ?string
{
    if (mb_strlen($p) < 10) return 'รหัสผ่านต้องยาวอย่างน้อย 10 ตัวอักษร';
    if (strlen($p) > 72) return 'รหัสผ่านยาวเกินไป (ไม่เกิน 72 ไบต์ อักษรไทย 1 ตัวนับเป็น 3 ไบต์)';
    return $p === $confirm ? null : 'รหัสผ่านทั้งสองช่องไม่ตรงกัน';
}
