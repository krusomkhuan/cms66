<section class="band page"><div class="in"><h1>เกี่ยวกับครู</h1><p class="pre"><?= e(setting('affiliation')) ?></p></div></section>
<?php if (setting('philosophy')): ?><section class="band sun"><div class="in lead"><h2>ปรัชญาการสอน</h2><p class="pre"><?= e(setting('philosophy')) ?></p></div></section><?php endif ?>
<?php if (setting('bio')): ?><section class="band"><div class="in lead"><h2>ประวัติ</h2><p class="pre"><?= e(setting('bio')) ?></p></div></section><?php endif ?>
<section class="band" id="works"><div class="in">
<?php if ($cats): ?>
<form class="find" method="get" action="<?= url('about') ?>#works" role="search"><label class="sr" for="q">ค้นหาผลงาน</label><input class="field" id="q" type="search" name="q" maxlength="100" value="<?= e($q) ?>" placeholder="ค้นหาชื่อ หน่วยงาน หรือปี พ.ศ."><?php if ($cat !== ''): ?><input type="hidden" name="cat" value="<?= e($cat) ?>"><?php endif ?><button class="btn">ค้นหา</button></form>
<div class="chips" aria-label="หมวดผลงาน"><?php foreach (array_merge([['name' => 'ทั้งหมด', 'slug' => '']], $cats) as $c): ?><a href="<?= url('about') . e(($x = http_build_query(array_filter(['q' => $q, 'cat' => $c['slug']], 'strlen'))) ? "?$x" : '') ?>#works"<?= $cat === $c['slug'] ? ' aria-current="true"' : '' ?>><?= e($c['name']) ?></a><?php endforeach ?></div>
<?php endif ?>
<?php foreach ($groups as $name => $rows): ?><div class="group"><h2><?= e($name) ?></h2>
<?php if ($rows[0]['layout'] === 'certificate'): ?><div class="g3"><?php foreach ($rows as $r) require ROOT . '/partials/certificate.php' ?></div>
<?php else: foreach ($rows as $r): ?><article class="item"><b><?= e(portfolio_period($r)) ?></b><div><h3><?= e($r['title']) ?></h3><?php if ($r['organization']): ?><div class="meta"><?= e($r['organization']) ?></div><?php endif ?><?php if ($r['description']): ?><p class="pre"><?= e($r['description']) ?></p><?php endif ?>
<div class="row"><?php if ($r['file']): ?><a href="<?= media_url($r['file']) ?>" target="_blank">เปิดเอกสาร</a><?php endif ?><?php if ($r['external_url']): ?><a href="<?= e($r['external_url']) ?>" rel="noopener">ลิงก์ที่เกี่ยวข้อง</a><?php endif ?></div></div>
<?php if ($r['image']): ?><a href="<?= media_url($r['image']) ?>" target="_blank"><img loading="lazy" src="<?= media_url($r['image'], true) ?>" alt="<?= e($r['alt_text'] ?: $r['title']) ?>"></a><?php endif ?></article><?php endforeach; endif ?></div><?php endforeach ?>
<?php if (!$groups): ?><p><?= $cats ? 'ไม่พบรายการที่ตรงกับคำค้น ลองใช้คำที่สั้นลงหรือเลือกทั้งหมด' : 'ประวัติและผลงานกำลังอยู่ระหว่างจัดทำ' ?></p><?php endif ?></div></section>
