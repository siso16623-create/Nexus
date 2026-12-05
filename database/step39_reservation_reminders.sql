-- STEP 39 / M3 : relance automatique unique des demandes en attente après 48 h.
-- Migration additive : aucune réservation existante n’est modifiée.
USE ubma_smart_rooms;

CREATE TABLE IF NOT EXISTS reservation_reminders (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  reservation_id INT NOT NULL,
  sent_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_reservation_reminder (reservation_id),
  CONSTRAINT fk_reservation_reminder_reservation
    FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
