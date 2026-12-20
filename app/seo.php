<?php
declare(strict_types=1);

/** URL ของหน้าปัจจุบันสำหรับเครื่องมือค้นหา: ตัดตัวกรองออก เก็บเฉพาะเลขหน้า คืน null เมื่อไม่ควรระบุ */
function canonical_url(): ?string
{
    $p = $GLOBALS['canon_path'] ?? null;
    if ($p === null || http_response_code() !== 200) return null;
    $pg = (int)get('page');
    return abs_url(implode('/', array_map('rawurlencode', explode('/', $p)))) . ($pg > 1 && in_array($p, ['resources', 'gallery'], true) ? "?page=$pg" : '');
}
function json_ld(array $d): string
{
    $d = array_filter($d, fn($v) => $v !== null && $v !== '' && $v !== []);
    return '<script type="application/ld+json">' . json_encode(['@context' => 'https://schema.org'] + $d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) . '</script>';
}
function person_ld(): array { return ['@type' => 'Person', 'name' => setting('site_name'), 'url' => abs_url()]; }
function home_ld(?string $portrait): string
{
    $org = preg_split('/\R/', setting('affiliation'));
    return json_ld(person_ld() + [
        'description' => setting('tagline'), 'image' => $portrait ? site_origin() . media_url($portrait) : null, 'jobTitle' => 'ครู',
        'worksFor' => end($org) ? ['@type' => 'EducationalOrganization', 'name' => trim(end($org))] : null,
        'sameAs' => array_column(db_all("SELECT url FROM social_links WHERE is_visible = 1 AND url <> '' ORDER BY sort_order"), 'url'),
    ]);
}
function post_ld(array $p): string
{
    $t = fn(string $d) => str_replace(' ', 'T', $d) . '+07:00';
    return json_ld(['@type' => 'Article', 'headline' => $p['title'], 'description' => $p['excerpt'], 'image' => $p['cover'] ? site_origin() . media_url($p['cover']) : null, 'datePublished' => $t($p['published_at']), 'dateModified' => $t(max($p['updated_at'], $p['published_at'])), 'inLanguage' => 'th', 'author' => person_ld()]);
}
function course_ld(array $c): string
{
    return json_ld(['@type' => 'Course', 'name' => $c['title'], 'courseCode' => $c['code'], 'description' => mb_substr(course_summary($c), 0, 500), 'inLanguage' => 'th', 'provider' => person_ld()]);
}

function sitemap(): string
{
    $x = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    $add = function (string $path, ?string $mod = null) use (&$x): void { $x .= '<url><loc>' . htmlspecialchars(abs_url($path), ENT_XML1) . '</loc>' . ($mod ? '<lastmod>' . substr($mod, 0, 10) . '</lastmod>' : '') . "</url>\n"; };
    foreach (['', 'about', 'courses', 'resources', 'gallery', 'textbooks', 'systems', 'contact', 'privacy', 'install-app'] as $p) $add($p);
    foreach (db_all("SELECT slug, updated_at FROM courses WHERE status = 'published' ORDER BY sort_order, id") as $r) $add('courses/' . rawurlencode($r['slug']), $r['updated_at']);
    foreach (db_all("SELECT p.id, p.updated_at FROM portfolio_items p JOIN portfolio_categories c ON c.id = p.category_id WHERE p.status = 'published' AND c.layout = 'certificate' ORDER BY p.id DESC LIMIT 20000") as $r) $add("works/{$r['id']}", $r['updated_at']);
    foreach (db_all('SELECT p.slug, GREATEST(p.updated_at, p.published_at) AS t FROM posts p WHERE ' . POST_LIVE . ' ORDER BY p.published_at DESC LIMIT 20000') as $r) $add('resources/' . rawurlencode($r['slug']), $r['t']);
    foreach (db_all('SELECT a.slug FROM albums a WHERE ' . ALBUM_LIVE . ' ORDER BY a.id DESC LIMIT 20000') as $r) $add('gallery/' . rawurlencode($r['slug']));
    return $x . '</urlset>';
}
