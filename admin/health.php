<?php
require __DIR__ . '/_boot.php';
$user = require_owner();
$title = 'ตรวจความพร้อม';
$c = $GLOBALS['config'];
$host = strtolower((string)parse_url(site_origin(), PHP_URL_HOST));
$local = in_array($host, ['localhost', '127.0.0.1', '[::1]'], true) || str_ends_with($host, '.test') || str_ends_with($host, '.localhost');
$out = [];
// ระดับ: ok = ผ่าน, warn = ควรแก้, bad = ต้องแก้ก่อนเปิดใช้จริง
$add = function (string $level, string $name, string $note) use (&$out): void { $out[] = [$level, $name, $note]; };
$test = fn(bool $ok, string $name, string $pass, string $fail, string $level = 'bad') => $add($ok ? 'ok' : $level, $name, $ok ? $pass : $fail);

$test(str_starts_with(strtolower((string)($c['site_url'] ?? '')), 'https://') && is_https(), 'HTTPS', 'บังคับใช้ทั้งเว็บแล้ว', 'ติดตั้งใบรับรอง SSL แล้วใส่ site_url ที่ขึ้นต้นด้วย https:// ใน config/config.php');
$test(empty($c['debug']), 'โหมด debug', 'ปิดแล้ว', 'ตั้ง debug เป็น false ใน config/config.php มิฉะนั้นผู้ชมจะเห็นรายละเอียดภายในเมื่อเกิดข้อผิดพลาด');
$test($c['db_user'] !== 'root' && $c['db_pass'] !== '', 'บัญชีฐานข้อมูล', 'ใช้บัญชีเฉพาะและมีรหัสผ่าน', 'สร้างบัญชีฐานข้อมูลเฉพาะเว็บนี้พร้อมรหัสผ่าน ไม่ใช้ root');
$test(version_compare(PHP_VERSION, '8.2', '>='), 'PHP ' . PHP_VERSION, 'รองรับ', 'ต้องใช้ PHP 8.2 ขึ้นไป');
$miss = array_filter(['mysqli', 'gd', 'exif', 'fileinfo', 'mbstring', 'curl', 'zip', 'dom'], fn($x) => !extension_loaded($x));
$test(!$miss, 'ส่วนขยาย PHP', 'ครบ', 'ขาด ' . implode(', ', $miss) . ' ให้เปิดในแผงควบคุมโฮสติ้ง');
$deny = array_filter(['config', 'uploads', 'storage/sessions'], fn($d) => !is_writable(ROOT . "/$d"));
$test(!$deny, 'สิทธิ์เขียนโฟลเดอร์', 'เขียนได้ครบ', 'เขียนไม่ได้: ' . implode(', ', $deny));
$lms = setting('lms_base_url'); $lh = strtolower((string)parse_url($lms, PHP_URL_HOST));
if ($lms === '') $add('warn', 'Vocational Teacher', 'ยังไม่ได้ใส่ URL ปุ่มเข้าเรียนจึงไม่แสดง');
else $test(!in_array($lh, ['localhost', '127.0.0.1'], true) && str_starts_with($lms, 'https://'), 'Vocational Teacher', 'ใช้ URL จริงแบบ HTTPS', "ตอนนี้เป็น $lms เปลี่ยนเป็น URL จริงที่หน้าตั้งค่า แล้วดึงข้อมูลวิชาใหม่");
$test((bool)db_value("SELECT 1 FROM social_links WHERE is_visible = 1 AND url <> ''"), 'ช่องทางติดต่อ', 'มีแล้ว', 'ใส่อย่างน้อย 1 ช่องทาง เพราะหน้าความเป็นส่วนตัวให้แจ้งขอถอดภาพทางนั้น', 'warn');
$b = setting('last_backup_at');
$test($b > date('Y-m-d', strtotime('-30 days')), 'สำรองข้อมูล', 'ล่าสุด ' . thai_date($b), $b ? 'ครั้งล่าสุด ' . thai_date($b) . ' เกิน 30 วันแล้ว' : 'ยังไม่เคยสำรองข้อมูล', 'warn');
$extra = array_filter(['prototype', 'docs'], fn($d) => is_dir(ROOT . "/$d"));
if (!$local) $test(!$extra, 'ไฟล์ที่ไม่จำเป็น', 'ไม่มี', 'ลบโฟลเดอร์ ' . implode(' และ ', $extra) . ' ออกจากเซิร์ฟเวอร์จริง', 'warn');
if (BASE !== '') $add('warn', 'robots.txt', 'เว็บอยู่ในโฟลเดอร์ย่อย เครื่องมือค้นหาจะไม่อ่าน robots.txt ของเว็บนี้ ให้ส่ง ' . abs_url('sitemap.xml') . ' ใน Google Search Console แทน');

