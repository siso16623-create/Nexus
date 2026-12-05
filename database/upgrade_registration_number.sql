USE ubma_smart_rooms;

-- Migration à exécuter une seule fois sur une base existante.
-- Conserve les comptes existants : le numéro initial reprend l'ancien username.
ALTER TABLE users ADD COLUMN registration_number VARCHAR(60) NULL AFTER username;
UPDATE users SET registration_number = username WHERE registration_number IS NULL OR registration_number = '';
ALTER TABLE users ADD UNIQUE KEY uq_users_registration_number (registration_number);
ALTER TABLE users MODIFY registration_number VARCHAR(60) NOT NULL;

SELECT id, full_name, registration_number, role, is_active FROM users ORDER BY id;
