-- STEP 40 / M5 : traçabilité du diagnostic et des réparations.
-- Pré-requis : database/upgrade_cdc_r13_v2_safe.sql (inventory_items + maintenance_tickets.inventory_item_id).
-- Migration additive et relançable : aucune donnée existante n'est supprimée.
SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='maintenance_tickets' AND COLUMN_NAME='diagnosis')=0,
  'ALTER TABLE maintenance_tickets ADD COLUMN diagnosis TEXT NULL', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='maintenance_tickets' AND COLUMN_NAME='parts_used')=0,
  'ALTER TABLE maintenance_tickets ADD COLUMN parts_used TEXT NULL', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='maintenance_tickets' AND COLUMN_NAME='resolution')=0,
  'ALTER TABLE maintenance_tickets ADD COLUMN resolution TEXT NULL', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
CREATE TABLE IF NOT EXISTS maintenance_recurrence_alerts (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  room_id INT NOT NULL,
  window_start DATE NOT NULL,
  window_end DATE NOT NULL,
  ticket_id INT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_maintenance_recurrence_window (room_id,window_start,window_end),
  CONSTRAINT fk_recurrence_room FOREIGN KEY (room_id) REFERENCES rooms(id),
  CONSTRAINT fk_recurrence_ticket FOREIGN KEY (ticket_id) REFERENCES maintenance_tickets(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO schema_migrations(migration) VALUES ('step40_maintenance_workflow.sql');
