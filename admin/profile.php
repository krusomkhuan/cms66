<?php
require __DIR__ . '/_boot.php';
$user = require_login();
$title = 'ประวัติและปรัชญา'; $error = '';
$limits = ['site_name' => 120, 'affiliation' => 300, 'tagline' => 200, 'intro' => 1500, 'bio' => 10000, 'philosophy' => 3000];
$labels = ['site_name' => 'ชื่อที่แสดง', 'affiliation' => 'สังกัด', 'tagline' => 'ข้อความใต้ชื่อ', 'intro' => 'คำแนะนำตัว', 'bio' => 'ประวัติ', 'philosophy' => 'ปรัชญาการสอน'];
$v = []; foreach ($limits as $k => $_) $v[$k] = setting($k);
$hl = array_pad(json_decode(setting('teaching_highlights', '[]'), true) ?: [], 3, ['title' => '', 'text' => '']);
if (is_post()) {
    foreach ($limits as $k => $_) $v[$k] = post($k);
    foreach ([0, 1, 2] as $i) $hl[$i] = ['title' => mb_substr(post("hl_title_$i"), 0, 80), 'text' => mb_substr(post("hl_text_$i"), 0, 250)];
    try {
        if ($v['site_name'] === '') throw new RuntimeException('กรุณากรอกชื่อที่แสดง');
        foreach ($limits as $k => $max) if (mb_strlen($v[$k]) > $max) throw new RuntimeException("{$labels[$k]}ยาวเกิน $max ตัวอักษร");
        foreach ($hl as $h) if ($h['title'] === '' && $h['text'] !== '') throw new RuntimeException('จุดเด่นแต่ละข้อต้องมีหัวข้อ');
        $save = $v + ['teaching_highlights' => json_encode(array_values(array_filter($hl, fn($h) => $h['title'] !== '')), JSON_UNESCAPED_UNICODE)];
        if (isset($_POST['remove_portrait'])) $save['portrait_media_id'] = '';
        if (has_upload('portrait')) $save['portrait_media_id'] = (string)store_upload($_FILES['portrait'], (int)$user['id'], false, $v['site_name']);
        save_settings($save); flash('บันทึกแล้ว'); redirect('admin/profile.php');
    } catch (RuntimeException $x) { if ($x instanceof mysqli_sql_exception) throw $x; $error = $x->getMessage(); }
}
$pic = setting('portrait_media_id') ? db_one('SELECT * FROM media WHERE id = ?', [(int)setting('portrait_media_id')]) : null;
require ROOT . '/partials/admin_head.php'; ?>
<div class="bar"><h1><?= $title ?></h1></div>
<form class="form" method="post" enctype="multipart/form-data"><?= csrf_field() ?>
<fieldset><legend>หน้าแรก</legend>
<label>ชื่อที่แสดง<input class="field" name="site_name" required maxlength="120" value="<?= e($v['site_name']) ?>"></label>
<label>ข้อความใต้ชื่อ<input class="field" name="tagline" maxlength="200" value="<?= e($v['tagline']) ?>"></label>
<?php if ($pic): ?><div class="now"><img src="<?= media_url($pic['path'], true) ?>" alt=""><label class="check"><input type="checkbox" name="remove_portrait">เอารูปนี้ออก</label></div><?php endif ?>
<label><?= $pic ? 'เปลี่ยนรูปถ่าย' : 'รูปถ่าย' ?><input class="field" type="file" name="portrait" accept="image/jpeg,image/png,image/webp"><small>แนะนำภาพแนวตั้ง เห็นใบหน้าชัด</small></label>
<label>คำแนะนำตัว<textarea class="field" name="intro" rows="4" maxlength="1500"><?= e($v['intro']) ?></textarea></label></fieldset>
<fieldset><legend>จุดเด่นในการสอน (สูงสุด 3 ข้อ)</legend><?php foreach ($hl as $i => $h): if ($i > 2) break; ?><div class="two"><label>หัวข้อที่ <?= $i + 1 ?><input class="field" name="hl_title_<?= $i ?>" maxlength="80" value="<?= e($h['title']) ?>"></label><label>คำอธิบาย<input class="field" name="hl_text_<?= $i ?>" maxlength="250" value="<?= e($h['text']) ?>"></label></div><?php endforeach ?></fieldset>
<fieldset><legend>หน้าเกี่ยวกับครู</legend><label>ปรัชญาการสอน<textarea class="field" name="philosophy" rows="4" maxlength="3000"><?= e($v['philosophy']) ?></textarea></label>
<label>ประวัติ<textarea class="field" name="bio" rows="8" maxlength="10000"><?= e($v['bio']) ?></textarea></label></fieldset>
<label>สังกัด (แสดงท้ายเว็บ)<textarea class="field" name="affiliation" rows="2" maxlength="300"><?= e($v['affiliation']) ?></textarea></label>
<div><button class="btn">บันทึก</button></div></form>
<?php require ROOT . '/partials/admin_foot.php';
