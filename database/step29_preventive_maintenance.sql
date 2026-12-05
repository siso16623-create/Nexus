USE ubma_smart_rooms;

-- STEP 29: periodic room inspections and rule-based early-warning scoring.
-- Additive migration: creates one new table; existing room, booking and ticket data are untouched.
CREATE TABLE IF NOT EXISTS room_preventive_inspections (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  room_id INT NOT NULL,
  inspector_id INT NOT NULL,
  inspected_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  electrical_state ENUM('good','fair','poor','damaged') NOT NULL DEFAULT 'good',
  furniture_state ENUM('good','fair','poor','damaged') NOT NULL DEFAULT 'good',
  equipment_state ENUM('good','fair','poor','damaged') NOT NULL DEFAULT 'good',
  safety_state ENUM('good','fair','poor','damaged') NOT NULL DEFAULT 'good',
  overall_state ENUM('good','fair','poor','damaged') NOT NULL DEFAULT 'good',
  risk_score SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  risk_level ENUM('low','medium','high','critical') NOT NULL DEFAULT 'low',
  observations TEXT NULL,
  next_due_at DATE NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_preventive_room_date (room_id, inspected_at),
  KEY idx_preventive_due (next_due_at),
  KEY idx_preventive_risk (risk_level),
  CONSTRAINT fk_preventive_room FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE,
  CONSTRAINT fk_preventive_inspector FOREIGN KEY (inspector_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
