<?php // รับภาพเข้าอัลบั้ม: photos.js ส่งทีละภาพและรับ JSON ถ้าปิด JavaScript จะส่งทั้งฟอร์มแล้วกลับหน้าเดิม
require __DIR__ . '/_boot.php';
$user = require_login();
$id = (int)post('id'); $json = post('json') === '1'; $n = 0; $error = '';
$a = is_post() ? db_one('SELECT * FROM albums WHERE id = ?', [$id]) : null;
if (!$a) { http_response_code(404); admin_message('ไม่พบอัลบั้มนี้'); }
try {
    if ($a['consent_confirmed'] && !isset($_POST['consent_new'])) throw new RuntimeException('อัลบั้มนี้ยืนยันความยินยอมแล้ว ต้องยืนยันสำหรับภาพใหม่ด้วย');
    $g = $_FILES['files'] ?? null; $up = [];
    if ($g && is_array($g['error'])) foreach ($g['error'] as $i => $er) if ($er !== UPLOAD_ERR_NO_FILE) $up[] = ['name' => $g['name'][$i], 'tmp_name' => $g['tmp_name'][$i], 'error' => $er, 'size' => $g['size'][$i]];
    if (!$up) throw new RuntimeException('กรุณาเลือกภาพ');
    if (count($up) + (int)db_value('SELECT COUNT(*) FROM album_photos WHERE album_id = ?', [$id]) > ALBUM_MAX_PHOTOS) throw new RuntimeException('อัลบั้มละไม่เกิน ' . ALBUM_MAX_PHOTOS . ' ภาพ');
    foreach ($up as $f) {
        $m = store_upload($f, (int)$user['id'], false, $a['title']);
        db_insert('album_photos', ['album_id' => $id, 'media_id' => $m, 'sort_order' => 10 + (int)db_value('SELECT MAX(sort_order) FROM album_photos WHERE album_id = ?', [$id])]);
        $n++;
    }
} catch (RuntimeException $x) { if ($x instanceof mysqli_sql_exception) throw $x; $error = $x->getMessage(); }
if ($json) {
    header('Content-Type: application/json; charset=utf-8');
    if ($error) http_response_code(422);
    exit(json_encode($error ? ['error' => $error] : ['added' => $n], JSON_UNESCAPED_UNICODE));
}
flash(trim(($n ? "เพิ่ม $n ภาพแล้ว " : '') . $error), $error ? 'bad' : 'ok');
redirect("admin/albums_edit.php?id=$id");
