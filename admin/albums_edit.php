<?php
require __DIR__ . '/_boot.php';
$user = require_login();
$id = (int)get('id');
$row = $id ? db_one('SELECT * FROM albums WHERE id = ?', [$id]) : null;
if ($id && !$row) { http_response_code(404); admin_message('ไม่พบอัลบั้มนี้ อาจถูกลบไปแล้ว'); }
$courses = db_all('SELECT id, code, title FROM courses ORDER BY sort_order, id');
$photos = $id ? album_photos($id) : [];
$v = $row ?? ['type' => isset(ALBUM_TYPES[get('type')]) ? get('type') : 'student_work', 'course_id' => null, 'title' => '', 'slug' => '', 'description' => '', 'creator_credit' => '', 'project_url' => '', 'event_date' => null, 'cover_id' => null, 'consent_confirmed' => 0, 'consent_note' => '', 'status' => 'draft'];
$title = ($row ? 'แก้ไข' : 'เพิ่ม') . ALBUM_TYPES[$v['type']]; $error = '';
if (is_post()) {
    foreach (['title', 'slug', 'description', 'creator_credit', 'project_url', 'consent_note'] as $k) $v[$k] = post($k);
    $v['type'] = isset(ALBUM_TYPES[post('type')]) ? post('type') : 'student_work';
    $v['course_id'] = (int)post('course_id') ?: null;
    $v['consent_confirmed'] = (int)isset($_POST['consent']); $v['status'] = isset($_POST['published']) ? 'published' : 'draft';
    $drop = array_map('intval', is_array($_POST['drop'] ?? null) ? $_POST['drop'] : []);
    $left = array_filter($photos, fn($p) => !in_array((int)$p['id'], $drop, true));
    try {
        if ($v['title'] === '' || mb_strlen($v['title']) > 200) throw new RuntimeException('กรุณากรอกชื่ออัลบั้ม ไม่เกิน 200 ตัวอักษร');
        if (mb_strlen($v['description']) > 5000) throw new RuntimeException('คำอธิบายยาวเกิน 5,000 ตัวอักษร');
        if (mb_strlen($v['creator_credit']) > 200 || mb_strlen($v['consent_note']) > 255) throw new RuntimeException('ชื่อเจ้าของผลงานหรือบันทึกความยินยอมยาวเกินไป');
        if ($v['project_url'] !== '' && !http_url($v['project_url'])) throw new RuntimeException('ลิงก์ผลงานต้องขึ้นต้นด้วย http:// หรือ https://');
        if ($v['course_id'] && !in_array($v['course_id'], array_map('intval', array_column($courses, 'id')), true)) throw new RuntimeException('ไม่พบวิชาที่เลือก');
        $v['event_date'] = thai_date_input('at', 'วันที่');
        if ($v['status'] === 'published' && !$v['consent_confirmed']) throw new RuntimeException('ต้องยืนยันความยินยอมก่อนเผยแพร่ หรือบันทึกเป็นฉบับร่าง');
        if ($photos && !$left) $v['status'] = 'draft'; // ลบภาพสุดท้ายออก: ซ่อนอัลบั้มให้เอง ไม่ขวางการถอดภาพ
        if ($v['status'] === 'published' && !$left) throw new RuntimeException('เพิ่มภาพอย่างน้อย 1 ภาพก่อนเผยแพร่ บันทึกเป็นฉบับร่างแล้วเลือกภาพด้านล่าง');

        $save = array_intersect_key($v, array_flip(['type', 'course_id', 'title', 'description', 'creator_credit', 'event_date', 'consent_note', 'status']))
            + ['project_url' => $v['project_url'] ?: null, 'slug' => unique_slug('albums', $v['slug'] !== '' ? $v['slug'] : ($row['slug'] ?? $v['title']), $id)] + consent_columns((bool)$v['consent_confirmed'], $row, (int)$user['id']);
        if ($row) db_update('albums', $id, $save); else $id = db_insert('albums', $save);
        $cover = (int)post('cover');
        foreach ($photos as $p) {
            if (in_array((int)$p['id'], $drop, true)) { album_drop_photo($id, (int)$p['media_id']); continue; }
            db_update('album_photos', (int)$p['id'], ['caption' => mb_substr(post("caption_{$p['id']}"), 0, 255), 'sort_order' => max(0, min(9999, (int)post("order_{$p['id']}")))]);
            if ((int)$p['id'] === $cover) db_update('albums', $id, ['cover_id' => $p['media_id']]);
        }
        if ($row && $row['status'] === 'published' && $v['status'] === 'draft') { $fail = album_hide($id); flash('บันทึกแล้ว · ' . hide_message($fail), $fail ? 'bad' : 'ok'); }
        else flash($row ? ($v['status'] === 'published' ? 'บันทึกและเผยแพร่แล้ว' : 'บันทึกเป็นฉบับร่างแล้ว') : 'สร้างอัลบั้มแล้ว เพิ่มภาพด้านล่างได้เลย');
        redirect("admin/albums_edit.php?id=$id" . ($row ? '' : '#photos'));
    } catch (RuntimeException $x) { if ($x instanceof mysqli_sql_exception) throw $x; $error = $x->getMessage(); }
}
require ROOT . '/partials/admin_head.php'; ?>
<div class="bar"><h1><?= $title ?></h1><div class="row"><?php if ($row && $row['status'] === 'published'): ?><a href="<?= url('gallery/' . rawurlencode($row['slug'])) ?>" target="_blank">ดูหน้าเว็บ</a><?php endif ?><a href="albums.php">กลับไปรายการทั้งหมด</a></div></div>
<form class="form wide" method="post" id="album"><?= csrf_field() ?>
<label>ชื่ออัลบั้ม<input class="field" name="title" required maxlength="200" value="<?= e($v['title']) ?>"></label>
<div class="two"><label>ประเภท<select class="field" name="type"><?php foreach (ALBUM_TYPES as $k => $l): ?><option value="<?= $k ?>"<?= $v['type'] === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach ?></select></label>
<label>วิชา<select class="field" name="course_id"><option value="">ไม่ระบุ</option><?php foreach ($courses as $c): ?><option value="<?= $c['id'] ?>"<?= (int)$v['course_id'] === (int)$c['id'] ? ' selected' : '' ?>><?= e("{$c['code']} {$c['title']}") ?></option><?php endforeach ?></select></label></div>
<label>คำอธิบาย<textarea class="field" name="description" rows="4" maxlength="5000"><?= e($v['description']) ?></textarea></label>
<div class="two"><label>ชื่อเจ้าของผลงาน<input class="field" name="creator_credit" maxlength="200" value="<?= e($v['creator_credit']) ?>"><small>ใส่เฉพาะชื่อที่เจ้าตัวยินยอมให้แสดง เว้นว่างได้</small></label>
<label>ลิงก์ผลงาน<input class="field" type="url" name="project_url" maxlength="500" placeholder="https://" value="<?= e($v['project_url']) ?>"></label></div>
<?= thai_date_fields('at', 'วันที่ (ไม่ใส่ก็ได้)', $v['event_date']) ?>
<?php if ($photos): ?><fieldset><legend>ภาพในอัลบั้ม <?= count($photos) ?> ภาพ</legend><?php foreach ($photos as $i => $p): ?><div class="photo"><img loading="lazy" src="<?= media_url($p['path'], true) ?>" alt="ภาพที่ <?= $i + 1 ?>">
<div><label><span class="hint">คำบรรยายภาพที่ <?= $i + 1 ?></span><input class="field" name="caption_<?= $p['id'] ?>" maxlength="255" value="<?= e($error ? post("caption_{$p['id']}") : $p['caption']) ?>"></label>
<div class="row"><label class="check">ลำดับ<input class="field num" type="number" min="0" max="9999" name="order_<?= $p['id'] ?>" value="<?= ($i + 1) * 10 ?>"></label><label class="check"><input type="radio" name="cover" value="<?= $p['id'] ?>"<?= (int)$v['cover_id'] === (int)$p['media_id'] || (!$v['cover_id'] && !$i) ? ' checked' : '' ?>>ภาพปก</label><label class="check del"><input type="checkbox" name="drop[]" value="<?= $p['id'] ?>">ลบภาพนี้ถาวร</label></div></div></div><?php endforeach ?></fieldset><?php endif ?>
<fieldset><legend>ความยินยอมและการเผยแพร่</legend>
<label class="check"><input type="checkbox" name="consent"<?= $v['consent_confirmed'] ? ' checked' : '' ?>>ทุกคนที่เห็นหน้าในภาพและเจ้าของผลงานยินยอมให้เผยแพร่บนเว็บไซต์แล้ว (ผู้เยาว์ต้องมีความยินยอมจากผู้ปกครองด้วย)</label><?php if ($info = consent_info($row)): ?><small><?= e($info) ?></small><?php endif ?>
<label>หลักฐานความยินยอม<input class="field" name="consent_note" maxlength="255" placeholder="เช่น แฟ้มแบบยินยอม 2/2569" value="<?= e($v['consent_note']) ?>"><small>เห็นเฉพาะหลังบ้าน</small></label>
<label class="check"><input type="checkbox" name="published"<?= $v['status'] === 'published' ? ' checked' : '' ?>>เผยแพร่บนหน้าเว็บ</label>
<label>ที่อยู่หน้า (URL)<input class="field" name="slug" maxlength="100" value="<?= e($v['slug']) ?>" placeholder="เว้นว่างเพื่อสร้างจากชื่ออัลบั้ม"></label></fieldset>
<div class="row"><button class="btn"><?= $row ? 'บันทึก' : 'บันทึกแล้วเพิ่มภาพ' ?></button><a class="btn line" href="albums.php">ยกเลิก</a></div></form>
<?php if ($row): ?><script src="<?= asset('js/photos.js') ?>" defer></script>
<form class="form wide adder" id="photos" method="post" action="albums_photos.php" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><fieldset><legend>เพิ่มภาพ</legend>
<label>เลือกได้หลายภาพพร้อมกัน<input class="field" type="file" name="files[]" multiple required accept="image/jpeg,image/png,image/webp"><small>JPG, PNG หรือ WebP ไม่เกิน 20 MB ต่อภาพ และไม่เกิน <?= ALBUM_MAX_PHOTOS ?> ภาพต่ออัลบั้ม ระบบย่อภาพและลบข้อมูลสถานที่ให้</small></label>
<?php if ($row['consent_confirmed']): ?><label class="check"><input type="checkbox" name="consent_new" required>คนในภาพที่เพิ่มครั้งนี้ยินยอมให้เผยแพร่แล้ว</label><?php endif ?>
<p class="hint" role="status" hidden></p><div><button class="btn">อัปโหลดภาพ</button></div></fieldset></form><?php endif ?>
<?php require ROOT . '/partials/admin_foot.php';
