<?php $link = lms_link($c); $sum = course_summary($c); ?>
<article class="course <?= course_tone((int)$c['id']) ?>"><div><?= course_facts($c) ?></div><h3><a href="<?= url('courses/' . rawurlencode($c['slug'])) ?>"><?= e($c['title']) ?></a></h3><?php if ($sum !== ''): ?><p><?= e(mb_strimwidth($sum, 0, 180, '…')) ?></p><?php endif ?>
<?php if ($link): ?><a class="btn" href="<?= e($link) ?>" aria-label="เข้าเรียน <?= e($c['title']) ?> ใน Vocational Teacher">เข้าเรียนใน Vocational Teacher</a><?php endif ?></article>
