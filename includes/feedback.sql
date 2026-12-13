-- Feedback / Comments table (run ONCE in phpMyAdmin → SQL tab)
CREATE TABLE IF NOT EXISTS feedback (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  page VARCHAR(40) NOT NULL,
  kind ENUM('mistake','suggestion','question') NOT NULL,
  message TEXT NOT NULL,
  status ENUM('new','approved') NOT NULL DEFAULT 'new',
  reply TEXT NULL,
  board TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  approved_at DATETIME NULL,
  INDEX (page, status),
  INDEX (student_id, created_at),
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 👍 Agree (like) on approved comments: one per member per comment
CREATE TABLE IF NOT EXISTS feedback_likes (
  feedback_id INT NOT NULL,
  student_id INT NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (feedback_id, student_id),
  FOREIGN KEY (feedback_id) REFERENCES feedback(id) ON DELETE CASCADE,
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
