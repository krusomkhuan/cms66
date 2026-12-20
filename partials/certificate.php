<article class="cert"><?php $big = ($r['file'] ?? null) ?: $r['image']; ?>
<?php if ($r['image']): ?><a class="pic" href="<?= media_url($big) ?>" target="_blank"><img loading="lazy" src="<?= media_url($r['image'], true) ?>" alt="<?= e($r['alt_text'] ?: $r['title']) ?>"></a><?php endif ?>
<div class="meta"><?= e(implode(' · ', array_filter([portfolio_period($r), $r['award_level'] !== 'none' ? AWARD_LEVELS[$r['award_level']] : '']))) ?></div>
<h3><a href="<?= url('works/' . $r['id']) ?>"><?= e($r['title']) ?></a></h3><?php if ($r['organization']): ?><div><?= e($r['organization']) ?></div><?php endif ?>
<?php if ($r['description']): ?><p class="pre"><?= e($r['description']) ?></p><?php endif ?>
<?php if (!empty($r['file'])): ?><a href="<?= media_url($r['file']) ?>" target="_blank">เปิดเอกสาร</a> <?php endif ?><?php if ($r['external_url']): ?><a href="<?= e($r['external_url']) ?>" rel="noopener"><?= e($link_label ?? 'ลิงก์ที่เกี่ยวข้อง') ?></a><?php endif ?>
<?php require ROOT . '/partials/work_bar.php' ?></article>
