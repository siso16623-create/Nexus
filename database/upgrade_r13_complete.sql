USE ubma_smart_rooms;
-- R13 complétion : journal d'audit, escalade N2, séries récurrentes, QR, historique des coûts.
-- À exécuter UNE fois, après upgrade_mvp_m2_m4_m5.sql.
CREATE TABLE IF NOT EXISTS audit_log (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  actor_id INT NULL,
  actor_role VARCHAR(30) NULL,
  entity VARCHAR(30) NOT NULL,
  entity_id INT NOT NULL,
  action VARCHAR(60) NOT NULL,
  details TEXT NULL,
  created_at TIMESTAMP(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  INDEX idx_audit_entity (entity,entity_id,created_at),
  INDEX idx_audit_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE users ADD COLUMN department_id INT NULL;
ALTER TABLE reservations
  ADD COLUMN series_id CHAR(32) NULL,
  ADD COLUMN qr_token CHAR(32) NULL,
  ADD COLUMN escalated TINYINT(1) NOT NULL DEFAULT 0,
  ADD INDEX idx_res_series (series_id),
  ADD UNIQUE INDEX uq_res_qr (qr_token);
