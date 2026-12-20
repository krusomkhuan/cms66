<?php // ต้องกำหนด $title และ $user ก่อนเรียก
$menu = ['index' => 'ภาพรวม', 'profile' => 'ประวัติและปรัชญา', 'portfolio' => 'ผลงานและเกียรติบัตร', 'textbooks' => 'ผลงานแต่งตำราเรียน', 'systems' => 'ผลงานระบบที่พัฒนา', 'courses' => 'วิชาที่สอน', 'schedule' => 'ตารางสอน', 'posts' => 'คลังความรู้', 'albums' => 'ผลงานนักศึกษา', 'reviews' => 'รีวิว', 'comments' => 'คอมเมนต์', 'categories' => 'หมวดหมู่', 'media' => 'คลังไฟล์', 'social' => 'ช่องทางติดต่อ'];
if ($user['role'] === 'owner') $menu += ['users' => 'ผู้ใช้', 'settings' => 'ตั้งค่า', 'backup' => 'สำรองข้อมูล', 'health' => 'ตรวจความพร้อม'];
if ($wait = comments_waiting()) $menu['comments'] .= " ($wait)";
$here = preg_replace('/_edit$/', '', basename($_SERVER['SCRIPT_NAME'], '.php'));
$flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);
?><!doctype html>
<html lang="th"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<title><?= e($title) ?> | หลังบ้าน</title>
<link rel="icon" type="image/svg+xml" href="<?= asset('favicon.svg') ?>"><link rel="stylesheet" href="<?= asset('css/base.css') ?>"><link rel="stylesheet" href="<?= asset('css/admin.css') ?>"><script src="<?= asset('js/password.js') ?>" defer></script><script src="<?= asset('js/admin.js') ?>" defer></script></head>
<body class="app"><aside aria-label="เมนูหลังบ้าน"><strong>หลังบ้าน</strong>
<?php foreach ($menu as $k => $l): ?><a href="<?= url('admin/' . ($k === 'index' ? '' : "$k.php")) ?>"<?= $here === $k ? ' aria-current="page"' : '' ?>><?= $l ?></a><?php endforeach ?>
<div class="end"><a href="<?= url() ?>" target="_blank">ดูหน้าเว็บ</a><a href="<?= url('admin/account.php') ?>"<?= $here === 'account' ? ' aria-current="page"' : '' ?>>บัญชีของฉัน</a><form method="post" action="<?= url('admin/logout.php') ?>"><?= csrf_field() ?><button>ออกจากระบบ</button></form></div></aside>
<main>
<?php if ($flash): ?><p class="alert <?= $flash[0] === 'ok' ? '' : 'bad' ?>" role="status"><?= e($flash[1]) ?></p><?php endif ?>
<?php if (!empty($error)): ?><p class="alert bad" role="alert"><?= e($error) ?></p><?php endif ?>
