<?php
require __DIR__ . '/_boot.php';
$user = require_login();
$title = 'คลังไฟล์'; $error = '';
if (is_post()) {
    try {
        if (post('action') === 'delete') { delete_media((int)post('id')); flash('ลบไฟล์แล้ว'); }
        elseif (post('action') === 'alt') { db_update('media', (int)post('id'), ['alt_text' => mb_substr(post('alt'), 0, 255)]); flash('บันทึกคำอธิบายแล้ว'); }
        else {
            if (!has_upload('file')) throw new RuntimeException('กรุณาเลือกไฟล์');
            store_upload($_FILES['file'], (int)$user['id']); flash('อัปโหลดแล้ว');
        }
        redirect('admin/media.php');
    } catch (RuntimeException $x) { if ($x instanceof mysqli_sql_exception) throw $x; $error = $x->getMessage(); }
}
$q = get('q'); $like = db_like($q);
$total = (int)db_value('SELECT COUNT(*) FROM media WHERE original_name LIKE ? OR alt_text LIKE ?', [$like, $like]);
$pages = max(1, (int)ceil($total / 24)); $pg = min(max(1, (int)get('page')), $pages);
$rows = db_all('SELECT * FROM media WHERE original_name LIKE ? OR alt_text LIKE ? ORDER BY id DESC LIMIT 24 OFFSET ' . ($pg - 1) * 24, [$like, $like]);
require ROOT . '/partials/admin_head.php'; ?>
<div class="bar"><h1><?= $title ?></h1><form method="post" enctype="multipart/form-data" class="row"><?= csrf_field() ?><input class="field" style="width:auto;max-width:100%" type="file" name="file" required aria-label="เลือกไฟล์" accept=".pdf,image/jpeg,image/png,image/webp"><button class="btn">อัปโหลด</button></form></div>
<form class="row" method="get" style="margin-bottom:20px"><input class="field" style="flex:1" type="search" name="q" value="<?= e($q) ?>" placeholder="ค้นหาชื่อไฟล์หรือคำอธิบาย" aria-label="ค้นหา"><button class="btn">ค้นหา</button></form>
<?php if (!$rows): ?><p><?= $q === '' ? 'ยังไม่มีไฟล์ รองรับ JPG, PNG, WebP และ PDF ไม่เกิน 20 MB' : 'ไม่พบไฟล์' ?></p><?php endif ?>
<div class="files"><?php foreach ($rows as $m): $use = media_usage((int)$m['id']); $isImg = $m['mime'] !== 'application/pdf'; ?><article>
<a class="pic" href="<?= media_url($m['path']) ?>" target="_blank"><?php if ($isImg): ?><img loading="lazy" src="<?= media_url($m['path'], true) ?>" alt="<?= e($m['alt_text']) ?>"><?php else: ?>PDF<?php endif ?></a>
<div><b><?= e($m['original_name']) ?></b><br><?= number_format($m['size_bytes'] / 1024) ?> KB · <?= thai_date($m['created_at']) ?><br><?= $use ? 'ใช้ที่ ' . e(implode(', ', $use)) : 'ยังไม่ถูกใช้' ?>
<?php if ($isImg): ?><form method="post" style="margin-top:8px"><?= csrf_field() ?><input type="hidden" name="action" value="alt"><input type="hidden" name="id" value="<?= $m['id'] ?>"><input class="field" name="alt" maxlength="255" value="<?= e($m['alt_text']) ?>" placeholder="คำอธิบายภาพ" aria-label="คำอธิบายภาพ"><button class="link" style="padding-left:0">บันทึกคำอธิบาย</button></form><?php endif ?>
<?php if (!$use): ?><form method="post" data-confirm="ลบไฟล์ “<?= e($m['original_name']) ?>” ถาวรใช่ไหม"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $m['id'] ?>"><button class="link del" style="padding-left:0">ลบไฟล์</button></form><?php endif ?></div></article><?php endforeach ?></div>
<?php if ($pages > 1): ?><div class="pager"><?php foreach (['ก่อนหน้า' => $pg - 1, 'ถัดไป' => $pg + 1] as $l => $n) if ($n >= 1 && $n <= $pages): ?><a class="btn line" href="?<?= e(http_build_query(['q' => $q, 'page' => $n])) ?>"><?= $l ?></a><?php endif ?>หน้า <?= $pg ?> จาก <?= $pages ?></div><?php endif ?>
<?php require ROOT . '/partials/admin_foot.php';
