<?php
require __DIR__ . '/_boot.php';
$user = require_login();
$title = 'คลังความรู้';
if (is_post() && post('action') === 'delete') {
    $r = db_one('SELECT title FROM posts WHERE id = ?', [(int)post('id')]);
    if ($r) {
        db_exec('DELETE FROM posts WHERE id = ?', [(int)post('id')]);
        db_exec('DELETE FROM tags WHERE id NOT IN (SELECT tag_id FROM post_tags)');
        flash("ลบ “{$r['title']}” แล้ว (ไฟล์แนบยังอยู่ในคลังไฟล์)");
    }
    redirect('admin/posts.php');
}
$cats = db_all('SELECT id, name FROM post_categories ORDER BY sort_order, id');
$q = get('q'); $cat = (int)get('cat'); $st = get('status'); $type = isset(POST_TYPES[get('type')]) ? get('type') : '';
$states = ['live' => ['เผยแพร่', POST_LIVE], 'scheduled' => ['ตั้งเวลาไว้', "p.status = 'published' AND p.published_at > NOW()"], 'draft' => ['ฉบับร่าง', "p.status = 'draft'"]];
$w = ['1=1']; $p = [];
if ($q !== '') $w[] = post_search($q, $p);
if ($cat) { $w[] = 'p.category_id = ?'; $p[] = $cat; }
if ($type) { $w[] = 'p.type = ?'; $p[] = $type; }
if (isset($states[$st])) $w[] = $states[$st][1];
$where = implode(' AND ', $w);
$total = (int)db_value("SELECT COUNT(*) FROM posts p WHERE $where", $p);
$pages = max(1, (int)ceil($total / 20)); $pg = min(max(1, (int)get('page')), $pages);
$rows = db_all("SELECT p.*, c.name AS cat, p.published_at <= NOW() AS due FROM posts p LEFT JOIN post_categories c ON c.id = p.category_id WHERE $where ORDER BY p.status = 'draft' DESC, p.published_at DESC, p.id DESC LIMIT 20 OFFSET " . ($pg - 1) * 20, $p);
$link = fn($n) => '?' . http_build_query(array_filter(['q' => $q, 'cat' => $cat, 'type' => $type, 'status' => $st, 'page' => $n]));
$sel = fn($name, $label, $all, $opts, $cur) => "<select class=\"field\" name=\"$name\" aria-label=\"$label\"><option value=\"\">$all</option>" . implode('', array_map(fn($k, $l) => '<option value="' . e($k) . '"' . ((string)$k === (string)$cur ? ' selected' : '') . '>' . e($l) . '</option>', array_keys($opts), $opts)) . '</select>';
require ROOT . '/partials/admin_head.php'; ?>
<div class="bar"><h1><?= $title ?></h1><div class="row"><?php foreach (POST_TYPES as $k => $l): ?><a class="btn<?= $k === 'article' ? '' : ' line' ?>" href="posts_edit.php?type=<?= $k ?>">เพิ่ม<?= $l ?></a><?php endforeach ?></div></div>
<form class="tools" method="get"><input class="field" type="search" name="q" value="<?= e($q) ?>" placeholder="ชื่อเรื่อง เนื้อหา หรือแท็ก" aria-label="ค้นหา">
<?= $sel('cat', 'หมวด', 'ทุกหมวด', array_column($cats, 'name', 'id'), $cat ?: ''), $sel('type', 'ชนิด', 'ทุกชนิด', POST_TYPES, $type), $sel('status', 'สถานะ', 'ทุกสถานะ', array_map(fn($s) => $s[0], $states), $st) ?><button class="btn">ค้นหา</button></form>
<p><?= $total ?> รายการ<?php if ($where !== '1=1'): ?> · <a href="posts.php">ล้างตัวกรอง</a><?php endif ?></p>
<table><thead><tr><th>ชื่อเรื่อง</th><th>ชนิด</th><th>เข้าชม</th><th>สถานะ</th><th><span class="sr">จัดการ</span></th></tr></thead><tbody>
<?php foreach ($rows as $r): $live = $r['status'] === 'published' && $r['due']; ?><tr><td><b><?= e($r['title']) ?></b><br><?= e($r['cat'] ?? 'ไม่มีหมวด') ?></td><td><?= POST_TYPES[$r['type']] ?></td><td><?= number_format($r['view_count']) ?></td>
<td><span class="st<?= $live ? ' on' : '' ?>"><?= $r['status'] === 'draft' ? 'ฉบับร่าง' : ($live ? 'เผยแพร่' : 'ตั้งเวลาไว้') ?></span><?php if ($r['status'] === 'published'): ?><br><?= thai_date($r['published_at']) . ' ' . substr($r['published_at'], 11, 5) ?> น.<?php endif ?></td>
<td class="act"><a href="posts_preview.php?id=<?= $r['id'] ?>" target="_blank" aria-label="ดู <?= e($r['title']) ?>">ดู</a><a href="posts_edit.php?id=<?= $r['id'] ?>" aria-label="แก้ไข <?= e($r['title']) ?>">แก้ไข</a><form method="post" data-confirm="ลบ “<?= e($r['title']) ?>” ถาวรใช่ไหม"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="del" aria-label="ลบ <?= e($r['title']) ?>">ลบ</button></form></td></tr><?php endforeach ?>
<?php if (!$rows): ?><tr><td colspan="5"><?= $where === '1=1' ? 'ยังไม่มีเรื่องในคลังความรู้ เลือกชนิดที่ต้องการเพิ่มด้านบน' : 'ไม่พบรายการที่ตรงกับเงื่อนไข' ?></td></tr><?php endif ?></tbody></table>
<?php if ($pages > 1): ?><div class="pager"><?php if ($pg > 1): ?><a class="btn line" href="<?= e($link($pg - 1)) ?>">ก่อนหน้า</a><?php endif ?>หน้า <?= $pg ?> จาก <?= $pages ?><?php if ($pg < $pages): ?><a class="btn line" href="<?= e($link($pg + 1)) ?>">ถัดไป</a><?php endif ?></div><?php endif ?>
<?php require ROOT . '/partials/admin_foot.php';
