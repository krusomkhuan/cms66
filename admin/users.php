<?php
require __DIR__ . '/_boot.php';
$user = require_owner();
$title = 'ผู้ใช้'; $error = '';
$id = (int)(is_post() ? post('id') : get('id'));
$row = $id ? db_one('SELECT * FROM users WHERE id = ?', [$id]) : null;
$v = $row ?? ['username' => '', 'display_name' => '', 'role' => 'editor', 'is_active' => 1];
if (is_post()) {
    $v = ['username' => $row['username'] ?? post('username'), 'display_name' => post('display_name'), 'role' => post('role') === 'owner' ? 'owner' : 'editor', 'is_active' => (int)isset($_POST['is_active'])];
    $pass = is_string($_POST['password'] ?? null) ? $_POST['password'] : ''; $conf = is_string($_POST['confirm'] ?? null) ? $_POST['confirm'] : '';
    if (!$row && !preg_match('/^[A-Za-z0-9._-]{3,50}$/', $v['username'])) $error = 'ชื่อผู้ใช้ต้องเป็น a-z 0-9 . _ - ความยาว 3–50 ตัว';
    elseif (!$row && db_value('SELECT 1 FROM users WHERE username = ?', [$v['username']])) $error = 'มีชื่อผู้ใช้นี้แล้ว';
    elseif ($v['display_name'] === '' || mb_strlen($v['display_name']) > 120) $error = 'กรุณากรอกชื่อที่แสดง';
    // เจ้าของที่กำลังใช้งานลดสิทธิ์ตัวเองไม่ได้ จึงมีเจ้าของเหลืออย่างน้อย 1 คนเสมอ
    elseif ($id === (int)$user['id'] && ($v['role'] !== 'owner' || !$v['is_active'])) $error = 'ลดสิทธิ์หรือระงับบัญชีของตัวเองไม่ได้';
    elseif (!$row || $pass !== '') $error = (string)password_error($pass, $conf);
    if (!$error) {
        if ($pass !== '') $v['password_hash'] = password_hash($pass, PASSWORD_DEFAULT);
        if ($row) db_update('users', $id, $v); else db_insert('users', $v);
        if ($id === (int)$user['id'] && $pass !== '') $_SESSION['mark'] = session_mark($v['password_hash']);
        flash('บันทึกผู้ใช้แล้ว'); redirect('admin/users.php');
    }
}
require ROOT . '/partials/admin_head.php'; ?>
<div class="bar"><h1><?= $title ?></h1></div>
<table><thead><tr><th>ชื่อ</th><th>สิทธิ์</th><th>เข้าใช้ล่าสุด</th><th>สถานะ</th><th><span class="sr">จัดการ</span></th></tr></thead><tbody>
<?php foreach (db_all('SELECT * FROM users ORDER BY id') as $r): ?><tr><td><b><?= e($r['display_name']) ?></b><br><?= e($r['username']) ?></td><td><?= $r['role'] === 'owner' ? 'เจ้าของเว็บ' : 'ผู้ช่วยจัดการเนื้อหา' ?></td><td><?= thai_date($r['last_login_at']) ?: 'ยังไม่เคย' ?></td><td><span class="st<?= $r['is_active'] ? ' on' : '' ?>"><?= $r['is_active'] ? 'ใช้งาน' : 'ระงับ' ?></span></td><td class="act"><a href="?id=<?= $r['id'] ?>#form">แก้ไข</a></td></tr><?php endforeach ?></tbody></table>
<h2 id="form" style="margin-top:32px"><?= $row ? 'แก้ไข ' . e($row['username']) : 'เพิ่มผู้ใช้' ?></h2>
<form class="form" method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $row ? $id : 0 ?>">
<div class="two"><label>ชื่อผู้ใช้<input class="field" name="username" required autocomplete="off" value="<?= e($v['username']) ?>"<?= $row ? ' disabled' : '' ?>></label><label>ชื่อที่แสดง<input class="field" name="display_name" required maxlength="120" value="<?= e($v['display_name']) ?>"></label></div>
<label>สิทธิ์<select class="field" name="role"><option value="editor">ผู้ช่วยจัดการเนื้อหา</option><option value="owner"<?= $v['role'] === 'owner' ? ' selected' : '' ?>>เจ้าของเว็บ (ทำได้ทุกอย่าง)</option></select></label>
<div class="two"><label><?= $row ? 'รหัสผ่านใหม่ (เว้นว่างถ้าไม่เปลี่ยน)' : 'รหัสผ่าน' ?><input class="field" type="password" name="password" minlength="10" autocomplete="new-password"<?= $row ? '' : ' required' ?>></label><label>ยืนยันรหัสผ่าน<input class="field" type="password" name="confirm" autocomplete="new-password"></label></div>
<label class="check"><input type="checkbox" name="is_active"<?= $v['is_active'] ? ' checked' : '' ?>>อนุญาตให้เข้าใช้งาน</label>
<div class="row"><button class="btn">บันทึก</button><?php if ($row): ?><a class="btn line" href="users.php">ยกเลิก</a><?php endif ?></div></form>
<?php require ROOT . '/partials/admin_foot.php';
