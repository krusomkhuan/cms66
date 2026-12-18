<section class="band page"><div class="in"><h1>ผลงานแต่งตำราเรียน</h1><p>ตำราและหนังสือเรียนที่ครูแต่งหรือเรียบเรียง</p></div></section>
<section class="band"><div class="in">
<?php if ($books): ?><div class="g3"><?php foreach ($books as $r) require ROOT . '/partials/certificate.php' ?></div>
<?php else: ?><p>รายการตำราเรียนกำลังอยู่ระหว่างจัดทำ</p><?php endif ?>
</div></section>
