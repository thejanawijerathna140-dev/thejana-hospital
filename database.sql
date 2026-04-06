-- ============================================================
-- THEJANA HOSPITAL — DATABASE SCHEMA
-- Engine: MySQL 8.0+
-- ============================================================

CREATE DATABASE IF NOT EXISTS thejana_hospital
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE thejana_hospital;

-- ============================================================
-- 1. DEPARTMENTS
-- ============================================================
CREATE TABLE departments (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(100) NOT NULL,
  slug        VARCHAR(100) NOT NULL UNIQUE,
  description TEXT,
  icon        VARCHAR(100),
  is_active   TINYINT(1) DEFAULT 1,
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO departments (name, slug) VALUES
  ('Cardiology',            'cardiology'),
  ('Pediatrics',            'pediatrics'),
  ('General Surgery',       'general-surgery'),
  ('Neurology',             'neurology'),
  ('Gynaecology & Obstetrics', 'gynaecology'),
  ('Orthopaedics',          'orthopaedics'),
  ('Dermatology',           'dermatology'),
  ('Oncology',              'oncology'),
  ('General Medicine',      'general-medicine'),
  ('Emergency',             'emergency');

-- ============================================================
-- 2. DOCTORS
-- ============================================================
CREATE TABLE doctors (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  department_id   INT UNSIGNED NOT NULL,
  full_name       VARCHAR(150) NOT NULL,
  title           VARCHAR(20)  DEFAULT 'Dr.',
  qualifications  VARCHAR(255),
  specialization  VARCHAR(150),
  experience_yrs  TINYINT UNSIGNED DEFAULT 0,
  bio             TEXT,
  photo_url       VARCHAR(300),
  email           VARCHAR(150) UNIQUE,
  phone           VARCHAR(20),
  is_available    TINYINT(1)   DEFAULT 1,
  rating          DECIMAL(3,2) DEFAULT 0.00,
  review_count    INT UNSIGNED DEFAULT 0,
  created_at      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE RESTRICT
);

-- ============================================================
-- 3. DOCTOR SCHEDULES
-- ============================================================
CREATE TABLE doctor_schedules (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  doctor_id   INT UNSIGNED NOT NULL,
  day_of_week ENUM('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday') NOT NULL,
  start_time  TIME NOT NULL,
  end_time    TIME NOT NULL,
  max_slots   TINYINT UNSIGNED DEFAULT 20,
  FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE,
  UNIQUE KEY uq_doctor_day (doctor_id, day_of_week)
);

-- ============================================================
-- 4. PATIENTS
-- ============================================================
CREATE TABLE patients (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name       VARCHAR(150) NOT NULL,
  date_of_birth   DATE,
  gender          ENUM('Male','Female','Other'),
  email           VARCHAR(150),
  phone           VARCHAR(20)  NOT NULL,
  address         TEXT,
  blood_group     VARCHAR(5),
  allergies       TEXT,
  emergency_contact_name  VARCHAR(100),
  emergency_contact_phone VARCHAR(20),
  created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_phone (phone),
  INDEX idx_email (email)
);

-- ============================================================
-- 5. APPOINTMENTS
-- ============================================================
CREATE TABLE appointments (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  patient_name    VARCHAR(150) NOT NULL,
  patient_phone   VARCHAR(20)  NOT NULL,
  patient_email   VARCHAR(150),
  department_id   INT UNSIGNED,
  doctor_id       INT UNSIGNED,
  appointment_date DATE        NOT NULL,
  appointment_time TIME,
  concern         TEXT,
  status          ENUM('Pending','Confirmed','Completed','Cancelled','No-Show')
                  DEFAULT 'Pending',
  booking_ref     VARCHAR(20)  NOT NULL UNIQUE,
  notes           TEXT,
  created_at      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
  updated_at      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL,
  FOREIGN KEY (doctor_id)     REFERENCES doctors(id)     ON DELETE SET NULL,
  INDEX idx_date   (appointment_date),
  INDEX idx_status (status),
  INDEX idx_phone  (patient_phone)
);

-- ============================================================
-- 6. CONTACT MESSAGES
-- ============================================================
CREATE TABLE contact_messages (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(150) NOT NULL,
  phone       VARCHAR(20)  NOT NULL,
  email       VARCHAR(150),
  subject     VARCHAR(200),
  message     TEXT         NOT NULL,
  is_read     TINYINT(1)   DEFAULT 0,
  replied_at  TIMESTAMP    NULL,
  created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- 7. TESTIMONIALS / REVIEWS
-- ============================================================
CREATE TABLE testimonials (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  patient_name    VARCHAR(100) NOT NULL,
  patient_type    VARCHAR(100),
  rating          TINYINT UNSIGNED DEFAULT 5,
  review_text     TEXT NOT NULL,
  is_featured     TINYINT(1) DEFAULT 0,
  is_approved     TINYINT(1) DEFAULT 0,
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- 8. BLOG POSTS
-- ============================================================
CREATE TABLE blog_posts (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title           VARCHAR(300) NOT NULL,
  slug            VARCHAR(300) NOT NULL UNIQUE,
  category        VARCHAR(100),
  excerpt         TEXT,
  content         LONGTEXT,
  author_id       INT UNSIGNED,
  featured_image  VARCHAR(300),
  read_time_mins  TINYINT UNSIGNED DEFAULT 5,
  is_published    TINYINT(1) DEFAULT 0,
  published_at    TIMESTAMP NULL,
  created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (author_id) REFERENCES doctors(id) ON DELETE SET NULL,
  INDEX idx_slug      (slug),
  INDEX idx_published (is_published, published_at)
);

-- ============================================================
-- 9. ADMIN USERS
-- ============================================================
CREATE TABLE admin_users (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(100) NOT NULL,
  email       VARCHAR(150) NOT NULL UNIQUE,
  password    VARCHAR(255) NOT NULL,  -- bcrypt hash
  role        ENUM('SuperAdmin','Admin','Receptionist','Doctor') DEFAULT 'Admin',
  last_login  TIMESTAMP NULL,
  is_active   TINYINT(1) DEFAULT 1,
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
