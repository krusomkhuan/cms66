<?php
require __DIR__ . '/_boot.php';
$user = require_owner();
$title = 'ตั้งค่า'; $error = '';
$v = ['lms_base_url' => setting('lms_base_url'), 'current_academic_year' => setting('current_academic_year'), 'current_term' => setting('current_term')];
if (is_post()) {
    foreach ($v as $k => $_) $v[$k] = post($k);
    $v['lms_base_url'] = rtrim($v['lms_base_url'], '/');
    if ($v['lms_base_url'] !== '' && !http_url($v['lms_base_url'])) $error = 'URL ของ Vocational Teacher ต้องขึ้นต้นด้วย http:// หรือ https://';
    elseif (!preg_match('/^2[4-6]\d\d$/', $v['current_academic_year']) || !in_array($v['current_term'], ['1', '2', '3'], true)) $error = 'กรุณาระบุปีการศึกษา พ.ศ. และภาคเรียนให้ถูกต้อง';
    else {
        $moved = $v['lms_base_url'] !== setting('lms_base_url');
        save_settings($v);
        $m = 'บันทึกแล้ว'; $ok = 'ok';
        // เปลี่ยนเครื่อง id ของวิชาอาจเปลี่ยน จึงจับคู่ใหม่ทันที
        if ($moved && $v['lms_base_url'] !== '') try { $m .= ' · ' . lms_pull(); }
        catch (RuntimeException $x) { if ($x instanceof mysqli_sql_exception) throw $x; $ok = 'bad'; $m .= ' แต่ยังจับคู่วิชากับที่อยู่ใหม่ไม่ได้ ปุ่มเข้าเรียนอาจพาไปผิดวิชา: ' . $x->getMessage(); }
        flash($m, $ok); redirect('admin/settings.php');
    }
}
require ROOT . '/partials/admin_head.php'; ?>
<div class="bar"><h1><?= $title ?></h1></div>
<form class="form" method="post"><?= csrf_field() ?>
<label>URL ของ Vocational Teacher<input class="field" type="url" name="lms_base_url" value="<?= e($v['lms_base_url']) ?>"><small>ใช้กับปุ่มเข้าเรียน เว้นว่างเพื่อซ่อนปุ่ม เปลี่ยนเป็น URL จริงเมื่อนำเว็บขึ้นเซิร์ฟเวอร์</small></label>
<div class="two"><label>ปีการศึกษา (พ.ศ.)<input class="field" name="current_academic_year" inputmode="numeric" maxlength="4" required value="<?= e($v['current_academic_year']) ?>"></label>
<label>ภาคเรียน<select class="field" name="current_term"><?php foreach (['1' => '1', '2' => '2', '3' => 'ฤดูร้อน'] as $k => $l): ?><option value="<?= $k ?>"<?= $v['current_term'] === (string)$k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach ?></select></label></div>
<div><button class="btn">บันทึก</button></div></form><p class="hint" style="margin-top:32px">เวอร์ชัน <?= APP_VERSION ?></p>
<?php require ROOT . '/partials/admin_foot.php';
