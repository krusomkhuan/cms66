<?php
require __DIR__ . '/_boot.php';
$user = require_login();
$title = 'ตารางสอน';
[$cy, $ct] = current_term();
$valid = fn(string $t): ?array => preg_match('/^(2[4-6]\d\d)-([123])$/', $t, $m) ? [(int)$m[1], (int)$m[2]] : null;
[$y, $t] = $valid(get('term')) ?? [$cy, $ct];
if (is_post()) {
    if (post('action') === 'delete') { db_exec('DELETE FROM course_schedules WHERE id = ?', [(int)post('id')]); flash('ลบคาบสอนแล้ว'); }
    if (post('action') === 'copy') {
        $to = $valid(post('to_year') . '-' . post('to_term'));
        if (!$to) flash('กรุณาระบุปีการศึกษา พ.ศ. และภาคเรียนปลายทางให้ถูกต้อง', 'bad');
        elseif (db_value('SELECT 1 FROM course_schedules WHERE academic_year = ? AND term = ? LIMIT 1', $to)) flash(term_label(...$to) . ' มีตารางสอนอยู่แล้ว จึงไม่คัดลอกทับ', 'bad');
        else {
            $n = db_exec('INSERT INTO course_schedules (course_id, activity_title, academic_year, term, weekday, start_time, end_time, class_group, room, is_public) SELECT course_id, activity_title, ?, ?, weekday, start_time, end_time, class_group, room, is_public FROM course_schedules WHERE academic_year = ? AND term = ?', [...$to, $y, $t]);
            flash($n ? "คัดลอก $n คาบแล้ว แก้ไขให้ตรงกับภาคเรียนใหม่ได้เลย" : 'ภาคเรียนนี้ยังไม่มีคาบให้คัดลอก', $n ? 'ok' : 'bad');
            if ($n) [$y, $t] = $to;
        }
    }
    redirect("admin/schedule.php?term=$y-$t");
}
$terms = [];
foreach ([...db_all('SELECT DISTINCT academic_year AS y, term AS t FROM course_schedules'), ['y' => $cy, 't' => $ct], ['y' => $y, 't' => $t]] as $r) $terms["{$r['y']}-{$r['t']}"] = term_label((int)$r['y'], (int)$r['t']);
krsort($terms);
$rows = db_all('SELECT s.*, c.title, c.code FROM course_schedules s LEFT JOIN courses c ON c.id = s.course_id WHERE s.academic_year = ? AND s.term = ? ORDER BY s.weekday, s.start_time', [$y, $t]);
require ROOT . '/partials/admin_head.php'; ?>
<div class="bar"><h1><?= $title ?></h1><a class="btn" href="schedule_edit.php?term=<?= "$y-$t" ?>">เพิ่มคาบสอน</a></div>
<form class="tools pick" method="get"><select class="field" name="term" aria-label="ภาคเรียน"><?php foreach ($terms as $k => $l): ?><option value="<?= $k ?>"<?= $k === "$y-$t" ? ' selected' : '' ?>><?= $l ?></option><?php endforeach ?></select><button class="btn">แสดง</button></form>
<p><?= [$y, $t] === [$cy, $ct] ? 'หน้าเว็บกำลังแสดงภาคเรียนนี้' : 'หน้าเว็บแสดง' . term_label($cy, $ct) . ' เปลี่ยนได้ที่หน้าตั้งค่า (เจ้าของเว็บ)' ?></p><br>
<table><thead><tr><th>วัน</th><th>เวลา</th><th>วิชาหรือกิจกรรม</th><th>กลุ่มและห้อง</th><th>หน้าเว็บ</th><th><span class="sr">จัดการ</span></th></tr></thead><tbody>
<?php foreach ($rows as $r): $n = $r['title'] ?? $r['activity_title']; ?><tr><td><b><?= WEEKDAYS[$r['weekday']] ?></b></td><td><?= slot_time($r) ?></td><td><?= e($n) ?><?= $r['code'] ? '<br>' . e($r['code']) : '' ?></td><td><?= e(implode(' · ', array_filter([$r['class_group'], $r['room'] !== '' ? "ห้อง {$r['room']}" : '']))) ?></td>
<td><span class="st<?= $r['is_public'] ? ' on' : '' ?>"><?= $r['is_public'] ? 'แสดง' : 'ซ่อน' ?></span></td>
<td class="act"><a href="schedule_edit.php?id=<?= $r['id'] ?>" aria-label="แก้ไข <?= e($n) ?> วัน<?= WEEKDAYS[$r['weekday']] ?>">แก้ไข</a><form method="post" data-confirm="ลบคาบ “<?= e($n) ?>” วัน<?= WEEKDAYS[$r['weekday']] ?> ใช่ไหม"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="del" aria-label="ลบ <?= e($n) ?> วัน<?= WEEKDAYS[$r['weekday']] ?>">ลบ</button></form></td></tr><?php endforeach ?>
<?php if (!$rows): ?><tr><td colspan="6">ยังไม่มีคาบสอนในภาคเรียนนี้</td></tr><?php endif ?></tbody></table>
<?php if ($rows): ?><br><form class="form" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="copy"><fieldset><legend>คัดลอกตารางนี้ไปภาคเรียนใหม่</legend><div class="two"><label>ปีการศึกษา (พ.ศ.)<input class="field" name="to_year" inputmode="numeric" maxlength="4" required value="<?= $t === 1 ? $y : $y + 1 ?>"></label>
<label>ภาคเรียน<select class="field" name="to_term"><?php foreach (TERMS as $k => $l): ?><option value="<?= $k ?>"<?= $k === ($t === 1 ? 2 : 1) ? ' selected' : '' ?>><?= $l ?></option><?php endforeach ?></select></label></div><div><button class="btn line">คัดลอก</button></div></fieldset></form><?php endif ?>
<?php require ROOT . '/partials/admin_foot.php';
