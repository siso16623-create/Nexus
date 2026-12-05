-- STEP 25 — Réorganisation du jeu de démonstration du campus Sidi Amar
-- Migration additive/idempotente. Ne supprime aucune donnée et ne réinitialise pas la base.
-- IMPORTANT : les surfaces et années ne sont pas publiées dans les sources consultées;
-- elles restent NULL plutôt que d'inventer des mesures. Les coordonnées ajoutées sont
-- des repères de démonstration autour du campus et doivent être relevées sur site.
USE ubma_smart_rooms;

-- 1) Renommer uniquement les 3 bâtiments explicitement identifiés comme démo.
UPDATE buildings SET name='BLOC H — Pôle pédagogique (repère campus)'
 WHERE code='DEMO-B01';
UPDATE buildings SET name='BLOC S — Pôle pédagogique (repère campus)'
 WHERE code='DEMO-B02';
UPDATE buildings SET name='BLOC S2 — Pôle pédagogique (repère campus)'
 WHERE code='DEMO-B03';

-- 2) Retrouver la faculté déjà liée au jeu démo sans supposer un ID numérique.
SET @demo_faculty_id := (SELECT faculty_id FROM buildings WHERE code='DEMO-B01' LIMIT 1);

-- 3) Ajouter les lieux nommés sur la carte institutionnelle UBMA.
-- Coordonnées volontairement marquées comme approximatives dans ce fichier.
INSERT INTO buildings(faculty_id,code,name,latitude,longitude)
SELECT @demo_faculty_id, x.code, x.name, x.lat, x.lon
FROM (
 SELECT 'UBMA-MI' code,'MI — Mathématiques et Informatique' name,36.8215 lat,7.7190 lon UNION ALL
 SELECT 'UBMA-SNV1','SNV 1 — Sciences de la Nature et de la Vie',36.8208,7.7200 UNION ALL
 SELECT 'UBMA-MINE','MINE — Département des Mines',36.8198,7.7210 UNION ALL
 SELECT 'UBMA-MECA','MECHANIC DEPARTMENT — Département de Mécanique',36.8192,7.7195 UNION ALL
 SELECT 'UBMA-ELECTRIC','ELECTRIC DP — Département d’Électronique/Électrique',36.8200,7.7180 UNION ALL
 SELECT 'UBMA-RESEARCH','RESEARCH CENTERS — Centres de recherche',36.8220,7.7185 UNION ALL
 SELECT 'UBMA-LIBRARY','LA BIBLIOTHÈQUE — Bibliothèque universitaire',36.8225,7.7195 UNION ALL
 SELECT 'UBMA-RECTORAT','RECTORAT — Administration centrale',36.8230,7.7185 UNION ALL
 SELECT 'UBMA-INCUBATOR','INCUBATOR — Incubateur universitaire',36.8218,7.7220 UNION ALL
 SELECT 'UBMA-SPORT','STADE — Pôle sportif universitaire',36.8185,7.7220
) x
WHERE @demo_faculty_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM buildings b WHERE b.code=x.code);

-- 4) Déplacer toutes les salles sportives du jeu de démo vers le pôle sportif dédié.
UPDATE rooms r
JOIN buildings old_b ON old_b.id=r.building_id
JOIN buildings sport_b ON sport_b.code='UBMA-SPORT'
SET r.building_id=sport_b.id,
    r.block_name='STADE / Pôle sportif',
    r.description=CONCAT('Espace sportif de démonstration — ',COALESCE(NULLIF(r.description,''),'fiche à valider sur site'))
WHERE old_b.code IN ('DEMO-B01','DEMO-B02','DEMO-B03')
  AND r.room_type='sports'
  AND r.code LIKE 'DEMO-%';

-- 5) Marquer les salles démo restantes par bloc, sans modifier leurs identifiants.
UPDATE rooms r JOIN buildings b ON b.id=r.building_id
SET r.block_name=CASE b.code
 WHEN 'DEMO-B01' THEN 'BLOC H'
 WHEN 'DEMO-B02' THEN 'BLOC S'
 WHEN 'DEMO-B03' THEN 'BLOC S2'
 WHEN 'UBMA-MI' THEN 'MI'
 WHEN 'UBMA-SNV1' THEN 'SNV 1'
 WHEN 'UBMA-MINE' THEN 'MINE'
 WHEN 'UBMA-MECA' THEN 'MECHANIC DEPARTMENT'
 WHEN 'UBMA-ELECTRIC' THEN 'ELECTRIC DP'
 WHEN 'UBMA-RESEARCH' THEN 'RESEARCH CENTERS'
 WHEN 'UBMA-LIBRARY' THEN 'LA BIBLIOTHÈQUE'
 WHEN 'UBMA-RECTORAT' THEN 'RECTORAT'
 WHEN 'UBMA-INCUBATOR' THEN 'INCUBATOR'
 WHEN 'UBMA-SPORT' THEN 'STADE'
 ELSE r.block_name END
