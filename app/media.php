<?php
declare(strict_types=1);

const IMAGE_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
const MAX_UPLOAD = 20 * 1024 * 1024;

function has_upload(string $field): bool
{
    return is_array($_FILES[$field] ?? null) && !is_array($_FILES[$field]['error']) && $_FILES[$field]['error'] !== UPLOAD_ERR_NO_FILE;
}

/** ตรวจ บันทึก และลงทะเบียนไฟล์ คืน media.id; โยน RuntimeException พร้อมข้อความไทยเมื่อไฟล์ใช้ไม่ได้ */
function store_upload(array $f, int $userId, bool $allowPdf = true, string $alt = ''): int
{
    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE || $f['size'] > MAX_UPLOAD) throw new RuntimeException('ไฟล์ใหญ่เกิน 20 MB');
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) throw new RuntimeException('อัปโหลดไม่สำเร็จ กรุณาลองใหม่');

    // เชื่อเนื้อหาไฟล์ ไม่เชื่อนามสกุลหรือชนิดที่เบราว์เซอร์แจ้ง
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $folder = date('Y/m');
    $dir = ROOT . "/uploads/$folder";
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) throw new RuntimeException('สร้างโฟลเดอร์เก็บไฟล์ไม่ได้');
    $name = bin2hex(random_bytes(12));
    $w = $h = null;

    if (isset(IMAGE_TYPES[$mime])) {
        $ext = IMAGE_TYPES[$mime];
        [$w, $h] = save_image($f['tmp_name'], $mime, "$dir/$name.$ext", "$dir/$name-t.$ext");
    } elseif ($mime === 'application/pdf' && $allowPdf && file_get_contents($f['tmp_name'], false, null, 0, 5) === '%PDF-') {
        $ext = 'pdf';
        if (!move_uploaded_file($f['tmp_name'], "$dir/$name.pdf")) throw new RuntimeException('บันทึกไฟล์ไม่สำเร็จ');
    } else {
        throw new RuntimeException($allowPdf ? 'รองรับเฉพาะไฟล์ JPG, PNG, WebP และ PDF' : 'รองรับเฉพาะภาพ JPG, PNG และ WebP');
    }
    clearstatcache();
    $original = clean($f['name']) ?: "file.$ext";
    return db_insert('media', [
        'path' => "$folder/$name.$ext", 'original_name' => mb_substr($original, 0, 255), 'mime' => $mime,
        'size_bytes' => filesize("$dir/$name.$ext"), 'width' => $w, 'height' => $h,
        'alt_text' => mb_substr($alt, 0, 255), 'uploaded_by' => $userId,
    ]);
}

// เข้ารหัสภาพใหม่ทั้งหมด: ย่อขนาด และตัดพิกัด GPS หรือโค้ดที่แฝงมากับไฟล์
function save_image(string $src, string $mime, string $dest, string $thumb): array
{
    $size = @getimagesize($src);
    if (!$size || $size[0] * $size[1] > 50_000_000) throw new RuntimeException('ภาพเสียหายหรือใหญ่เกิน 50 ล้านพิกเซล');
    $img = @match ($mime) { 'image/jpeg' => imagecreatefromjpeg($src), 'image/png' => imagecreatefrompng($src), 'image/webp' => imagecreatefromwebp($src) };
    if (!$img) throw new RuntimeException('อ่านไฟล์ภาพไม่ได้');
    if ($mime === 'image/jpeg' && function_exists('exif_read_data')) { // ภาพจากมือถือมักเก็บทิศทางไว้ใน EXIF
        $deg = [3 => 180, 6 => -90, 8 => 90][(@exif_read_data($src) ?: [])['Orientation'] ?? 1] ?? 0;
        if ($deg) $img = imagerotate($img, $deg, 0);
    }
    $out = null;
    foreach ([$dest => 2000, $thumb => 640] as $path => $max) {
        $w = imagesx($img); $h = imagesy($img); $r = min(1, $max / max($w, $h));
        $nw = max(1, (int)round($w * $r)); $nh = max(1, (int)round($h * $r));
        $c = imagecreatetruecolor($nw, $nh);
        imagealphablending($c, false); imagesavealpha($c, true);
        imagecopyresampled($c, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
        $ok = match ($mime) { 'image/jpeg' => imagejpeg($c, $path, 85), 'image/png' => imagepng($c, $path, 7), 'image/webp' => imagewebp($c, $path, 85) };
        if (!$ok) throw new RuntimeException('บันทึกภาพไม่สำเร็จ');
        $out ??= [$nw, $nh];
    }
    return $out;
}

function media_url(?string $path, bool $thumb = false): string
{
    if (!$path) return '';
    return url('uploads/' . ($thumb ? preg_replace('/\.(jpg|png|webp)$/', '-t.$1', $path) : $path));
}

function media_usage(int $id): array
{
    $use = [];
    if (setting('portrait_media_id') === (string)$id) $use[] = 'รูปครูบนหน้าแรก';
    foreach (db_all('SELECT title FROM portfolio_items WHERE image_id = ? OR file_id = ?', [$id, $id]) as $r) $use[] = 'ผลงาน: ' . $r['title'];
    $path = (string)db_value('SELECT path FROM media WHERE id = ?', [$id]);
    foreach (db_all('SELECT title FROM courses WHERE cover_id = ? OR outline LIKE ?', [$id, db_like($path)]) as $r) $use[] = 'วิชา: ' . $r['title'];
    foreach (db_all('SELECT title FROM posts WHERE cover_id = ? OR body LIKE ? UNION SELECT p.title FROM post_files f JOIN posts p ON p.id = f.post_id WHERE f.media_id = ?', [$id, db_like($path), $id]) as $r) $use[] = 'คลังความรู้: ' . $r['title'];
    foreach (db_all('SELECT title FROM albums WHERE cover_id = ? UNION SELECT a.title FROM album_photos x JOIN albums a ON a.id = x.album_id WHERE x.media_id = ?', [$id, $id]) as $r) $use[] = 'อัลบั้ม: ' . $r['title'];
    return $use;
}

function delete_media(int $id): void
{
    $m = db_one('SELECT * FROM media WHERE id = ?', [$id]);
    if (!$m) return;
    if ($use = media_usage($id)) throw new RuntimeException('ลบไม่ได้ ไฟล์นี้ยังใช้อยู่ที่ ' . implode(', ', $use));
    db_exec('DELETE FROM media WHERE id = ?', [$id]);
    foreach ([$m['path'], preg_replace('/\.(jpg|png|webp)$/', '-t.$1', $m['path'])] as $p) if (is_file(ROOT . "/uploads/$p")) unlink(ROOT . "/uploads/$p");
}
