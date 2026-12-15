-- Paper Generator: the papers a teacher has made (run ONCE in phpMyAdmin)
CREATE TABLE IF NOT EXISTS papers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  class ENUM('11','12') NOT NULL,
  title VARCHAR(160) NOT NULL,
  marks INT NOT NULL,
  data MEDIUMTEXT NOT NULL,
  created_at DATETIME NOT NULL,
  INDEX (student_id, created_at),
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
