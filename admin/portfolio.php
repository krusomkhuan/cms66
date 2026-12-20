<?php
require __DIR__ . '/_boot.php';
$user = require_login();
$title = 'ผลงานและเกียรติบัตร';
if (is_post() && post('action') === 'delete') {
    $r = db_one('SELECT title FROM portfolio_items WHERE id = ?', [(int)post('id')]);
    if ($r) { if (works_ready()) foreach (['work_likes', 'work_comments'] as $t) db_exec("DELETE FROM $t WHERE item_id = ?", [(int)post('id')]); db_exec('DELETE FROM portfolio_items WHERE id = ?', [(int)post('id')]); flash("ลบ “{$r['title']}” แล้ว (ไฟล์แนบยังอยู่ในคลังไฟล์)"); }
    redirect('admin/portfolio.php');
}
$cats = db_all('SELECT id, name FROM portfolio_categories ORDER BY sort_order, id');
$q = get('q'); $cat = (int)get('cat'); $st = get('status'); $year = (int)get('year');
$w = ['1=1']; $p = [];
if ($q !== '') $w[] = portfolio_where($q, $p);
if ($cat) { $w[] = 'p.category_id = ?'; $p[] = $cat; }
if (in_array($st, ['draft', 'published'], true)) { $w[] = 'p.status = ?'; $p[] = $st; }
if ($year) { $w[] = 'YEAR(p.start_date) = ?'; $p[] = $year - 543; }
$where = implode(' AND ', $w);
$total = (int)db_value("SELECT COUNT(*) FROM portfolio_items p WHERE $where", $p);
$pages = max(1, (int)ceil($total / 20)); $pg = min(max(1, (int)get('page')), $pages);
$rows = db_all("SELECT p.*, c.name AS cat FROM portfolio_items p JOIN portfolio_categories c ON c.id = p.category_id WHERE $where ORDER BY p.start_date IS NULL, p.start_date DESC, p.id DESC LIMIT 20 OFFSET " . ($pg - 1) * 20, $p);
$years = db_all('SELECT DISTINCT YEAR(start_date) + 543 AS y FROM portfolio_items WHERE start_date IS NOT NULL ORDER BY y DESC');
$link = fn($n) => '?' . http_build_query(array_filter(['q' => $q, 'cat' => $cat, 'status' => $st, 'year' => $year, 'page' => $n]));
require ROOT . '/partials/admin_head.php'; ?>
<div class="bar"><h1><?= $title ?></h1><a class="btn" href="portfolio_edit.php<?= $cat ? "?cat=$cat" : '' ?>">เพิ่มผลงาน</a></div>
<form class="tools" method="get">
<input class="field" type="search" name="q" value="<?= e($q) ?>" placeholder="ชื่อ หน่วยงาน หรือปี พ.ศ." aria-label="ค้นหา">
<select class="field" name="cat" aria-label="หมวด"><option value="">ทุกหมวด</option><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>"<?= $cat === (int)$c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach ?></select>
<select class="field" name="year" aria-label="ปี พ.ศ."><option value="">ทุกปี</option><?php foreach ($years as $y): ?><option<?= $year === (int)$y['y'] ? ' selected' : '' ?>><?= $y['y'] ?></option><?php endforeach ?></select>
<select class="field" name="status" aria-label="สถานะ"><option value="">ทุกสถานะ</option><option value="published"<?= $st === 'published' ? ' selected' : '' ?>>เผยแพร่</option><option value="draft"<?= $st === 'draft' ? ' selected' : '' ?>>ฉบับร่าง</option></select>
<button class="btn">ค้นหา</button></form>
<p><?= $total ?> รายการ<?php if ($where !== '1=1'): ?> · <a href="portfolio.php">ล้างตัวกรอง</a><?php endif ?></p>
<table><thead><tr><th>รายการ</th><th>หมวด</th><th>ช่วงเวลา</th><th>สถานะ</th><th><span class="sr">จัดการ</span></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><b><?= e($r['title']) ?></b><br><?= e($r['organization']) ?></td><td><?= e($r['cat']) ?></td><td><?= e(portfolio_period($r)) ?></td>
<td><span class="st<?= $r['status'] === 'published' ? ' on' : '' ?>"><?= $r['status'] === 'published' ? 'เผยแพร่' : 'ฉบับร่าง' ?></span></td>
<td class="act"><a href="portfolio_edit.php?id=<?= $r['id'] ?>" aria-label="แก้ไข <?= e($r['title']) ?>">แก้ไข</a><form method="post" data-confirm="ลบ “<?= e($r['title']) ?>” ถาวรใช่ไหม"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="del" aria-label="ลบ <?= e($r['title']) ?>">ลบ</button></form></td></tr><?php endforeach ?>
<?php if (!$rows): ?><tr><td colspan="5"><?= $where === '1=1' ? 'ยังไม่มีผลงาน กดเพิ่มผลงานเพื่อเริ่มต้น' : 'ไม่พบรายการที่ตรงกับเงื่อนไข' ?></td></tr><?php endif ?>
</tbody></table>
<?php if ($pages > 1): ?><div class="pager"><?php if ($pg > 1): ?><a class="btn line" href="<?= e($link($pg - 1)) ?>">ก่อนหน้า</a><?php endif ?>หน้า <?= $pg ?> จาก <?= $pages ?><?php if ($pg < $pages): ?><a class="btn line" href="<?= e($link($pg + 1)) ?>">ถัดไป</a><?php endif ?></div><?php endif ?>
<?php require ROOT . '/partials/admin_foot.php';
