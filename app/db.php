<?php
declare(strict_types=1);

function db(): mysqli
{
    static $db = null;
    if ($db) return $db;
    $c = $GLOBALS['config'];
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $db = new mysqli($c['db_host'], $c['db_user'], $c['db_pass'], $c['db_name'], (int)$c['db_port']);
    $db->set_charset('utf8mb4');
    $db->query("SET time_zone = '+07:00', sql_mode = 'STRICT_TRANS_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,ERROR_FOR_DIVISION_BY_ZERO'");
    return $db;
}
function db_stmt(string $sql, array $p = []): mysqli_stmt
{
    $s = db()->prepare($sql);
    $s->execute($p ? array_values($p) : null);
    return $s;
}
function db_all(string $sql, array $p = []): array { return db_stmt($sql, $p)->get_result()->fetch_all(MYSQLI_ASSOC); }
function db_one(string $sql, array $p = []): ?array { return db_stmt($sql, $p)->get_result()->fetch_assoc() ?: null; }
function db_value(string $sql, array $p = []): mixed { $r = db_stmt($sql, $p)->get_result()->fetch_row(); return $r ? $r[0] : null; }
function db_exec(string $sql, array $p = []): int { return (int)db_stmt($sql, $p)->affected_rows; }

// ชื่อตารางและคอลัมน์มาจากโค้ดเท่านั้น ห้ามส่งค่าจากผู้ใช้
function db_insert(string $table, array $row): int
{
    db_stmt("INSERT INTO `$table` (`" . implode('`,`', array_keys($row)) . '`) VALUES (' . implode(',', array_fill(0, count($row), '?')) . ')', $row);
    return (int)db()->insert_id;
}
function db_update(string $table, int $id, array $row): void
{
    db_stmt("UPDATE `$table` SET " . implode(',', array_map(fn($k) => "`$k` = ?", array_keys($row))) . ' WHERE id = ?', [...array_values($row), $id]);
}
function db_like(string $q): string { return '%' . addcslashes($q, '%_\\') . '%'; }

// เว็บที่ติดตั้งหรือกู้คืนจากรุ่นเก่า: เพิ่มตารางใหม่จาก schema.sql ให้เองครั้งเดียว ไม่แตะข้อมูลเดิม
// ถ้าเพิ่มไม่ได้ เว็บยังเปิดได้โดยไม่มีถูกใจ/คอมเมนต์ และหน้าคอมเมนต์ในหลังบ้านจะบอกสาเหตุและลองใหม่
// หน้าบ้านลองครั้งเดียวต่อไฟล์นี้ 1 รุ่น จึงไม่เสียเวลาทุกครั้งที่มีคนเปิดเว็บ
function db_upgrade(bool $retry = false): void
{
    $try = (string)filemtime(__FILE__);
    if (works_ready() || (!$retry && setting('db_upgrade_try') === $try)) return;
    try {
        $sql = (string)@file_get_contents(ROOT . '/database/schema.sql');
        foreach (['work_likes', 'work_comments'] as $t) {
            if (!preg_match("/^CREATE TABLE ($t \\(.*?^\\)[^;]*);/ms", $sql, $m)) throw new RuntimeException("ไม่พบตาราง $t ใน database/schema.sql กรุณาอัปโหลดไฟล์รุ่นล่าสุด");
            try { db()->query("CREATE TABLE IF NOT EXISTS {$m[1]}"); }
            catch (mysqli_sql_exception $x) {
                // ไฟล์ export ของ phpMyAdmin ไม่ระบุ ENGINE ให้ portfolio_items ตารางอาจเป็น MyISAM ซึ่งผูก FOREIGN KEY ไม่ได้ จึงสร้างแบบไม่ผูก
                error_log((string)$x);
                db()->query('CREATE TABLE IF NOT EXISTS ' . preg_replace('/,\s*CONSTRAINT fk_\w+ FOREIGN KEY[^\n]*/', '', $m[1]));
            }
        }
        save_settings(['db_version' => '2', 'db_upgrade_error' => '']);
    } catch (RuntimeException $x) {
        error_log((string)$x);
        save_settings(['db_upgrade_error' => $x->getMessage(), 'db_upgrade_try' => $try]);
    }
}
function works_ready(): bool { return (int)setting('db_version') >= 2; }
