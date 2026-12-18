<?php
require __DIR__ . '/_boot.php';
require_login();
if (is_post()) { $_SESSION = []; session_regenerate_id(true); redirect('admin/login.php'); }
redirect('admin/');
