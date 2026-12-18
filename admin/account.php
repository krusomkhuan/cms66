<?php
require __DIR__ . '/_boot.php';
$user = require_login();
$title = 'บัญชีของฉัน'; $error = '';
if (is_post()) {
    [$old, $new, $conf] = array_map(fn($k) => is_string($_POST[$k] ?? null) ? $_POST[$k] : '', ['current', 'password', 'confirm']);
    $error = password_verify($old, $user['password_hash']) ? (string)password_error($new, $conf) : 'รหัสผ่านปัจจุบันไม่ถูกต้อง';
    if (!$error) {
        $user['password_hash'] = password_hash($new, PASSWORD_DEFAULT);
        db_update('users', (int)$user['id'], ['password_hash' => $user['password_hash']]);
        sign_in($user); flash('เปลี่ยนรหัสผ่านแล้ว อุปกรณ์อื่นที่เข้าระบบไว้จะถูกออกจากระบบ'); redirect('admin/account.php');
    }
}
require ROOT . '/partials/admin_head.php'; ?>
<div class="bar"><h1><?= $title ?></h1></div><p style="margin-bottom:20px"><?= e($user['display_name']) ?> (<?= e($user['username']) ?>)</p>
<h2>เปลี่ยนรหัสผ่าน</h2><form class="form" method="post" style="max-width:420px"><?= csrf_field() ?>
<label>รหัสผ่านปัจจุบัน<input class="field" type="password" name="current" required autocomplete="current-password"></label>
<label>รหัสผ่านใหม่ (อย่างน้อย 10 ตัวอักษร)<input class="field" type="password" name="password" required minlength="10" autocomplete="new-password"></label>
<label>ยืนยันรหัสผ่านใหม่<input class="field" type="password" name="confirm" required autocomplete="new-password"></label>
<div><button class="btn">เปลี่ยนรหัสผ่าน</button></div></form>
<?php require ROOT . '/partials/admin_foot.php';
