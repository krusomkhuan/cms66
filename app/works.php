<?php
declare(strict_types=1);

// ถูกใจและคอมเมนต์ของผลงาน ผู้เข้าชมไม่ต้องสมัครสมาชิก คอมเมนต์ขึ้นเว็บเมื่อครูอนุมัติเท่านั้น
const COMMENT_STATUS = ['pending' => 'รออนุมัติ', 'published' => 'เผยแพร่', 'hidden' => 'ซ่อน'];
const LIKE_COOKIE = 'cms66_like';

const WORK_FULL = "SELECT p.*, c.name AS cat, c.slug AS cat_slug, i.path AS image, i.alt_text, f.path AS file FROM portfolio_items p JOIN portfolio_categories c ON c.id = p.category_id LEFT JOIN media i ON i.id = p.image_id LEFT JOIN media f ON f.id = p.file_id WHERE p.id = ? AND p.status = 'published'";

/** รหัสสุ่มของเบราว์เซอร์ ใช้กันกดถูกใจซ้ำ ตั้งคุกกี้เฉพาะเมื่อกดถูกใจ ฐานข้อมูลเก็บเฉพาะค่า hash */
function like_visitor(bool $create = false): ?string
{
    $t = $_COOKIE[LIKE_COOKIE] ?? null;
    if (!is_string($t) || !preg_match('/^[0-9a-f]{32}$/', $t)) {
        if (!$create) return null;
        $t = bin2hex(random_bytes(16));
        setcookie(LIKE_COOKIE, $t, ['expires' => time() + 31536000, 'path' => BASE . '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => is_https()]);
    }
    return hash('sha256', $t);
}

/** คืน ['likes' => จำนวน, 'comments' => จำนวนที่เผยแพร่, 'liked' => เบราว์เซอร์นี้กดแล้วหรือยัง] */
function work_stat(int $id): array
{
    static $likes = null, $comments, $mine;
    if ($likes === null) {
        $likes = array_column(db_all('SELECT item_id, COUNT(*) AS n FROM work_likes GROUP BY item_id'), 'n', 'item_id');
        $comments = array_column(db_all("SELECT item_id, COUNT(*) AS n FROM work_comments WHERE status = 'published' GROUP BY item_id"), 'n', 'item_id');
        $v = like_visitor();
        $mine = $v ? array_column(db_all('SELECT item_id FROM work_likes WHERE visitor = ?', [$v]), 'item_id', 'item_id') : [];
    }
    return ['likes' => (int)($likes[$id] ?? 0), 'comments' => (int)($comments[$id] ?? 0), 'liked' => isset($mine[$id])];
}

function comments_waiting(): int { return works_ready() ? (int)db_value("SELECT COUNT(*) FROM work_comments WHERE status = 'pending'") : 0; }

/** หน้าบ้านไม่มี session จึงกันเว็บอื่นส่งฟอร์มแทนผู้ชมด้วยที่มาของคำขอ */
function same_site_post(): bool
{
    $s = $_SERVER['HTTP_SEC_FETCH_SITE'] ?? '';
    return $s !== '' ? $s === 'same-origin' : strcasecmp($_SERVER['HTTP_ORIGIN'] ?? '', site_origin()) === 0;
}

// เก็บ IP ไว้ 1 วันเพื่อจำกัดการส่งถี่ๆ เท่านั้น เพดานตั้งสูงเพราะทั้งวิทยาลัยอาจใช้ IP เดียวกัน
function work_rate_ok(string $table, string $ip, int $max): bool
{
    foreach (['work_likes', 'work_comments'] as $t) db_exec("UPDATE $t SET ip = NULL WHERE ip IS NOT NULL AND created_at < NOW() - INTERVAL 1 DAY");
    return (int)db_value("SELECT COUNT(*) FROM $table WHERE ip = ? AND created_at > NOW() - INTERVAL 1 HOUR", [$ip]) < $max;
}

/** กดครั้งแรก = ถูกใจ กดซ้ำ = ยกเลิก คืนสถานะใหม่ หรือ null เมื่อกดถี่เกินไป */
function toggle_like(int $id): ?bool
{
    $v = like_visitor(true); $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    if (db_exec('DELETE FROM work_likes WHERE item_id = ? AND visitor = ?', [$id, $v])) return false;
    if (!work_rate_ok('work_likes', $ip, 300)) return null;
    db_exec('INSERT IGNORE INTO work_likes (item_id, visitor, ip) VALUES (?, ?, ?)', [$id, $v, $ip]);
    return true;
}

/** คืนข้อความผิดพลาด หรือ null เมื่อรับไว้แล้ว */
function add_comment(int $id, string $name, string $body): ?string
{
    if (post('website') !== '') return null; // ช่องลวงที่คนมองไม่เห็น มีแต่บอตที่กรอก
    if ($name === '' || mb_strlen($name) > 60) return 'กรุณากรอกชื่อ ไม่เกิน 60 ตัวอักษร';
    if ($body === '' || mb_strlen($body) > 1000) return 'กรุณากรอกคอมเมนต์ ไม่เกิน 1,000 ตัวอักษร';
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    if (db_value("SELECT 1 FROM work_comments WHERE item_id = ? AND name = ? AND body = ? AND status = 'pending'", [$id, $name, $body])) return null; // กดส่งซ้ำ
    if (!work_rate_ok('work_comments', $ip, 60) || (int)db_value("SELECT COUNT(*) FROM work_comments WHERE status = 'pending'") >= 500) return 'ขณะนี้มีคอมเมนต์ส่งเข้ามามาก กรุณาลองใหม่ภายหลัง';
    db_insert('work_comments', ['item_id' => $id, 'name' => $name, 'body' => $body, 'ip' => $ip]);
    return null;
}

// หมวด "ผลงานระบบที่พัฒนา": สร้างครั้งแรกพร้อมรายชื่อระบบตั้งต้น (เผยแพร่ ยังไม่มีลิงก์) ผู้ดูแลแก้ เพิ่มลิงก์ หรือเพิ่มระบบได้ภายหลัง
// sort_order ตามลำดับรายชื่อ รายการที่เพิ่มจากหลังบ้านภายหลังได้ 0 จึงแสดงก่อน
const SYSTEM_SEED = ['ระบบประเมินผลวิจัยในชั้นเรียน', 'ระบบจัดการคลิปวิดีโอ', 'ระบบประเมินผลและเก็บข้อมูลออนไลน์', 'ระบบ Docs Hub', 'ระบบ Prompt Hub',
    'ระบบ Teach Hub', 'ระบบ Image Hub', 'ระบบ Tab Hub', 'ระบบ Project Hub', 'ระบบ Visit Hub', 'ระบบ Homeroom Hub', 'ระบบ Cert Hub', 'ระบบ PT-TES Hub',
    'ระบบ LMS', 'ระบบ CMS', 'ระบบการลาออนไลน์'];
function system_category(): int
{
    $id = db_value('SELECT id FROM portfolio_categories WHERE slug = ?', [SYSTEM_CAT]);
    if ($id) return (int)$id;
    $id = db_insert('portfolio_categories', ['name' => 'ผลงานระบบที่พัฒนา', 'slug' => SYSTEM_CAT, 'layout' => 'certificate', 'sort_order' => 1 + (int)db_value('SELECT MAX(sort_order) FROM portfolio_categories')]);
    foreach (SYSTEM_SEED as $k => $t) db_insert('portfolio_items', ['category_id' => $id, 'title' => $t, 'status' => 'published', 'sort_order' => $k + 1]);
    return $id;
}
