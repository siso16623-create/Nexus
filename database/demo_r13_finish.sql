USE ubma_smart_rooms;
-- À exécuter en dernier (après demo_mvp_data.sql) : départements, jetons API démo, équipements du scénario jury.
UPDATE users SET department_id=1 WHERE registration_number IN ('DEMO-ENS-001','DEMO-ATS-001','DEMO-DEP-001');
UPDATE users SET department_id=2 WHERE registration_number IN ('DEMO-ETU-001','DEMO-LAB-001');
-- Jetons API de démonstration (R2 = ATS, R6 = chef de département). À changer hors démonstration.
UPDATE users SET api_token='demo-token-r2-edt' WHERE registration_number='DEMO-ATS-001';
UPDATE users SET api_token='demo-token-r6-events' WHERE registration_number='DEMO-DEP-001';
-- Scénario jury : plusieurs salles de 40+ places avec vidéoprojecteur et accès PMR.
INSERT IGNORE INTO room_equipment(room_id,equipment_id,quantity)
SELECT r.id,e.id,1 FROM rooms r JOIN equipment e ON e.code IN ('VP','PMR') WHERE r.capacity_max>=40 AND MOD(r.id,3)<>0;
-- 2 salles en maintenance exigées par le jeu de démo.
UPDATE rooms SET status='maintenance' WHERE code IN ('DEMO-R013','DEMO-R027');
-- QR Code d'accès pour toutes les réservations existantes
UPDATE reservations SET qr_token=REPLACE(UUID(),'-','') WHERE qr_token IS NULL;

-- Données de démonstration du registre
UPDATE rooms SET block_name=IF(MOD(id,2)=0,'Bloc A','Bloc B') WHERE block_name IS NULL;
INSERT IGNORE INTO property_info(unit_type,unit_key,surface_m2,year_built,condition_state,estimated_value,assignment,works_budget,diagnostic)
SELECT 'building',id,1800+id*350,1985+id*6,ELT(MOD(id,4)+1,'good','fair','poor','good'),90000000+id*25000000,'Enseignement et recherche',IF(MOD(id,4)=2,4500000,NULL),IF(MOD(id,4)=2,'Étanchéité de toiture et menuiseries à reprendre.',NULL) FROM buildings;
INSERT IGNORE INTO property_info(unit_type,unit_key,surface_m2,condition_state,assignment)
SELECT 'room',id,ROUND(capacity_max*1.6,1),ELT(MOD(id,5)+1,'good','good','fair','good','poor'),'Pédagogie' FROM rooms;
DELETE FROM room_tech;
INSERT IGNORE INTO room_tech(room_id,category,description,state)
SELECT id,'hvac','Climatiseur split',IF(MOD(id,5)=4,'poor','good') FROM rooms WHERE MOD(id,2)=0
UNION ALL SELECT id,'network','Prise RJ45 + Wi-Fi','good' FROM rooms WHERE MOD(id,3)=0
UNION ALL SELECT id,'security','Détecteur incendie','good' FROM rooms WHERE MOD(id,4)=0;

-- Rend le script rejouable : supprime les contrats (et, en cascade, locaux liés, contrôles, rappels) avant réinsertion.
DELETE FROM maintenance_contracts;
-- M9 : contrats préventifs de démonstration (un en retard, un bientôt dû, deux planifiés) + historique
INSERT INTO maintenance_contracts(provider,subject,frequency,start_date,next_due,annual_cost,notes) VALUES
('Frigoclim Services','Entretien de la climatisation','quarterly',DATE_SUB(CURDATE(),INTERVAL 7 MONTH),DATE_SUB(CURDATE(),INTERVAL 5 DAY),240000,'Nettoyage filtres, contrôle gaz'),
('Sécurité Incendie DZ','Vérification des extincteurs et détecteurs','annual',DATE_SUB(CURDATE(),INTERVAL 11 MONTH),DATE_ADD(CURDATE(),INTERVAL 9 DAY),90000,'Conformité protection civile'),
('Électro Services','Contrôle des installations électriques','semiannual',DATE_SUB(CURDATE(),INTERVAL 4 MONTH),DATE_ADD(CURDATE(),INTERVAL 62 DAY),130000,NULL),
('Réseau Plus','Maintenance du réseau et du Wi-Fi','annual',DATE_SUB(CURDATE(),INTERVAL 2 MONTH),DATE_ADD(CURDATE(),INTERVAL 300 DAY),180000,NULL);
INSERT INTO contract_rooms(contract_id,room_id) SELECT c.id,r.id FROM maintenance_contracts c JOIN rooms r ON (c.subject LIKE '%climatisation%' AND MOD(r.id,2)=0) OR (c.subject LIKE '%extincteurs%') OR (c.subject LIKE '%électriques%' AND MOD(r.id,3)=0) OR (c.subject LIKE '%réseau%' AND MOD(r.id,4)=0);
INSERT INTO contract_checks(contract_id,checked_at,result,cost,notes) SELECT id,DATE_SUB(next_due,INTERVAL 3 MONTH),'ok',ROUND(annual_cost/4),'Contrôle conforme' FROM maintenance_contracts WHERE frequency='quarterly';
INSERT INTO contract_checks(contract_id,checked_at,result,cost,notes) SELECT id,DATE_SUB(next_due,INTERVAL 6 MONTH),'issues',ROUND(annual_cost/2),'2 anomalies corrigées' FROM maintenance_contracts WHERE frequency='semiannual';

-- Correctif CDC : exactement 2 salles en maintenance dans le jeu de démo (R013 et R027).
-- demo_data.sql avait aussi placé DEMO-R034 en maintenance.
UPDATE rooms SET status='available' WHERE code='DEMO-R034';

-- Coordonnées fictives pour le journal e-mail/SMS simulé (nécessite upgrade_r13_outbox_photos.sql).
UPDATE users SET email=CONCAT(LOWER(registration_number),'@demo.ubma.dz'),
  phone=CONCAT('+213 550 00 ',LPAD(id,4,'0')) WHERE registration_number LIKE 'DEMO-%';
-- Second enseignant (département 2) : permet de montrer l'arbitrage escaladé N2 entre deux départements.
INSERT IGNORE INTO users(username,registration_number,full_name,password_hash,role,is_active,department_id)
SELECT 'DEMO-ENS-002','DEMO-ENS-002','Démo Enseignant 2',password_hash,'teacher',1,2 FROM users WHERE registration_number='DEMO-ENS-001';
UPDATE users SET email='demo-ens-002@demo.ubma.dz',phone='+213 550 00 0099' WHERE registration_number='DEMO-ENS-002';
