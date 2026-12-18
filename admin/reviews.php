<?php
require __DIR__ . '/_boot.php';
$user = require_login();
$title = 'รีวิว';
if (is_post()) {
    $r = db_one('SELECT id, reviewer_name FROM testimonials WHERE id = ?', [(int)post('id')]);
    if ($r && post('action') === 'hide') { db_update('testimonials', (int)$r['id'], ['status' => 'draft']); flash("ซ่อนรีวิวของ {$r['reviewer_name']} แล้ว"); }
    if ($r && post('action') === 'delete') { db_exec('DELETE FROM testimonials WHERE id = ?', [$r['id']]); flash("ลบรีวิวของ {$r['reviewer_name']} แล้ว"); }
    redirect('admin/reviews.php');
}
$rows = db_all('SELECT * FROM testimonials ORDER BY sort_order, id DESC');
require ROOT . '/partials/admin_head.php'; ?>
<div class="bar"><h1><?= $title ?></h1><a class="btn" href="reviews_edit.php">เพิ่มรีวิว</a></div>
<p>ใช้ข้อความจริงจากผู้เรียน ผู้ปกครอง หรือเพื่อนครูเท่านั้น</p><br>
<table><thead><tr><th>ข้อความ</th><th>ผู้ให้ข้อความ</th><th>ความยินยอม</th><th>สถานะ</th><th><span class="sr">จัดการ</span></th></tr></thead><tbody>
<?php foreach ($rows as $r): $on = $r['status'] === 'published'; $n = e($r['reviewer_name']); ?><tr><td><?= e(mb_strimwidth($r['quote'], 0, 140, '…')) ?></td><td><b><?= $n ?></b><br><?= REVIEWER_TYPES[$r['reviewer_type']] ?></td><td><?= $r['consent_confirmed'] ? 'ยืนยันแล้ว' : 'ยังไม่ยืนยัน' ?></td><td><span class="st<?= $on ? ' on' : '' ?>"><?= $on ? 'เผยแพร่' : 'ฉบับร่าง' ?></span></td>
<td class="act"><?php if ($on): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="hide"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button aria-label="ซ่อนรีวิวของ <?= $n ?>">ซ่อน</button></form><?php endif ?><a href="reviews_edit.php?id=<?= $r['id'] ?>" aria-label="แก้ไขรีวิวของ <?= $n ?>">แก้ไข</a><form method="post" data-confirm="ลบรีวิวของ <?= $n ?> ถาวรใช่ไหม"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="del" aria-label="ลบรีวิวของ <?= $n ?>">ลบ</button></form></td></tr><?php endforeach ?>
<?php if (!$rows): ?><tr><td colspan="5">ยังไม่มีรีวิว</td></tr><?php endif ?></tbody></table>
<?php require ROOT . '/partials/admin_foot.php';
