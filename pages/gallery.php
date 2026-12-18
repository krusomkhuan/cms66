<?php $href = fn(array $o) => url('gallery') . (($x = http_build_query(array_filter($o))) ? "?$x" : ''); ?>
<section class="band page"><div class="in"><h1>ผลงานนักศึกษา</h1><p>ชิ้นงานและบรรยากาศการเรียน เผยแพร่เฉพาะรายการที่ได้รับความยินยอม</p></div></section>
<section class="band"><div class="in"><?php if (!$types): ?><p>ผลงานกำลังอยู่ระหว่างรวบรวม</p><?php else: ?>
<?php if (count($types) > 1): ?><div class="chips" aria-label="ประเภท"><?php foreach (['' => 'ทั้งหมด'] + ALBUM_TYPES as $k => $l): ?><a href="<?= e($href(['type' => $k])) ?>"<?= $type === $k ? ' aria-current="true"' : '' ?>><?= $l ?></a><?php endforeach ?></div><?php endif ?>
<?php if ($albums): ?><div class="g3"><?php foreach ($albums as $a) require ROOT . '/partials/album_card.php' ?></div><?php else: ?><p>ยังไม่มีรายการในประเภทนี้</p><?php endif ?>
<?php if ($pages > 1): ?><nav class="pages" aria-label="หน้า"><?php if ($pg > 1): ?><a class="btn line" href="<?= e($href(['type' => $type, 'page' => $pg - 1])) ?>">ใหม่กว่า</a><?php endif ?><span>หน้า <?= $pg ?> จาก <?= $pages ?></span><?php if ($pg < $pages): ?><a class="btn line" href="<?= e($href(['type' => $type, 'page' => $pg + 1])) ?>">เก่ากว่า</a><?php endif ?></nav><?php endif ?>
<?php endif ?></div></section>
<?php if ($reviews): ?><section class="band sun" id="reviews"><div class="in"><h2>เสียงจากผู้เรียนและผู้ปกครอง</h2><div class="reviews"><?php foreach ($reviews as $t) require ROOT . '/partials/review.php' ?></div></div></section><?php endif ?>
<section class="band slim"><div class="in"><p class="meta">อยู่ในภาพหรือเป็นเจ้าของผลงาน และต้องการให้นำออก ดู<a href="<?= url('privacy') ?>#remove">วิธีขอถอดภาพ</a></p></div></section>
