USE ubma_smart_rooms;
-- AP-04 : file persistante et rejouable des webhooks sortants R2/R6.
CREATE TABLE IF NOT EXISTS webhook_deliveries (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  client ENUM('R2','R6') NOT NULL,
  event_name VARCHAR(100) NOT NULL,
  target_url VARCHAR(500) NOT NULL,
  payload_json JSON NOT NULL,
  status ENUM('pending','processing','delivered','failed') NOT NULL DEFAULT 'pending',
  attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  next_attempt_at DATETIME NOT NULL,
  response_code SMALLINT NULL,
  last_error VARCHAR(500) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  delivered_at DATETIME NULL,
  INDEX idx_webhook_due(status,next_attempt_at),
  INDEX idx_webhook_client(client,event_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
