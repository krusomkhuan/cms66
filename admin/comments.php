<?php
require __DIR__ . '/_boot.php';
$user = require_login();
$title = 'คอมเมนต์';
db_upgrade(true);
if (!works_ready()) {
    $error = 'เพิ่มตารางสำหรับถูกใจและคอมเมนต์ในฐานข้อมูลไม่สำเร็จ: ' . setting('db_upgrade_error');
    require ROOT . '/partials/admin_head.php';
    echo '<h1>คอมเมนต์</h1><p>แก้ตามสาเหตุด้านบนแล้วรีเฟรชหน้านี้ ระบบจะลองใหม่ให้ ส่วนอื่นของเว็บใช้งานได้ตามปกติ</p>';
    require ROOT . '/partials/admin_foot.php';
    exit;
}
$st = isset(COMMENT_STATUS[get('status')]) ? get('status') : '';
$pg = max(1, (int)get('page'));
$link = fn(string $s, int $n = 1) => 'comments.php' . (($x = http_build_query(array_filter(['status' => $s, 'page' => $n > 1 ? $n : null]))) ? "?$x" : '');
if (is_post()) {
    $c = db_one('SELECT id, name FROM work_comments WHERE id = ?', [(int)post('id')]);
    if ($c) switch (post('action')) {
        case 'approve': db_update('work_comments', (int)$c['id'], ['status' => 'published']); flash("เผยแพร่คอมเมนต์ของ {$c['name']} แล้ว"); break;
        case 'hide': db_update('work_comments', (int)$c['id'], ['status' => 'hidden']); flash("ซ่อนคอมเมนต์ของ {$c['name']} แล้ว"); break;
        case 'delete': db_exec('DELETE FROM work_comments WHERE id = ?', [$c['id']]); flash("ลบคอมเมนต์ของ {$c['name']} แล้ว");
    }
    redirect('admin/' . $link($st, $pg));
}
$w = $st ? 'WHERE c.status = ?' : ''; $p = $st ? [$st] : [];
$pages = max(1, (int)ceil((int)db_value("SELECT COUNT(*) FROM work_comments c $w", $p) / 30)); $pg = min($pg, $pages);
$rows = db_all("SELECT c.*, p.title, p.status AS item_status FROM work_comments c JOIN portfolio_items p ON p.id = c.item_id $w ORDER BY c.status = 'pending' DESC, c.id DESC LIMIT 30 OFFSET " . ($pg - 1) * 30, $p);
require ROOT . '/partials/admin_head.php'; ?>
<div class="bar"><h1><?= $title ?></h1><div class="row"><?php foreach (['' => 'ทั้งหมด'] + COMMENT_STATUS as $k => $l): ?><a class="btn<?= $st === $k ? '' : ' line' ?>" href="<?= e($link($k)) ?>"<?= $st === $k ? ' aria-current="true"' : '' ?>><?= $l ?></a><?php endforeach ?></div></div>
<p>คอมเมนต์จากผู้เข้าชมจะขึ้นหน้าเว็บเมื่อกดอนุมัติเท่านั้น</p><br>
<table><thead><tr><th>คอมเมนต์</th><th>ผลงาน</th><th>สถานะ</th><th><span class="sr">จัดการ</span></th></tr></thead><tbody>
<?php foreach ($rows as $r): $n = e($r['name']); $hid = csrf_field() . '<input type="hidden" name="id" value="' . $r['id'] . '">'; ?><tr>
<td><b><?= $n ?></b> <span class="hint"><?= thai_date($r['created_at']) . ' ' . substr($r['created_at'], 11, 5) ?> น.</span><p class="pre"><?= e($r['body']) ?></p></td>
<td><?php if ($r['item_status'] === 'published'): ?><a href="<?= url('works/' . $r['item_id']) ?>#comments" target="_blank"><?= e($r['title']) ?></a><?php else: ?><?= e($r['title']) ?><?php endif ?></td>
<td><span class="st<?= ['pending' => ' warn', 'published' => ' on', 'hidden' => ''][$r['status']] ?>"><?= COMMENT_STATUS[$r['status']] ?></span></td>
<td class="act"><form method="post"><?= $hid ?><?php if ($r['status'] !== 'published'): ?><button name="action" value="approve" aria-label="อนุมัติคอมเมนต์ของ <?= $n ?>">อนุมัติ</button><?php endif ?><?php if ($r['status'] !== 'hidden'): ?><button name="action" value="hide" aria-label="ซ่อนคอมเมนต์ของ <?= $n ?>">ซ่อน</button><?php endif ?></form><form method="post" data-confirm="ลบคอมเมนต์ของ <?= $n ?> ถาวรใช่ไหม"><?= $hid ?><input type="hidden" name="action" value="delete"><button class="del" aria-label="ลบคอมเมนต์ของ <?= $n ?>">ลบ</button></form></td></tr><?php endforeach ?>
<?php if (!$rows): ?><tr><td colspan="4">ไม่มีคอมเมนต์</td></tr><?php endif ?></tbody></table>
<?php if ($pages > 1): ?><div class="pager"><?php if ($pg > 1): ?><a class="btn line" href="<?= e($link($st, $pg - 1)) ?>">ก่อนหน้า</a><?php endif ?>หน้า <?= $pg ?> จาก <?= $pages ?><?php if ($pg < $pages): ?><a class="btn line" href="<?= e($link($st, $pg + 1)) ?>">ถัดไป</a><?php endif ?></div><?php endif ?>
<?php require ROOT . '/partials/admin_foot.php';
