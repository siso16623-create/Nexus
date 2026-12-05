-- STEP 27 — Nettoyage définitif des bâtiments hors réservation + inventaire des espaces
-- À exécuter uniquement après une sauvegarde complète de ubma_smart_rooms.
-- Ne désactive jamais les clés étrangères. Les dépendances liées aux salles ciblées
-- sont traitées explicitement avant la suppression des bâtiments.
USE ubma_smart_rooms;
START TRANSACTION;

-- 1) Les quatre bâtiments hors périmètre sont supprimés réellement.
-- Suppression des tickets de maintenance et de leurs événements associés.
DELETE mtl FROM maintenance_timeline mtl
JOIN maintenance_tickets mt ON mt.id=mtl.ticket_id
JOIN rooms r ON r.id=mt.room_id
JOIN buildings b ON b.id=r.building_id
WHERE b.code IN ('UBMA-RESEARCH','UBMA-LIBRARY','UBMA-RECTORAT','UBMA-INCUBATOR');
DELETE mt FROM maintenance_tickets mt
JOIN rooms r ON r.id=mt.room_id JOIN buildings b ON b.id=r.building_id
WHERE b.code IN ('UBMA-RESEARCH','UBMA-LIBRARY','UBMA-RECTORAT','UBMA-INCUBATOR');

-- Supprimer les affectations semestrielles si les tables existent.
SET @q := IF((SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='room_assignments')>0,
 'DELETE ra FROM room_assignments ra JOIN rooms r ON r.id=ra.room_id JOIN buildings b ON b.id=r.building_id WHERE b.code IN (''UBMA-RESEARCH'',''UBMA-LIBRARY'',''UBMA-RECTORAT'',''UBMA-INCUBATOR'')', 'SELECT 1');
PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

-- Les réservations, équipements et technologies liés aux salles sont supprimés
-- par leurs règles FK CASCADE. Les références d'inventaire sont mises à NULL
-- par leurs règles FK ON DELETE SET NULL.
DELETE r FROM rooms r JOIN buildings b ON b.id=r.building_id
WHERE b.code IN ('UBMA-RESEARCH','UBMA-LIBRARY','UBMA-RECTORAT','UBMA-INCUBATOR');
DELETE pi FROM property_info pi JOIN buildings b ON pi.unit_type='building' AND pi.unit_key=CAST(b.id AS CHAR)
WHERE b.code IN ('UBMA-RESEARCH','UBMA-LIBRARY','UBMA-RECTORAT','UBMA-INCUBATOR');
DELETE FROM buildings WHERE code IN ('UBMA-RESEARCH','UBMA-LIBRARY','UBMA-RECTORAT','UBMA-INCUBATOR');

-- 2) Libellés du périmètre conservé. LES AG n'est PAS un amphithéâtre.
UPDATE buildings SET name='BLOC H' WHERE code='DEMO-B01';
UPDATE buildings SET name='BLOC J' WHERE code='UBMA-BLOCK-J';
UPDATE buildings SET name='LES AG' WHERE code='UBMA-AG';
UPDATE buildings SET name='DÉPARTEMENT INFORMATIQUE' WHERE code='UBMA-INFORMATIQUE';
UPDATE buildings SET name='STADE' WHERE code='UBMA-SPORT';

-- 3) Ajouter des salles de démonstration dans BLOC J et LES AG.
-- LES AG reçoit uniquement des salles TD/TP (aucun amphithéâtre).
INSERT INTO rooms(building_id,department_id,code,name,room_type,floor,capacity_nominal,capacity_max,status,description,block_name)
SELECT b.id,NULL,x.code,x.name,x.kind,x.floor,x.cap,x.maxcap,'available',x.note,x.block_name
FROM (
 SELECT 'UBMA-BLOCK-J' bcode,'UBMA-J-TD01' code,'Salle TD J-01' name,'td_tp' kind,0 floor,30 cap,36 maxcap,'Salle de démonstration — capacité et emplacement à confirmer par le gestionnaire.' note,'BLOC J' block_name UNION ALL
 SELECT 'UBMA-BLOCK-J','UBMA-J-TD02','Salle TD J-02','td_tp',1,30,36,'Salle de démonstration — capacité et emplacement à confirmer par le gestionnaire.','BLOC J' UNION ALL
 SELECT 'UBMA-BLOCK-J','UBMA-J-TP01','Salle TP J-01','teaching_lab',0,24,30,'Salle TP de démonstration — équipements, capacité et emplacement à confirmer.','BLOC J' UNION ALL
 SELECT 'UBMA-BLOCK-J','UBMA-J-TP02','Salle TP J-02','teaching_lab',1,24,30,'Salle TP de démonstration — équipements, capacité et emplacement à confirmer.','BLOC J' UNION ALL
 SELECT 'UBMA-AG','UBMA-AG-S01','Salle AG 01','td_tp',0,30,36,'Salle pédagogique AG — type exact, capacité et emplacement à confirmer.','LES AG' UNION ALL
 SELECT 'UBMA-AG','UBMA-AG-S02','Salle AG 02','td_tp',0,30,36,'Salle pédagogique AG — type exact, capacité et emplacement à confirmer.','LES AG' UNION ALL
 SELECT 'UBMA-AG','UBMA-AG-S03','Salle AG 03','td_tp',1,30,36,'Salle pédagogique AG — type exact, capacité et emplacement à confirmer.','LES AG'
) x JOIN buildings b ON b.code=x.bcode
WHERE NOT EXISTS (SELECT 1 FROM rooms r WHERE r.code=x.code);

-- 4) Corriger les noms/étiquettes du stock existant et du département informatique.
UPDATE rooms r JOIN buildings b ON b.id=r.building_id
SET r.block_name=CASE b.code WHEN 'DEMO-B01' THEN 'BLOC H' WHEN 'UBMA-BLOCK-J' THEN 'BLOC J' WHEN 'UBMA-AG' THEN 'LES AG' WHEN 'UBMA-INFORMATIQUE' THEN 'DÉPARTEMENT INFORMATIQUE' WHEN 'UBMA-SPORT' THEN 'STADE' ELSE r.block_name END
WHERE b.code IN ('DEMO-B01','UBMA-BLOCK-J','UBMA-AG','UBMA-INFORMATIQUE','UBMA-SPORT');

-- Garantir que LES AG ne contient aucun amphithéâtre.
UPDATE rooms r JOIN buildings b ON b.id=r.building_id
SET r.room_type='td_tp',r.name=CASE WHEN r.name LIKE '%Amphith%' THEN CONCAT('Salle AG ',r.code) ELSE r.name END,
 r.description=CONCAT(COALESCE(r.description,''),' | Type corrigé : salle pédagogique AG, pas un amphithéâtre.')
WHERE b.code='UBMA-AG' AND r.room_type='amphitheatre';

-- 5) La localisation reste modifiable par l'utilisateur : coordonnées indicatives existantes
-- conservées telles quelles, sans les présenter comme GPS exactes.
COMMIT;

-- Contrôle après import : cette requête doit retourner 0 ligne.
SELECT code,name FROM buildings WHERE code IN ('UBMA-RESEARCH','UBMA-LIBRARY','UBMA-RECTORAT','UBMA-INCUBATOR');
-- Contrôle LES AG : aucune ligne ne doit avoir room_type='amphitheatre'.
SELECT r.code,r.name,r.room_type FROM rooms r JOIN buildings b ON b.id=r.building_id WHERE b.code='UBMA-AG' AND r.room_type='amphitheatre';
