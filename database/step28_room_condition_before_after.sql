USE ubma_smart_rooms;

-- STEP 28: état des lieux avant et après chaque réservation confirmée.
-- Migration additive : crée uniquement les nouvelles tables, sans modifier les données existantes.
CREATE TABLE IF NOT EXISTS reservation_room_conditions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reservation_id INT NOT NULL,
  phase ENUM('before','after') NOT NULL,
  condition_state ENUM('good','fair','poor','damaged') NOT NULL DEFAULT 'good',
  cleanliness ENUM('good','fair','poor') NOT NULL DEFAULT 'good',
  furniture_state ENUM('good','fair','poor','damaged') NOT NULL DEFAULT 'good',
  equipment_state ENUM('good','fair','poor','damaged') NOT NULL DEFAULT 'good',
  notes TEXT NULL,
  photo_path VARCHAR(255) NULL,
  created_by INT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_reservation_condition_phase (reservation_id, phase),
  KEY idx_room_condition_phase (phase, created_at),
  CONSTRAINT fk_room_condition_reservation FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE,
  CONSTRAINT fk_room_condition_user FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
