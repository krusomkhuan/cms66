<?php
require __DIR__ . '/_boot.php';
$user = require_login();
$title = 'ช่องทางติดต่อ'; $error = '';
$rows = array_column(db_all('SELECT * FROM social_links ORDER BY sort_order'), null, 'platform');
$hosts = ['line' => ['line.me', 'lin.ee'], 'facebook' => ['facebook.com', 'fb.com', 'm.me'], 'youtube' => ['youtube.com', 'youtu.be'], 'tiktok' => ['tiktok.com']];
if (is_post()) {
    try {
        foreach ($rows as $k => $_) $rows[$k] = ['url' => post("url_$k"), 'label' => mb_substr(post("label_$k"), 0, 120), 'is_visible' => (int)isset($_POST["show_$k"])] + $rows[$k];
        foreach ($rows as $k => $r) {
            if ($r['url'] === '') { if ($r['is_visible']) throw new RuntimeException(PLATFORMS[$k] . ': ใส่ลิงก์ก่อนจึงจะแสดงได้'); continue; }
            $host = strtolower((string)parse_url($r['url'], PHP_URL_HOST));
            $ok = http_url($r['url']) && array_filter($hosts[$k], fn($h) => $host === $h || str_ends_with($host, ".$h"));
            if (!$ok) throw new RuntimeException(PLATFORMS[$k] . ': ลิงก์ต้องขึ้นต้นด้วย https:// และเป็นของ ' . implode(' หรือ ', $hosts[$k]));
        }
        foreach ($rows as $r) db_update('social_links', (int)$r['id'], ['url' => $r['url'], 'label' => $r['label'], 'is_visible' => $r['is_visible']]);
        flash('บันทึกแล้ว'); redirect('admin/social.php');
    } catch (RuntimeException $x) { if ($x instanceof mysqli_sql_exception) throw $x; $error = $x->getMessage(); }
}
require ROOT . '/partials/admin_head.php'; ?>
<div class="bar"><h1><?= $title ?></h1></div>
<form class="form" method="post"><?= csrf_field() ?>
<?php foreach ($rows as $k => $r): ?><fieldset><legend><?= PLATFORMS[$k] ?></legend><label>ลิงก์<input class="field" type="url" name="url_<?= $k ?>" maxlength="500" placeholder="https://<?= $hosts[$k][0] ?>/..." value="<?= e($r['url']) ?>"></label>
<label>คำอธิบายสั้นๆ<input class="field" name="label_<?= $k ?>" maxlength="120" value="<?= e($r['label']) ?>"></label>
<label class="check"><input type="checkbox" name="show_<?= $k ?>"<?= $r['is_visible'] ? ' checked' : '' ?>>แสดงบนหน้าเว็บ</label></fieldset><?php endforeach ?>
<div><button class="btn">บันทึก</button></div></form>
<?php require ROOT . '/partials/admin_foot.php';
