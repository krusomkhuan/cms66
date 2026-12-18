<?php
require __DIR__ . '/_boot.php';
$user = require_login();
// ตำราเรียนเก็บเป็นหมวดหนึ่งของผลงาน เว็บที่ติดตั้งไว้ก่อนมีหมวดนี้จะถูกสร้างให้เมื่อเปิดเมนูครั้งแรก
$id = db_value('SELECT id FROM portfolio_categories WHERE slug = ?', [TEXTBOOK_CAT])
    ?? db_insert('portfolio_categories', ['name' => 'ผลงานแต่งตำราเรียน', 'slug' => TEXTBOOK_CAT, 'layout' => 'certificate', 'sort_order' => 1 + (int)db_value('SELECT MAX(sort_order) FROM portfolio_categories')]);
redirect("admin/portfolio.php?cat=$id");
