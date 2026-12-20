<section class="band page"><div class="in"><a href="<?= isset(PAGE_CATS[$r['cat_slug']]) ? url($r['cat_slug']) : url('about') . '#works' ?>"><?= e($r['cat']) ?></a><h1><?= e($r['title']) ?></h1><?php if ($r['organization']): ?><p><?= e($r['organization']) ?></p><?php endif ?></div></section>
<section class="band"><div class="in work<?= $r['image'] ? '' : ' one' ?>">
<?php if ($r['image']): ?><a class="pic" href="<?= media_url($r['file'] ?: $r['image']) ?>" target="_blank"><img src="<?= media_url($r['image']) ?>" alt="<?= e($r['alt_text'] ?: $r['title']) ?>"></a><?php endif ?>
<div><?php if ($m = implode(' · ', array_filter([portfolio_period($r), $r['award_level'] !== 'none' ? AWARD_LEVELS[$r['award_level']] : '']))): ?><div class="meta"><?= e($m) ?></div><?php endif ?>
<?php if ($r['description']): ?><p class="pre"><?= e($r['description']) ?></p><?php endif ?>
<?php if ($r['file'] || $r['external_url']): ?><div class="row"><?php if ($r['file']): ?><a class="btn" href="<?= media_url($r['file']) ?>" target="_blank">เปิดเอกสาร</a><?php endif ?><?php if ($r['external_url']): ?><a class="btn line" href="<?= e($r['external_url']) ?>" rel="noopener">ลิงก์ที่เกี่ยวข้อง</a><?php endif ?></div><?php endif ?>
<?php require ROOT . '/partials/work_bar.php' ?>
<?php if (works_ready()): ?><section class="comments" id="comments"><h2>คอมเมนต์</h2>
<?php if ($sent): ?><p class="note" role="status">ส่งคอมเมนต์แล้ว จะแสดงเมื่อครูอนุมัติ</p><?php endif ?>
<?php foreach ($comments as $c): ?><article><b><?= e($c['name']) ?></b> <span class="meta"><?= thai_date($c['created_at']) ?></span><p class="pre"><?= e($c['body']) ?></p></article><?php endforeach ?>
<?php if (!$comments): ?><p>ยังไม่มีคอมเมนต์</p><?php endif ?>
<form method="post" action="<?= url('works/' . $r['id']) ?>#comments"><h3>เขียนคอมเมนต์</h3>
<?php if ($error): ?><p class="note bad" role="alert"><?= e($error) ?></p><?php endif ?>
<label>ชื่อที่แสดง<input class="field" name="name" required maxlength="60" autocomplete="nickname" value="<?= e($name) ?>"></label>
<label>คอมเมนต์<textarea class="field" name="body" rows="4" required maxlength="1000"><?= e($body) ?></textarea></label>
<label class="sr" aria-hidden="true">ไม่ต้องกรอกช่องนี้<input name="website" tabindex="-1" autocomplete="off"></label>
<p class="meta">ชื่อและข้อความจะแสดงต่อสาธารณะหลังครูอนุมัติ อย่าใส่เบอร์โทรหรือข้อมูลส่วนตัว · <a href="<?= url('privacy') ?>">ความเป็นส่วนตัว</a></p>
<div><button class="btn">ส่งคอมเมนต์</button></div></form></section><?php endif ?></div></div></section>
