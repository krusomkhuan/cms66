<?php
declare(strict_types=1);
define('INSTALLING', true);
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/auth.php';
require __DIR__ . '/app/backup.php';

if (is_installed()) { http_response_code(403); admin_message('ติดตั้งระบบแล้ว'); }
start_session();
$error = $fatal = '';

try {
    $c = $GLOBALS['config'];
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    if (!preg_match('/^[A-Za-z0-9_]+$/', $c['db_name'])) throw new RuntimeException('ชื่อฐานข้อมูลใช้ได้เฉพาะ a-z 0-9 และ _');
    try { $db = new mysqli($c['db_host'], $c['db_user'], $c['db_pass'], $c['db_name'], (int)$c['db_port']); }
    catch (mysqli_sql_exception $x) {
        if ($x->getCode() !== 1049) throw $x; // 1049 = ยังไม่มีฐานข้อมูล
        $db = new mysqli($c['db_host'], $c['db_user'], $c['db_pass'], null, (int)$c['db_port']);
        $db->query("CREATE DATABASE `{$c['db_name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
        $db->select_db($c['db_name']);
    }
    if ($db->query('SHOW TABLES')->num_rows) $fatal = "ฐานข้อมูล {$c['db_name']} มีตารางอยู่แล้ว ระบบจะไม่เขียนทับ ให้ใช้ฐานข้อมูลเปล่า (ไม่ต้องนำเข้า schema.sql เอง หน้านี้สร้างตารางให้) โดยเปลี่ยน db_name ใน config/config.php เป็นชื่อใหม่ หรือลบตารางเดิมถ้าแน่ใจว่าไม่ใช้แล้ว";
} catch (Throwable $x) {
    error_log((string)$x);
    $fatal = 'เชื่อมต่อฐานข้อมูลไม่ได้ ตรวจสอบว่าเปิด MySQL แล้ว และค่าใน config/config.php ถูกต้อง';
}
foreach (['config', 'uploads', 'storage/sessions'] as $d) if (!is_writable(ROOT . "/$d")) $fatal = $fatal ?: "โฟลเดอร์ $d เขียนไม่ได้ กรุณาปรับสิทธิ์";

if (is_post() && !$fatal && post('action') === 'restore') {
    verify_csrf();
    try {
        $p = backup_path(post('file'));
        if (!$p) throw new RuntimeException('ไม่พบไฟล์สำรองที่เลือก');
        $db->set_charset('utf8mb4');
        $r = backup_restore($db, $p);
        file_put_contents(ROOT . '/config/installed.lock', date('c'));
        flash('กู้คืนแล้ว: ข้อมูล ' . number_format($r['rows']) . ' รายการ ไฟล์ ' . number_format($r['files']) . ' ไฟล์ เข้าสู่ระบบด้วยบัญชีเดิมได้เลย');
        redirect('admin/login.php');
    } catch (RuntimeException $x) { $error = $x->getMessage(); }
} elseif (is_post() && !$fatal) {
    verify_csrf();
    $user = post('username');
    $name = post('display_name');
    $pass = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $conf = is_string($_POST['confirm'] ?? null) ? $_POST['confirm'] : '';
    if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $user)) $error = 'ชื่อผู้ใช้ต้องเป็น a-z 0-9 . _ - ความยาว 3–50 ตัว';
    elseif ($name === '' || mb_strlen($name) > 120) $error = 'กรุณากรอกชื่อที่แสดง ไม่เกิน 120 ตัวอักษร';
    else $error = (string)password_error($pass, $conf);
    if (!$error) {
        $db->set_charset('utf8mb4');
        $db->multi_query(file_get_contents(ROOT . '/database/schema.sql'));
        do { if ($r = $db->store_result()) $r->free(); } while ($db->more_results() && $db->next_result());
        $id = db_insert('users', ['username' => $user, 'password_hash' => password_hash($pass, PASSWORD_DEFAULT), 'display_name' => $name, 'role' => 'owner']);
        file_put_contents(ROOT . '/config/installed.lock', date('c'));
        sign_in(db_one('SELECT * FROM users WHERE id = ?', [$id]));
        flash('ติดตั้งเรียบร้อย เริ่มจากรายการเตรียมเว็บด้านล่างได้เลย');
        redirect('admin/');
    }
}
?>
<!doctype html>
<html lang="th"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<title>ติดตั้งเว็บไซต์</title><link rel="icon" type="image/svg+xml" href="<?= asset('favicon.svg') ?>"><link rel="stylesheet" href="<?= asset('css/base.css') ?>"><link rel="stylesheet" href="<?= asset('css/admin.css') ?>"><script src="<?= asset('js/password.js') ?>" defer></script></head>
<body class="gate"><main><h1>ติดตั้งเว็บไซต์</h1>
<?php if ($fatal): ?><p class="alert bad" role="alert"><?= e($fatal) ?></p>
<?php else: ?>
<p>ระบบจะสร้างตารางในฐานข้อมูล <b><?= e($c['db_name']) ?></b> และบัญชีเจ้าของเว็บ</p>
<?php if ($error): ?><p class="alert bad" role="alert"><?= e($error) ?></p><?php endif ?>
<form method="post" class="form"><?= csrf_field() ?>
<label>ชื่อที่แสดง<input class="field" name="display_name" required maxlength="120" value="<?= e(post('display_name') ?: 'ครูสมควร สากำ') ?>"></label>
<label>ชื่อผู้ใช้<input class="field" name="username" required autocomplete="username" pattern="[A-Za-z0-9._\-]{3,50}" value="<?= e(post('username')) ?>"></label>
<label>รหัสผ่าน (อย่างน้อย 10 ตัวอักษร)<input class="field" type="password" name="password" required minlength="10" autocomplete="new-password"></label>
<label>ยืนยันรหัสผ่าน<input class="field" type="password" name="confirm" required autocomplete="new-password"></label>
<button class="btn">ติดตั้ง</button></form>
<?php if ($backups = class_exists('ZipArchive') ? backup_list() : []): ?><form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="action" value="restore"><fieldset><legend>หรือกู้คืนจากไฟล์สำรอง</legend>
<label>ไฟล์สำรองใน storage/backups<select class="field" name="file"><?php foreach ($backups as $b): ?><option value="<?= e($b['name']) ?>"><?= e($b['name']) ?> (<?= size_text($b['size']) ?>)</option><?php endforeach ?></select></label><div><button class="btn line">กู้คืน</button></div></fieldset></form><?php endif ?>
<?php endif ?></main></body></html>
