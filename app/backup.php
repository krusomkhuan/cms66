<?php
declare(strict_types=1);

const BACKUP_DIR = ROOT . '/storage/backups';
const BACKUP_NAME = '/^cms66-\d{8}-\d{6}-[0-9a-f]{32}\.zip$/';
const UPLOAD_ENTRY = '~^uploads/\d{4}/\d{2}/[A-Za-z0-9_-]+\.(jpg|png|webp|pdf)$~';

// อ่านชื่อตารางจาก schema.sql จึงไม่แตะตารางของโปรแกรมอื่นที่อยู่ฐานข้อมูลเดียวกัน
function backup_tables(): array
{
    preg_match_all('/^CREATE TABLE (\w+)/m', file_get_contents(ROOT . '/database/schema.sql'), $m);
    return defined('INSTALLING') || works_ready() ? $m[1] : array_values(array_diff($m[1], ['work_likes', 'work_comments']));
}
function backup_list(): array
{
    $out = [];
    foreach (glob(BACKUP_DIR . '/*.zip') ?: [] as $f) if (is_file($f)) $out[] = ['name' => basename($f), 'size' => filesize($f), 'at' => filemtime($f)];
    usort($out, fn($a, $b) => $b['at'] <=> $a['at'] ?: strcmp($b['name'], $a['name']));
    return $out;
}
function backup_path(string $name): ?string
{
    return in_array($name, array_column(backup_list(), 'name'), true) ? BACKUP_DIR . "/$name" : null;
}

/** สร้างไฟล์สำรอง: ฐานข้อมูล + ไฟล์อัปโหลด แล้วเปิดตรวจซ้ำก่อนบอกว่าสำเร็จ ไม่รวม config.php */
function backup_create(): string
{
    if (!class_exists('ZipArchive')) throw new RuntimeException('เซิร์ฟเวอร์นี้ไม่มีส่วนขยาย zip ให้สำรองผ่าน phpMyAdmin และคัดลอกโฟลเดอร์ uploads แทน');
    if (!is_dir(BACKUP_DIR) && !@mkdir(BACKUP_DIR, 0750, true)) throw new RuntimeException('สร้างโฟลเดอร์ storage/backups ไม่ได้ กรุณาตรวจสิทธิ์');
    set_time_limit(0); ignore_user_abort(true);
    $name = 'cms66-' . date('Ymd-His') . '-' . bin2hex(random_bytes(16)) . '.zip';
    $tmp = BACKUP_DIR . "/$name.part"; $sql = BACKUP_DIR . "/$name.sql"; $db = db();
    try {
        $h = fopen($sql, 'wb'); $rows = [];
        // 1 คำสั่งต่อ 1 บรรทัด จึงกู้คืนทีละบรรทัดได้โดยไม่ต้องอ่านทั้งไฟล์เข้าหน่วยความจำ
        $put = function (string $line) use ($h): void { if (fwrite($h, str_replace(["\r", "\n"], ' ', $line) . ";\n") === false) throw new RuntimeException('เขียนไฟล์สำรองไม่ได้ พื้นที่อาจเต็ม'); };
        $put('SET NAMES utf8mb4'); $put('SET FOREIGN_KEY_CHECKS = 0');
        $db->query('START TRANSACTION WITH CONSISTENT SNAPSHOT');
        foreach (backup_tables() as $t) {
            $put($db->query("SHOW CREATE TABLE `$t`")->fetch_row()[1]);
            $rows[$t] = 0;
            if ($t === 'login_attempts') continue;
            $r = $db->query("SELECT * FROM `$t`", MYSQLI_USE_RESULT);
            $cols = '`' . implode('`,`', array_column($r->fetch_fields(), 'name')) . '`';
            while ($x = $r->fetch_row()) { $put("INSERT INTO `$t` ($cols) VALUES (" . implode(',', array_map(fn($v) => $v === null ? 'NULL' : "'" . $db->real_escape_string((string)$v) . "'", $x)) . ')'); $rows[$t]++; }
            $r->free();
        }
        $db->commit();
        fclose($h); $h = null;

        $zip = new ZipArchive();
        if ($zip->open($tmp, ZipArchive::CREATE | ZipArchive::EXCL) !== true) throw new RuntimeException('สร้างไฟล์ zip ไม่ได้');
        $zip->addFile($sql, 'database.sql');
        $n = 0; $base = ROOT . '/uploads/';
        foreach (glob($base . '[0-9][0-9][0-9][0-9]/[0-9][0-9]/*.*') ?: [] as $f) {
            $e = 'uploads/' . str_replace('\\', '/', substr($f, strlen($base)));
            if (!preg_match(UPLOAD_ENTRY, $e)) continue;
            $zip->addFile($f, $e); $zip->setCompressionName($e, ZipArchive::CM_STORE); $n++;
        }
        $info = ['format' => 'cms66-backup-1', 'version' => APP_VERSION, 'created_at' => date('c'), 'rows' => $rows, 'files' => $n, 'sql_sha256' => hash_file('sha256', $sql)];
        $zip->addFromString('manifest.json', json_encode($info, JSON_PRETTY_PRINT));
        if (!@$zip->close()) throw new RuntimeException('เขียนไฟล์ zip ไม่สำเร็จ พื้นที่อาจเต็ม');
        backup_open($tmp)->close();
        if (!rename($tmp, BACKUP_DIR . "/$name")) throw new RuntimeException('บันทึกไฟล์สำรองไม่สำเร็จ');
    } finally {
        if (!empty($h)) fclose($h);
        foreach ([$tmp, $sql] as $f) if (is_file($f)) unlink($f);
    }
    save_settings(['last_backup_at' => date('Y-m-d H:i:s')]);
    return $name;
}

