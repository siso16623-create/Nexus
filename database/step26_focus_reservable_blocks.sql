-- STEP 26 — Périmètre des espaces réservables
-- Migration additive/idempotente. Aucun DROP/DELETE et aucune remise à zéro.
-- Les quatre repères non réservables sont masqués de la carte et de sa recherche
-- (leurs données historiques restent conservées dans la base).
USE ubma_smart_rooms;

-- 1) Renommer le bloc pédagogique existant et conserver son identifiant.
UPDATE buildings SET name='BLOC H' WHERE code='DEMO-B01';

-- 2) Ajouter les bâtiments réservables manquants. Coordonnées indicatives à relever sur site.
SET @faculty_id := (SELECT faculty_id FROM buildings WHERE code='DEMO-B01' LIMIT 1);
INSERT INTO buildings(faculty_id,code,name,latitude,longitude)
SELECT @faculty_id,x.code,x.name,x.lat,x.lon
FROM (
 SELECT 'UBMA-BLOCK-J' code,'BLOC J' name,36.8210 lat,7.7198 lon UNION ALL
 SELECT 'UBMA-AG','LES AG — Amphithéâtres' name,36.8204,7.7192 UNION ALL
 SELECT 'UBMA-INFORMATIQUE','DÉPARTEMENT INFORMATIQUE' name,36.8216,7.7188
) x
WHERE @faculty_id IS NOT NULL
AND NOT EXISTS (SELECT 1 FROM buildings b WHERE b.code=x.code);

-- 3) Affecter un département Informatique existant si son nom est identifiable.
SET @info_department_id := (SELECT id FROM departments WHERE name LIKE '%Informatique%' ORDER BY id LIMIT 1);

-- 4) Créer l'inventaire pédagogique demandé : 5 TP, 1 réunion, 2 TD, 1 amphithéâtre.
-- Capacités indicatives de démonstration à confirmer par le gestionnaire.
INSERT INTO rooms(building_id,department_id,code,name,room_type,floor,capacity_nominal,capacity_max,status,description,block_name)
SELECT b.id,@info_department_id,x.code,x.name,x.room_type,x.floor,x.nominal,x.maxcap,'available',x.description,'Département Informatique'
FROM (
 SELECT 'UBMA-INF-TP01' code,'Salle TP Informatique 01' name,'teaching_lab' room_type,0 floor,24 nominal,30 maxcap,'Salle de TP — capacité et équipements à valider sur site.' description UNION ALL
 SELECT 'UBMA-INF-TP02','Salle TP Informatique 02','teaching_lab',0,24,30,'Salle de TP — capacité et équipements à valider sur site.' UNION ALL
 SELECT 'UBMA-INF-TP03','Salle TP Informatique 03','teaching_lab',1,24,30,'Salle de TP — capacité et équipements à valider sur site.' UNION ALL
 SELECT 'UBMA-INF-TP04','Salle TP Informatique 04','teaching_lab',1,24,30,'Salle de TP — capacité et équipements à valider sur site.' UNION ALL
 SELECT 'UBMA-INF-TP05','Salle TP Informatique 05','teaching_lab',1,24,30,'Salle de TP — capacité et équipements à valider sur site.' UNION ALL
 SELECT 'UBMA-INF-REUNION','Salle de réunion Informatique','meeting',0,12,16,'Salle de réunion — capacité à valider sur site.' UNION ALL
 SELECT 'UBMA-INF-TD01','Salle TD Informatique 01','td_tp',0,30,36,'Salle de TD — capacité à valider sur site.' UNION ALL
 SELECT 'UBMA-INF-TD02','Salle TD Informatique 02','td_tp',1,30,36,'Salle de TD — capacité à valider sur site.' UNION ALL
 SELECT 'UBMA-INF-AMP01','Amphithéâtre Informatique 01','amphitheatre',0,120,150,'Amphithéâtre — capacité à valider sur site.'
) x JOIN buildings b ON b.code='UBMA-INFORMATIQUE'
WHERE NOT EXISTS (SELECT 1 FROM rooms r WHERE r.code=x.code);

-- 5) Déplacer les anciennes salles de sport de démonstration vers STADE, si présent.
UPDATE rooms r
JOIN buildings old_b ON old_b.id=r.building_id
JOIN buildings sport_b ON sport_b.code='UBMA-SPORT'
SET r.building_id=sport_b.id,r.block_name='STADE'
WHERE old_b.code IN ('DEMO-B01','DEMO-B02','DEMO-B03')
AND r.room_type='sports' AND r.code LIKE 'DEMO-%';

-- 6) Métadonnées sans inventer de surface ni de détails architecturaux.
INSERT INTO property_info(unit_type,unit_key,surface_m2,condition_state,assignment,diagnostic)
SELECT 'building',CAST(b.id AS CHAR),NULL,'good',b.name,
 'Surface exacte, année de construction, matériaux et détails architecturaux à relever dans un inventaire officiel.'
FROM buildings b
WHERE b.code IN ('DEMO-B01','UBMA-BLOCK-J','UBMA-AG','UBMA-INFORMATIQUE','UBMA-SPORT')
ON DUPLICATE KEY UPDATE assignment=VALUES(assignment),diagnostic=VALUES(diagnostic);
