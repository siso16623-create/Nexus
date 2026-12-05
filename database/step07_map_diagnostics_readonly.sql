-- STEP 07 / Diagnostic cartographique en lecture seule
-- Base attendue : ubma_smart_rooms
-- Aucun INSERT / UPDATE / DELETE / ALTER / DROP n'est exécuté.

-- 1) Vérifier la présence des coordonnées dans les bâtiments.
SELECT
    COUNT(*) AS total_buildings,
    SUM(latitude IS NOT NULL AND longitude IS NOT NULL
        AND latitude <> 0 AND longitude <> 0) AS buildings_with_coordinates,
    SUM(latitude IS NULL OR longitude IS NULL
        OR latitude = 0 OR longitude = 0) AS buildings_without_coordinates
FROM buildings;

-- 2) Lister les bâtiments sans coordonnées : ils ne peuvent pas apparaître comme marqueurs.
SELECT id, code, name, latitude, longitude
FROM buildings
WHERE latitude IS NULL OR longitude IS NULL
   OR latitude = 0 OR longitude = 0
ORDER BY name;

-- 3) Repérer les coordonnées hors des plages géographiques valides.
SELECT id, code, name, latitude, longitude
FROM buildings
WHERE (latitude IS NOT NULL AND (latitude < -90 OR latitude > 90))
   OR (longitude IS NOT NULL AND (longitude < -180 OR longitude > 180));

-- 4) Nombre de salles par bâtiment pour contrôler le contenu des fiches.
SELECT b.id, b.code, b.name,
       COUNT(r.id) AS rooms_count,
       COALESCE(SUM(r.status = 'available'), 0) AS available_count,
       COALESCE(SUM(r.status = 'maintenance'), 0) AS maintenance_count
FROM buildings b
LEFT JOIN rooms r ON r.building_id = b.id
GROUP BY b.id, b.code, b.name
ORDER BY b.name;
