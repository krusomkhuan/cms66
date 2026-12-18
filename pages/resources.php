<?php $href = fn(array $o = []) => url('resources') . (($x = http_build_query(array_filter(array_merge(['q' => $q, 'type' => $type, 'cat' => $cat, 'tag' => $tag], $o), fn($v) => (string)$v !== ''))) ? "?$x" : ''); ?>
<section class="band page"><div class="in"><h1>คลังความรู้</h1><p>บทความ ชีทสรุป และวิดีโอสอน อ่านและดาวน์โหลดได้ฟรีโดยไม่ต้องสมัครสมาชิก</p></div></section>
<section class="band"><div class="in">
<?php if (!$any): ?><p>เนื้อหากำลังอยู่ระหว่างจัดทำ</p><?php else: ?>
<form class="find" method="get" action="<?= url('resources') ?>" role="search"><label class="sr" for="q">ค้นหาสื่อ</label><input class="field" id="q" type="search" name="q" maxlength="100" value="<?= e($q) ?>" placeholder="ค้นหาชื่อเรื่อง เนื้อหา หรือแท็ก"><?php foreach (['type' => $type, 'cat' => $cat, 'tag' => $tag] as $k => $x) if ($x !== ''): ?><input type="hidden" name="<?= $k ?>" value="<?= e($x) ?>"><?php endif ?><button class="btn">ค้นหา</button></form>
<div class="chips tight" aria-label="ชนิดสื่อ"><?php foreach (['' => 'ทุกชนิด'] + POST_TYPES as $k => $l): ?><a href="<?= e($href(['type' => $k])) ?>"<?= $type === $k ? ' aria-current="true"' : '' ?>><?= $l ?></a><?php endforeach ?></div>
<?php if ($cats): ?><div class="chips" aria-label="หมวด"><?php foreach (array_merge([['name' => 'ทุกหมวด', 'slug' => '']], $cats) as $c): ?><a href="<?= e($href(['cat' => $c['slug']])) ?>"<?= $cat === $c['slug'] ? ' aria-current="true"' : '' ?>><?= e($c['name']) ?></a><?php endforeach ?></div><?php endif ?>
<p class="meta"><?= $total ?> เรื่อง<?php if ($tagName): ?> ในแท็ก “<?= e($tagName) ?>”<?php endif ?><?php if ($q . $type . $cat . $tag !== ''): ?> · <a href="<?= url('resources') ?>">ล้างตัวกรอง</a><?php endif ?></p>
<div class="list"><?php foreach ($posts as $r) require ROOT . '/partials/post_row.php' ?></div>
<?php if (!$posts): ?><p>ไม่พบเรื่องที่ตรงกับเงื่อนไข ลองใช้คำที่สั้นลงหรือล้างตัวกรอง</p><?php endif ?>
<?php if ($pages > 1): ?><nav class="pages" aria-label="หน้า"><?php if ($pg > 1): ?><a class="btn line" href="<?= e($href(['page' => $pg - 1])) ?>">ใหม่กว่า</a><?php endif ?><span>หน้า <?= $pg ?> จาก <?= $pages ?></span><?php if ($pg < $pages): ?><a class="btn line" href="<?= e($href(['page' => $pg + 1])) ?>">เก่ากว่า</a><?php endif ?></nav><?php endif ?>
<?php endif ?></div></section>
