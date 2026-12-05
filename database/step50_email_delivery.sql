-- STEP 50: états de livraison de la file e-mail (MySQL/MariaDB, rejouable)
SET @db=DATABASE();
SET @q=IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='notification_outbox' AND COLUMN_NAME='status')=0,
 'ALTER TABLE notification_outbox ADD COLUMN status ENUM(''pending'',''processing'',''sent'',''failed'') NOT NULL DEFAULT ''pending''', 'SELECT 1');
PREPARE st FROM @q; EXECUTE st; DEALLOCATE PREPARE st;
SET @q=IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='notification_outbox' AND COLUMN_NAME='attempts')=0,
 'ALTER TABLE notification_outbox ADD COLUMN attempts INT NOT NULL DEFAULT 0', 'SELECT 1');
PREPARE st FROM @q; EXECUTE st; DEALLOCATE PREPARE st;
SET @q=IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='notification_outbox' AND COLUMN_NAME='last_error')=0,
 'ALTER TABLE notification_outbox ADD COLUMN last_error VARCHAR(500) NULL', 'SELECT 1');
PREPARE st FROM @q; EXECUTE st; DEALLOCATE PREPARE st;
SET @q=IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='notification_outbox' AND COLUMN_NAME='sent_at')=0,
 'ALTER TABLE notification_outbox ADD COLUMN sent_at DATETIME NULL', 'SELECT 1');
PREPARE st FROM @q; EXECUTE st; DEALLOCATE PREPARE st;
SET @q=IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='notification_outbox' AND COLUMN_NAME='next_attempt_at')=0,
 'ALTER TABLE notification_outbox ADD COLUMN next_attempt_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP', 'SELECT 1');
PREPARE st FROM @q; EXECUTE st; DEALLOCATE PREPARE st;
SET @q=IF((SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='notification_outbox' AND INDEX_NAME='idx_notification_outbox_delivery')=0,
 'CREATE INDEX idx_notification_outbox_delivery ON notification_outbox(channel,status,next_attempt_at,id)', 'SELECT 1');
PREPARE st FROM @q; EXECUTE st; DEALLOCATE PREPARE st;
