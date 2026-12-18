<?php // อัปโหลดภาพจากตัวแก้ไขบทความ ตอบกลับเป็น JSON
require __DIR__ . '/_boot.php';
$user = require_login();
header('Content-Type: application/json; charset=utf-8');
try {
    if (!is_post() || !has_upload('file')) throw new RuntimeException('กรุณาเลือกภาพ');
    $id = store_upload($_FILES['file'], (int)$user['id'], false, post('alt'));
    echo json_encode(['url' => media_url(db_value('SELECT path FROM media WHERE id = ?', [$id]))]);
} catch (RuntimeException $x) {
    if ($x instanceof mysqli_sql_exception) throw $x;
    http_response_code(422);
    echo json_encode(['error' => $x->getMessage()], JSON_UNESCAPED_UNICODE);
}
