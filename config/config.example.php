<?php
// คัดลอกไฟล์นี้เป็น config.php แล้วแก้ให้ตรงกับเซิร์ฟเวอร์ (ห้ามนำ config.php ขึ้น Git)
return [
    'db_host' => '127.0.0.1',
    'db_port' => 3306,
    'db_name' => 'cms66',
    'db_user' => 'root',
    'db_pass' => '',
    'site_url' => '', // เว็บจริงใส่ เช่น 'https://www.example.ac.th' ระบบจะบังคับใช้ HTTPS ทั้งเว็บ ส่วนเครื่องทดลองให้เว้นว่าง
    'debug'   => false, // true = แสดงรายละเอียดข้อผิดพลาด ใช้เฉพาะเครื่องพัฒนา
];
