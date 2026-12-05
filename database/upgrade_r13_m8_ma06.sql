USE ubma_smart_rooms;
-- M8 Patrimoine immobilier + MA-06 validation budgétaire simulée (R7). Rejouable (colonnes ajoutées seulement si absentes), après upgrade_r13_complete.sql.
SET @q=IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='rooms' AND COLUMN_NAME='block_name')=0,
  'ALTER TABLE rooms ADD COLUMN block_name VARCHAR(60) NULL','SELECT 1');
PREPARE st FROM @q; EXECUTE st; DEALLOCATE PREPARE st;
CREATE TABLE IF NOT EXISTS property_info (
  unit_type ENUM('faculty','building','block','floor','room') NOT NULL,
  unit_key VARCHAR(120) NOT NULL,
  surface_m2 DECIMAL(10,2) NULL,
  year_built SMALLINT NULL,
  condition_state ENUM('good','fair','poor','critical') NULL,
  estimated_value DECIMAL(14,2) NULL,
  assignment VARCHAR(190) NULL,
  works_budget DECIMAL(14,2) NULL,
  diagnostic TEXT NULL,
  plan_path VARCHAR(255) NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY(unit_type,unit_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS room_tech (
  id INT AUTO_INCREMENT PRIMARY KEY,
  room_id INT NOT NULL,
  category ENUM('hvac','electricity','network','security') NOT NULL,
  description VARCHAR(190) NOT NULL,
  state ENUM('good','fair','poor','critical') NOT NULL DEFAULT 'good',
  FOREIGN KEY(room_id) REFERENCES rooms(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
SET @q=IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='maintenance_tickets' AND COLUMN_NAME='budget_status')=0,
  'ALTER TABLE maintenance_tickets ADD COLUMN budget_status ENUM(''none'',''approved'',''rejected'') NOT NULL DEFAULT ''none'', ADD COLUMN budget_ref VARCHAR(40) NULL','SELECT 1');
PREPARE st FROM @q; EXECUTE st; DEALLOCATE PREPARE st;
