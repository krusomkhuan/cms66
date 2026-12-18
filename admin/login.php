<?php
require __DIR__ . '/_boot.php';
start_session();
if (current_user()) redirect('admin/');
$error = ''; $flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);
if (is_post()) {
    verify_csrf();
    $error = attempt_login(post('username'), is_string($_POST['password'] ?? null) ? $_POST['password'] : '');
    if ($error === null) redirect('admin/');
}
?><!doctype html>
<html lang="th"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>เข้าสู่ระบบหลังบ้าน</title>
<link rel="icon" type="image/svg+xml" href="<?= asset('favicon.svg') ?>"><link rel="stylesheet" href="<?= asset('css/base.css') ?>"><link rel="stylesheet" href="<?= asset('css/admin.css') ?>"><script src="<?= asset('js/password.js') ?>" defer></script></head>
<body class="gate"><main><h1>เข้าสู่ระบบ</h1>
<?php if ($error): ?><p class="alert bad" role="alert"><?= e($error) ?></p><?php endif ?>
<?php if ($flash): ?><p class="alert <?= $flash[0] === 'ok' ? '' : 'bad' ?>" role="status"><?= e($flash[1]) ?></p><?php endif ?>
<form method="post" class="form"><?= csrf_field() ?>
<label>ชื่อผู้ใช้<input class="field" name="username" required autofocus autocomplete="username" value="<?= e(post('username')) ?>"></label>
<label>รหัสผ่าน<input class="field" type="password" name="password" required autocomplete="current-password"></label>
<button class="btn">เข้าสู่ระบบ</button></form><a href="<?= url() ?>">กลับหน้าเว็บ</a></main></body></html>
