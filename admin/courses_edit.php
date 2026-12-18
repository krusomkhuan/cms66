<?php
require __DIR__ . '/_boot.php';
$user = require_login();
$id = (int)get('id');
$row = $id ? db_one('SELECT * FROM courses WHERE id = ?', [$id]) : null;
if ($id && !$row) { http_response_code(404); admin_message('ไม่พบวิชานี้ อาจถูกลบไปแล้ว'); }
$title = $row ? 'แก้ไขวิชา' : 'เพิ่มวิชา'; $error = '';
$v = $row ?? ['code' => '', 'title' => '', 'slug' => '', 'level' => 'pvs', 'credits' => '', 'summary' => '', 'outline' => '', 'cover_id' => null, 'lms_course_id' => null, 'status' => 'draft', 'sort_order' => 1 + (int)db_value('SELECT MAX(sort_order) FROM courses')];
if (is_post()) {
    foreach (['code', 'title', 'slug', 'credits', 'summary'] as $k) $v[$k] = post($k);
    $v['level'] = isset(LEVELS[post('level')]) ? post('level') : 'other';
    $v['status'] = isset($_POST['published']) ? 'published' : 'draft';
    $v['sort_order'] = max(0, min(999, (int)post('sort_order')));
    $lms = post('lms_course_id'); $raw = post('outline'); $new = null;
    try {
        if ($v['code'] === '' || mb_strlen($v['code']) > 30) throw new RuntimeException('กรุณากรอกรหัสวิชา ไม่เกิน 30 ตัวอักษร');
        if ($v['title'] === '' || mb_strlen($v['title']) > 200) throw new RuntimeException('กรุณากรอกชื่อวิชา ไม่เกิน 200 ตัวอักษร');
        if (mb_strlen($v['summary']) > 500) throw new RuntimeException('คำอธิบายสั้นยาวเกิน 500 ตัวอักษร');
        if (mb_strlen($v['credits']) > 20) throw new RuntimeException('หน่วยกิตยาวเกิน 20 ตัวอักษร');
        if (strlen($raw) > 2_000_000) throw new RuntimeException('เนื้อหายาวเกินไป');
        if ($lms !== '' && (!ctype_digit($lms) || (int)$lms < 1 || (int)$lms > 4294967295)) throw new RuntimeException('id ใน LMS ต้องเป็นตัวเลข');
        if (db_value('SELECT 1 FROM courses WHERE code = ? AND id <> ?', [$v['code'], $id])) throw new RuntimeException("มีวิชารหัส {$v['code']} อยู่แล้ว");
        if ($lms !== '' && ($t = db_value('SELECT title FROM courses WHERE lms_course_id = ? AND id <> ?', [(int)$lms, $id]))) throw new RuntimeException("id ใน LMS นี้ใช้กับวิชา “{$t}” อยู่แล้ว");
        if (isset($_POST['remove_cover'])) $v['cover_id'] = null;
        $save = array_intersect_key($v, array_flip(['code', 'title', 'level', 'credits', 'summary', 'status', 'sort_order']))
            + ['outline' => clean_html($raw), 'lms_course_id' => $lms === '' ? null : (int)$lms, 'slug' => unique_slug('courses', $v['slug'] !== '' ? $v['slug'] : $v['code'], $id)];
        // เปลี่ยนห้องเรียนเอง: ข้อมูลที่ดึงไว้เป็นของห้องเดิม จึงล้างรอดึงใหม่
        if ($row && (int)$row['lms_course_id'] !== (int)$lms) $save += ['lms_title' => null, 'lms_description' => null, 'lms_credits' => null, 'lms_lesson_count' => 0, 'lms_synced_at' => null];
        if (has_upload('cover')) $new = $v['cover_id'] = store_upload($_FILES['cover'], (int)$user['id'], false, $v['title']);
        $save['cover_id'] = $v['cover_id'];
        if ($row) db_update('courses', $id, $save); else $id = db_insert('courses', $save);
        flash('บันทึกแล้ว'); redirect("admin/courses_edit.php?id=$id");
    } catch (RuntimeException $x) {
        if ($new) delete_media($new);
        if ($x instanceof mysqli_sql_exception) throw $x;
        $error = $x->getMessage(); $v['outline'] = $raw; $v['lms_course_id'] = $lms; $v['cover_id'] = $row['cover_id'] ?? null;
    }
}
$cover = $v['cover_id'] ? db_one('SELECT path FROM media WHERE id = ?', [$v['cover_id']]) : null;
require ROOT . '/partials/admin_head.php'; ?>
<script src="<?= asset('js/editor.js') ?>" defer></script>
<div class="bar"><h1><?= $title ?></h1><div class="row"><?php if ($row && $row['status'] === 'published'): ?><a href="<?= url('courses/' . rawurlencode($row['slug'])) ?>" target="_blank">ดูหน้าวิชา</a><?php endif ?><a href="courses.php">กลับไปรายการวิชา</a></div></div>
<form class="form wide" method="post" enctype="multipart/form-data"><?= csrf_field() ?>
<div class="two"><label>รหัสวิชา<input class="field" name="code" required maxlength="30" value="<?= e($v['code']) ?>"><small>ต้องตรงกับรหัสใน LMS จึงจะดึงข้อมูลได้</small></label>
<label>ชื่อวิชา<input class="field" name="title" required maxlength="200" value="<?= e($v['title']) ?>"><?php if (!empty($row['lms_title']) && $row['lms_title'] !== $v['title']): ?><small>ใน LMS ใช้ชื่อ: <?= e($row['lms_title']) ?></small><?php endif ?></label></div>
<div class="three"><label>ระดับชั้น<select class="field" name="level"><?php foreach (LEVELS as $k => $l): ?><option value="<?= $k ?>"<?= $v['level'] === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach ?></select></label>
<label>หน่วยกิต<input class="field" name="credits" maxlength="20" placeholder="<?= e(($row['lms_credits'] ?? '') ?: '2-2-3') ?>" value="<?= e($v['credits']) ?>"></label>
<label>ลำดับการแสดง<input class="field" type="number" name="sort_order" min="0" max="999" value="<?= (int)$v['sort_order'] ?>"></label></div>
<label>คำอธิบายสั้น<textarea class="field" name="summary" rows="3" maxlength="500"><?= e($v['summary']) ?></textarea><?php if (!empty($row['lms_description'])): ?><small>ถ้าเว้นว่าง จะใช้คำอธิบายจาก LMS: <?= e(mb_strimwidth($row['lms_description'], 0, 260, '…')) ?></small><?php endif ?></label>
<div><b>เนื้อหาที่จะได้เรียน</b><textarea class="field" name="outline" rows="12" data-editor data-upload="<?= url('admin/media_upload.php') ?>"><?= e($error ? $v['outline'] : body_html($v['outline'])) ?></textarea></div>
<fieldset><legend>ภาพปก ลิงก์ และการเผยแพร่</legend><?php if ($cover): ?><div class="now"><img src="<?= media_url($cover['path'], true) ?>" alt=""><label class="check"><input type="checkbox" name="remove_cover">เอาภาพปกออก</label></div><?php endif ?>
<label><?= $cover ? 'เปลี่ยนภาพปก' : 'ภาพปก (ไม่ใส่ก็ได้)' ?><input class="field" type="file" name="cover" accept="image/jpeg,image/png,image/webp"></label>
<div class="two"><label>id ของวิชาใน LMS<input class="field" name="lms_course_id" inputmode="numeric" maxlength="10" value="<?= e($v['lms_course_id']) ?>"><small>ระบบใส่ให้เมื่อดึงข้อมูล ใส่เองเมื่อรหัสวิชาซ้ำกันใน LMS เว้นว่างเพื่อซ่อนปุ่มเข้าเรียน</small></label>
<label>ที่อยู่หน้า (URL)<input class="field" name="slug" maxlength="100" value="<?= e($v['slug']) ?>" placeholder="เว้นว่างเพื่อใช้รหัสวิชา"></label></div>
<label class="check"><input type="checkbox" name="published"<?= $v['status'] === 'published' ? ' checked' : '' ?>>เผยแพร่บนหน้าเว็บ</label></fieldset>
<div class="row"><button class="btn">บันทึก</button><a class="btn line" href="courses.php">ยกเลิก</a></div></form>
<?php require ROOT . '/partials/admin_foot.php';
