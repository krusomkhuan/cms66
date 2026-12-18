<?php
require __DIR__ . '/_boot.php';
$user = require_login();
$id = (int)get('id');
$row = $id ? db_one('SELECT * FROM course_schedules WHERE id = ?', [$id]) : null;
if ($id && !$row) { http_response_code(404); admin_message('ไม่พบคาบสอนนี้ อาจถูกลบไปแล้ว'); }
$title = $row ? 'แก้ไขคาบสอน' : 'เพิ่มคาบสอน'; $error = '';
[$y, $t] = preg_match('/^(2[4-6]\d\d)-([123])$/', get('term'), $m) ? [(int)$m[1], (int)$m[2]] : current_term();
$courses = array_column(db_all('SELECT id, code, title FROM courses ORDER BY sort_order, id'), null, 'id');
$v = $row ?? ['course_id' => array_key_first($courses), 'activity_title' => '', 'academic_year' => $y, 'term' => $t, 'weekday' => 1, 'start_time' => '', 'end_time' => '', 'class_group' => '', 'room' => '', 'is_public' => 1];
foreach (['start_time', 'end_time'] as $k) $v[$k] = substr($v[$k], 0, 5);
if (is_post()) {
    foreach (['activity_title', 'academic_year', 'start_time', 'end_time', 'class_group', 'room'] as $k) $v[$k] = post($k);
    foreach (['start_time', 'end_time'] as $k) $v[$k] = preg_match('/^\d[:.]/', $v[$k]) ? '0' . str_replace('.', ':', $v[$k]) : str_replace('.', ':', $v[$k]);
    foreach (['term', 'weekday'] as $k) $v[$k] = (int)post($k);
    $v['course_id'] = (int)post('course_id') ?: null; $v['is_public'] = (int)isset($_POST['is_public']);
    try {
        if ($v['course_id'] && !isset($courses[$v['course_id']])) throw new RuntimeException('ไม่พบวิชาที่เลือก');
        if ($v['course_id']) $v['activity_title'] = null;
        elseif ($v['activity_title'] === '' || mb_strlen($v['activity_title']) > 200) throw new RuntimeException('กรุณากรอกชื่อกิจกรรม ไม่เกิน 200 ตัวอักษร');
        if (!preg_match('/^2[4-6]\d\d$/', $v['academic_year']) || !isset(TERMS[$v['term']]) || !isset(WEEKDAYS[$v['weekday']])) throw new RuntimeException('กรุณาระบุปีการศึกษา พ.ศ. ภาคเรียน และวันให้ถูกต้อง');
        foreach (['start_time', 'end_time'] as $k) if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $v[$k])) throw new RuntimeException('เวลาต้องเป็นแบบ 24 ชั่วโมง เช่น 08:00');
        if ($v['end_time'] <= $v['start_time']) throw new RuntimeException('เวลาเลิกต้องอยู่หลังเวลาเริ่ม');
        if (mb_strlen($v['class_group']) > 100 || mb_strlen($v['room']) > 100) throw new RuntimeException('กลุ่มเรียนและห้องยาวได้ไม่เกิน 100 ตัวอักษร');
        $hit = db_one('SELECT s.start_time, s.end_time, COALESCE(c.title, s.activity_title) AS n FROM course_schedules s LEFT JOIN courses c ON c.id = s.course_id WHERE s.academic_year = ? AND s.term = ? AND s.weekday = ? AND s.start_time < ? AND s.end_time > ? AND s.id <> ? LIMIT 1', [$v['academic_year'], $v['term'], $v['weekday'], $v['end_time'], $v['start_time'], $id]);
        if ($hit) throw new RuntimeException("เวลาชนกับ “{$hit['n']}” " . slot_time($hit));
        $save = array_intersect_key($v, array_flip(['course_id', 'activity_title', 'academic_year', 'term', 'weekday', 'start_time', 'end_time', 'class_group', 'room', 'is_public']));
        if ($row) db_update('course_schedules', $id, $save); else db_insert('course_schedules', $save);
        flash('บันทึกคาบสอนแล้ว'); redirect("admin/schedule.php?term={$v['academic_year']}-{$v['term']}");
    } catch (RuntimeException $x) { if ($x instanceof mysqli_sql_exception) throw $x; $error = $x->getMessage(); }
}
$opts = fn(array $o, $cur) => implode('', array_map(fn($k, $l) => "<option value=\"$k\"" . ((string)$k === (string)$cur ? ' selected' : '') . '>' . e($l) . '</option>', array_keys($o), $o));
require ROOT . '/partials/admin_head.php'; ?>
<div class="bar"><h1><?= $title ?></h1><a href="schedule.php?term=<?= e("{$v['academic_year']}-{$v['term']}") ?>">กลับไปตารางสอน</a></div>
<form class="form" method="post"><?= csrf_field() ?>
<label>วิชา<select class="field" name="course_id" data-activity><option value="">กิจกรรมอื่นที่ไม่ใช่รายวิชา</option><?= $opts(array_map(fn($c) => "{$c['code']} {$c['title']}", $courses), $v['course_id']) ?></select></label>
<label>ชื่อกิจกรรม<input class="field" name="activity_title" maxlength="200" placeholder="เช่น กิจกรรมโฮมรูม" value="<?= e($v['activity_title']) ?>"><small>ใช้เมื่อเลือก “กิจกรรมอื่นที่ไม่ใช่รายวิชา”</small></label>
<div class="two"><label>ปีการศึกษา (พ.ศ.)<input class="field" name="academic_year" inputmode="numeric" maxlength="4" required value="<?= e($v['academic_year']) ?>"></label><label>ภาคเรียน<select class="field" name="term"><?= $opts(TERMS, $v['term']) ?></select></label></div>
<div class="three"><label>วัน<select class="field" name="weekday"><?= $opts(WEEKDAYS, $v['weekday']) ?></select></label><label>เริ่ม<input class="field" name="start_time" inputmode="numeric" maxlength="5" required placeholder="08:00" value="<?= e($v['start_time']) ?>"></label><label>เลิก<input class="field" name="end_time" inputmode="numeric" maxlength="5" required placeholder="12:00" value="<?= e($v['end_time']) ?>"></label></div>
<div class="two"><label>กลุ่มเรียน<input class="field" name="class_group" maxlength="100" placeholder="ส.คอม.2/1" value="<?= e($v['class_group']) ?>"></label><label>ห้อง<input class="field" name="room" maxlength="100" value="<?= e($v['room']) ?>"></label></div>
<label class="check"><input type="checkbox" name="is_public"<?= $v['is_public'] ? ' checked' : '' ?>>แสดงในตารางสอนบนหน้าเว็บ</label>
<div class="row"><button class="btn">บันทึก</button><a class="btn line" href="schedule.php">ยกเลิก</a></div></form>
<?php require ROOT . '/partials/admin_foot.php';
