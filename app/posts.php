<?php
declare(strict_types=1);

const POST_TYPES = ['article' => 'บทความ', 'sheet' => 'ชีทสรุป', 'video' => 'วิดีโอ'];
const POST_TONES = ['article' => 'plum', 'sheet' => 'ixora', 'video' => 'grass'];
// เงื่อนไขเดียวที่ใช้ตัดสินว่าผู้เข้าชมเห็นเรื่องนี้ได้
const POST_LIVE = "p.status = 'published' AND p.published_at <= NOW()";
const POST_LIST = 'SELECT p.id, p.type, p.title, p.slug, p.excerpt, p.published_at, p.body_text, c.name AS cat, m.path AS cover, m.alt_text FROM posts p LEFT JOIN post_categories c ON c.id = p.category_id LEFT JOIN media m ON m.id = p.cover_id';

/** กรอง HTML จากตัวแก้ไขก่อนบันทึก: อนุญาตเฉพาะแท็กจัดรูปแบบ และภาพจากเว็บนี้เท่านั้น */
function clean_html(string $html): string
{
    require_once ROOT . '/app/lib/htmlpurifier/library/HTMLPurifier.auto.php';
    $c = HTMLPurifier_Config::createDefault();
    $c->set('Cache.DefinitionImpl', null);
    $c->set('HTML.Allowed', 'h2,h3,p,br,hr,strong,b,em,i,u,s,sub,sup,a[href|title],ul,ol[start],li,blockquote,pre,code,img[src|alt|width|height],table,thead,tbody,tr,th[colspan|rowspan],td[colspan|rowspan]');
    $c->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true]);
    $c->set('URI.DisableExternalResources', true);
    $html = trim((new HTMLPurifier($c))->purify(str_replace('{uploads}/', '', $html)));
    // เก็บที่อยู่ไฟล์แบบไม่ผูกกับโฟลเดอร์เว็บ จึงย้ายเว็บได้โดยภาพไม่หาย
    return preg_replace('~\b(src|href)="' . preg_quote(BASE, '~') . '/uploads/~', '$1="{uploads}/', $html);
}
function body_html(?string $body): string { return str_replace('="{uploads}/', '="' . url('uploads/'), (string)$body); }
function html_text(string $html): string
{
    return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(preg_replace('~<(/?(?:p|h\d|li|tr|td|th|pre|blockquote)|br)\b~', ' <$1', $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
}
function reading_minutes(?string $text): int { return max(1, (int)round(mb_strlen((string)$text) / 900)); }

function youtube_id(string $v): ?string
{
    $u = parse_url(trim($v)); $host = preg_replace('/^(www|m|music)\./', '', strtolower($u['host'] ?? '')); $path = $u['path'] ?? '';
    parse_str($u['query'] ?? '', $qs);
    $id = match (true) {
        $host === 'youtu.be' => explode('/', trim($path, '/'))[0],
        in_array($host, ['youtube.com', 'youtube-nocookie.com'], true) && preg_match('~^/(?:embed|shorts|live)/([^/]+)~', $path, $m) === 1 => $m[1],
        $host === 'youtube.com' && $path === '/watch' => $qs['v'] ?? '',
        default => '',
    };
    return is_string($id) && preg_match('/^[A-Za-z0-9_-]{11}$/', $id) ? $id : null;
}

function post_search(string $q, array &$params): string
{
    $like = db_like($q);
    array_push($params, $like, $like, $like, $like);
    return '(p.title LIKE ? OR p.excerpt LIKE ? OR p.body_text LIKE ? OR EXISTS (SELECT 1 FROM post_tags x JOIN tags t ON t.id = x.tag_id WHERE x.post_id = p.id AND t.name LIKE ?))';
}
function post_tags(int $id): array { return db_all('SELECT t.name, t.slug FROM tags t JOIN post_tags x ON x.tag_id = t.id WHERE x.post_id = ? ORDER BY t.name', [$id]); }
function save_tags(int $post, string $input): void
{
    $names = [];
    foreach (preg_split('/[,\n،]+/u', $input) as $n) if (($n = trim($n, " #\t\r")) !== '') $names[mb_strtolower($n)] = mb_substr($n, 0, 60);
    db_exec('DELETE FROM post_tags WHERE post_id = ?', [$post]);
    foreach (array_slice($names, 0, 15) as $n) {
        $id = db_value('SELECT id FROM tags WHERE name = ?', [$n]);
        if (!$id) $id = db_insert('tags', ['name' => $n, 'slug' => unique_slug('tags', $n, 0, 70)]);
        db_exec('INSERT IGNORE INTO post_tags (post_id, tag_id) VALUES (?, ?)', [$post, $id]);
    }
    db_exec('DELETE FROM tags WHERE id NOT IN (SELECT tag_id FROM post_tags)');
}
function unique_slug(string $table, string $text, int $except = 0, int $max = 100): string
{
    $base = trim(mb_substr(slugify($text), 0, $max), '-');
    for ($slug = $base, $i = 2; db_value("SELECT 1 FROM `$table` WHERE slug = ? AND id <> ?", [$slug, $except]); $i++) $slug = "$base-$i";
    return $slug;
}

/** ข้อมูลครบสำหรับหน้าเรื่องเดียว ใช้ทั้งหน้าจริงและหน้าดูตัวอย่าง */
function post_view(array $p): array
{
    $id = (int)$p['id'];
    return [
        'current' => 'resources', 'title' => $p['title'], 'desc' => $p['excerpt'], 'p' => $p, 'tags' => post_tags($id), 'cover' => $p['cover'],
        'files' => db_all('SELECT f.id, f.label, f.download_count, m.original_name, m.mime, m.size_bytes FROM post_files f JOIN media m ON m.id = f.media_id WHERE f.post_id = ? ORDER BY f.sort_order, f.id', [$id]),
        'related' => db_all(POST_LIST . ' WHERE ' . POST_LIVE . ' AND p.id <> ? ORDER BY (SELECT COUNT(*) FROM post_tags a JOIN post_tags b ON b.tag_id = a.tag_id WHERE a.post_id = p.id AND b.post_id = ?) DESC, (p.category_id <=> ?) DESC, p.published_at DESC LIMIT 3', [$id, $id, $p['category_id']]),
    ];
}
const POST_FULL = 'SELECT p.*, c.name AS cat, c.slug AS cat_slug, m.path AS cover, m.alt_text, k.title AS course, k.code AS course_code, k.slug AS course_slug, k.status AS course_status FROM posts p LEFT JOIN post_categories c ON c.id = p.category_id LEFT JOIN media m ON m.id = p.cover_id LEFT JOIN courses k ON k.id = p.course_id';
