<?php
require __DIR__ . '/_boot.php';
$user = require_login();
$id = (int)get('id');
$row = $id ? db_one('SELECT * FROM portfolio_items WHERE id = ?', [$id]) : null;
if ($id && !$row) { http_response_code(404); admin_message('ไม่พบรายการนี้ อาจถูกลบไปแล้ว'); }
$cats = db_all('SELECT id, name FROM portfolio_categories ORDER BY sort_order, id');
$title = $row ? 'แก้ไขผลงาน' : 'เพิ่มผลงาน';
$error = '';

// แยกวันที่ในฐานข้อมูลเป็นช่อง ปี พ.ศ./เดือน/วัน
$split = function (?string $d, string $prec): array {
    if (!$d) return ['', '', ''];
    [$y, $m, $day] = array_map('intval', explode('-', $d));
    return [(string)($y + 543), $prec === 'year' ? '' : (string)$m, $prec === 'day' ? (string)$day : ''];
};
// คืน [วันที่ ค.ศ., ความละเอียด]
$parse = function (string $pre, string $label): array {
    [$y, $m, $d] = [post("{$pre}_y"), post("{$pre}_m"), post("{$pre}_d")];
    if ($y === '' && $m === '' && $d === '') return [null, null];
    if (!preg_match('/^2[4-6]\d\d$/', $y)) throw new RuntimeException("$label: กรุณากรอกปีเป็น พ.ศ. 4 หลัก เช่น 2569");
    if ($d !== '' && $m === '') throw new RuntimeException("$label: ระบุวันแล้วต้องเลือกเดือนด้วย");
    $yy = (int)$y - 543; $mm = $m === '' ? 1 : (int)$m; $dd = $d === '' ? 1 : (int)$d;
    if (!checkdate($mm, $dd, $yy)) throw new RuntimeException("$label: ไม่มีวันที่นี้ในปฏิทิน");
    return [sprintf('%04d-%02d-%02d', $yy, $mm, $dd), $d !== '' ? 'day' : ($m !== '' ? 'month' : 'year')];
};

$v = $row ?? ['title' => '', 'organization' => '', 'category_id' => (int)get('cat'), 'award_level' => 'none', 'description' => '', 'external_url' => '', 'is_featured' => 0, 'is_current' => 0, 'status' => 'draft', 'image_id' => null, 'file_id' => null, 'start_date' => null, 'end_date' => null, 'date_precision' => 'year'];
[$sy, $sm, $sd] = $split($v['start_date'], $v['date_precision']);
[$ey, $em, $ed] = $split($v['end_date'], $v['date_precision']);

