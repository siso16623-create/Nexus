USE ubma_smart_rooms;
-- M9 / MA-07 : contrats de maintenance préventive. À exécuter UNE fois, après upgrade_r13_m8_ma06.sql.
CREATE TABLE IF NOT EXISTS maintenance_contracts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  provider VARCHAR(150) NOT NULL,
  subject VARCHAR(190) NOT NULL,
  frequency ENUM('monthly','quarterly','semiannual','annual') NOT NULL,
  start_date DATE NOT NULL,
  next_due DATE NOT NULL,
  annual_cost DECIMAL(12,2) NULL,
  status ENUM('active','ended') NOT NULL DEFAULT 'active',
  notes VARCHAR(255) NULL,
  created_by INT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_contract_due (status,next_due)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS contract_rooms (
  contract_id INT NOT NULL, room_id INT NOT NULL, PRIMARY KEY(contract_id,room_id),
  FOREIGN KEY(contract_id) REFERENCES maintenance_contracts(id) ON DELETE CASCADE,
  FOREIGN KEY(room_id) REFERENCES rooms(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS contract_checks (
  id INT AUTO_INCREMENT PRIMARY KEY,
  contract_id INT NOT NULL,
  checked_at DATE NOT NULL,
  result ENUM('ok','issues') NOT NULL,
  cost DECIMAL(12,2) NULL,
  notes VARCHAR(255) NULL,
  performed_by INT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(contract_id) REFERENCES maintenance_contracts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
-- Un rappel par (contrat, échéance) : l'unicité garantit qu'il n'est généré qu'une seule fois.
CREATE TABLE IF NOT EXISTS contract_reminders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  contract_id INT NOT NULL,
  due_date DATE NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_reminder (contract_id,due_date),
  FOREIGN KEY(contract_id) REFERENCES maintenance_contracts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
