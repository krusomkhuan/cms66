<?php
require __DIR__ . '/_boot.php';
$user = require_login();
$id = (int)get('id');
$row = $id ? db_one('SELECT * FROM posts WHERE id = ?', [$id]) : null;
if ($id && !$row) { http_response_code(404); admin_message('ไม่พบเรื่องนี้ อาจถูกลบไปแล้ว'); }
$cats = db_all('SELECT id, name FROM post_categories ORDER BY sort_order, id');
$courses = db_all('SELECT id, code, title FROM courses ORDER BY sort_order, id');
$files = $id ? db_all('SELECT f.*, m.original_name, m.path FROM post_files f JOIN media m ON m.id = f.media_id WHERE f.post_id = ? ORDER BY f.sort_order, f.id', [$id]) : [];
$v = $row ?? ['type' => isset(POST_TYPES[get('type')]) ? get('type') : 'article', 'category_id' => null, 'course_id' => null, 'title' => '', 'slug' => '', 'excerpt' => '', 'body' => '', 'cover_id' => null, 'youtube_id' => null, 'is_featured' => 0, 'status' => 'draft', 'published_at' => null];
$title = ($row ? 'แก้ไข' : 'เพิ่ม') . POST_TYPES[$v['type']];
$tags = $id ? implode(', ', array_column(post_tags($id), 'name')) : '';
$yt = $v['youtube_id'] ? "https://youtu.be/{$v['youtube_id']}" : '';
$at = $v['published_at'] ? ['y' => (int)substr($v['published_at'], 0, 4) + 543, 'm' => (int)substr($v['published_at'], 5, 2), 'd' => (int)substr($v['published_at'], 8, 2), 't' => substr($v['published_at'], 11, 5)] : ['y' => '', 'm' => '', 'd' => '', 't' => ''];
$error = '';

