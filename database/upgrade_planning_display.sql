USE ubma_smart_rooms;

-- Run once after upgrade_blocks_planning.sql.
-- These fields enrich existing reservation records for the read-only calendar.
ALTER TABLE reservations
  ADD COLUMN teacher_name VARCHAR(150) NULL AFTER requester,
  ADD COLUMN subject VARCHAR(180) NULL AFTER teacher_name,
  ADD COLUMN session_type ENUM('Cours','TD','TP') NOT NULL DEFAULT 'Cours' AFTER subject,
  ADD COLUMN specialty VARCHAR(150) NULL AFTER session_type,
  ADD COLUMN study_level VARCHAR(100) NULL AFTER specialty,
  ADD COLUMN faculty_id INT NULL AFTER study_level,
  ADD COLUMN department_id INT NULL AFTER faculty_id,
  ADD COLUMN group_name VARCHAR(100) NULL AFTER department_id,
  ADD INDEX idx_reservations_faculty (faculty_id),
  ADD INDEX idx_reservations_department (department_id),
  ADD CONSTRAINT fk_reservations_faculty FOREIGN KEY (faculty_id) REFERENCES faculties(id) ON DELETE SET NULL,
  ADD CONSTRAINT fk_reservations_department FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL;

-- Preserve the meaning of legacy records: requester becomes teacher name,
-- and the previous reservation title becomes the subject when these are empty.
UPDATE reservations
SET teacher_name = COALESCE(NULLIF(teacher_name,''), requester),
    subject = COALESCE(NULLIF(subject,''), title);
