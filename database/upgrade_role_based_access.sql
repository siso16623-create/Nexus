USE ubma_smart_rooms;

-- Migration stricte vers les sept profils métier du CDC R13.
-- Les anciens rôles techniques manager/viewer deviennent Étudiant.
-- Les comptes admin sont supprimés : admin n'est pas un acteur du CDC.
UPDATE users SET role = 'student' WHERE role IN ('manager','viewer');
DELETE FROM users WHERE role = 'admin';
ALTER TABLE users MODIFY role ENUM(
  'student','teacher','ats','department_head','faculty_head','rectorate','lab_director'
) NOT NULL DEFAULT 'student';

SELECT id, username, full_name, role, is_active FROM users ORDER BY id;