WHERE r.code LIKE 'DEMO-%';

-- 6) Quelques espaces de démonstration spécialisés dans les blocs nouvellement créés.
-- Les libellés précisent qu'il s'agit d'espaces démo, pas d'un inventaire officiel exhaustif.
INSERT INTO rooms(building_id,department_id,code,name,room_type,floor,capacity_nominal,capacity_max,status,description,block_name)
SELECT b.id,NULL,x.code,x.name,x.room_type,x.floor,x.nominal,x.maxcap,'available',x.description,x.block_name
FROM (
 SELECT 'UBMA-MI' bcode,'UBMA-MI-R01' code,'Salle informatique MI — Démo' name,'teaching_lab' room_type,1 floor,24 nominal,30 maxcap,'Salle informatique pédagogique — espace de démonstration, à confirmer auprès du service concerné.' description,'MI' block_name UNION ALL
 SELECT 'UBMA-SNV1','UBMA-SNV1-R01','Laboratoire pédagogique SNV 1 — Démo','teaching_lab',0,20,24,'Laboratoire pédagogique — inventaire et capacité à confirmer sur site.','SNV 1' UNION ALL
 SELECT 'UBMA-MINE','UBMA-MINE-R01','Salle de cours MINE — Démo','td_tp',1,30,36,'Salle pédagogique — inventaire et capacité à confirmer sur site.','MINE' UNION ALL
 SELECT 'UBMA-MECA','UBMA-MECA-R01','Atelier mécanique — Démo','teaching_lab',0,20,24,'Atelier pédagogique — inventaire et capacité à confirmer sur site.','MECHANIC DEPARTMENT' UNION ALL
 SELECT 'UBMA-ELECTRIC','UBMA-ELECTRIC-R01','Laboratoire électronique — Démo','teaching_lab',1,20,24,'Laboratoire pédagogique — inventaire et capacité à confirmer sur site.','ELECTRIC DP' UNION ALL
 SELECT 'UBMA-RESEARCH','UBMA-RESEARCH-R01','Espace de recherche — Démo','meeting',0,12,16,'Espace de recherche — fiche indicative à confirmer auprès du centre.','RESEARCH CENTERS' UNION ALL
 SELECT 'UBMA-LIBRARY','UBMA-LIBRARY-R01','Salle de lecture — Démo','meeting',0,30,36,'Espace de lecture — capacité à confirmer auprès de la bibliothèque.','LA BIBLIOTHÈQUE' UNION ALL
 SELECT 'UBMA-INCUBATOR','UBMA-INCUBATOR-R01','Espace de travail collaboratif — Démo','meeting',0,16,20,'Espace collaboratif — capacité à confirmer auprès de l’incubateur.','INCUBATOR'
) x JOIN buildings b ON b.code=x.bcode
WHERE NOT EXISTS (SELECT 1 FROM rooms r WHERE r.code=x.code);

-- 7) Métadonnées patrimoniales : surface inconnue = NULL (pas de fausse précision).
-- Architecture/diagnostic descriptifs, non assimilés à un relevé technique.
INSERT INTO property_info(unit_type,unit_key,surface_m2,condition_state,assignment,diagnostic)
SELECT 'building',b.id,NULL,'good',b.name,
 CASE b.code
  WHEN 'UBMA-SPORT' THEN 'Pôle sportif séparé des espaces pédagogiques. Surface, plans et état architectural à relever sur site.'
  WHEN 'UBMA-LIBRARY' THEN 'Bibliothèque universitaire identifiée sur le plan institutionnel. Surface, matériaux et détails architecturaux non documentés dans les sources consultées.'
  WHEN 'UBMA-RECTORAT' THEN 'Bâtiment administratif identifié sur le plan institutionnel. Surface et caractéristiques architecturales à relever.'
  WHEN 'UBMA-INCUBATOR' THEN 'Incubateur universitaire identifié sur le plan institutionnel. Surface et caractéristiques architecturales à relever.'
  ELSE 'Bâtiment/repère nommé sur le plan institutionnel UBMA. Surface exacte, année de construction, matériaux et détails architecturaux à confirmer par inventaire patrimonial.'
 END
FROM buildings b
WHERE b.code IN ('DEMO-B01','DEMO-B02','DEMO-B03','UBMA-MI','UBMA-SNV1','UBMA-MINE','UBMA-MECA','UBMA-ELECTRIC','UBMA-RESEARCH','UBMA-LIBRARY','UBMA-RECTORAT','UBMA-INCUBATOR','UBMA-SPORT')
ON DUPLICATE KEY UPDATE assignment=VALUES(assignment),diagnostic=VALUES(diagnostic);

-- 8) Avertissement : les points cartographiques ajoutés sont approximatifs.
-- Relever les coordonnées GPS exactes avant utilisation opérationnelle.
