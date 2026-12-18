<?php
require __DIR__ . '/_boot.php';
$user = require_login();
$title = 'ภาพรวม';
$published = (int)db_value("SELECT COUNT(*) FROM portfolio_items WHERE status = 'published'");
$todo = array_filter([
    setting('portrait_media_id') ? null : ['ใส่รูปถ่ายครู', 'แสดงบนจอในภาพหน้าแรก', 'profile.php'],
    setting('intro') ? null : ['เขียนคำแนะนำตัว', 'ข้อความสั้นๆ ใต้ภาพหน้าแรก', 'profile.php'],
    setting('philosophy') ? null : ['เขียนปรัชญาการสอน', 'แสดงในหน้าเกี่ยวกับครู', 'profile.php'],
    ($wait = comments_waiting()) ? ["คอมเมนต์รออนุมัติ $wait รายการ", 'จะขึ้นหน้าเว็บเมื่อกดอนุมัติ', 'comments.php?status=pending'] : null,
    $published ? null : ['เผยแพร่ผลงานชิ้นแรก', 'การศึกษา ประสบการณ์ รางวัล หรือวิทยากร', 'portfolio_edit.php'],
    db_value("SELECT 1 FROM posts WHERE status = 'published'") ? null : ['เขียนเรื่องแรกในคลังความรู้', 'บทความ ชีทสรุป หรือวิดีโอ', 'posts.php'],
    setting('lms_synced_at') || setting('lms_base_url') === '' ? null : ['ดึงข้อมูลวิชาจาก Vocational Teacher', 'คำอธิบายและจำนวนบทเรียนของแต่ละวิชา', 'courses.php'],
    db_value("SELECT 1 FROM courses WHERE status = 'published' AND outline <> ''") ? null : ['เขียนเนื้อหาที่จะได้เรียน', 'แสดงในหน้าของแต่ละวิชา', 'courses.php'],
    $user['role'] !== 'owner' || setting('last_backup_at') > date('Y-m-d', strtotime('-30 days')) ? null : ['สำรองข้อมูล', setting('last_backup_at') ? 'ครั้งล่าสุด ' . thai_date(setting('last_backup_at')) : 'ยังไม่เคยสำรองข้อมูล', 'backup.php'],
    db_value('SELECT 1 FROM social_links WHERE is_visible = 1') ? null : ['ใส่ช่องทางติดต่อ', 'LINE, Facebook, YouTube, TikTok', 'social.php'],
]);
$drafts = db_all("SELECT p.id, p.title, c.name FROM portfolio_items p JOIN portfolio_categories c ON c.id = p.category_id WHERE p.status = 'draft' ORDER BY p.updated_at DESC LIMIT 10");
$postDrafts = db_all("SELECT id, title, type FROM posts WHERE status = 'draft' ORDER BY updated_at DESC LIMIT 10");
$albums = db_all("SELECT id, title, consent_confirmed FROM albums WHERE status = 'draft' ORDER BY id DESC LIMIT 10");
$reviews = db_all("SELECT id, reviewer_name, consent_confirmed FROM testimonials WHERE status = 'draft' ORDER BY id DESC LIMIT 10");
$cats = db_all("SELECT c.id, c.name, COUNT(p.id) AS n, COALESCE(SUM(p.status = 'published'), 0) AS pub FROM portfolio_categories c LEFT JOIN portfolio_items p ON p.category_id = c.id GROUP BY c.id, c.name, c.sort_order ORDER BY c.sort_order, c.id");
$lms = db_one("SELECT COUNT(*) AS n, COALESCE(SUM(lms_course_id IS NOT NULL), 0) AS linked FROM courses WHERE status = 'published'");
$at = setting('lms_synced_at');
require ROOT . '/partials/admin_head.php'; ?>
<div class="bar"><h1>ภาพรวม</h1><a class="btn" href="portfolio_edit.php">เพิ่มผลงาน</a></div>
<div class="home"><section>
<?php if ($todo): ?><h2>เตรียมเว็บให้พร้อม</h2><?php foreach ($todo as [$t, $d, $u]): ?><div class="todo"><div><b><?= $t ?></b><br><?= $d ?></div><a class="link" href="<?= $u ?>">เริ่มทำ</a></div><?php endforeach ?><br><?php endif ?>
<h2>ฉบับร่างที่รอเผยแพร่</h2>
<?php foreach ($drafts as $r): ?><div class="todo"><div><b><?= e($r['title']) ?></b><br><?= e($r['name']) ?></div><a class="link" href="portfolio_edit.php?id=<?= $r['id'] ?>">แก้ไข</a></div><?php endforeach ?>
<?php foreach ($postDrafts as $r): ?><div class="todo"><div><b><?= e($r['title']) ?></b><br><?= POST_TYPES[$r['type']] ?></div><a class="link" href="posts_edit.php?id=<?= $r['id'] ?>">แก้ไข</a></div><?php endforeach ?>
<?php foreach ($albums as $r): ?><div class="todo"><div><b><?= e($r['title']) ?></b><br>ผลงานนักศึกษา<?= $r['consent_confirmed'] ? '' : ' · รอยืนยันความยินยอม' ?></div><a class="link" href="albums_edit.php?id=<?= $r['id'] ?>">แก้ไข</a></div><?php endforeach ?>
<?php foreach ($reviews as $r): ?><div class="todo"><div><b>รีวิวของ <?= e($r['reviewer_name']) ?></b><br><?= $r['consent_confirmed'] ? 'รีวิว' : 'รอยืนยันความยินยอม' ?></div><a class="link" href="reviews_edit.php?id=<?= $r['id'] ?>">แก้ไข</a></div><?php endforeach ?>
<?php if (!$drafts && !$postDrafts && !$albums && !$reviews): ?><p>ไม่มีฉบับร่าง</p><?php endif ?>
</section><section><h2>ผลงานตามหมวด</h2>
<?php foreach ($cats as $r): ?><div class="todo"><a href="portfolio.php?cat=<?= $r['id'] ?>"><?= e($r['name']) ?></a><span>เผยแพร่ <?= $r['pub'] ?> จาก <?= $r['n'] ?></span></div><?php endforeach ?>
<br><h2>การเชื่อมกับ LMS</h2><div class="todo"><div>วิชาที่เผยแพร่และมีปุ่มเข้าเรียน <?= $lms['linked'] ?> จาก <?= $lms['n'] ?><br><?= $at ? 'ดึงล่าสุด ' . thai_date($at) . ' ' . substr($at, 11, 5) . ' น.' : 'ยังไม่เคยดึงข้อมูล' ?></div><a class="link" href="courses.php">จัดการ</a></div>
</section></div>
<?php require ROOT . '/partials/admin_foot.php';
