<?php
$nav = ['' => 'หน้าแรก', 'about' => 'เกี่ยวกับครู', 'courses' => 'วิชาที่สอน', 'resources' => 'คลังความรู้', 'gallery' => 'ผลงานนักศึกษา', 'textbooks' => 'ผลงานแต่งตำราเรียน', 'systems' => 'ผลงานระบบที่พัฒนา', 'contact' => 'ติดต่อ', 'search' => 'ค้นหา'];
$meta = ($desc ?? '') ?: setting('tagline');
$site = setting('site_name');
$lms = setting('lms_base_url');
$canon = canonical_url();
if (!$canon) $robots = 'noindex';
$share = !empty($cover) ? $cover : ((int)setting('portrait_media_id') ? db_value('SELECT path FROM media WHERE id = ?', [(int)setting('portrait_media_id')]) : null);
$full = $title ? "$title | $site" : $site;
?><!doctype html>
<html lang="th"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($full) ?></title>
<meta name="description" content="<?= e($meta) ?>"><meta property="og:title" content="<?= e($full) ?>"><meta property="og:description" content="<?= e($meta) ?>"><?php if ($share): ?><meta property="og:image" content="<?= e(site_origin() . media_url($share)) ?>"><?php endif ?><?php if ($canon): ?><link rel="canonical" href="<?= e($canon) ?>"><meta property="og:url" content="<?= e($canon) ?>"><?php endif ?><meta property="og:site_name" content="<?= e($site) ?>"><meta property="og:type" content="<?= isset($p['published_at']) ? 'article' : 'website' ?>"><meta property="og:locale" content="th_TH"><meta name="theme-color" content="#3b1d5e"><?php if (!empty($robots)): ?><meta name="robots" content="<?= $robots ?>"><?php endif ?>
<link rel="manifest" href="<?= url('app.webmanifest') ?>"><link rel="apple-touch-icon" href="<?= asset('icons/apple-touch-icon.png') ?>"><meta name="apple-mobile-web-app-title" content="<?= e($site) ?>"><link rel="icon" type="image/svg+xml" href="<?= asset('favicon.svg') ?>"><link rel="stylesheet" href="<?= asset('css/base.css') ?>"><link rel="stylesheet" href="<?= asset('css/site.css') ?>"><script src="<?= asset('js/site.js') ?>" defer></script><?= $ld ?? '' ?></head>
<body><a class="skip" href="#main">ข้ามไปเนื้อหา</a>
<header class="top"><div class="in"><a class="brand" href="<?= url() ?>"><?= e($site) ?></a>
<nav aria-label="เมนูหลัก"><?php foreach ($nav as $k => $l): ?><a href="<?= url($k) ?>"<?= $k === $current ? ' aria-current="page"' : '' ?>><?= $l ?></a><?php endforeach ?><?php if ($lms): ?><a href="<?= e($lms) ?>/">ห้องเรียนออนไลน์</a><?php endif ?></nav></div></header>
<main id="main"><?= $content ?></main>
<footer><div class="in"><div><b><?= e($site) ?></b><p class="pre"><?= e(setting('affiliation')) ?></p></div>
<div class="row"><?php foreach ($nav as $k => $l): ?><a href="<?= url($k) ?>"><?= $l ?></a><?php endforeach ?><a href="<?= url('install-app') ?>">ติดตั้งเป็นแอป</a><a href="<?= url('privacy') ?>">ความเป็นส่วนตัว</a><a href="<?= url('admin/') ?>">สำหรับครู</a></div></div></footer>
</body></html>