if (is_post()) {
    $v = array_merge($v, [
        'type' => isset(POST_TYPES[post('type')]) ? post('type') : 'article', 'title' => post('title'), 'excerpt' => post('excerpt'),
        'category_id' => (int)post('category_id') ?: null, 'course_id' => (int)post('course_id') ?: null,
        'is_featured' => (int)isset($_POST['is_featured']), 'status' => isset($_POST['published']) ? 'published' : 'draft',
    ]);
    $tags = post('tags'); $yt = post('youtube'); $slug = post('slug'); $raw = post('body');
    foreach ($at as $k => $_) $at[$k] = post("at_$k");
    $new = []; $tx = false;
    try {
        if ($v['title'] === '' || mb_strlen($v['title']) > 255) throw new RuntimeException('กรุณากรอกชื่อเรื่อง ไม่เกิน 255 ตัวอักษร');
        if (mb_strlen($v['excerpt']) > 500) throw new RuntimeException('คำโปรยยาวเกิน 500 ตัวอักษร');
        if (strlen($raw) > 2_000_000) throw new RuntimeException('เนื้อหายาวเกินไป กรุณาแบ่งเป็นหลายเรื่อง');
        if ($v['category_id'] && !in_array($v['category_id'], array_map('intval', array_column($cats, 'id')), true)) throw new RuntimeException('ไม่พบหมวดที่เลือก');
        if ($v['course_id'] && !in_array($v['course_id'], array_map('intval', array_column($courses, 'id')), true)) throw new RuntimeException('ไม่พบวิชาที่เลือก');
        $v['youtube_id'] = null;
        if ($v['type'] === 'video' && $yt !== '' && !($v['youtube_id'] = youtube_id($yt))) throw new RuntimeException('ลิงก์ YouTube ไม่ถูกต้อง ให้คัดลอกจากปุ่มแชร์ของวิดีโอ');

        // เวลาเผยแพร่: เว้นว่าง = ทันที (หรือคงเวลาเดิมถ้าเคยเผยแพร่แล้ว)
        $when = null;
        if ($at['y'] . $at['m'] . $at['d'] . $at['t'] !== '') {
            $hm = $at['t'] === '' ? '08:00' : $at['t'];
            if (!preg_match('/^2[4-6]\d\d$/', $at['y']) || !ctype_digit($at['m']) || !ctype_digit($at['d']) || !checkdate((int)$at['m'], (int)$at['d'], (int)$at['y'] - 543) || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $hm)) throw new RuntimeException('วันเวลาเผยแพร่ไม่ครบหรือไม่ถูกต้อง ปีต้องเป็น พ.ศ.');
            $when = sprintf('%04d-%02d-%02d %s', $at['y'] - 543, $at['m'], $at['d'], $hm);
            $when .= $row && $row['published_at'] && str_starts_with($row['published_at'], $when) ? substr($row['published_at'], 16) : ':00';
        }
        $v['published_at'] = $when ?? ($v['status'] === 'published' ? date('Y-m-d H:i:s') : null);
        $body = clean_html($raw); $text = html_text($body);

        $drop = array_map('intval', is_array($_POST['drop_file'] ?? null) ? $_POST['drop_file'] : []);
        $left = array_filter($files, fn($f) => !in_array((int)$f['id'], $drop, true));
        $up = [];
        $g = $_FILES['files'] ?? null;
        if ($g && is_array($g['error'])) foreach ($g['error'] as $i => $er) if ($er !== UPLOAD_ERR_NO_FILE) $up[] = ['name' => $g['name'][$i], 'tmp_name' => $g['tmp_name'][$i], 'error' => $er, 'size' => $g['size'][$i]];
        if ($v['status'] === 'published') {
            if ($v['type'] === 'sheet' && !$left && !$up) throw new RuntimeException('ชีทสรุปต้องมีไฟล์อย่างน้อย 1 ไฟล์ก่อนเผยแพร่');
            if ($v['type'] === 'video' && !$v['youtube_id']) throw new RuntimeException('ใส่ลิงก์ YouTube ก่อนเผยแพร่วิดีโอ');
            if ($v['type'] === 'article' && $text === '' && !str_contains($body, '<img')) throw new RuntimeException('บทความต้องมีเนื้อหาก่อนเผยแพร่');
        }
        if (isset($_POST['remove_cover'])) $v['cover_id'] = null;
        if (has_upload('cover')) $new[] = $v['cover_id'] = store_upload($_FILES['cover'], (int)$user['id'], false, $v['title']);
        $add = [];
        foreach ($up as $f) $new[] = $add[] = store_upload($f, (int)$user['id'], true, $v['title']);

        db()->begin_transaction(); $tx = true;
        $save = array_intersect_key($v, array_flip(['type', 'category_id', 'course_id', 'title', 'excerpt', 'cover_id', 'youtube_id', 'is_featured', 'status', 'published_at']))
            + ['body' => $body, 'body_text' => $text, 'slug' => unique_slug('posts', $slug !== '' ? $slug : ($row['slug'] ?? $v['title']), $id)];
        if ($row) db_update('posts', $id, $save); else $id = db_insert('posts', $save + ['author_id' => $user['id']]);
        foreach ($files as $f) {
            if (in_array((int)$f['id'], $drop, true)) db_exec('DELETE FROM post_files WHERE id = ? AND post_id = ?', [$f['id'], $id]);
            else db_update('post_files', (int)$f['id'], ['label' => mb_substr(post("label_{$f['id']}"), 0, 200)]);
        }
        $n = (int)db_value('SELECT MAX(sort_order) FROM post_files WHERE post_id = ?', [$id]);
        foreach ($add as $m) db_insert('post_files', ['post_id' => $id, 'media_id' => $m, 'sort_order' => ++$n]);
        save_tags($id, $tags);
        db()->commit(); $tx = false;
        flash($v['status'] === 'draft' ? 'บันทึกเป็นฉบับร่างแล้ว' : ($v['published_at'] > date('Y-m-d H:i:s') ? 'ตั้งเวลาเผยแพร่แล้ว: ' . thai_date($v['published_at']) . ' ' . substr($v['published_at'], 11, 5) . ' น.' : 'บันทึกและเผยแพร่แล้ว'));
        redirect("admin/posts_edit.php?id=$id");
    } catch (RuntimeException $x) {
        if ($tx) db()->rollback();
        foreach ($new as $m) delete_media($m);
        if ($x instanceof mysqli_sql_exception) throw $x;
        $v['cover_id'] = $row['cover_id'] ?? null; $v['body'] = $raw; $v['slug'] = $slug;
        $error = $x->getMessage() . ($new || !empty($up) ? ' (ต้องเลือกไฟล์ที่จะอัปโหลดใหม่อีกครั้ง)' : '');
    }
}
$cover = $v['cover_id'] ? db_one('SELECT * FROM media WHERE id = ?', [$v['cover_id']]) : null;
$opts = fn($rows, $cur, $f) => implode('', array_map(fn($r) => "<option value=\"{$r['id']}\"" . ((int)$r['id'] === (int)$cur ? ' selected' : '') . '>' . e($f($r)) . '</option>', $rows));
require ROOT . '/partials/admin_head.php'; ?>
<script src="<?= asset('js/editor.js') ?>" defer></script>
<div class="bar"><h1><?= $title ?></h1><div class="row"><?php if ($row): ?><a href="posts_preview.php?id=<?= $id ?>" target="_blank">ดูตัวอย่างฉบับที่บันทึก</a><?php endif ?><a href="posts.php">กลับไปรายการทั้งหมด</a></div></div>
<form class="form wide" method="post" enctype="multipart/form-data"><?= csrf_field() ?>
<label>ชื่อเรื่อง<input class="field" name="title" required maxlength="255" value="<?= e($v['title']) ?>"></label>
<div class="three"><label>ชนิด<select class="field" name="type"><?php foreach (POST_TYPES as $k => $l): ?><option value="<?= $k ?>"<?= $v['type'] === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach ?></select></label>
<label>หมวด<select class="field" name="category_id"><option value="">ไม่มีหมวด</option><?= $opts($cats, $v['category_id'], fn($r) => $r['name']) ?></select></label>
<label>ใช้ประกอบวิชา<select class="field" name="course_id"><option value="">ไม่ระบุ</option><?= $opts($courses, $v['course_id'], fn($r) => "{$r['code']} {$r['title']}") ?></select></label></div>
<label data-for="video">ลิงก์ YouTube<input class="field" type="url" name="youtube" value="<?= e($yt) ?>" placeholder="https://youtu.be/..."></label>
<label>คำโปรย (สรุปสั้นๆ แสดงในหน้ารวม)<textarea class="field" name="excerpt" rows="2" maxlength="500"><?= e($v['excerpt']) ?></textarea></label>
<div><b>เนื้อหา</b><textarea class="field" name="body" rows="16" data-editor data-upload="<?= url('admin/media_upload.php') ?>"><?= e($error ? $v['body'] : body_html($v['body'])) ?></textarea></div>
<fieldset><legend>ไฟล์ให้ดาวน์โหลด (PDF หรือภาพ ไม่เกิน 20 MB ต่อไฟล์ และรวมไม่เกิน <?= ini_get('post_max_size') ?> ต่อครั้ง)</legend>
<?php foreach ($files as $f): ?><div class="two"><label><span class="hint"><?= e($f['original_name']) ?> · ดาวน์โหลด <?= number_format($f['download_count']) ?> ครั้ง</span><input class="field" name="label_<?= $f['id'] ?>" maxlength="200" placeholder="ชื่อที่แสดง" value="<?= e($f['label']) ?>"></label><label class="check"><input type="checkbox" name="drop_file[]" value="<?= $f['id'] ?>">เอาไฟล์นี้ออก</label></div><?php endforeach ?>
<label>เพิ่มไฟล์ (เลือกได้หลายไฟล์)<input class="field" type="file" name="files[]" multiple accept=".pdf,image/jpeg,image/png,image/webp"></label></fieldset>
<fieldset><legend>ภาพปกและแท็ก</legend><?php if ($cover): ?><div class="now"><img src="<?= media_url($cover['path'], true) ?>" alt=""><label class="check"><input type="checkbox" name="remove_cover">เอาภาพปกออก</label></div><?php endif ?>
<label><?= $cover ? 'เปลี่ยนภาพปก' : 'ภาพปก (ไม่ใส่ก็ได้)' ?><input class="field" type="file" name="cover" accept="image/jpeg,image/png,image/webp"></label>
<label>แท็ก (คั่นด้วยจุลภาค)<input class="field" name="tags" value="<?= e($tags) ?>" placeholder="HTML, มือใหม่"></label>
<label>ที่อยู่หน้า (URL)<input class="field" name="slug" maxlength="100" value="<?= e($v['slug']) ?>" placeholder="เว้นว่างเพื่อสร้างจากชื่อเรื่อง"><small>ถ้าเปลี่ยนหลังเผยแพร่ ลิงก์เดิมที่แชร์ไว้จะเปิดไม่ได้</small></label></fieldset>
<fieldset><legend>การเผยแพร่</legend><label class="check"><input type="checkbox" name="published"<?= $v['status'] === 'published' ? ' checked' : '' ?>>เผยแพร่บนหน้าเว็บ</label>
<div class="four"><label><span class="hint">วันที่</span><input class="field" name="at_d" inputmode="numeric" maxlength="2" value="<?= e($at['d']) ?>"></label>
<label><span class="hint">เดือน</span><select class="field" name="at_m"><option value="">-</option><?php foreach (TH_MONTHS as $i => $n): ?><option value="<?= $i ?>"<?= (string)$at['m'] === (string)$i ? ' selected' : '' ?>><?= $n ?></option><?php endforeach ?></select></label>
<label><span class="hint">ปี พ.ศ.</span><input class="field" name="at_y" inputmode="numeric" maxlength="4" value="<?= e($at['y']) ?>"></label>
<label><span class="hint">เวลา</span><input class="field" name="at_t" inputmode="numeric" maxlength="5" placeholder="08:00" value="<?= e($at['t']) ?>"></label></div>
<small>เว้นว่างเพื่อเผยแพร่ทันที ใส่วันเวลาในอนาคตเพื่อตั้งเวลาไว้ล่วงหน้า (เวลาไทย)</small>
<label class="check"><input type="checkbox" name="is_featured"<?= $v['is_featured'] ? ' checked' : '' ?>>ปักหมุดเป็นเรื่องเด่นบนหน้าแรก</label></fieldset>
<div class="row"><button class="btn">บันทึก</button><a class="btn line" href="posts.php">ยกเลิก</a></div></form>
<?php require ROOT . '/partials/admin_foot.php';
