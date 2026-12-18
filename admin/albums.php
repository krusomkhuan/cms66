<?php
require __DIR__ . '/_boot.php';
$user = require_login();
$title = 'ผลงานนักศึกษา';
if (is_post()) {
    $r = db_one('SELECT id, title FROM albums WHERE id = ?', [(int)post('id')]);
    if ($r && post('action') === 'hide') { $fail = album_hide((int)$r['id']); flash("“{$r['title']}”: " . hide_message($fail), $fail ? 'bad' : 'ok'); }
    if ($r && post('action') === 'delete') {
        $keep = 0;
        foreach (album_photos((int)$r['id']) as $p) $keep += (int)!album_drop_photo((int)$r['id'], (int)$p['media_id']);
        db_exec('DELETE FROM albums WHERE id = ?', [$r['id']]);
        flash("ลบ “{$r['title']}” พร้อมภาพแล้ว" . ($keep ? " ยกเว้น $keep ภาพที่ยังใช้อยู่ที่อื่น" : ''), $keep ? 'bad' : 'ok');
    }
    redirect('admin/albums.php');
}
$q = get('q'); $type = isset(ALBUM_TYPES[get('type')]) ? get('type') : ''; $st = get('status');
$states = ['live' => ['เผยแพร่', ALBUM_LIVE], 'draft' => ['ฉบับร่าง', "a.status = 'draft'"], 'consent' => ['รอยืนยันความยินยอม', 'a.consent_confirmed = 0']];
$w = ['1=1']; $p = [];
if ($q !== '') { $w[] = '(a.title LIKE ? OR a.creator_credit LIKE ? OR c.title LIKE ? OR EXISTS (SELECT 1 FROM album_photos x WHERE x.album_id = a.id AND x.caption LIKE ?))'; $p = array_fill(0, 4, db_like($q)); }
if ($type) { $w[] = 'a.type = ?'; $p[] = $type; }
if (isset($states[$st])) $w[] = $states[$st][1];
$where = implode(' AND ', $w);
$rows = db_all(ALBUM_LIST . " WHERE $where" . ALBUM_ORDER, $p);
require ROOT . '/partials/admin_head.php'; ?>
<div class="bar"><h1><?= $title ?></h1><div class="row"><a class="btn" href="albums_edit.php">เพิ่มผลงาน</a><a class="btn line" href="albums_edit.php?type=activity">เพิ่มบรรยากาศการเรียน</a></div></div>
<form class="tools" method="get"><input class="field" type="search" name="q" value="<?= e($q) ?>" placeholder="ชื่ออัลบั้ม ชื่อเจ้าของผลงาน หรือคำบรรยายภาพ" aria-label="ค้นหา">
<select class="field" name="type" aria-label="ประเภท"><option value="">ทุกประเภท</option><?php foreach (ALBUM_TYPES as $k => $l): ?><option value="<?= $k ?>"<?= $type === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach ?></select>
<select class="field" name="status" aria-label="สถานะ"><option value="">ทุกสถานะ</option><?php foreach ($states as $k => [$l]): ?><option value="<?= $k ?>"<?= $st === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach ?></select><button class="btn">ค้นหา</button></form>
<p><?= count($rows) ?> อัลบั้ม<?php if ($where !== '1=1'): ?> · <a href="albums.php">ล้างตัวกรอง</a><?php endif ?></p>
<table><thead><tr><th>อัลบั้ม</th><th>ประเภท</th><th>ความยินยอม</th><th>สถานะ</th><th><span class="sr">จัดการ</span></th></tr></thead><tbody>
<?php foreach ($rows as $r): $on = $r['status'] === 'published'; ?><tr><td><div class="now"><?php if ($r['cover']): ?><img class="mini" loading="lazy" src="<?= media_url($r['cover'], true) ?>" alt=""><?php endif ?><div><b><?= e($r['title']) ?></b><br><?= $r['photos'] ?> ภาพ<?= $r['course'] ? ' · ' . e($r['course']) : '' ?></div></div></td><td><?= ALBUM_TYPES[$r['type']] ?></td><td><?= $r['consent_confirmed'] ? 'ยืนยันแล้ว' : 'ยังไม่ยืนยัน' ?></td>
<td><span class="st<?= $on ? ' on' : '' ?>"><?= $on ? 'เผยแพร่' : 'ฉบับร่าง' ?></span></td>
<td class="act"><?php if ($on): ?><a href="<?= url('gallery/' . rawurlencode($r['slug'])) ?>" target="_blank" aria-label="ดู <?= e($r['title']) ?>">ดู</a><form method="post" data-confirm="ซ่อน “<?= e($r['title']) ?>” จากหน้าเว็บทันทีใช่ไหม"><?= csrf_field() ?><input type="hidden" name="action" value="hide"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button aria-label="ซ่อน <?= e($r['title']) ?>">ซ่อน</button></form><?php endif ?><a href="albums_edit.php?id=<?= $r['id'] ?>" aria-label="แก้ไข <?= e($r['title']) ?>">แก้ไข</a><form method="post" data-confirm="ลบ “<?= e($r['title']) ?>” และภาพ <?= $r['photos'] ?> ภาพถาวรใช่ไหม กู้คืนไม่ได้"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="del" aria-label="ลบ <?= e($r['title']) ?>">ลบ</button></form></td></tr><?php endforeach ?>
<?php if (!$rows): ?><tr><td colspan="5"><?= $where === '1=1' ? 'ยังไม่มีอัลบั้ม เริ่มจากกดเพิ่มผลงานหรือบรรยากาศการเรียนด้านบน' : 'ไม่พบรายการที่ตรงกับเงื่อนไข' ?></td></tr><?php endif ?></tbody></table>
<?php require ROOT . '/partials/admin_foot.php';
