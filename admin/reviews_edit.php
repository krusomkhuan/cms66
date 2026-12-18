<?php
require __DIR__ . '/_boot.php';
$user = require_login();
$id = (int)get('id');
$row = $id ? db_one('SELECT * FROM testimonials WHERE id = ?', [$id]) : null;
if ($id && !$row) { http_response_code(404); admin_message('ไม่พบรีวิวนี้ อาจถูกลบไปแล้ว'); }
$title = $row ? 'แก้ไขรีวิว' : 'เพิ่มรีวิว'; $error = '';
$v = $row ?? ['reviewer_name' => '', 'reviewer_type' => 'student', 'detail' => '', 'quote' => '', 'received_on' => null, 'consent_confirmed' => 0, 'consent_note' => '', 'status' => 'draft', 'sort_order' => 0];
if (is_post()) {
    foreach (['reviewer_name', 'detail', 'quote', 'consent_note'] as $k) $v[$k] = post($k);
    $v['reviewer_type'] = isset(REVIEWER_TYPES[post('reviewer_type')]) ? post('reviewer_type') : 'student';
    $v['sort_order'] = max(0, min(999, (int)post('sort_order')));
    $v['consent_confirmed'] = (int)isset($_POST['consent']); $v['status'] = isset($_POST['published']) ? 'published' : 'draft';
    try {
        if ($v['reviewer_name'] === '' || mb_strlen($v['reviewer_name']) > 120) throw new RuntimeException('กรุณากรอกชื่อที่แสดง ไม่เกิน 120 ตัวอักษร');
        if ($v['quote'] === '' || mb_strlen($v['quote']) > 2000) throw new RuntimeException('กรุณากรอกข้อความรีวิว ไม่เกิน 2,000 ตัวอักษร');
        if (mb_strlen($v['detail']) > 200 || mb_strlen($v['consent_note']) > 255) throw new RuntimeException('รายละเอียดหรือบันทึกความยินยอมยาวเกินไป');
        $v['received_on'] = thai_date_input('at', 'วันที่ได้รับ');
        if ($v['status'] === 'published' && !$v['consent_confirmed']) throw new RuntimeException('ต้องยืนยันความยินยอมก่อนเผยแพร่ หรือบันทึกเป็นฉบับร่าง');
        $save = array_intersect_key($v, array_flip(['reviewer_name', 'reviewer_type', 'detail', 'quote', 'received_on', 'consent_note', 'status', 'sort_order'])) + consent_columns((bool)$v['consent_confirmed'], $row, (int)$user['id']);
        if ($row) db_update('testimonials', $id, $save); else db_insert('testimonials', $save);
        flash($v['status'] === 'published' ? 'บันทึกและเผยแพร่แล้ว' : 'บันทึกเป็นฉบับร่างแล้ว'); redirect('admin/reviews.php');
    } catch (RuntimeException $x) { if ($x instanceof mysqli_sql_exception) throw $x; $error = $x->getMessage(); }
}
require ROOT . '/partials/admin_head.php'; ?>
<div class="bar"><h1><?= $title ?></h1><a href="reviews.php">กลับไปรายการรีวิว</a></div>
<form class="form" method="post"><?= csrf_field() ?>
<label>ข้อความรีวิว<textarea class="field" name="quote" rows="6" required maxlength="2000"><?= e($v['quote']) ?></textarea><small>ใช้ข้อความจริงตามที่ได้รับ</small></label>
<div class="two"><label>ชื่อที่แสดง<input class="field" name="reviewer_name" required maxlength="120" value="<?= e($v['reviewer_name']) ?>"><small>ใช้ชื่อเล่นหรือชื่อย่อได้ ตามที่เจ้าตัวยินยอม</small></label>
<label>ผู้ให้ข้อความ<select class="field" name="reviewer_type"><?php foreach (REVIEWER_TYPES as $k => $l): ?><option value="<?= $k ?>"<?= $v['reviewer_type'] === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach ?></select></label></div>
<div class="two"><label>รายละเอียด<input class="field" name="detail" maxlength="200" placeholder="เช่น ปวส.2 ปีการศึกษา 2569" value="<?= e($v['detail']) ?>"></label><label>ลำดับการแสดง<input class="field" type="number" name="sort_order" min="0" max="999" value="<?= (int)$v['sort_order'] ?>"></label></div>
<?= thai_date_fields('at', 'วันที่ได้รับ (ไม่ใส่ก็ได้)', $v['received_on']) ?>
<fieldset><legend>ความยินยอมและการเผยแพร่</legend><label class="check"><input type="checkbox" name="consent"<?= $v['consent_confirmed'] ? ' checked' : '' ?>>เจ้าของข้อความยินยอมให้แสดงข้อความและชื่อนี้บนเว็บไซต์แล้ว (ผู้เยาว์ต้องมีความยินยอมจากผู้ปกครองด้วย)</label><?php if ($info = consent_info($row)): ?><small><?= e($info) ?></small><?php endif ?>
<label>หลักฐานความยินยอม<input class="field" name="consent_note" maxlength="255" placeholder="เช่น ข้อความ LINE วันที่ 5 ธ.ค. 2569" value="<?= e($v['consent_note']) ?>"><small>เห็นเฉพาะหลังบ้าน</small></label>
<label class="check"><input type="checkbox" name="published"<?= $v['status'] === 'published' ? ' checked' : '' ?>>เผยแพร่บนหน้าเว็บ</label></fieldset>
<div class="row"><button class="btn">บันทึก</button><a class="btn line" href="reviews.php">ยกเลิก</a></div></form>
<?php require ROOT . '/partials/admin_foot.php';