/** เปิดและตรวจความสมบูรณ์ของไฟล์สำรอง */
function backup_open(string $path, ?array &$info = null): ZipArchive
{
    $zip = new ZipArchive();
    if ($zip->open($path, ZipArchive::CHECKCONS) !== true) throw new RuntimeException('ไฟล์สำรองเสียหายหรืออัปโหลดมาไม่ครบ');
    $info = json_decode((string)$zip->getFromName('manifest.json'), true);
    if (!is_array($info) || ($info['format'] ?? '') !== 'cms66-backup-1' || !is_array($info['rows'] ?? null)) throw new RuntimeException('ไม่ใช่ไฟล์สำรองของเว็บนี้');
    if (version_compare((string)$info['version'], APP_VERSION, '>')) throw new RuntimeException("ไฟล์สำรองมาจากเวอร์ชัน {$info['version']} ซึ่งใหม่กว่าโปรแกรมนี้ (" . APP_VERSION . ')');
    $s = $zip->getStream('database.sql');
    if (!$s) throw new RuntimeException('ไฟล์สำรองไม่มีฐานข้อมูล');
    $c = hash_init('sha256'); hash_update_stream($c, $s); fclose($s);
    if (!hash_equals((string)($info['sql_sha256'] ?? ''), hash_final($c))) throw new RuntimeException('ฐานข้อมูลในไฟล์สำรองไม่ตรงกับตอนที่สร้าง');
    return $zip;
}

/** กู้คืนลงฐานข้อมูลเปล่า ถ้าพลาดกลางทางจะลบตารางที่สร้างไว้ เพื่อให้เริ่มใหม่ได้ */
function backup_restore(mysqli $db, string $path): array
{
    set_time_limit(0); ignore_user_abort(true);
    if ($db->query('SHOW TABLES')->num_rows) throw new RuntimeException('กู้คืนได้เฉพาะฐานข้อมูลเปล่า');
    $zip = backup_open($path, $info); $tables = backup_tables(); $files = 0;
    try {
        $db->query("SET sql_mode = 'STRICT_TRANS_TABLES,NO_AUTO_VALUE_ON_ZERO'");
        $s = $zip->getStream('database.sql');
        $ok = '/^(SET NAMES utf8mb4|SET FOREIGN_KEY_CHECKS = 0|CREATE TABLE `(' . implode('|', $tables) . ')` |INSERT INTO `(' . implode('|', $tables) . ')` \()/';
        while (($line = fgets($s)) !== false) {
            if (!preg_match($ok, $line)) throw new RuntimeException('พบคำสั่งที่ไม่รู้จักในไฟล์สำรอง');
            $db->query(substr(rtrim($line), 0, -1));
        }
        fclose($s);
        $db->query('SET FOREIGN_KEY_CHECKS = 1');
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $e = $zip->getNameIndex($i);
            if (!preg_match(UPLOAD_ENTRY, $e)) continue;
            $to = ROOT . "/$e"; $dir = dirname($to);
            if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) throw new RuntimeException('สร้างโฟลเดอร์ใน uploads ไม่ได้');
            $in = $zip->getStream($e); $out = fopen($to, 'wb');
            if (!$in || !$out || stream_copy_to_stream($in, $out) !== $zip->statIndex($i)['size']) throw new RuntimeException("คัดลอกไฟล์ $e ไม่สำเร็จ พื้นที่อาจเต็ม");
            fclose($in); fclose($out); $files++;
        }
        foreach ($info['rows'] as $t => $n) if (in_array($t, $tables, true) && (int)$db->query("SELECT COUNT(*) FROM `$t`")->fetch_row()[0] !== (int)$n) throw new RuntimeException("จำนวนข้อมูลในตาราง $t ไม่ตรงกับไฟล์สำรอง");
        if ($files !== (int)$info['files']) throw new RuntimeException('จำนวนไฟล์ภาพไม่ตรงกับไฟล์สำรอง');
    } catch (Throwable $x) {
        $db->query('SET FOREIGN_KEY_CHECKS = 0');
        foreach ($tables as $t) $db->query("DROP TABLE IF EXISTS `$t`");
        error_log((string)$x);
        throw $x instanceof RuntimeException && !$x instanceof mysqli_sql_exception ? $x : new RuntimeException('กู้คืนไม่สำเร็จ ฐานข้อมูลถูกล้างกลับเป็นว่างแล้ว ลองใหม่ได้ (ดูรายละเอียดใน error log)');
    }
    return ['rows' => array_sum($info['rows']), 'files' => $files, 'at' => $info['created_at']];
}
function size_text(int $b): string { return $b >= 1048576 ? number_format($b / 1048576, 1) . ' MB' : max(1, (int)round($b / 1024)) . ' KB'; }