// ทดสอบจากภายนอกว่าเซิร์ฟเวอร์ทำตามกฎใน .htaccess จริง: ทำเมื่อกดปุ่มเท่านั้น
$ran = is_post();
if ($ran) {
    session_write_close();
    $fetch = function (string $path): array {
        $h = curl_init(abs_url($path));
        curl_setopt_array($h, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_TIMEOUT => 8]);
        $body = curl_exec($h);
        return [(int)curl_getinfo($h, CURLINFO_RESPONSE_CODE), (string)$body, curl_error($h)];
    };
    [$code, , $err] = $fetch('robots.txt');
    if ($code !== 200) $add('bad', 'ทดสอบจากภายนอก', 'เปิด URL แบบสั้นไม่ได้ ' . ($err ?: "(รหัส $code)") . ' ให้ลองเปิด ' . abs_url('config/config.php') . ' เอง ต้องได้หน้าปฏิเสธ และถ้าหน้า /about เปิดไม่ได้ ให้ตั้งกฎตาม docs/nginx.conf.example');
    else {
        $add('ok', 'URL แบบสั้น', 'ทำงาน');
        $open = array_filter(['config/config.php', 'database/schema.sql', 'app/db.php', 'storage/.htaccess', 'README.md', '.gitignore'], fn($p) => !in_array($fetch($p)[0], [403, 404], true));
        $test(!$open, 'โฟลเดอร์ภายใน', 'เปิดผ่านเว็บไม่ได้', 'เปิดผ่านเว็บได้: ' . implode(', ', $open) . ' เซิร์ฟเวอร์ไม่ทำตาม .htaccess ถ้าเป็น nginx ให้ใช้กฎใน docs/nginx.conf.example ถ้าเป็น Apache ให้เปิด AllowOverride All');
        $probe = 'probe-' . bin2hex(random_bytes(8)) . '.php';
        try {
            $wrote = @file_put_contents(ROOT . "/uploads/$probe", "<?php echo 'cms66', '-ran';");
            $test($wrote && !str_contains($fetch("uploads/$probe")[1], 'cms66-ran'), 'โฟลเดอร์อัปโหลด', 'รันโปรแกรม PHP ไม่ได้', 'เซิร์ฟเวอร์รันไฟล์ PHP ใน uploads ได้ หรือทดสอบไม่ได้ ต้องแก้ก่อนเปิดใช้จริง');
        } finally { @unlink(ROOT . "/uploads/$probe"); }
    }
}
$n = count(array_filter($out, fn($x) => $x[0] === 'bad'));
usort($out, fn($a, $b) => ['bad' => 0, 'warn' => 1, 'ok' => 2][$a[0]] <=> ['bad' => 0, 'warn' => 1, 'ok' => 2][$b[0]]);
require ROOT . '/partials/admin_head.php'; ?>
<div class="bar"><h1><?= $title ?></h1><form method="post"><?= csrf_field() ?><button class="btn">ทดสอบการป้องกันไฟล์</button></form></div>
<p><?= $local ? 'กำลังเปิดบนเครื่องทดลอง รายการ HTTPS บัญชีฐานข้อมูล และ URL ของ LMS ให้แก้เมื่อขึ้นเซิร์ฟเวอร์จริง' : ($n ? "มี $n รายการที่ต้องแก้ก่อนเปิดใช้จริง" : 'ไม่พบรายการที่ต้องแก้ก่อนเปิดใช้จริง') ?><?= $ran ? '' : ' กดปุ่มด้านบนเพื่อทดสอบว่าไฟล์ภายในเปิดจากภายนอกไม่ได้' ?></p><br>
<table><thead><tr><th>รายการ</th><th>ผล</th><th>รายละเอียด</th></tr></thead><tbody><?php foreach ($out as [$l, $name, $note]): ?><tr><td><b><?= e($name) ?></b></td><td><span class="st <?= ['ok' => 'on', 'warn' => 'warn', 'bad' => 'fail'][$l] ?>"><?= ['ok' => 'ผ่าน', 'warn' => 'ควรแก้', 'bad' => 'ต้องแก้'][$l] ?></span></td><td><?= e($note) ?></td></tr><?php endforeach ?></tbody></table>
<?php require ROOT . '/partials/admin_foot.php';
