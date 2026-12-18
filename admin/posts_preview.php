<?php // ดูหน้าจริงก่อนเผยแพร่ เห็นเฉพาะผู้ที่เข้าสู่ระบบ
require __DIR__ . '/_boot.php';
require ROOT . '/app/seo.php';
require_login();
$p = db_one(POST_FULL . ' WHERE p.id = ?', [(int)get('id')]);
if (!$p) { http_response_code(404); admin_message('ไม่พบเรื่องนี้'); }
$p['published_at'] ??= date('Y-m-d H:i:s');
render('post', post_view($p) + ['preview' => true]);
