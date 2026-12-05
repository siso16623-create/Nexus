USE ubma_smart_rooms;

-- R13 MVP: reservation, maintenance, API access and in-app notifications.
ALTER TABLE users ADD COLUMN api_token CHAR(64) NULL UNIQUE;

CREATE TABLE IF NOT EXISTS reservations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  room_id INT NOT NULL,
  title VARCHAR(180) NOT NULL,
  requester VARCHAR(150) NULL,
  start_at DATETIME NOT NULL,
  end_at DATETIME NOT NULL,
  status ENUM('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
  notes TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE,
  INDEX idx_reservations_dates (start_at,end_at),
  INDEX idx_reservations_room (room_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE reservations
  ADD COLUMN user_id INT NULL,
  ADD COLUMN usage_type ENUM('regular_course','exam','event','meeting','free_use') NOT NULL DEFAULT 'free_use',
  ADD COLUMN headcount INT NOT NULL DEFAULT 1,
  ADD COLUMN purpose VARCHAR(255) NULL,
  ADD COLUMN required_equipment TEXT NULL,
  ADD COLUMN source ENUM('ui','R2','R6') NOT NULL DEFAULT 'ui',
  ADD COLUMN priority_rank TINYINT NOT NULL DEFAULT 5,
  ADD COLUMN decision_reason TEXT NULL,
  ADD COLUMN updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  ADD INDEX idx_reservation_room_window_status (room_id, start_at, end_at, status),
  ADD CONSTRAINT fk_reservation_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL;

ALTER TABLE reservations MODIFY status ENUM('pending','approved','rejected','cancelled','arbitration') NOT NULL DEFAULT 'pending';

CREATE TABLE IF NOT EXISTS reservation_equipment (
  reservation_id INT NOT NULL,
  equipment_id INT NOT NULL,
  PRIMARY KEY (reservation_id,equipment_id),
  FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE,
  FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS maintenance_tickets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ticket_number VARCHAR(30) NOT NULL UNIQUE,
  room_id INT NOT NULL,
  reporter_id INT NOT NULL,
  description TEXT NOT NULL,
  urgency ENUM('low','medium','high','critical') NOT NULL DEFAULT 'medium',
  photo_path VARCHAR(255) NULL,
  status ENUM('reported','planned','in_progress','received','closed') NOT NULL DEFAULT 'reported',
  progress TINYINT UNSIGNED NOT NULL DEFAULT 0,
  provider VARCHAR(180) NULL,
  planned_at DATETIME NULL,
  quote_amount DECIMAL(12,2) NULL,
  final_cost DECIMAL(12,2) NULL,
  work_received_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (room_id) REFERENCES rooms(id),
  FOREIGN KEY (reporter_id) REFERENCES users(id),
  INDEX idx_maintenance_room_status (room_id,status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS maintenance_timeline (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ticket_id INT NOT NULL,
  actor_id INT NOT NULL,
  action VARCHAR(80) NOT NULL,
  details TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (ticket_id) REFERENCES maintenance_tickets(id) ON DELETE CASCADE,
  FOREIGN KEY (actor_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  title VARCHAR(180) NOT NULL,
  message TEXT NOT NULL,
  link VARCHAR(255) NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_notifications_user_read (user_id,is_read)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
