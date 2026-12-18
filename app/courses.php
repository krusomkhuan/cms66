<?php
declare(strict_types=1);

const LEVELS = ['pvc' => 'ปวช.', 'pvs' => 'ปวส.', 'bachelor' => 'ปริญญาตรี', 'short' => 'หลักสูตรระยะสั้น', 'other' => 'อื่นๆ'];
const WEEKDAYS = [1 => 'จันทร์', 'อังคาร', 'พุธ', 'พฤหัสบดี', 'ศุกร์', 'เสาร์', 'อาทิตย์'];
const TERMS = [1 => '1', 2 => '2', 3 => 'ฤดูร้อน'];

function term_label(int $year, int $term): string { return $term === 3 ? "ภาคฤดูร้อน ปีการศึกษา $year" : "ภาคเรียนที่ $term/$year"; }
function current_term(): array { return [(int)setting('current_academic_year'), (int)setting('current_term')]; }

/** ลิงก์เข้าเรียน ได้ null เมื่อยังไม่เชื่อมกับ LMS */
function lms_link(array $c): ?string
{
    $base = setting('lms_base_url');
    return $base !== '' && $c['lms_course_id'] ? "$base/course.php?id=" . (int)$c['lms_course_id'] : null;
}
// ข้อความที่ครูเขียนเองมาก่อนข้อมูลจาก LMS เสมอ
function course_summary(array $c): string { return $c['summary'] !== '' ? $c['summary'] : (string)$c['lms_description']; }
/** คืน HTML ที่ escape แล้ว แต่ละข้อไม่ถูกตัดบรรทัดกลางคำ */
function course_facts(array $c): string
{
    $credits = $c['credits'] ?: $c['lms_credits'];
    return implode(' · ', array_map(fn($x) => '<span class="nw">' . e($x) . '</span>', array_filter([$c['code'], $c['level'] === 'other' ? '' : LEVELS[$c['level']], $credits ? "หน่วยกิต $credits" : '', $c['lms_course_id'] && $c['lms_lesson_count'] ? "{$c['lms_lesson_count']} บทเรียน" : ''])));
}
/** สีประจำวิชา ใช้สีเดียวกันทั้งการ์ดและตารางสอน */
function course_tone(int $id): string
{
    static $order = null;
    $order ??= array_flip(array_column(db_all('SELECT id FROM courses ORDER BY sort_order, id'), 'id'));
    return ['plum', 'ixora', 'grass'][($order[$id] ?? 0) % 3];
}

/** ตารางสอนแยกตามวัน: จันทร์–ศุกร์มีเสมอ เสาร์–อาทิตย์มีเมื่อมีคาบ */
function schedule_week(int $year, int $term, ?int $course = null): array
{
    $week = array_fill(1, 5, []);
    $rows = db_all('SELECT s.*, c.title, c.code, c.slug, c.status FROM course_schedules s LEFT JOIN courses c ON c.id = s.course_id WHERE s.academic_year = ? AND s.term = ? AND s.is_public = 1' . ($course ? ' AND s.course_id = ?' : '') . ' ORDER BY s.weekday, s.start_time', $course ? [$year, $term, $course] : [$year, $term]);
    foreach ($rows as $r) $week[(int)$r['weekday']][] = $r;
    return $rows ? $week : [];
}
function slot_time(array $s): string { return substr($s['start_time'], 0, 5) . '–' . substr($s['end_time'], 0, 5) . ' น.'; }

