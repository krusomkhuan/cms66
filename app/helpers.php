<?php
declare(strict_types=1);

const TH_MONTHS = [1 => 'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
const AWARD_LEVELS = ['none' => 'ไม่ระบุ', 'institution' => 'ระดับสถานศึกษา', 'province' => 'ระดับจังหวัด', 'region' => 'ระดับภาค', 'national' => 'ระดับชาติ', 'international' => 'ระดับนานาชาติ'];
const PLATFORMS = ['line' => 'LINE', 'facebook' => 'Facebook', 'youtube' => 'YouTube', 'tiktok' => 'TikTok'];
const TEXTBOOK_CAT = 'textbooks'; // slug ของหมวดผลงานที่แสดงในหน้า /textbooks แทนหน้าเกี่ยวกับครู
const SYSTEM_CAT = 'systems';    // slug ของหมวดผลงานที่แสดงในหน้า /systems แทนหน้าเกี่ยวกับครู
// หมวดที่มีหน้าของตัวเอง slug หมวด = ที่อยู่หน้า ไม่แสดงซ้ำในหน้าเกี่ยวกับครู
const PAGE_CATS = [TEXTBOOK_CAT => 'ผลงานแต่งตำราเรียน', SYSTEM_CAT => 'ผลงานระบบที่พัฒนา'];

function e(mixed $s): string { return htmlspecialchars((string)($s ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function url(string $path = ''): string { return BASE . '/' . ltrim($path, '/'); }
function abs_url(string $path = ''): string { return site_origin() . url($path); }
function asset(string $path): string { return url("assets/$path") . '?v=' . @filemtime(ROOT . "/assets/$path"); }
function redirect(string $path): never { header('Location: ' . url($path), true, 303); exit; }

// รับเฉพาะข้อความ: ถ้าส่งมาเป็น array หรืออักขระผิดรูปแบบจะได้ค่าว่าง
function clean(mixed $v): string { return is_string($v) && mb_check_encoding($v, 'UTF-8') ? trim(str_replace("\0", '', $v)) : ''; }
function post(string $k): string { return clean($_POST[$k] ?? ''); }
function get(string $k): string { return clean($_GET[$k] ?? ''); }
function is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'; }

function settings(bool $reload = false): array
{
    static $all = null;
    if ($all === null || $reload) $all = array_column(db_all('SELECT name, value FROM settings'), 'value', 'name');
    return $all;
}
function setting(string $name, string $default = ''): string { return (string)(settings()[$name] ?? $default); }
function save_settings(array $pairs): void
{
    foreach ($pairs as $k => $v) db_exec('INSERT INTO settings (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)', [$k, $v]);
    settings(true);
}

function http_url(string $v): ?string
{
    return preg_match('~^https?://~i', $v) && filter_var($v, FILTER_VALIDATE_URL) && mb_strlen($v) <= 500 ? $v : null;
}

// แปลง ค.ศ. เป็น พ.ศ. ตามความละเอียดที่ครูระบุ
function thai_date(?string $date, string $precision = 'day'): string
{
    if (!$date) return '';
    [$y, $m, $d] = array_map('intval', explode('-', substr($date, 0, 10)));
    $y += 543;
    return match ($precision) { 'year' => "$y", 'month' => TH_MONTHS[$m] . " $y", default => "$d " . TH_MONTHS[$m] . " $y" };
}
function portfolio_period(array $r): string
{
    $start = thai_date($r['start_date'], $r['date_precision']);
    $end = $r['is_current'] ? 'ปัจจุบัน' : thai_date($r['end_date'], $r['date_precision']);
    return $start && $end && $start !== $end ? "$start – $end" : ($start ?: $end);
}

// เงื่อนไขค้นหาผลงาน ใช้ร่วมกันทั้งหน้าบ้านและหลังบ้าน
function portfolio_where(string $q, array &$params): string
{
    $like = db_like($q);
    array_push($params, $like, $like, $like);
    $sql = 'p.title LIKE ? OR p.organization LIKE ? OR p.description LIKE ?';
    if (preg_match('/^2[4-6]\d\d$/', $q)) { // ปี พ.ศ.
        $y = (int)$q - 543;
        array_push($params, $y, $y);
        $sql .= ' OR (YEAR(p.start_date) <= ? AND IF(p.is_current, YEAR(CURDATE()), YEAR(COALESCE(p.end_date, p.start_date))) >= ?)';
    }
    return "($sql)";
}

function slugify(string $s): string
{
    return mb_substr(trim(preg_replace('/[^\p{L}\p{M}\p{N}]+/u', '-', mb_strtolower($s)), '-'), 0, 100) ?: 'item';
}

function render(string $page, array $data = []): void
{
    extract($data, EXTR_SKIP);
    ob_start();
    require ROOT . "/pages/$page.php";
    $content = ob_get_clean();
    require ROOT . '/partials/layout.php';
}