if (is_post()) {
    $v = array_merge($v, [
        'title' => post('title'), 'organization' => post('organization'), 'category_id' => (int)post('category_id'),
        'award_level' => isset(AWARD_LEVELS[post('award_level')]) ? post('award_level') : 'none',
        'description' => post('description'), 'external_url' => post('external_url'),
        'is_featured' => (int)isset($_POST['is_featured']), 'is_current' => (int)isset($_POST['is_current']),
        'status' => isset($_POST['published']) ? 'published' : 'draft',
    ]);
    [$sy, $sm, $sd, $ey, $em, $ed] = array_map('post', ['start_y', 'start_m', 'start_d', 'end_y', 'end_m', 'end_d']);
    $new = [];
    try {
        if ($v['title'] === '' || mb_strlen($v['title']) > 255) throw new RuntimeException('กรุณากรอกชื่อรายการ ไม่เกิน 255 ตัวอักษร');
        if (mb_strlen($v['organization']) > 255) throw new RuntimeException('ชื่อหน่วยงานยาวเกิน 255 ตัวอักษร');
        if (mb_strlen($v['description']) > 5000) throw new RuntimeException('รายละเอียดยาวเกิน 5,000 ตัวอักษร');
        if (!in_array($v['category_id'], array_map('intval', array_column($cats, 'id')), true)) throw new RuntimeException('กรุณาเลือกหมวด');
        if ($v['external_url'] !== '' && !http_url($v['external_url'])) throw new RuntimeException('ลิงก์ต้องขึ้นต้นด้วย http:// หรือ https://');
        [$start, $prec] = $parse('start', 'วันที่เริ่ม');
        [$end, $endPrec] = $v['is_current'] ? [null, null] : $parse('end', 'วันที่สิ้นสุด');
        if (($end || $v['is_current']) && !$start) throw new RuntimeException('กรุณากรอกวันที่เริ่มด้วย');
        if ($end && $endPrec !== $prec) throw new RuntimeException('วันที่เริ่มและสิ้นสุดต้องละเอียดเท่ากัน เช่น ระบุเฉพาะปีทั้งคู่');
        if ($end && $end < $start) throw new RuntimeException('วันที่สิ้นสุดต้องไม่อยู่ก่อนวันที่เริ่ม');

        foreach (['image_id', 'file_id'] as $k) if (isset($_POST["remove_$k"])) $v[$k] = null;
        if (has_upload('image')) $new[] = $v['image_id'] = store_upload($_FILES['image'], (int)$user['id'], false, $v['title']);
        if (has_upload('file')) $new[] = $v['file_id'] = store_upload($_FILES['file'], (int)$user['id'], true, $v['title']);
        $save = array_intersect_key($v, array_flip(['title', 'organization', 'category_id', 'award_level', 'description', 'is_featured', 'is_current', 'status', 'image_id', 'file_id']))
            + ['external_url' => $v['external_url'] ?: null, 'start_date' => $start, 'end_date' => $end, 'date_precision' => $prec ?? 'year'];
        if ($row) db_update('portfolio_items', $id, $save); else $id = db_insert('portfolio_items', $save);
        flash($v['status'] === 'published' ? 'บันทึกและเผยแพร่แล้ว' : 'บันทึกเป็นฉบับร่างแล้ว');
        redirect('admin/portfolio.php');
    } catch (RuntimeException $x) {
        if ($x instanceof mysqli_sql_exception) throw $x;
        foreach ($new as $m) delete_media($m); // ไฟล์แรกผ่านแต่ไฟล์ถัดมาไม่ผ่าน: ไม่ทิ้งไฟล์ค้างไว้
        $v['image_id'] = $row['image_id'] ?? null; $v['file_id'] = $row['file_id'] ?? null;
        $error = $x->getMessage();
    }
}
$img = $v['image_id'] ? db_one('SELECT * FROM media WHERE id = ?', [$v['image_id']]) : null;
$doc = $v['file_id'] ? db_one('SELECT * FROM media WHERE id = ?', [$v['file_id']]) : null;
$date = function (string $pre, string $label, $y, $m, $d) { ?>
<div><b><?= $label ?></b><div class="three">
<label><span class="hint">ปี พ.ศ.</span><input class="field" name="<?= $pre ?>_y" inputmode="numeric" maxlength="4" placeholder="2569" value="<?= e($y) ?>"></label>
<label><span class="hint">เดือน (ไม่บังคับ)</span><select class="field" name="<?= $pre ?>_m"><option value="">ไม่ระบุ</option><?php foreach (TH_MONTHS as $i => $n): ?><option value="<?= $i ?>"<?= (string)$m === (string)$i ? ' selected' : '' ?>><?= $n ?></option><?php endforeach ?></select></label>
<label><span class="hint">วันที่ (ไม่บังคับ)</span><input class="field" name="<?= $pre ?>_d" inputmode="numeric" maxlength="2" value="<?= e($d) ?>"></label></div></div>
<?php };
require ROOT . '/partials/admin_head.php'; ?>
<div class="bar"><h1><?= $title ?></h1><a href="portfolio.php">กลับไปรายการทั้งหมด</a></div>
<form class="form" method="post" enctype="multipart/form-data"><?= csrf_field() ?>
<label>ชื่อรายการ<input class="field" name="title" required maxlength="255" value="<?= e($v['title']) ?>"></label>
<div class="two"><label>หมวด<select class="field" name="category_id" required><option value="">เลือกหมวด</option><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>"<?= (int)$v['category_id'] === (int)$c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach ?></select></label>
<label>ระดับรางวัล<select class="field" name="award_level"><?php foreach (AWARD_LEVELS as $k => $l): ?><option value="<?= $k ?>"<?= $v['award_level'] === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach ?></select></label></div>
<label>หน่วยงานหรือสถาบัน<input class="field" name="organization" maxlength="255" value="<?= e($v['organization']) ?>"></label>
<fieldset><legend>ช่วงเวลา</legend><?php $date('start', 'เริ่ม หรือวันที่ได้รับ', $sy, $sm, $sd); $date('end', 'สิ้นสุด (ถ้ามี)', $ey, $em, $ed) ?>
<label class="check"><input type="checkbox" name="is_current"<?= $v['is_current'] ? ' checked' : '' ?>>ยังทำอยู่ถึงปัจจุบัน</label></fieldset>
<label>รายละเอียด<textarea class="field" name="description" rows="5" maxlength="5000"><?= e($v['description']) ?></textarea></label>
<label>ลิงก์ที่เกี่ยวข้อง<input class="field" type="url" name="external_url" maxlength="500" placeholder="https://" value="<?= e($v['external_url']) ?>"></label>
<fieldset><legend>ไฟล์แนบ (ไม่เกิน 20 MB ต่อไฟล์)</legend>
<?php if ($img): ?><div class="now"><img src="<?= media_url($img['path'], true) ?>" alt=""><label class="check"><input type="checkbox" name="remove_image_id">เอาภาพนี้ออก</label></div><?php endif ?>
<label><?= $img ? 'เปลี่ยนภาพ' : 'ภาพ' ?> (JPG, PNG, WebP)<input class="field" type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>
<?php if ($doc): ?><div class="now"><a href="<?= media_url($doc['path']) ?>" target="_blank"><?= e($doc['original_name']) ?></a><label class="check"><input type="checkbox" name="remove_file_id">เอาไฟล์นี้ออก</label></div><?php endif ?>
<label><?= $doc ? 'เปลี่ยนไฟล์' : 'ไฟล์เกียรติบัตรหรือเอกสาร' ?> (PDF หรือภาพ)<input class="field" type="file" name="file" accept=".pdf,image/jpeg,image/png,image/webp"></label>
<small>ไฟล์ของรายการที่เผยแพร่ ผู้เข้าชมทุกคนเปิดดูได้ ควรปิดเลขประจำตัวประชาชนและข้อมูลส่วนตัวก่อนอัปโหลด</small></fieldset>
<label class="check"><input type="checkbox" name="is_featured"<?= $v['is_featured'] ? ' checked' : '' ?>>เป็นผลงานเด่น แสดงบนหน้าแรก</label>
<label class="check"><input type="checkbox" name="published"<?= $v['status'] === 'published' ? ' checked' : '' ?>>เผยแพร่บนหน้าเว็บ</label>
<div class="row"><button class="btn">บันทึก</button><a class="btn line" href="portfolio.php">ยกเลิก</a></div></form>
<?php require ROOT . '/partials/admin_foot.php';