// ---------- ดึงข้อมูลจาก Vocational Teacher ----------
/** อ่านรายวิชาที่เผยแพร่จาก LMS เรียกเฉพาะตอนครูกดปุ่มในหลังบ้าน หน้าบ้านไม่เรียกฟังก์ชันนี้ */
function lms_fetch(string $base): array
{
    if ($base === '') throw new RuntimeException('ยังไม่ได้ใส่ URL ของ Vocational Teacher ในหน้าตั้งค่า');
    $h = curl_init("$base/public_courses.php"); $raw = '';
    curl_setopt_array($h, [
        CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS, CURLOPT_FOLLOWLOCATION => false, CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_TIMEOUT => 12,
        CURLOPT_WRITEFUNCTION => function ($_, string $part) use (&$raw): int { $raw .= $part; return strlen($raw) > 2_000_000 ? 0 : strlen($part); },
    ]);
    $ok = curl_exec($h); $code = curl_getinfo($h, CURLINFO_RESPONSE_CODE); $why = curl_error($h);
    if (!$ok) { error_log("lms_fetch $base: $why"); throw new RuntimeException('ติดต่อ Vocational Teacher ไม่ได้ ข้อมูลเดิมบนเว็บยังอยู่ครบ ลองใหม่ภายหลัง'); }
    if ($code === 404) throw new RuntimeException('ไม่พบไฟล์ public_courses.php ใน Vocational Teacher ตรวจสอบ URL และว่าอัปโหลดไฟล์นี้แล้ว');
    $j = $code === 200 ? json_decode($raw, true) : null;
    if (!is_array($j) || ($j['format'] ?? '') !== 'vt-courses-1' || !is_array($j['courses'] ?? null)) throw new RuntimeException("Vocational Teacher ตอบกลับไม่ถูกต้อง (รหัส $code) ข้อมูลเดิมบนเว็บยังอยู่ครบ");
    $text = fn($v, int $max) => mb_substr(trim(preg_replace('/\s+/u', ' ', clean($v))), 0, $max);
    $out = [];
    foreach ($j['courses'] as $r) {
        if (!is_array($r) || !is_int($r['id'] ?? null) || $r['id'] < 1 || ($code = $text($r['code'] ?? '', 30)) === '' || ($title = $text($r['title'] ?? '', 200)) === '') continue;
        $out[] = ['id' => $r['id'], 'code' => $code, 'title' => $title, 'description' => $text($r['description'] ?? '', 4000), 'credits' => trim($text($r['credits'] ?? '', 20), '() '), 'lessons' => max(0, min(65535, (int)($r['lessons'] ?? 0)))];
    }
    return $out;
}
function lms_columns(array $f): array
{
    return ['lms_course_id' => $f['id'], 'lms_title' => $f['title'], 'lms_description' => $f['description'], 'lms_credits' => $f['credits'], 'lms_lesson_count' => $f['lessons'], 'lms_synced_at' => date('Y-m-d H:i:s')];
}
/**
 * จับคู่ด้วยรหัสวิชา เพราะ id ต่างกันได้ระหว่างเครื่องทดลองกับเซิร์ฟเวอร์จริง
 * เขียนเฉพาะคอลัมน์ lms_* จึงไม่ทับสิ่งที่ครูเขียน วิชาที่ไม่มีใน LMS แล้วจะถูกถอดลิงก์ ปุ่มจึงไม่พาไปผิดหน้า
 */
function lms_sync(array $feed): array
{
    $by = []; $res = ['linked' => [], 'unlinked' => [], 'dup' => [], 'new' => []];
    foreach ($feed as $f) $by[mb_strtolower($f['code'])][] = $f;
    $db = db(); $db->begin_transaction();
    try {
        $local = db_all('SELECT id, code, lms_course_id FROM courses ORDER BY sort_order, id');
        db_exec('UPDATE courses SET lms_course_id = NULL, updated_at = updated_at');
        foreach ($local as $c) {
            $k = mb_strtolower($c['code']); $found = $by[$k] ?? []; unset($by[$k]);
            if (count($found) > 1) { // รหัสซ้ำใน LMS: คงตัวที่ครูเลือกไว้ ไม่เดาแทน
                $keep = array_values(array_filter($found, fn($f) => $f['id'] === (int)$c['lms_course_id']));
                if (!$keep) $res['dup'][] = $c['code'] . ' (id ' . implode(', ', array_column($found, 'id')) . ')';
                $found = $keep;
            }
            if ($found) { db_update('courses', (int)$c['id'], lms_columns($found[0])); $res['linked'][] = $c['code']; }
            elseif ($c['lms_course_id']) $res['unlinked'][] = $c['code'];
        }
        foreach ($by as $list) foreach ($list as $f) $res['new'][] = $f;
        save_settings(['lms_synced_at' => date('Y-m-d H:i:s')]);
        $db->commit();
    } catch (Throwable $x) { $db->rollback(); throw $x; }
    return $res;
}
/** ดึงและบันทึก แล้วคืนข้อความสรุปสำหรับแสดงในหลังบ้าน */
function lms_pull(): string
{
    $r = lms_sync(lms_fetch(setting('lms_base_url')));
    $_SESSION['lms_new'] = $r['new'];
    $m = 'ดึงข้อมูลแล้ว เชื่อม ' . count($r['linked']) . ' วิชา';
    if ($r['new']) $m .= ' และพบวิชาใน LMS ที่ยังไม่อยู่ในเว็บนี้ ' . count($r['new']) . ' วิชา';
    if ($r['unlinked']) $m .= ' · ถอดปุ่มเข้าเรียนของ ' . implode(', ', $r['unlinked']) . ' เพราะไม่พบวิชาที่เผยแพร่ใน LMS';
    if ($r['dup']) $m .= ' · รหัสวิชาซ้ำใน LMS ให้ใส่ id เองในหน้าแก้ไขวิชา: ' . implode(', ', $r['dup']);
    return $m;
}
