-- Reference translations for controlled database labels.
-- Business keys remain stable; UI labels are selected by application language.
CREATE TABLE IF NOT EXISTS app_translations (
  translation_key VARCHAR(120) NOT NULL,
  language_code CHAR(2) NOT NULL,
  translated_value VARCHAR(255) NOT NULL,
  PRIMARY KEY (translation_key, language_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO app_translations (translation_key, language_code, translated_value) VALUES
('room.available','fr','Disponible'),('room.available','ar','متاحة'),('room.available','en','Available'),
('room.maintenance','fr','En maintenance'),('room.maintenance','ar','قيد الصيانة'),('room.maintenance','en','Under maintenance'),
('reservation.requested','fr','Demandée'),('reservation.requested','ar','مطلوبة'),('reservation.requested','en','Requested'),
('reservation.confirmed','fr','Confirmée'),('reservation.confirmed','ar','مؤكدة'),('reservation.confirmed','en','Confirmed'),
('reservation.rejected','fr','Refusée'),('reservation.rejected','ar','مرفوضة'),('reservation.rejected','en','Rejected'),
('reservation.cancelled','fr','Annulée'),('reservation.cancelled','ar','ملغاة'),('reservation.cancelled','en','Cancelled'),
('maintenance.planned','fr','Planifiée'),('maintenance.planned','ar','مبرمجة'),('maintenance.planned','en','Planned'),
('maintenance.in_progress','fr','En cours'),('maintenance.in_progress','ar','قيد التنفيذ'),('maintenance.in_progress','en','In progress'),
('maintenance.closed','fr','Clôturée'),('maintenance.closed','ar','مغلقة'),('maintenance.closed','en','Closed'),
('priority.high','fr','Élevée'),('priority.high','ar','مرتفعة'),('priority.high','en','High'),
('priority.medium','fr','Moyenne'),('priority.medium','ar','متوسطة'),('priority.medium','en','Medium'),
('priority.low','fr','Faible'),('priority.low','ar','منخفضة'),('priority.low','en','Low')
ON DUPLICATE KEY UPDATE translated_value=VALUES(translated_value);
