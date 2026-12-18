<?php
require __DIR__ . '/_boot.php';
$user = require_login();
$title = 'วิชาที่สอน';
$new = is_array($_SESSION['lms_new'] ?? null) ? $_SESSION['lms_new'] : [];
if (is_post()) {
    $r = db_one('SELECT id, title FROM courses WHERE id = ?', [(int)post('id')]);
    try {
        if (post('action') === 'pull') flash(lms_pull());
        elseif (post('action') === 'add') {
            $f = array_values(array_filter($new, fn($x) => (string)$x['id'] === post('lms_id')))[0] ?? null;
            if (!$f) throw new RuntimeException('รายการนี้หมดอายุแล้ว กรุณากดดึงข้อมูลอีกครั้ง');
            if (db_value('SELECT 1 FROM courses WHERE code = ? OR lms_course_id = ?', [$f['code'], $f['id']])) throw new RuntimeException("มีวิชา {$f['code']} ในเว็บนี้แล้ว");
            // รหัสวิชาอาชีวะขึ้นต้นด้วย 2 = ปวช. และ 3 = ปวส.
            $id = db_insert('courses', ['code' => $f['code'], 'title' => $f['title'], 'slug' => unique_slug('courses', $f['code']), 'level' => ['2' => 'pvc', '3' => 'pvs'][$f['code'][0]] ?? 'other', 'sort_order' => 1 + (int)db_value('SELECT MAX(sort_order) FROM courses')] + lms_columns($f));
            $_SESSION['lms_new'] = array_values(array_filter($new, fn($x) => $x['id'] !== $f['id']));
            flash('เพิ่มเป็นฉบับร่างแล้ว ตรวจข้อมูลแล้วเลือกเผยแพร่');
            redirect("admin/courses_edit.php?id=$id");
        } elseif (post('action') === 'delete' && $r) {
            db_exec('DELETE FROM courses WHERE id = ?', [$r['id']]);
            flash("ลบวิชา “{$r['title']}” แล้ว");
        }
    } catch (RuntimeException $x) { if ($x instanceof mysqli_sql_exception) throw $x; flash($x->getMessage(), 'bad'); }
    redirect('admin/courses.php');
}
$rows = db_all('SELECT c.*, (SELECT COUNT(*) FROM course_schedules s WHERE s.course_id = c.id) AS slots FROM courses c ORDER BY c.sort_order, c.id');
$at = setting('lms_synced_at'); $base = setting('lms_base_url');
require ROOT . '/partials/admin_head.php'; ?>
<div class="bar"><h1><?= $title ?></h1><div class="row"><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="pull"><button class="btn"<?= $base === '' ? ' disabled' : '' ?>>ดึงข้อมูลจาก LMS</button></form><a class="btn line" href="courses_edit.php">เพิ่มวิชา</a></div></div>
<p><?= $base === '' ? 'ยังไม่ได้ใส่ URL ของ Vocational Teacher ในหน้าตั้งค่า' : ($at ? 'ดึงข้อมูลล่าสุด ' . thai_date($at) . ' ' . substr($at, 11, 5) . ' น.' : 'ยังไม่เคยดึงข้อมูลจาก Vocational Teacher') ?> การดึงจะจับคู่ด้วยรหัสวิชา และไม่ทับข้อความที่ครูเขียนเอง</p><br>
<?php if ($new): ?><section class="found"><h2>พบใน LMS แต่ยังไม่อยู่ในเว็บนี้</h2><?php foreach ($new as $f): ?><div class="todo"><div><b><?= e($f['title']) ?></b><br><?= e($f['code']) ?> · <?= (int)$f['lessons'] ?> บทเรียน</div><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="add"><input type="hidden" name="lms_id" value="<?= (int)$f['id'] ?>"><button class="link" aria-label="เพิ่ม <?= e($f['title']) ?>">เพิ่มเป็นฉบับร่าง</button></form></div><?php endforeach ?></section><?php endif ?>
<table><thead><tr><th>วิชา</th><th>ระดับ</th><th>ห้องเรียนใน LMS</th><th>สถานะ</th><th><span class="sr">จัดการ</span></th></tr></thead><tbody>
<?php foreach ($rows as $r): $link = lms_link($r); ?><tr><td><b><?= e($r['title']) ?></b><br><?= e($r['code']) ?></td><td><?= LEVELS[$r['level']] ?></td>
<td><?php if ($link): ?><a href="<?= e($link) ?>" target="_blank">เปิดห้องเรียน</a><br><?= $r['lms_synced_at'] ? "{$r['lms_lesson_count']} บทเรียน" : 'ยังไม่ได้ดึงข้อมูล' ?><?php else: ?>ยังไม่เชื่อม<?php endif ?></td>
<td><span class="st<?= $r['status'] === 'published' ? ' on' : '' ?>"><?= $r['status'] === 'published' ? 'เผยแพร่' : 'ฉบับร่าง' ?></span></td>
<td class="act"><?php if ($r['status'] === 'published'): ?><a href="<?= url('courses/' . rawurlencode($r['slug'])) ?>" target="_blank" aria-label="ดู <?= e($r['title']) ?>">ดู</a><?php endif ?><a href="courses_edit.php?id=<?= $r['id'] ?>" aria-label="แก้ไข <?= e($r['title']) ?>">แก้ไข</a><form method="post" data-confirm="ลบวิชา “<?= e($r['title']) ?>” ถาวรใช่ไหม<?= $r['slots'] ? " ตารางสอน {$r['slots']} คาบของวิชานี้ทุกภาคเรียนจะถูกลบด้วย" : '' ?>"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="del" aria-label="ลบ <?= e($r['title']) ?>">ลบ</button></form></td></tr><?php endforeach ?>
<?php if (!$rows): ?><tr><td colspan="5">ยังไม่มีวิชา กดดึงข้อมูลจาก LMS หรือเพิ่มเอง</td></tr><?php endif ?></tbody></table>
<?php require ROOT . '/partials/admin_foot.php';
