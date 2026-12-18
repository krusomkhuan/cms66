<?php
require __DIR__ . '/_boot.php';
$user = require_login();
$title = 'หมวดหมู่'; $error = '';
// ชื่อตารางเลือกจากค่าคงที่ ไม่ได้มาจากผู้ใช้โดยตรง
$isPost = get('type') === 'post';
[$table, $items, $self] = $isPost ? ['post_categories', 'posts', 'categories.php?type=post'] : ['portfolio_categories', 'portfolio_items', 'categories.php'];
$layouts = ['timeline' => 'เส้นเวลา', 'list' => 'รายการ', 'certificate' => 'ภาพเกียรติบัตร'];
if (is_post()) {
    $id = (int)post('id'); $name = post('name'); $layout = isset($layouts[post('layout')]) ? post('layout') : 'list';
    try {
        switch (post('action')) {
            case 'save':
                if ($name === '' || mb_strlen($name) > 120) throw new RuntimeException('กรุณากรอกชื่อหมวด ไม่เกิน 120 ตัวอักษร');
                if (db_value("SELECT 1 FROM $table WHERE name = ? AND id <> ?", [$name, $id])) throw new RuntimeException('มีหมวดชื่อนี้แล้ว');
                if ($id) db_update($table, $id, ['name' => $name] + ($isPost ? [] : ['layout' => $layout]));
                else {
                    for ($slug = $base = slugify($name), $i = 2; db_value("SELECT 1 FROM $table WHERE slug = ?", [$slug]); $i++) $slug = "$base-$i";
                    db_insert($table, ($isPost ? [] : ['layout' => $layout]) + ['name' => $name, 'slug' => $slug, 'sort_order' => 1 + (int)db_value("SELECT MAX(sort_order) FROM $table")]);
                }
                flash('บันทึกหมวดแล้ว'); break;
            case 'up': case 'down':
                $ids = array_map('intval', array_column(db_all("SELECT id FROM $table ORDER BY sort_order, id"), 'id'));
                $i = array_search($id, $ids, true); $j = $i === false ? -1 : $i + (post('action') === 'up' ? -1 : 1);
                if ($i !== false && isset($ids[$j])) { [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]]; foreach ($ids as $n => $x) db_update($table, $x, ['sort_order' => $n + 1]); }
                break;
            case 'delete':
                if ($n = db_value("SELECT COUNT(*) FROM $items WHERE category_id = ?", [$id])) throw new RuntimeException("ลบไม่ได้ หมวดนี้ยังมี $n รายการ ให้ย้ายหรือลบรายการก่อน");
                db_exec("DELETE FROM $table WHERE id = ?", [$id]); flash('ลบหมวดแล้ว');
        }
        redirect("admin/$self");
    } catch (RuntimeException $x) { if ($x instanceof mysqli_sql_exception) throw $x; $error = $x->getMessage(); }
}
$rows = db_all("SELECT c.*, (SELECT COUNT(*) FROM $items p WHERE p.category_id = c.id) AS n FROM $table c ORDER BY c.sort_order, c.id");
$sel = fn($cur) => implode('', array_map(fn($k, $l) => "<option value=\"$k\"" . ($k === $cur ? ' selected' : '') . ">$l</option>", array_keys($layouts), $layouts));
require ROOT . '/partials/admin_head.php'; ?>
<div class="bar"><h1><?= $title ?></h1><div class="row"><a class="btn<?= $isPost ? ' line' : '' ?>" href="categories.php">ผลงาน</a><a class="btn<?= $isPost ? '' : ' line' ?>" href="categories.php?type=post">คลังความรู้</a></div></div>
<table><thead><tr><th><?= $isPost ? 'ชื่อหมวด' : 'ชื่อหมวดและรูปแบบการแสดง' ?></th><th>จำนวน</th><th><span class="sr">จัดการ</span></th></tr></thead><tbody>
<?php foreach ($rows as $i => $r): $f = "c{$r['id']}"; $hid = csrf_field() . '<input type="hidden" name="id" value="' . $r['id'] . '">'; ?><tr>
<td><form id="<?= $f ?>" class="two" method="post"><?= $hid ?><input class="field" name="name" required maxlength="120" aria-label="ชื่อหมวด" value="<?= e($r['name']) ?>"><?php if (!$isPost): ?><select class="field" name="layout" aria-label="รูปแบบ"><?= $sel($r['layout']) ?></select><?php endif ?></form></td>
<td><?= $r['n'] ?> รายการ</td><td class="act"><button form="<?= $f ?>" name="action" value="save">บันทึก</button>
<form method="post"><?= $hid ?><?php if ($i): ?><button name="action" value="up" aria-label="เลื่อน <?= e($r['name']) ?> ขึ้น">เลื่อนขึ้น</button><?php endif ?><?php if ($i < count($rows) - 1): ?><button name="action" value="down" aria-label="เลื่อน <?= e($r['name']) ?> ลง">เลื่อนลง</button><?php endif ?></form>
<form method="post" data-confirm="ลบหมวด “<?= e($r['name']) ?>” ใช่ไหม"><?= $hid ?><input type="hidden" name="action" value="delete"><button class="del">ลบ</button></form></td></tr><?php endforeach ?></tbody></table>
<h2 style="margin-top:32px">เพิ่มหมวด</h2>
<form class="form" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="save"><div class="two"><label>ชื่อหมวด<input class="field" name="name" required maxlength="120"></label><?php if (!$isPost): ?><label>รูปแบบการแสดง<select class="field" name="layout"><?= $sel('list') ?></select></label><?php endif ?></div><div><button class="btn">เพิ่มหมวด</button></div></form>
<?php require ROOT . '/partials/admin_foot.php';
