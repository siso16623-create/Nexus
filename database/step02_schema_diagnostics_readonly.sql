-- STEP 02 - READ-ONLY STRUCTURAL DIAGNOSTICS
-- Database: select ubma_smart_rooms in phpMyAdmin before running.
-- SAFETY: INFORMATION_SCHEMA only. No INSERT/UPDATE/DELETE/ALTER/DROP/CREATE.

SELECT DATABASE() AS selected_database,
       VERSION() AS mysql_or_mariadb_version,
       NOW() AS diagnostic_time;

-- 1) Existing target tables and their storage engines/collations.
SELECT TABLE_NAME, ENGINE, TABLE_COLLATION, TABLE_ROWS
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN (
    'users','faculties','departments','buildings','rooms','reservations',
    'maintenance_tickets','audit_log','notifications','schema_migrations',
    'academic_semesters','room_assignments','room_assignment_slots',
    'inventory_items','inventory_movements','university_calendar_events',
    'building_opening_hours'
  )
ORDER BY TABLE_NAME;

-- 2) Full column definitions for tables relevant to CDC R13 V2.
SELECT TABLE_NAME, ORDINAL_POSITION, COLUMN_NAME, COLUMN_TYPE,
       IS_NULLABLE, COLUMN_DEFAULT, EXTRA, CHARACTER_SET_NAME, COLLATION_NAME
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN (
    'users','faculties','departments','buildings','rooms','reservations',
    'maintenance_tickets','schema_migrations','academic_semesters',
    'room_assignments','room_assignment_slots','inventory_items',
    'inventory_movements','university_calendar_events','building_opening_hours'
  )
ORDER BY TABLE_NAME, ORDINAL_POSITION;

-- 3) Indexes and uniqueness rules (needed before adding keys safely).
SELECT TABLE_NAME, INDEX_NAME, NON_UNIQUE, SEQ_IN_INDEX,
       COLUMN_NAME, COLLATION, CARDINALITY, INDEX_TYPE
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN (
    'users','faculties','departments','buildings','rooms','reservations',
    'maintenance_tickets','schema_migrations','academic_semesters',
    'room_assignments','room_assignment_slots','inventory_items',
    'inventory_movements','university_calendar_events','building_opening_hours'
  )
ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX;

-- 4) Existing foreign-key relationships and referenced column types.
SELECT kcu.TABLE_NAME, kcu.CONSTRAINT_NAME,
       kcu.COLUMN_NAME, col.COLUMN_TYPE AS source_column_type,
       kcu.REFERENCED_TABLE_NAME, kcu.REFERENCED_COLUMN_NAME,
       refcol.COLUMN_TYPE AS referenced_column_type,
       rc.UPDATE_RULE, rc.DELETE_RULE
FROM information_schema.KEY_COLUMN_USAGE AS kcu
LEFT JOIN information_schema.COLUMNS AS col
  ON col.TABLE_SCHEMA = kcu.TABLE_SCHEMA
 AND col.TABLE_NAME = kcu.TABLE_NAME
 AND col.COLUMN_NAME = kcu.COLUMN_NAME
LEFT JOIN information_schema.COLUMNS AS refcol
  ON refcol.TABLE_SCHEMA = kcu.REFERENCED_TABLE_SCHEMA
 AND refcol.TABLE_NAME = kcu.REFERENCED_TABLE_NAME
 AND refcol.COLUMN_NAME = kcu.REFERENCED_COLUMN_NAME
LEFT JOIN information_schema.REFERENTIAL_CONSTRAINTS AS rc
  ON rc.CONSTRAINT_SCHEMA = kcu.CONSTRAINT_SCHEMA
 AND rc.TABLE_NAME = kcu.TABLE_NAME
 AND rc.CONSTRAINT_NAME = kcu.CONSTRAINT_NAME
WHERE kcu.TABLE_SCHEMA = DATABASE()
  AND kcu.REFERENCED_TABLE_NAME IS NOT NULL
  AND kcu.TABLE_NAME IN (
    'users','departments','buildings','rooms','reservations',
    'maintenance_tickets','room_assignments','room_assignment_slots',
    'inventory_items','inventory_movements','university_calendar_events'
  )
ORDER BY kcu.TABLE_NAME, kcu.CONSTRAINT_NAME, kcu.ORDINAL_POSITION;

-- 5) Existing ENUM/SET columns, to avoid replacing existing allowed values.
SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND DATA_TYPE IN ('enum','set')
  AND TABLE_NAME IN (
    'users','departments','buildings','rooms','reservations',
    'maintenance_tickets','room_assignments','inventory_items'
  )
ORDER BY TABLE_NAME, COLUMN_NAME;

-- 6) Migration history table definition, if it exists.
SELECT TABLE_NAME, ORDINAL_POSITION, COLUMN_NAME, COLUMN_TYPE,
       IS_NULLABLE, COLUMN_DEFAULT, EXTRA
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'schema_migrations'
ORDER BY ORDINAL_POSITION;

-- End of read-only diagnostics. Save/export all result sets for review.
