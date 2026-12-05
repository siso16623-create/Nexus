USE ubma_smart_rooms;

-- 5 comptes de démonstration exigés par le CDC R13.
-- Chaque compte possède son propre numéro et son propre mot de passe.
-- Les mots de passe sont stockés uniquement sous forme de hash.
INSERT INTO users (username, registration_number, full_name, password_hash, role, is_active) VALUES
('DEMO-ETU-001','DEMO-ETU-001','Démo Étudiant', '$2y$12$3u1bPJAO9iz7cF2ijalBFuE/BYjurY1/1sqRVhpQkVvQM37c8U0F.','student',1),
('DEMO-ENS-001','DEMO-ENS-001','Démo Enseignant', '$2y$12$gNmOVFEsyHJy5dgec15t4u64GH2YCUJNZT8tT9NeQzXo5ZqjbSmxS','teacher',1),
('DEMO-ATS-001','DEMO-ATS-001','Démo Agent ATS', '$2y$12$F4ifkSmevs0fzFYPhBhiCOcBJbAsIIQdpBsI7MY4XPkSWNgAZW6pS','ats',1),
('DEMO-DEP-001','DEMO-DEP-001','Démo Chef de département', '$2y$12$CGUOuvc2ORzusDvqxqoLhep9alwAxId0pYv/xw5LFHi7VvBC/Ykrq','department_head',1),
('DEMO-REC-001','DEMO-REC-001','Démo Rectorat', '$2y$12$d8xEycpdaCma2xUU0p3KpOS3mljn6H1dm43BxNgGpqyTHph7ggMSy','rectorate',1),
('DEMO-FAC-001','DEMO-FAC-001','Démo Responsable de faculté', '$2y$12$qPL0pUj5d4BNebasFYp1fOdTlIYyXFNGB7zU7UP4QLPdCf6VhLViq','faculty_head',1),
('DEMO-LAB-001','DEMO-LAB-001','Démo Directeur de laboratoire', '$2y$12$SHbiiIzMOx.bj7t//CTeZ.1mAvN2DWHPooCbW6G1.FpOkL.Ymx1SS','lab_director',1)
ON DUPLICATE KEY UPDATE full_name=VALUES(full_name), password_hash=VALUES(password_hash), role=VALUES(role), is_active=VALUES(is_active);

SELECT registration_number, full_name, role, is_active FROM users WHERE registration_number LIKE 'DEMO-%' ORDER BY registration_number;
