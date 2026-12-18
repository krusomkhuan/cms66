<?php
require __DIR__ . '/_boot.php';
require ROOT . '/app/backup.php';
$user = require_owner();
$title = 'สำรองข้อมูล';
if (get('file') !== '') {
    $p = backup_path(get('file'));
    if (!$p) { http_response_code(404); admin_message('ไม่พบไฟล์สำรองนี้'); }
    session_write_close(); set_time_limit(0);
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: application/zip'); header('Content-Length: ' . filesize($p)); header('Content-Disposition: attachment; filename="' . basename($p) . '"');
    readfile($p); exit;
}
if (is_post()) {
    try {
        if (post('action') === 'create') { backup_create(); flash('สำรองข้อมูลและตรวจความสมบูรณ์แล้ว ดาวน์โหลดไปเก็บนอกเซิร์ฟเวอร์ด้วย'); }
        elseif (post('action') === 'delete' && ($p = backup_path(post('file')))) { unlink($p); flash('ลบไฟล์สำรองแล้ว'); }
    } catch (RuntimeException $x) { if ($x instanceof mysqli_sql_exception) throw $x; flash($x->getMessage(), 'bad'); }
    redirect('admin/backup.php');
}
$rows = backup_list();
require ROOT . '/partials/admin_head.php'; ?>
<div class="bar"><h1><?= $title ?></h1><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="create"><button class="btn">สำรองข้อมูลตอนนี้</button></form></div>
<p>ไฟล์สำรองมีฐานข้อมูลและไฟล์อัปโหลดทั้งหมด รวมฉบับร่างและบัญชีผู้ใช้ จึงต้องเก็บเป็นความลับ ไม่ส่งต่อในที่สาธารณะ ควรสำรองอย่างน้อยเดือนละครั้งและหลังเพิ่มเนื้อหาจำนวนมาก</p><br>
<table><thead><tr><th>วันที่สำรอง</th><th>ขนาด</th><th><span class="sr">จัดการ</span></th></tr></thead><tbody>
<?php foreach ($rows as $r): $at = date('Y-m-d H:i', $r['at']); ?><tr><td><b><?= thai_date($at) ?> <?= substr($at, 11) ?> น.</b><br><?= e($r['name']) ?></td><td><?= size_text($r['size']) ?></td>
<td class="act"><a href="?file=<?= e(rawurlencode($r['name'])) ?>" download>ดาวน์โหลด</a><form method="post" data-confirm="ลบไฟล์สำรองนี้ถาวรใช่ไหม"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="file" value="<?= e($r['name']) ?>"><button class="del">ลบ</button></form></td></tr><?php endforeach ?>
<?php if (!$rows): ?><tr><td colspan="3">ยังไม่มีไฟล์สำรองบนเซิร์ฟเวอร์</td></tr><?php endif ?></tbody></table>
<br><h2>กู้คืนหรือย้ายเซิร์ฟเวอร์</h2>
<p>วางไฟล์ zip ในโฟลเดอร์ <b>storage/backups</b> ของเว็บที่ยังไม่ได้ติดตั้งและใช้ฐานข้อมูลเปล่า แล้วเปิดหน้า install.php จะมีตัวเลือกให้กู้คืน การกู้คืนจะไม่เขียนทับเว็บที่ใช้งานอยู่</p>
<p>ภาพที่ถอดออกหลังวันที่สำรองจะกลับมาด้วย หลังกู้คืนต้องซ่อนหรือลบภาพเหล่านั้นอีกครั้ง และเมื่อมีผู้ขอให้ลบถาวร ให้สำรองใหม่แล้วลบไฟล์สำรองเก่าทุกที่ที่เก็บไว้</p>
<?php require ROOT . '/partials/admin_foot.php';
