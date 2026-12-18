<?php
declare(strict_types=1);

const ALBUM_TYPES = ['student_work' => 'ผลงานนักศึกษา', 'activity' => 'บรรยากาศการเรียน'];
const REVIEWER_TYPES = ['student' => 'นักศึกษา', 'alumni' => 'ศิษย์เก่า', 'parent' => 'ผู้ปกครอง', 'colleague' => 'เพื่อนครู'];
const ALBUM_MAX_PHOTOS = 60;
// เงื่อนไขเดียวที่ใช้ตัดสินว่าผู้เข้าชมเห็นอัลบั้มหรือรีวิวได้
const ALBUM_LIVE = "a.status = 'published' AND a.consent_confirmed = 1";
const REVIEW_LIVE = "status = 'published' AND consent_confirmed = 1";
const ALBUM_LIST = 'SELECT a.*, c.title AS course, c.slug AS course_slug, c.status AS course_status, m.path AS cover, (SELECT COUNT(*) FROM album_photos n WHERE n.album_id = a.id) AS photos FROM albums a LEFT JOIN courses c ON c.id = a.course_id LEFT JOIN media m ON m.id = COALESCE(a.cover_id, (SELECT x.media_id FROM album_photos x WHERE x.album_id = a.id ORDER BY x.sort_order, x.id LIMIT 1))';
const ALBUM_ORDER = ' ORDER BY COALESCE(a.event_date, DATE(a.created_at)) DESC, a.id DESC';

function album_photos(int $id): array { return db_all('SELECT p.id, p.media_id, p.caption, p.sort_order, m.path, m.width, m.height, m.original_name FROM album_photos p JOIN media m ON m.id = p.media_id WHERE p.album_id = ? ORDER BY p.sort_order, p.id', [$id]); }

/** เอาภาพออกจากอัลบั้มและลบไฟล์ถาวร คืน false ถ้าไฟล์ยังใช้ที่อื่นจึงลบไม่ได้ */
function album_drop_photo(int $album, int $media): bool
{
    db_exec('DELETE FROM album_photos WHERE album_id = ? AND media_id = ?', [$album, $media]);
    db_exec('UPDATE albums SET cover_id = NULL WHERE id = ? AND cover_id = ?', [$album, $media]);
    if (media_usage($media)) return false;
    delete_media($media);
    return true;
}

/**
 * ซ่อนอัลบั้มและเปลี่ยนชื่อไฟล์ภาพทั้งหมด ลิงก์ตรงไปยังภาพที่มีคนคัดลอกไว้จึงเปิดไม่ได้อีก
 * คืนจำนวนภาพที่เปลี่ยนไม่ได้ (ถูกใช้ที่อื่น หรือไฟล์ถูกล็อก)
 */
function album_hide(int $id): int
{
    db_exec("UPDATE albums SET status = 'draft' WHERE id = ?", [$id]);
    $fail = 0;
    foreach (album_photos($id) as $p) {
        if (count(media_usage((int)$p['media_id'])) > 1) { $fail++; continue; }
        $ext = pathinfo($p['path'], PATHINFO_EXTENSION); $dir = ROOT . '/uploads/';
        $old = substr($p['path'], 0, -strlen($ext) - 1); $new = dirname($p['path']) . '/' . bin2hex(random_bytes(12));
        if (!@rename("$dir$old.$ext", "$dir$new.$ext")) { $fail++; continue; }
        if (is_file("$dir$old-t.$ext") && !@rename("$dir$old-t.$ext", "$dir$new-t.$ext")) $fail++;
        db_update('media', (int)$p['media_id'], ['path' => "$new.$ext"]);
    }
    return $fail;
}
function hide_message(int $fail): string
{
    return 'ซ่อนจากหน้าเว็บแล้ว ลิงก์ภาพเดิมใช้ไม่ได้อีก' . ($fail ? " ยกเว้น $fail ภาพที่ยังใช้อยู่ที่อื่นหรือไฟล์ถูกเปิดค้างอยู่ ตรวจได้ที่คลังไฟล์" : '');
}

/** บันทึกว่าใครยืนยันความยินยอมเมื่อใด เฉพาะตอนเปลี่ยนสถานะ */
function consent_columns(bool $now, ?array $row, int $user): array
{
    if ($now && !empty($row['consent_confirmed'])) return ['consent_confirmed' => 1];
    return ['consent_confirmed' => (int)$now, 'consent_at' => $now ? date('Y-m-d H:i:s') : null, 'consent_by' => $now ? $user : null];
}
function consent_info(?array $row): string
{
    if (empty($row['consent_at'])) return '';
    $by = $row['consent_by'] ? db_value('SELECT display_name FROM users WHERE id = ?', [$row['consent_by']]) : null;
    return 'ยืนยันเมื่อ ' . thai_date($row['consent_at']) . ($by ? " โดย $by" : '');
}

/** วันที่แบบไทย 3 ช่อง: เว้นว่างทั้งหมดได้ */
function thai_date_input(string $pre, string $label): ?string
{
    [$d, $m, $y] = [post("{$pre}_d"), post("{$pre}_m"), post("{$pre}_y")];
    if ($d . $m . $y === '') return null;
    if (!preg_match('/^2[4-6]\d\d$/', $y) || !ctype_digit($m) || !ctype_digit($d) || !checkdate((int)$m, (int)$d, (int)$y - 543)) throw new RuntimeException("$label: ใส่วัน เดือน และปี พ.ศ. ให้ครบและถูกต้อง");
    return sprintf('%04d-%02d-%02d', $y - 543, $m, $d);
}
function thai_date_fields(string $pre, string $label, ?string $date): string
{
    [$y, $m, $d] = is_post() ? [post("{$pre}_y"), post("{$pre}_m"), post("{$pre}_d")] : ($date ? [(int)substr($date, 0, 4) + 543, (int)substr($date, 5, 2), (int)substr($date, 8, 2)] : ['', '', '']);
    $o = ''; foreach (TH_MONTHS as $i => $n) $o .= "<option value=\"$i\"" . ((string)$m === (string)$i ? ' selected' : '') . ">$n</option>";
    return "<fieldset><legend>$label</legend><div class=\"three\"><label><span class=\"hint\">วันที่</span><input class=\"field\" name=\"{$pre}_d\" inputmode=\"numeric\" maxlength=\"2\" value=\"" . e($d) . "\"></label><label><span class=\"hint\">เดือน</span><select class=\"field\" name=\"{$pre}_m\"><option value=\"\">-</option>$o</select></label><label><span class=\"hint\">ปี พ.ศ.</span><input class=\"field\" name=\"{$pre}_y\" inputmode=\"numeric\" maxlength=\"4\" value=\"" . e($y) . '"></label></div></fieldset>';
}
