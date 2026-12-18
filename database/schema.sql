-- เว็บไซต์ส่วนตัวครูสมควร สากำ : โครงสร้างฐานข้อมูล (MariaDB 10.4+ / MySQL 8.0.16+)
-- วันที่เก็บเป็น ค.ศ. เสมอ แล้วแปลงเป็น พ.ศ. ตอนแสดงผล
-- ใช้ general_ci เพราะ unicode_ci ไม่แยกวรรณยุกต์ไทย (มองว่า ป่า = ป้า)
-- ไฟล์นี้ไม่สร้าง/ไม่ลบฐานข้อมูล ให้เลือกฐานข้อมูลเปล่าก่อนนำเข้า
SET NAMES utf8mb4;

-- ---------- ระบบและผู้ใช้หลังบ้าน ----------
CREATE TABLE users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(50)  NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  display_name  VARCHAR(120) NOT NULL,
  role          ENUM('owner','editor') NOT NULL DEFAULT 'editor',
  is_active     TINYINT(1) NOT NULL DEFAULT 1,
  last_login_at DATETIME NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ใช้จำกัดการเดารหัสผ่าน ลบแถวเก่ากว่า 24 ชม. ได้
CREATE TABLE login_attempts (
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username     VARCHAR(50) NOT NULL,
  ip           VARBINARY(16) NOT NULL,
  attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_attempt (ip, attempted_at),
  KEY idx_attempt_user (username, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE settings (
  name       VARCHAR(60) PRIMARY KEY,
  value      MEDIUMTEXT NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE social_links (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  platform   ENUM('line','facebook','youtube','tiktok') NOT NULL UNIQUE,
  label      VARCHAR(120) NOT NULL DEFAULT '',
  url        VARCHAR(500) NOT NULL DEFAULT '',
  is_visible TINYINT(1) NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- คลังไฟล์กลาง ทุกส่วนอ้างอิงไฟล์จากที่นี่
CREATE TABLE media (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  path          VARCHAR(255) NOT NULL UNIQUE,
  original_name VARCHAR(255) NOT NULL,
  mime          VARCHAR(100) NOT NULL,
  size_bytes    INT UNSIGNED NOT NULL,
  width         SMALLINT UNSIGNED NULL,
  height        SMALLINT UNSIGNED NULL,
  alt_text      VARCHAR(255) NOT NULL DEFAULT '',
  uploaded_by   INT UNSIGNED NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_media_user FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------- เกี่ยวกับครู ----------
CREATE TABLE portfolio_categories (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name       VARCHAR(120) NOT NULL,
  slug       VARCHAR(120) NOT NULL UNIQUE,
  layout     ENUM('timeline','list','certificate') NOT NULL DEFAULT 'list',
  sort_order INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE portfolio_items (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id    INT UNSIGNED NOT NULL,
  title          VARCHAR(255) NOT NULL,
  organization   VARCHAR(255) NOT NULL DEFAULT '',
  award_level    ENUM('none','institution','province','region','national','international') NOT NULL DEFAULT 'none',
  start_date     DATE NULL,
  end_date       DATE NULL,
  is_current     TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = ยังทำถึงปัจจุบัน',
  date_precision ENUM('year','month','day') NOT NULL DEFAULT 'year',
  description    TEXT NULL,
  image_id       INT UNSIGNED NULL,
  file_id        INT UNSIGNED NULL,
  external_url   VARCHAR(500) NULL,
  is_featured    TINYINT(1) NOT NULL DEFAULT 0,
  status         ENUM('draft','published') NOT NULL DEFAULT 'draft',
  sort_order     INT NOT NULL DEFAULT 0,
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_portfolio_list (status, category_id, start_date),
  CONSTRAINT chk_portfolio_dates CHECK (end_date IS NULL OR (is_current = 0 AND start_date IS NOT NULL AND end_date >= start_date)),
  -- RESTRICT: ลบหมวดที่ยังมีรายการอยู่ไม่ได้
  CONSTRAINT fk_portfolio_cat   FOREIGN KEY (category_id) REFERENCES portfolio_categories(id) ON DELETE RESTRICT,
  CONSTRAINT fk_portfolio_image FOREIGN KEY (image_id) REFERENCES media(id) ON DELETE SET NULL,
  CONSTRAINT fk_portfolio_file  FOREIGN KEY (file_id)  REFERENCES media(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------- วิชาที่สอน ----------
CREATE TABLE courses (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  lms_course_id INT UNSIGNED NULL UNIQUE COMMENT 'courses.id ของระบบ Vocational Teacher; NULL = ยังไม่เชื่อม',
  code          VARCHAR(30)  NOT NULL UNIQUE COMMENT 'ใช้จับคู่กับ LMS',
  title         VARCHAR(200) NOT NULL,
  slug          VARCHAR(200) NOT NULL UNIQUE,
  level         ENUM('pvc','pvs','bachelor','short','other') NOT NULL DEFAULT 'other' COMMENT 'ปวช./ปวส./ป.ตรี/ระยะสั้น/อื่นๆ',
  credits       VARCHAR(20) NULL COMMENT 'เช่น 2-2-3',
  summary       VARCHAR(500) NOT NULL DEFAULT '',
  outline       MEDIUMTEXT NULL COMMENT 'เนื้อหาที่จะได้เรียน',
  cover_id      INT UNSIGNED NULL,
  status        ENUM('draft','published') NOT NULL DEFAULT 'draft',
  sort_order    INT NOT NULL DEFAULT 0,
  lms_title       VARCHAR(200) NULL COMMENT 'คอลัมน์ lms_* คัดลอกจาก LMS ไม่ทับข้อความที่ครูเขียน',
  lms_description TEXT NULL,
  lms_credits     VARCHAR(20) NULL,
  lms_lesson_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  lms_synced_at DATETIME NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_course_list (status, level, sort_order),
  CONSTRAINT fk_course_cover FOREIGN KEY (cover_id) REFERENCES media(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE course_schedules (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  course_id     INT UNSIGNED NULL COMMENT 'NULL = กิจกรรมที่ไม่ใช่รายวิชา เช่น โฮมรูม',
  activity_title VARCHAR(200) NULL,
  academic_year SMALLINT UNSIGNED NOT NULL COMMENT 'ปีการศึกษา พ.ศ. (เป็นชื่อปี ไม่ใช่วันที่)',
  term          TINYINT UNSIGNED NOT NULL COMMENT '1, 2, 3=ฤดูร้อน',
  weekday       TINYINT UNSIGNED NOT NULL COMMENT '1=จันทร์ ... 7=อาทิตย์',
  start_time    TIME NOT NULL,
  end_time      TIME NOT NULL,
  class_group   VARCHAR(100) NOT NULL DEFAULT '',
  room          VARCHAR(100) NOT NULL DEFAULT '',
  is_public     TINYINT(1) NOT NULL DEFAULT 1 COMMENT '0 = เห็นเฉพาะหลังบ้าน',
  KEY idx_schedule (academic_year, term, weekday, start_time),
  CONSTRAINT chk_schedule CHECK (term BETWEEN 1 AND 3 AND weekday BETWEEN 1 AND 7 AND end_time > start_time),
  CONSTRAINT chk_schedule_subject CHECK ((course_id IS NULL) <> (activity_title IS NULL)),
  CONSTRAINT fk_schedule_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------- คลังความรู้ ----------
CREATE TABLE post_categories (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name       VARCHAR(120) NOT NULL,
  slug       VARCHAR(120) NOT NULL UNIQUE,
  sort_order INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE posts (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  type         ENUM('article','sheet','video') NOT NULL DEFAULT 'article',
  category_id  INT UNSIGNED NULL,
  course_id    INT UNSIGNED NULL COMMENT 'ใช้ประกอบวิชาใด (ถ้ามี)',
  author_id    INT UNSIGNED NULL,
  title        VARCHAR(255) NOT NULL,
  slug         VARCHAR(200) NOT NULL UNIQUE,
  excerpt      VARCHAR(500) NOT NULL DEFAULT '',
  body         MEDIUMTEXT NULL COMMENT 'HTML ที่ผ่านการกรองฝั่งเซิร์ฟเวอร์แล้ว',
  body_text    MEDIUMTEXT NULL COMMENT 'ข้อความล้วนจาก body ใช้ค้นหา',
  cover_id     INT UNSIGNED NULL,
  youtube_id   CHAR(11) NULL,
  is_featured  TINYINT(1) NOT NULL DEFAULT 0,
  status       ENUM('draft','published') NOT NULL DEFAULT 'draft',
  published_at DATETIME NULL COMMENT 'ตั้งล่วงหน้าได้ หน้าบ้านแสดงเมื่อ <= เวลาปัจจุบัน',
  view_count   INT UNSIGNED NOT NULL DEFAULT 0,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_post_feed (status, published_at),
  KEY idx_post_type (type, status, published_at),
  CONSTRAINT chk_post_publish CHECK (status = 'draft' OR published_at IS NOT NULL),
  CONSTRAINT chk_post_video   CHECK (type <> 'video' OR status = 'draft' OR youtube_id IS NOT NULL),
  CONSTRAINT fk_post_cat    FOREIGN KEY (category_id) REFERENCES post_categories(id) ON DELETE SET NULL,
  CONSTRAINT fk_post_course FOREIGN KEY (course_id)   REFERENCES courses(id) ON DELETE SET NULL,
  CONSTRAINT fk_post_author FOREIGN KEY (author_id)   REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_post_cover  FOREIGN KEY (cover_id)    REFERENCES media(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE post_files (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  post_id        INT UNSIGNED NOT NULL,
  media_id       INT UNSIGNED NOT NULL,
  label          VARCHAR(200) NOT NULL DEFAULT '',
  download_count INT UNSIGNED NOT NULL DEFAULT 0,
  sort_order     INT NOT NULL DEFAULT 0,
  UNIQUE KEY uq_post_file (post_id, media_id),
  CONSTRAINT fk_pf_post  FOREIGN KEY (post_id)  REFERENCES posts(id) ON DELETE CASCADE,
  -- RESTRICT: กันลบไฟล์ที่ยังแจกอยู่ในชีท
  CONSTRAINT fk_pf_media FOREIGN KEY (media_id) REFERENCES media(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE tags (
  id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(60) NOT NULL UNIQUE,
  slug VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE post_tags (
  post_id INT UNSIGNED NOT NULL,
  tag_id  INT UNSIGNED NOT NULL,
  PRIMARY KEY (post_id, tag_id),
  CONSTRAINT fk_pt_post FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
  CONSTRAINT fk_pt_tag  FOREIGN KEY (tag_id)  REFERENCES tags(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------- ถูกใจและคอมเมนต์ของผลงานครู ----------
-- visitor = hash ของรหัสสุ่มในคุกกี้, ip ถูกล้างหลัง 1 วัน (ใช้จำกัดการส่งถี่ๆ)
CREATE TABLE work_likes (
  item_id    INT UNSIGNED NOT NULL,
  visitor    CHAR(64) NOT NULL,
  ip         VARCHAR(45) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (item_id, visitor),
  KEY idx_like_visitor (visitor),
  KEY idx_like_ip (ip, created_at),
  CONSTRAINT fk_like_item FOREIGN KEY (item_id) REFERENCES portfolio_items(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE work_comments (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  item_id    INT UNSIGNED NOT NULL,
  name       VARCHAR(60) NOT NULL,
  body       TEXT NOT NULL,
  status     ENUM('pending','published','hidden') NOT NULL DEFAULT 'pending',
  ip         VARCHAR(45) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_comment_list (item_id, status, id),
  KEY idx_comment_status (status),
  KEY idx_comment_ip (ip, created_at),
  CONSTRAINT fk_comment_item FOREIGN KEY (item_id) REFERENCES portfolio_items(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------- ผลงานนักศึกษา / บรรยากาศ / รีวิว ----------
-- เผยแพร่ไม่ได้จนกว่าจะยืนยันว่าได้รับความยินยอม (บังคับที่ฐานข้อมูล)
CREATE TABLE albums (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  type              ENUM('activity','student_work') NOT NULL,
  course_id         INT UNSIGNED NULL,
  title             VARCHAR(200) NOT NULL,
  slug              VARCHAR(200) NOT NULL UNIQUE,
  description       TEXT NULL,
  creator_credit    VARCHAR(200) NOT NULL DEFAULT '' COMMENT 'ชื่อที่เจ้าของผลงานยินยอมให้แสดง',
  project_url       VARCHAR(500) NULL,
  event_date        DATE NULL,
  cover_id          INT UNSIGNED NULL,
  consent_confirmed TINYINT(1) NOT NULL DEFAULT 0,
  consent_at        DATETIME NULL,
  consent_by        INT UNSIGNED NULL COMMENT 'ผู้ใช้ที่กดยืนยัน',
  consent_note      VARCHAR(255) NOT NULL DEFAULT '' COMMENT 'ใช้ภายใน เช่น ที่เก็บเอกสารยินยอม',
  status            ENUM('draft','published') NOT NULL DEFAULT 'draft',
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_album_list (status, type, event_date),
  CONSTRAINT chk_album_consent CHECK (status = 'draft' OR consent_confirmed = 1),
  CONSTRAINT fk_album_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE SET NULL,
  CONSTRAINT fk_album_consent FOREIGN KEY (consent_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_album_cover  FOREIGN KEY (cover_id)  REFERENCES media(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE album_photos (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  album_id   INT UNSIGNED NOT NULL,
  media_id   INT UNSIGNED NOT NULL,
  caption    VARCHAR(255) NOT NULL DEFAULT '',
  sort_order INT NOT NULL DEFAULT 0,
  UNIQUE KEY uq_album_photo (album_id, media_id),
  CONSTRAINT fk_ap_album FOREIGN KEY (album_id) REFERENCES albums(id) ON DELETE CASCADE,
  CONSTRAINT fk_ap_media FOREIGN KEY (media_id) REFERENCES media(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE testimonials (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reviewer_name     VARCHAR(120) NOT NULL COMMENT 'ชื่อที่ยินยอมให้แสดง',
  reviewer_type     ENUM('student','alumni','parent','colleague') NOT NULL,
  detail            VARCHAR(200) NOT NULL DEFAULT '' COMMENT 'เช่น ระดับชั้น/ปีที่จบ',
  quote             TEXT NOT NULL,
  received_on       DATE NULL,
  consent_confirmed TINYINT(1) NOT NULL DEFAULT 0,
  consent_at        DATETIME NULL,
  consent_by        INT UNSIGNED NULL COMMENT 'ผู้ใช้ที่กดยืนยัน',
  consent_note      VARCHAR(255) NOT NULL DEFAULT '',
  status            ENUM('draft','published') NOT NULL DEFAULT 'draft',
  sort_order        INT NOT NULL DEFAULT 0,
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_testimonial (status, sort_order),
  CONSTRAINT fk_review_consent FOREIGN KEY (consent_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT chk_review_consent CHECK (status = 'draft' OR consent_confirmed = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------- ข้อมูลตั้งต้น ----------
INSERT INTO settings (name, value) VALUES
  ('site_name', 'ครูสมควร สากำ'),
  ('affiliation', 'แผนกวิชาคอมพิวเตอร์และเทคโนโลยีธุรกิจดิจิทัล\nวิทยาลัยการอาชีพโพนทอง'),
  ('tagline', 'สอนการประยุกต์ AI การพัฒนาเว็บไซต์ และพาณิชย์อิเล็กทรอนิกส์ ระดับ ปวส.'), ('intro', ''), ('teaching_highlights', '[]'),
  ('bio', ''), ('philosophy', ''), ('portrait_media_id', ''),
  ('lms_base_url', 'https://krusomkhuan.com/lms'),
  ('current_academic_year', '2569'), ('current_term', '2'), ('db_version', '2');

INSERT INTO social_links (platform, sort_order) VALUES
  ('line', 1), ('facebook', 2), ('youtube', 3), ('tiktok', 4);

INSERT INTO portfolio_categories (name, slug, layout, sort_order) VALUES
  ('ประวัติการศึกษา', 'education', 'timeline', 1),
  ('ประสบการณ์การสอน', 'experience', 'timeline', 2),
  ('ผลงานวิชาการ', 'academic', 'list', 3),
  ('รางวัล', 'awards', 'certificate', 4),
  ('เกียรติบัตรและการอบรม', 'certificates', 'certificate', 5),
  ('วิทยากร', 'speaker', 'list', 6),
  ('ผลงานแต่งตำราเรียน', 'textbooks', 'certificate', 7);

-- รหัสอ้างอิงตรงกับรายวิชาที่เผยแพร่ใน LMS ระดับและหน่วยกิตจากตารางสอน 2/2569
INSERT INTO courses (lms_course_id, code, title, slug, level, credits, status, sort_order) VALUES
  (11, '31910-2008', 'การประยุกต์ AI สำหรับงานธุรกิจ', '31910-2008', 'pvs', '2-2-3', 'published', 1),
  (3,  '31910-2011', 'การพัฒนาเว็บไซต์ทางธุรกิจ', '31910-2011', 'pvs', '2-2-3', 'published', 2),
  (1,  '31910-2027', 'การพัฒนาระบบพาณิชย์อิเล็กทรอนิกส์', '31910-2027', 'pvs', '2-2-3', 'published', 3),
  (NULL, '30000-2003', 'กิจกรรมองค์การวิชาชีพ 2', '30000-2003', 'pvs', '0-2-0', 'draft', 4);

-- ตารางสอนภาคเรียนที่ 2/2569
INSERT INTO course_schedules (course_id, activity_title, academic_year, term, weekday, start_time, end_time, class_group, room, is_public)
SELECT c.id, s.activity, 2569, 2, s.wd, s.st, s.en, s.grp, s.room, s.pub
FROM (
  SELECT '31910-2008' AS code, NULL AS activity, 1 AS wd, '08:00' AS st, '12:00' AS en, 'ส.คอม.2/1' AS grp, '243' AS room, 1 AS pub
  UNION ALL SELECT '31910-2027', NULL, 2, '08:00', '12:00', 'ส.คอม.2/2', '243', 1
  UNION ALL SELECT '31910-2011', NULL, 3, '08:00', '12:00', 'ส.คอม.2/1', '243', 1
  UNION ALL SELECT NULL, 'กิจกรรมโฮมรูม', 3, '13:00', '14:00', 'ส.คอม.2/1', '', 1
  UNION ALL SELECT '30000-2003', NULL, 3, '14:00', '16:00', 'ส.คอม.2/1, ส.คอม.2/2', '232', 1
  UNION ALL SELECT NULL, 'ชุมชนการเรียนรู้ทางวิชาชีพ (PLC)', 3, '18:00', '20:00', '', '', 0
  UNION ALL SELECT '31910-2011', NULL, 4, '08:00', '12:00', 'ส.คอม.2/2', '243', 1
  UNION ALL SELECT '31910-2008', NULL, 5, '08:00', '12:00', 'ส.คอม.2/2', '243', 1
  UNION ALL SELECT '31910-2027', NULL, 5, '13:00', '17:00', 'ส.คอม.2/1', '243', 1
) s LEFT JOIN courses c ON c.code = s.code;

INSERT INTO post_categories (name, slug, sort_order) VALUES
  ('AI เพื่องานธุรกิจ', 'ai', 1), ('พัฒนาเว็บไซต์', 'web', 2),
  ('พาณิชย์อิเล็กทรอนิกส์', 'ecommerce', 3), ('เทคนิคการเรียน', 'study', 4);
