-- OPTIONAL demo-only seed. Run ONLY on a disposable/demo database after
-- upgrade_cdc_r13_v2_safe.sql and demo_r13_finish.sql. Not for production.
USE ubma_smart_rooms;

-- The two departments in the demo kit belong to the faculty containing the first demo building.
SET @demo_faculty := (SELECT faculty_id FROM buildings ORDER BY id LIMIT 1);
UPDATE departments SET faculty_id=@demo_faculty WHERE id IN (1,2) AND @demo_faculty IS NOT NULL;
UPDATE users SET faculty_id=@demo_faculty WHERE registration_number IN ('DEMO-ATS-001','DEMO-FAC-001','DEMO-REC-001') AND @demo_faculty IS NOT NULL;
UPDATE users SET faculty_id=@demo_faculty WHERE registration_number IN ('DEMO-ENS-001','DEMO-ENS-002','DEMO-DEP-001','DEMO-DEP-002','DEMO-ATS-MGR-001','DEMO-ATS-AGT-001') AND @demo_faculty IS NOT NULL;
UPDATE users SET ats_function='room_manager' WHERE registration_number='DEMO-ATS-001';

-- Add the additional required A3 and N1 demo profiles idempotently, reusing demo-only password hashes.
INSERT INTO users(username,registration_number,full_name,password_hash,role,ats_function,is_active,faculty_id)
SELECT 'DEMO-ATS-MGR-001','DEMO-ATS-MGR-001','Démo Responsable maintenance',password_hash,'ats','maintenance_manager',1,@demo_faculty
FROM users WHERE registration_number='DEMO-ATS-001'
ON DUPLICATE KEY UPDATE role='ats',ats_function='maintenance_manager',faculty_id=VALUES(faculty_id),is_active=1;

INSERT INTO users(username,registration_number,full_name,password_hash,role,ats_function,is_active,faculty_id)
SELECT 'DEMO-ATS-AGT-001','DEMO-ATS-AGT-001','Démo Agent de maintenance',password_hash,'ats','maintenance_agent',1,@demo_faculty
FROM users WHERE registration_number='DEMO-ATS-001'
ON DUPLICATE KEY UPDATE role='ats',ats_function='maintenance_agent',faculty_id=VALUES(faculty_id),is_active=1;

INSERT INTO users(username,registration_number,full_name,password_hash,role,is_active,department_id,faculty_id)
SELECT 'DEMO-DEP-002','DEMO-DEP-002','Démo Chef de département 2',password_hash,'department_head',1,2,@demo_faculty
FROM users WHERE registration_number='DEMO-DEP-001'
ON DUPLICATE KEY UPDATE role='department_head',department_id=2,faculty_id=VALUES(faculty_id),is_active=1;

UPDATE users SET faculty_id=@demo_faculty WHERE role='faculty_head' AND faculty_id IS NULL AND @demo_faculty IS NOT NULL;
UPDATE users SET department_id=1,faculty_id=@demo_faculty WHERE registration_number='DEMO-DEP-001';
UPDATE users SET department_id=2,faculty_id=@demo_faculty WHERE registration_number IN ('DEMO-DEP-002','DEMO-LAB-001','DEMO-ETU-001','DEMO-ENS-002');

SELECT registration_number,role,ats_function,department_id,faculty_id FROM users WHERE registration_number LIKE 'DEMO-%' ORDER BY registration_number;
