-- Super-30 login system: tables
-- Purani tables hata kar nayi banata hai (abhi tables khaali hain)

DROP TABLE IF EXISTS student_access;
DROP TABLE IF EXISTS login_attempts;
DROP TABLE IF EXISTS students;
DROP TABLE IF EXISTS codes;

-- 1. Access codes (vouchers)
CREATE TABLE codes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(20) NOT NULL UNIQUE,
  code_type ENUM('class11','class12','combined','reviewer') NOT NULL,
  seller VARCHAR(100) NOT NULL,
  college VARCHAR(150) NULL,
  city VARCHAR(80) NULL,
  seats INT NOT NULL,
  seats_used INT NOT NULL DEFAULT 0,
  expires_at DATE NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Students
CREATE TABLE students (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  phone VARCHAR(15) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  roll_no VARCHAR(30) NULL,
  session_token VARCHAR(64) NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_login DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Which student can see which class
CREATE TABLE student_access (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  code_id INT NOT NULL,
  class ENUM('11','12') NOT NULL,
  expires_at DATE NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY one_class_once (student_id, class),
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
  FOREIGN KEY (code_id) REFERENCES codes(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Wrong-password record (to stop password guessing)
CREATE TABLE login_attempts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  phone VARCHAR(15) NOT NULL,
  ip VARCHAR(45) NOT NULL,
  attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (phone, attempted_at),
  INDEX (ip, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;