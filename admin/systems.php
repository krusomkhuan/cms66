<?php
require __DIR__ . '/_boot.php';
$user = require_login();
// เว็บที่ติดตั้งไว้ก่อนมีหมวดนี้: เปิดเมนูครั้งแรกจะสร้างหมวดพร้อมรายชื่อระบบตั้งต้น (app/works.php)
redirect('admin/portfolio.php?cat=' . system_category());
