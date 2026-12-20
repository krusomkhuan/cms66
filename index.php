<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
require ROOT . '/app/media.php';
require ROOT . '/app/posts.php';
require ROOT . '/app/courses.php';
require ROOT . '/app/albums.php';
require ROOT . '/app/works.php';
require ROOT . '/app/seo.php';

$path = rawurldecode((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
$path = trim(substr($path, strlen(BASE)), '/');
if ($path === 'index.php') $path = '';
$GLOBALS['canon_path'] = $path;

if (preg_match('~^resources/(.+)$~u', $path, $m)) {
    $p = db_one(POST_FULL . ' WHERE p.slug = ? AND ' . POST_LIVE, [$m[1]]);
    if (!$p) { http_response_code(404); render('404', ['current' => 'resources', 'title' => 'ไม่พบหน้านี้']); exit; }
    // นับเฉพาะคนอ่าน ไม่นับบอต; คงค่า updated_at เดิมไว้
    if (!preg_match('/bot|crawl|spider|slurp|preview|facebookexternalhit/i', $_SERVER['HTTP_USER_AGENT'] ?? 'bot')) db_exec('UPDATE posts SET view_count = view_count + 1, updated_at = updated_at WHERE id = ?', [$p['id']]);
    render('post', post_view($p) + ['ld' => post_ld($p)]);
    exit;
}
if (preg_match('~^gallery/(.+)$~u', $path, $m)) {
    $a = db_one(ALBUM_LIST . ' WHERE a.slug = ? AND ' . ALBUM_LIVE, [$m[1]]);
    if (!$a) { http_response_code(404); render('404', ['current' => 'gallery', 'title' => 'ไม่พบอัลบั้มนี้']); exit; }
    // ภาพบุคคลไม่ให้เครื่องมือค้นหาเก็บสำเนา จึงถอดออกได้จริงเมื่อมีผู้ขอ
    render('album', [
        'current' => 'gallery', 'title' => $a['title'], 'desc' => mb_strimwidth((string)$a['description'], 0, 160, '…'), 'a' => $a, 'photos' => album_photos((int)$a['id']),
        'cover' => $a['type'] === 'student_work' ? $a['cover'] : null, 'robots' => 'noimageindex, noarchive',
    ]);
    exit;
}
if (preg_match('~^works/([1-9]\d{0,8})(/like)?$~', $path, $m)) {
    $r = db_one(WORK_FULL, [(int)$m[1]]);
    if (!$r) { http_response_code(404); render('404', ['current' => 'about', 'title' => 'ไม่พบผลงานนี้']); exit; }
    $id = (int)$r['id']; $error = null; $ok = is_post() && works_ready() && same_site_post();
    if (isset($m[2])) { // ปุ่มถูกใจ
        $liked = $ok ? toggle_like($id) : null;
        if (!str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) redirect("works/$id");
        if ($liked === null) http_response_code($ok ? 429 : 403);
        header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
        echo json_encode($liked !== null ? ['likes' => (int)db_value('SELECT COUNT(*) FROM work_likes WHERE item_id = ?', [$id]), 'liked' => $liked] : ['error' => 'rejected']);
        exit;
    }
    if (is_post()) {
        $error = $ok ? add_comment($id, post('name'), post('body')) : 'ส่งไม่สำเร็จ กรุณารีเฟรชหน้าแล้วลองใหม่';
        if (!$error) redirect("works/$id?sent=1#comments");
        http_response_code(422);
    }
    render('work', [
        'current' => isset(PAGE_CATS[$r['cat_slug']]) ? $r['cat_slug'] : 'about', 'title' => $r['title'], 'desc' => mb_strimwidth((string)$r['description'], 0, 160, '…'), 'cover' => $r['image'],
        'r' => $r, 'error' => $error, 'name' => post('name'), 'body' => post('body'), 'sent' => get('sent') === '1' && !$error,
        'comments' => !works_ready() ? [] : db_all("SELECT name, body, created_at FROM work_comments WHERE item_id = ? AND status = 'published' ORDER BY id DESC LIMIT 200", [$id]),
    ]);
    exit;
}
if (preg_match('~^courses/(.+)$~u', $path, $m)) {
    $c = db_one("SELECT c.*, i.path AS cover FROM courses c LEFT JOIN media i ON i.id = c.cover_id WHERE c.slug = ? AND c.status = 'published'", [$m[1]]);
    if (!$c) { http_response_code(404); render('404', ['current' => 'courses', 'title' => 'ไม่พบวิชานี้']); exit; }
    $term = current_term();
    render('course', [
        'current' => 'courses', 'title' => $c['title'], 'desc' => mb_strimwidth(course_summary($c), 0, 160, '…'), 'cover' => $c['cover'], 'c' => $c, 'ld' => course_ld($c),
        'term' => term_label(...$term), 'week' => schedule_week($term[0], $term[1], (int)$c['id']),
        'albums' => db_all(ALBUM_LIST . ' WHERE ' . ALBUM_LIVE . ' AND a.course_id = ?' . ALBUM_ORDER . ' LIMIT 6', [$c['id']]),
        'posts' => db_all(POST_LIST . ' WHERE ' . POST_LIVE . ' AND p.course_id = ? ORDER BY p.published_at DESC LIMIT 10', [$c['id']]),
    ]);
    exit;
}
if (preg_match('~^download/(\d{1,9})$~', $path, $m)) {
    $f = db_one('SELECT f.id, f.label, m.path, m.original_name, m.mime FROM post_files f JOIN media m ON m.id = f.media_id JOIN posts p ON p.id = f.post_id WHERE f.id = ? AND ' . POST_LIVE, [(int)$m[1]]);
    $file = $f ? ROOT . "/uploads/{$f['path']}" : '';
    if (!$f || !is_file($file)) { http_response_code(404); render('404', ['current' => 'resources', 'title' => 'ไม่พบไฟล์']); exit; }
    if ($_SERVER['REQUEST_METHOD'] === 'GET') db_exec('UPDATE post_files SET download_count = download_count + 1 WHERE id = ?', [$f['id']]);
    $ext = pathinfo($f['path'], PATHINFO_EXTENSION);
    $name = preg_replace('~[\\\\/:*?"<>|\x00-\x1f]+~u', ' ', $f['label'] ?: pathinfo($f['original_name'], PATHINFO_FILENAME)) . ".$ext";
    header('Content-Type: ' . $f['mime']);
    header('Content-Length: ' . filesize($file));
    header("Content-Disposition: attachment; filename=\"file-{$f['id']}.$ext\"; filename*=UTF-8''" . rawurlencode($name));
    readfile($file);
    exit;
}

switch ($path) {
    case '':
        $pid = (int)setting('portrait_media_id');
        $portrait = $pid ? db_value('SELECT path FROM media WHERE id = ?', [$pid]) : null;
        render('home', [
            'current' => '', 'title' => '',
            'portrait' => $portrait, 'ld' => home_ld($portrait),
            'courses' => db_all("SELECT * FROM courses WHERE status = 'published' ORDER BY sort_order, id"),
            'highlights' => json_decode(setting('teaching_highlights', '[]'), true) ?: [],
            'featured' => db_all("SELECT p.*, c.name AS cat, i.path AS image, i.alt_text FROM portfolio_items p JOIN portfolio_categories c ON c.id = p.category_id LEFT JOIN media i ON i.id = p.image_id WHERE p.status = 'published' AND p.is_featured = 1 ORDER BY p.start_date DESC, p.id DESC LIMIT 6"),
            'posts' => db_all(POST_LIST . ' WHERE ' . POST_LIVE . ' ORDER BY p.is_featured DESC, p.published_at DESC LIMIT 5'),
            'albums' => db_all(ALBUM_LIST . ' WHERE ' . ALBUM_LIVE . ALBUM_ORDER . ' LIMIT 3'),
            'reviews' => db_all('SELECT * FROM testimonials WHERE ' . REVIEW_LIVE . ' ORDER BY sort_order, id DESC LIMIT 3'),
        ]);
        break;

    case 'about':
        $q = mb_substr(get('q'), 0, 100); $cat = get('cat');
        $w = ["p.status = 'published'", 'c.slug NOT IN (?, ?)']; $p = array_keys(PAGE_CATS);
        if ($q !== '') $w[] = portfolio_where($q, $p);
        if ($cat !== '') { $w[] = 'c.slug = ?'; $p[] = $cat; }
        $groups = [];
        foreach (db_all('SELECT p.*, c.name AS cat, c.layout, i.path AS image, i.alt_text, f.path AS file FROM portfolio_items p JOIN portfolio_categories c ON c.id = p.category_id LEFT JOIN media i ON i.id = p.image_id LEFT JOIN media f ON f.id = p.file_id WHERE ' . implode(' AND ', $w) . ' ORDER BY c.sort_order, c.id, p.start_date IS NULL, p.is_current DESC, p.start_date DESC, p.id DESC', $p) as $r) $groups[$r['cat']][] = $r;
        render('about', [
            'current' => 'about', 'title' => 'เกี่ยวกับครู', 'q' => $q, 'cat' => $cat, 'groups' => $groups,
            'cats' => db_all("SELECT c.name, c.slug FROM portfolio_categories c WHERE c.slug NOT IN (?, ?) AND EXISTS (SELECT 1 FROM portfolio_items p WHERE p.category_id = c.id AND p.status = 'published') ORDER BY c.sort_order, c.id", array_keys(PAGE_CATS)),
        ]);
        break;

    case 'textbooks':
        render('textbooks', [
            'current' => 'textbooks', 'title' => 'ผลงานแต่งตำราเรียน', 'desc' => 'ตำราและหนังสือเรียนที่แต่งหรือเรียบเรียงโดย ' . setting('site_name'),
            'books' => db_all("SELECT p.*, i.path AS image, i.alt_text, f.path AS file FROM portfolio_items p JOIN portfolio_categories c ON c.id = p.category_id LEFT JOIN media i ON i.id = p.image_id LEFT JOIN media f ON f.id = p.file_id WHERE p.status = 'published' AND c.slug = ? ORDER BY p.start_date IS NULL, p.start_date DESC, p.id DESC", [TEXTBOOK_CAT]),
        ]);
        break;

    case 'systems':
        render('systems', [
            'current' => 'systems', 'title' => 'ผลงานระบบที่พัฒนา', 'desc' => 'ระบบสารสนเทศและเครื่องมือออนไลน์ที่พัฒนาโดย ' . setting('site_name'),
            'items' => db_all("SELECT p.*, i.path AS image, i.alt_text, f.path AS file FROM portfolio_items p JOIN portfolio_categories c ON c.id = p.category_id LEFT JOIN media i ON i.id = p.image_id LEFT JOIN media f ON f.id = p.file_id WHERE p.status = 'published' AND c.slug = ? ORDER BY p.sort_order, p.start_date IS NULL, p.start_date DESC, p.id DESC", [SYSTEM_CAT]),
        ]);
        break;

    case 'courses':
        $term = current_term();
        render('courses', [
            'current' => 'courses', 'title' => 'วิชาที่สอน', 'desc' => 'รายวิชาและตารางสอน ' . term_label(...$term), 'term' => term_label(...$term), 'week' => schedule_week(...$term),
            'courses' => db_all("SELECT * FROM courses WHERE status = 'published' ORDER BY sort_order, id"),
        ]);
        break;

    case 'gallery':
        $type = isset(ALBUM_TYPES[get('type')]) ? get('type') : '';
        $where = ALBUM_LIVE . ($type ? ' AND a.type = ?' : ''); $p = $type ? [$type] : [];
        $pages = max(1, (int)ceil((int)db_value("SELECT COUNT(*) FROM albums a WHERE $where", $p) / 12)); $pg = min(max(1, (int)get('page')), $pages);
        render('gallery', [
            'current' => 'gallery', 'title' => 'ผลงานนักศึกษา', 'type' => $type, 'pages' => $pages, 'pg' => $pg, 'robots' => 'noimageindex, noarchive',
            'albums' => db_all(ALBUM_LIST . " WHERE $where" . ALBUM_ORDER . ' LIMIT 12 OFFSET ' . ($pg - 1) * 12, $p),
            'types' => array_column(db_all('SELECT DISTINCT a.type FROM albums a WHERE ' . ALBUM_LIVE), 'type'),
            'reviews' => db_all('SELECT * FROM testimonials WHERE ' . REVIEW_LIVE . ' ORDER BY sort_order, id DESC LIMIT 30'),
        ]);
        break;

    case 'privacy':
        render('privacy', ['current' => 'privacy', 'title' => 'นโยบายความเป็นส่วนตัว']);
        break;

    case 'contact':
        render('contact', ['current' => 'contact', 'title' => 'ติดต่อ', 'links' => db_all("SELECT * FROM social_links WHERE is_visible = 1 AND url <> '' ORDER BY sort_order")]);
        break;

    case 'resources':
        $q = mb_substr(get('q'), 0, 100); $type = isset(POST_TYPES[get('type')]) ? get('type') : ''; $cat = get('cat'); $tag = get('tag');
        $w = [POST_LIVE]; $p = [];
        if ($q !== '') $w[] = post_search($q, $p);
        if ($type) { $w[] = 'p.type = ?'; $p[] = $type; }
        if ($cat !== '') { $w[] = 'c.slug = ?'; $p[] = $cat; }
        if ($tag !== '') { $w[] = 'EXISTS (SELECT 1 FROM post_tags x JOIN tags t ON t.id = x.tag_id WHERE x.post_id = p.id AND t.slug = ?)'; $p[] = $tag; }
        $where = implode(' AND ', $w);
        $total = (int)db_value("SELECT COUNT(*) FROM posts p LEFT JOIN post_categories c ON c.id = p.category_id WHERE $where", $p);
        $pages = max(1, (int)ceil($total / 12)); $pg = min(max(1, (int)get('page')), $pages);
        render('resources', [
            'current' => 'resources', 'title' => 'คลังความรู้', 'q' => $q, 'type' => $type, 'cat' => $cat, 'tag' => $tag, 'total' => $total, 'pages' => $pages, 'pg' => $pg,
            'tagName' => $tag !== '' ? db_value('SELECT name FROM tags WHERE slug = ?', [$tag]) : null,
            'posts' => db_all(POST_LIST . " WHERE $where ORDER BY p.published_at DESC, p.id DESC LIMIT 12 OFFSET " . ($pg - 1) * 12, $p),
            'cats' => db_all('SELECT c.name, c.slug FROM post_categories c WHERE EXISTS (SELECT 1 FROM posts p WHERE p.category_id = c.id AND ' . POST_LIVE . ') ORDER BY c.sort_order, c.id'),
            'any' => (bool)db_value('SELECT 1 FROM posts p WHERE ' . POST_LIVE . ' LIMIT 1'),
        ]);
        break;

    case 'search':
        $q = mb_substr(get('q'), 0, 100); $a = $b = $c = $g = [];
        if ($q !== '') {
            $p = []; $a = db_all(POST_LIST . ' WHERE ' . POST_LIVE . ' AND ' . post_search($q, $p) . ' ORDER BY p.published_at DESC LIMIT 30', $p);
            $p = []; $b = db_all("SELECT p.*, c.name AS cat, c.slug AS cat_slug FROM portfolio_items p JOIN portfolio_categories c ON c.id = p.category_id WHERE p.status = 'published' AND " . portfolio_where($q, $p) . ' ORDER BY p.start_date DESC LIMIT 30', $p);
            $c = db_all("SELECT * FROM courses WHERE status = 'published' AND (title LIKE ? OR code LIKE ? OR summary LIKE ? OR lms_description LIKE ?) ORDER BY sort_order", array_fill(0, 4, db_like($q)));
            $g = db_all(ALBUM_LIST . ' WHERE ' . ALBUM_LIVE . ' AND (a.title LIKE ? OR a.description LIKE ? OR a.creator_credit LIKE ?)' . ALBUM_ORDER . ' LIMIT 12', array_fill(0, 3, db_like($q)));
        }
        render('search', ['current' => 'search', 'title' => 'ค้นหา', 'robots' => 'noindex', 'q' => $q, 'posts' => $a, 'works' => $b, 'courses' => $c, 'albums' => $g]);
        break;

    case 'install-app':
        render('install', ['current' => 'install-app', 'title' => 'ติดตั้งเป็นแอป', 'desc' => 'วิธีเพิ่มเว็บนี้เป็นแอปบนหน้าจอโทรศัพท์ Android และ iPhone']);
        break;

    case 'app.webmanifest':
        header('Content-Type: application/manifest+json; charset=utf-8');
        $icon = fn(string $f, int $n, string $use) => ['src' => asset("icons/$f.png"), 'sizes' => "{$n}x$n", 'type' => 'image/png', 'purpose' => $use];
        echo json_encode([
            'id' => url(), 'name' => setting('site_name'), 'short_name' => setting('site_name'), 'description' => setting('tagline'), 'lang' => 'th',
            'start_url' => url(), 'scope' => url(), 'display' => 'standalone', 'background_color' => '#3b1d5e', 'theme_color' => '#3b1d5e',
            'icons' => [$icon('icon-192', 192, 'any'), $icon('icon-512', 512, 'any'), $icon('icon-maskable', 512, 'maskable')],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        break;

    case 'sitemap.xml':
        header('Content-Type: application/xml; charset=utf-8');
        echo sitemap();
        break;

    case 'robots.txt':
        header('Content-Type: text/plain; charset=utf-8');
        echo "User-agent: *\nDisallow: " . url('admin/') . "\nDisallow: " . url('search') . "\nSitemap: " . abs_url('sitemap.xml') . "\n";
        break;

    default:
        http_response_code(404);
        render('404', ['current' => null, 'title' => 'ไม่พบหน้านี้']);
}
