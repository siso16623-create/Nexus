USE ubma_smart_rooms;
ALTER TABLE buildings
  ADD COLUMN address VARCHAR(255) NULL AFTER name,
  ADD COLUMN floors_count INT NOT NULL DEFAULT 1 AFTER longitude,
  ADD COLUMN description TEXT NULL AFTER floors_count;
CREATE TABLE IF NOT EXISTS reservations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  room_id INT NOT NULL,
  title VARCHAR(180) NOT NULL,
  requester VARCHAR(150) NULL,
  start_at DATETIME NOT NULL,
  end_at DATETIME NOT NULL,
  status ENUM('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'approved',
  notes TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_reservations_room FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE,
  INDEX idx_reservations_dates (start_at,end_at),
  INDEX idx_reservations_room (room_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
