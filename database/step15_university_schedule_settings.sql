-- STEP 15: paramètres globaux du planning universitaire.
-- Migration additive et non destructive : ne modifie aucune table ni donnée existante.
CREATE TABLE IF NOT EXISTS university_schedule_settings (
    id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    class_duration_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 90,
    slots_json JSON NOT NULL,
    updated_by INT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT chk_university_schedule_duration CHECK (class_duration_minutes BETWEEN 30 AND 240)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO university_schedule_settings (id, class_duration_minutes, slots_json, updated_by)
VALUES (
  1,
  90,
  '[{"kind":"class","label":"Slot 1","start":"08:00","end":"09:30"},{"kind":"class","label":"Slot 2","start":"09:30","end":"11:00"},{"kind":"class","label":"Slot 3","start":"11:00","end":"12:30"},{"kind":"break","label":"Lunch Break","start":"12:30","end":"13:00"},{"kind":"class","label":"Slot 4","start":"13:00","end":"14:30"},{"kind":"class","label":"Slot 5","start":"14:30","end":"16:00"},{"kind":"class","label":"Slot 6","start":"16:00","end":"17:30"}]',
  NULL
)
ON DUPLICATE KEY UPDATE id = VALUES(id);
