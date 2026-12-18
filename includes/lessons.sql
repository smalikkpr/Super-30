-- Save (bookmark) and Like for lessons. Run ONCE in phpMyAdmin → SQL tab.
CREATE TABLE IF NOT EXISTS lesson_saves (
  student_id INT NOT NULL,
  page VARCHAR(40) NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (student_id, page),
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS lesson_likes (
  student_id INT NOT NULL,
  page VARCHAR(40) NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (student_id, page),
  INDEX (page),
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
