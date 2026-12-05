-- UBMA Smart Rooms — CDC R13 V2.0 safe additive migration
-- Compatible with MySQL 8 / MariaDB used by XAMPP.
-- BACK UP ubma_smart_rooms before running. This script never drops tables or records.
USE ubma_smart_rooms;

-- 1) A3 sub-function, department ownership and examination capacity.
SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME='ats_function')=0,
  'ALTER TABLE users ADD COLUMN ats_function ENUM(''room_manager'',''maintenance_manager'',''maintenance_agent'') NULL DEFAULT NULL AFTER role', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME='department_id')=0, 'ALTER TABLE users ADD COLUMN department_id INT NULL', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
UPDATE users SET ats_function='room_manager' WHERE role='ats' AND (ats_function IS NULL OR ats_function='');
SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME='faculty_id')=0, 'ALTER TABLE users ADD COLUMN faculty_id INT NULL', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='departments' AND COLUMN_NAME='faculty_id')=0,
  'ALTER TABLE departments ADD COLUMN faculty_id INT NULL AFTER name', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql := IF((SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='departments' AND INDEX_NAME='idx_departments_faculty')=0,
  'ALTER TABLE departments ADD INDEX idx_departments_faculty (faculty_id)', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- Safe backfill: only infer a department's faculty when all its existing rooms belong to one faculty.
UPDATE departments d
JOIN (
  SELECT r.department_id, MIN(b.faculty_id) AS faculty_id
  FROM rooms r JOIN buildings b ON b.id=r.building_id
  WHERE r.department_id IS NOT NULL
  GROUP BY r.department_id
  HAVING COUNT(DISTINCT b.faculty_id)=1
) x ON x.department_id=d.id
SET d.faculty_id=x.faculty_id
WHERE d.faculty_id IS NULL;
UPDATE users u JOIN departments d ON d.id=u.department_id
SET u.faculty_id=d.faculty_id
WHERE u.faculty_id IS NULL AND d.faculty_id IS NOT NULL;

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='rooms' AND COLUMN_NAME='capacity_exam')=0,
  'ALTER TABLE rooms ADD COLUMN capacity_exam INT NULL AFTER capacity_max', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
UPDATE rooms SET capacity_exam=GREATEST(1,FLOOR(capacity_nominal*0.5)) WHERE capacity_exam IS NULL;

-- 2) Add the official soutenance usage without removing existing enum values.
SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='reservations' AND COLUMN_NAME='usage_type')>0,
  'ALTER TABLE reservations MODIFY usage_type ENUM(''regular_course'',''exam'',''event'',''soutenance'',''meeting'',''free_use'') NOT NULL DEFAULT ''free_use''', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- 3) Semester allocation model (M2), including shared amphitheatre slots.
