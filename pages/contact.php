<section class="band page"><div class="in"><h1>ติดต่อ<?= e(setting('site_name')) ?></h1><p>เรื่องเรียนในรายวิชาให้แจ้งรหัสวิชามาด้วย เพื่อให้ตอบได้เร็วขึ้น</p></div></section>
<?php if ($links): ?>
<section class="chan"><?php foreach ($links as $l): ?><a class="<?= $l['platform'] ?>" href="<?= e($l['url']) ?>" rel="noopener"><h2><?= PLATFORMS[$l['platform']] ?></h2><?php if ($l['label']): ?><p><?= e($l['label']) ?></p><?php endif ?><span>เปิด <?= PLATFORMS[$l['platform']] ?></span></a><?php endforeach ?></section>
<?php else: ?><section class="band"><div class="in"><p>ช่องทางติดต่อกำลังอยู่ระหว่างจัดทำ</p></div></section><?php endif ?>
