USE ubma_smart_rooms;
-- Journal des notifications e-mail / SMS simulées, plusieurs photos par panne, coordonnées des utilisateurs.
-- Rejouable : colonnes ajoutées seulement si absentes. À exécuter après upgrade_r13_complete.sql.
SET @q=IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME='email')=0,
  'ALTER TABLE users ADD COLUMN email VARCHAR(150) NULL','SELECT 1');
PREPARE st FROM @q; EXECUTE st; DEALLOCATE PREPARE st;
SET @q=IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME='phone')=0,
  'ALTER TABLE users ADD COLUMN phone VARCHAR(30) NULL','SELECT 1');
PREPARE st FROM @q; EXECUTE st; DEALLOCATE PREPARE st;

CREATE TABLE IF NOT EXISTS notification_outbox (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  channel ENUM('email','sms') NOT NULL,
  recipient VARCHAR(190) NOT NULL,
  subject VARCHAR(190) NOT NULL,
  body TEXT NOT NULL,
  created_at TIMESTAMP(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  INDEX idx_outbox_user (user_id),
  INDEX idx_outbox_created (created_at),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS maintenance_photos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ticket_id INT NOT NULL,
  path VARCHAR(255) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_photos_ticket (ticket_id),
  FOREIGN KEY (ticket_id) REFERENCES maintenance_tickets(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Reprise des anciennes photos uniques
INSERT INTO maintenance_photos(ticket_id,path)
SELECT t.id,t.photo_path FROM maintenance_tickets t
WHERE t.photo_path IS NOT NULL AND t.photo_path<>'' AND NOT EXISTS (SELECT 1 FROM maintenance_photos p WHERE p.ticket_id=t.id);
