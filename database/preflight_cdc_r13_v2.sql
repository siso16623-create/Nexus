-- STEP 01: READ-ONLY PREFLIGHT FOR EXISTING XAMPP DATABASE
-- Select ubma_smart_rooms in phpMyAdmin BEFORE running.
-- This script only reads INFORMATION_SCHEMA; it does not modify application data.

SELECT DATABASE() AS selected_database;

SELECT 'TABLE' AS object_type, required.table_name AS object_name,
       CASE WHEN actual.table_name IS NULL THEN 'MISSING' ELSE 'OK' END AS result
FROM (
  SELECT 'users' AS table_name UNION ALL SELECT 'departments' UNION ALL
  SELECT 'faculties' UNION ALL SELECT 'buildings' UNION ALL SELECT 'rooms' UNION ALL
  SELECT 'reservations' UNION ALL SELECT 'maintenance_tickets' UNION ALL
  SELECT 'audit_log' UNION ALL SELECT 'notifications'
) AS required
LEFT JOIN information_schema.tables AS actual
  ON actual.table_schema = DATABASE()
 AND actual.table_name = required.table_name
ORDER BY required.table_name;

SELECT 'COLUMN' AS object_type, CONCAT(required.table_name, '.', required.column_name) AS object_name,
       CASE WHEN actual.column_name IS NULL THEN 'MISSING' ELSE 'OK' END AS result,
       actual.column_type AS actual_type
FROM (
  SELECT 'users' AS table_name, 'role' AS column_name UNION ALL
  SELECT 'users','department_id' UNION ALL SELECT 'users','faculty_id' UNION ALL
  SELECT 'users','registration_number' UNION ALL SELECT 'users','ats_function' UNION ALL
  SELECT 'departments','name' UNION ALL SELECT 'departments','faculty_id' UNION ALL
  SELECT 'buildings','faculty_id' UNION ALL SELECT 'rooms','building_id' UNION ALL
  SELECT 'rooms','department_id' UNION ALL SELECT 'rooms','capacity_nominal' UNION ALL
  SELECT 'rooms','capacity_max' UNION ALL SELECT 'rooms','capacity_exam' UNION ALL
  SELECT 'reservations','room_id' UNION ALL SELECT 'reservations','start_at' UNION ALL
  SELECT 'reservations','end_at' UNION ALL SELECT 'reservations','status' UNION ALL
  SELECT 'reservations','usage_type' UNION ALL SELECT 'reservations','priority_rank' UNION ALL
  SELECT 'reservations','actual_usage' UNION ALL
  SELECT 'maintenance_tickets','room_id' UNION ALL SELECT 'maintenance_tickets','status' UNION ALL
  SELECT 'maintenance_tickets','due_at' UNION ALL SELECT 'maintenance_tickets','escalation_level' UNION ALL
  SELECT 'maintenance_tickets','is_blocking' UNION ALL SELECT 'maintenance_tickets','assigned_to' UNION ALL
  SELECT 'maintenance_tickets','inventory_item_id'
) AS required
LEFT JOIN information_schema.columns AS actual
  ON actual.table_schema = DATABASE()
 AND actual.table_name = required.table_name
 AND actual.column_name = required.column_name
ORDER BY required.table_name, required.column_name;

SELECT 'MIGRATION TRACKING' AS object_type, 'schema_migrations' AS object_name,
       CASE WHEN COUNT(*) > 0 THEN 'PRESENT' ELSE 'NOT PRESENT' END AS result
FROM information_schema.tables
WHERE table_schema = DATABASE() AND table_name = 'schema_migrations';

-- IMPORTANT: This is a structural preflight only. It deliberately does not
-- execute COUNT(*) against application tables or apply any migration.