CREATE TABLE IF NOT EXISTS academic_semesters (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(40) NOT NULL UNIQUE,
  label VARCHAR(120) NOT NULL,
  starts_on DATE NOT NULL,
  ends_on DATE NOT NULL,
  status ENUM('draft','active','archived') NOT NULL DEFAULT 'draft',
  created_by INT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CHECK (ends_on >= starts_on)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS room_assignments (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  room_id INT NOT NULL,
  semester_id INT NOT NULL,
  department_id INT NULL,
  retained_by_faculty TINYINT(1) NOT NULL DEFAULT 0,
  status ENUM('draft','published') NOT NULL DEFAULT 'draft',
  assigned_by INT NULL,
  published_at DATETIME NULL,
  notes VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_assignment_room_semester (room_id,semester_id),
  INDEX idx_assignment_department (department_id,semester_id,status),
  CONSTRAINT fk_assignment_room FOREIGN KEY (room_id) REFERENCES rooms(id),
  CONSTRAINT fk_assignment_semester FOREIGN KEY (semester_id) REFERENCES academic_semesters(id),
  CONSTRAINT fk_assignment_department FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL,
  CONSTRAINT fk_assignment_user FOREIGN KEY (assigned_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS room_assignment_slots (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  assignment_id BIGINT NOT NULL,
  weekday TINYINT UNSIGNED NOT NULL COMMENT '1=Monday ... 7=Sunday',
  starts_at TIME NOT NULL,
  ends_at TIME NOT NULL,
  CHECK (weekday BETWEEN 1 AND 7),
  CHECK (ends_at > starts_at),
  INDEX idx_assignment_slot_weekday (assignment_id,weekday,starts_at,ends_at),
  CONSTRAINT fk_assignment_slot FOREIGN KEY (assignment_id) REFERENCES room_assignments(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4) Movable furniture / inventory and immutable movement history (RG-15/RG-16).
CREATE TABLE IF NOT EXISTS inventory_items (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  inventory_number VARCHAR(80) NOT NULL UNIQUE,
  designation VARCHAR(190) NOT NULL,
  condition_state ENUM('good','fair','poor','critical') NOT NULL DEFAULT 'good',
  room_id INT NULL,
  entered_on DATE NULL,
  notes TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_inventory_room (room_id),
  CONSTRAINT fk_inventory_room FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS inventory_movements (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  inventory_item_id BIGINT NOT NULL,
  from_room_id INT NULL,
  to_room_id INT NULL,
  moved_by INT NULL,
  reason VARCHAR(255) NOT NULL,
  moved_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_inventory_movement_item (inventory_item_id,moved_at),
  CONSTRAINT fk_movement_item FOREIGN KEY (inventory_item_id) REFERENCES inventory_items(id),
  CONSTRAINT fk_movement_from FOREIGN KEY (from_room_id) REFERENCES rooms(id) ON DELETE SET NULL,
  CONSTRAINT fk_movement_to FOREIGN KEY (to_room_id) REFERENCES rooms(id) ON DELETE SET NULL,
  CONSTRAINT fk_movement_user FOREIGN KEY (moved_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5) University calendar and building-specific opening hours (RG-04/RG-05).
CREATE TABLE IF NOT EXISTS university_calendar_events (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(190) NOT NULL,
  event_type ENUM('holiday','vacation','exam_period','ramadan') NOT NULL,
  start_date DATE NOT NULL,
  end_date DATE NOT NULL,
  department_id INT NULL,
  notes VARCHAR(255) NULL,
  created_by INT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_calendar_event_dates (event_type,start_date,end_date),
  CONSTRAINT fk_calendar_department FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL,
  CONSTRAINT fk_calendar_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
  CHECK (end_date >= start_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS building_opening_hours (
  id INT AUTO_INCREMENT PRIMARY KEY,
  building_id INT NOT NULL,
  weekday TINYINT UNSIGNED NOT NULL COMMENT '1=Monday ... 7=Sunday',
  opens_at TIME NULL DEFAULT '07:30:00',
  closes_at TIME NULL DEFAULT '18:30:00',
  is_closed TINYINT(1) NOT NULL DEFAULT 0,
  UNIQUE KEY uq_building_weekday (building_id,weekday),
  CONSTRAINT fk_opening_building FOREIGN KEY (building_id) REFERENCES buildings(id) ON DELETE CASCADE,
  CHECK (weekday BETWEEN 1 AND 7)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Default opening timetable: Sunday–Thursday 07:30–18:30; Friday/Saturday closed.
INSERT IGNORE INTO building_opening_hours (building_id,weekday,opens_at,closes_at,is_closed)
SELECT b.id,d.weekday,IF(d.weekday IN (5,6),NULL,'07:30:00'),IF(d.weekday IN (5,6),NULL,'18:30:00'),IF(d.weekday IN (5,6),1,0)
FROM buildings b CROSS JOIN (SELECT 1 weekday UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7) d;

-- 6) Actual occupancy declarations and maintenance deadlines/escalation metadata.
SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='reservations' AND COLUMN_NAME='actual_usage')=0,
  'ALTER TABLE reservations ADD COLUMN actual_usage ENUM(''unknown'',''used'',''not_used'') NOT NULL DEFAULT ''unknown'' AFTER status', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
-- Add each maintenance field independently so a partially applied earlier migration is repairable.
SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='maintenance_tickets' AND COLUMN_NAME='due_at')=0, 'ALTER TABLE maintenance_tickets ADD COLUMN due_at DATETIME NULL', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='maintenance_tickets' AND COLUMN_NAME='escalation_level')=0, 'ALTER TABLE maintenance_tickets ADD COLUMN escalation_level TINYINT UNSIGNED NOT NULL DEFAULT 0', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='maintenance_tickets' AND COLUMN_NAME='is_blocking')=0, 'ALTER TABLE maintenance_tickets ADD COLUMN is_blocking TINYINT(1) NOT NULL DEFAULT 0', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='maintenance_tickets' AND COLUMN_NAME='assigned_to')=0, 'ALTER TABLE maintenance_tickets ADD COLUMN assigned_to INT NULL', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='maintenance_tickets' AND COLUMN_NAME='inventory_item_id')=0, 'ALTER TABLE maintenance_tickets ADD COLUMN inventory_item_id BIGINT NULL', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql := IF((SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='maintenance_tickets' AND INDEX_NAME='idx_ticket_due')=0, 'ALTER TABLE maintenance_tickets ADD INDEX idx_ticket_due (status,due_at,escalation_level)', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- Preserve existing priority_rank values: priority is calculated dynamically for the request context.
-- Historical reservations must not be rewritten by a structural migration.

-- Optional foreign keys for newly introduced scope/assignment fields.
SET @sql := IF((SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=DATABASE() AND CONSTRAINT_NAME='fk_users_faculty')=0,
  'ALTER TABLE users ADD CONSTRAINT fk_users_faculty FOREIGN KEY (faculty_id) REFERENCES faculties(id) ON DELETE SET NULL', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql := IF((SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=DATABASE() AND CONSTRAINT_NAME='fk_departments_faculty')=0,
  'ALTER TABLE departments ADD CONSTRAINT fk_departments_faculty FOREIGN KEY (faculty_id) REFERENCES faculties(id) ON DELETE SET NULL', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql := IF((SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=DATABASE() AND CONSTRAINT_NAME='fk_ticket_assigned_agent')=0,
  'ALTER TABLE maintenance_tickets ADD CONSTRAINT fk_ticket_assigned_agent FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql := IF((SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=DATABASE() AND CONSTRAINT_NAME='fk_ticket_inventory_item')=0,
  'ALTER TABLE maintenance_tickets ADD CONSTRAINT fk_ticket_inventory_item FOREIGN KEY (inventory_item_id) REFERENCES inventory_items(id) ON DELETE SET NULL', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- Mark migration completion for traceability.
CREATE TABLE IF NOT EXISTS schema_migrations (
  migration VARCHAR(190) PRIMARY KEY,
  applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO schema_migrations(migration) VALUES ('upgrade_cdc_r13_v2_safe.sql');
