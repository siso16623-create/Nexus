USE ubma_smart_rooms;

-- À exécuter après demo_data.sql, demo_accounts.sql et upgrade_mvp_m2_m4_m5.sql.
-- (compatible MySQL 8 et MariaDB, sans CTE) Génère 150 réservations réparties sur 14 jours et 10 tickets de démonstration.

INSERT INTO reservations
(room_id,title,requester,start_at,end_at,status,notes,user_id,usage_type,headcount,purpose,priority_rank,source)
SELECT r.id,
       CONCAT('Réservation démo ', LPAD(seq.n,3,'0')),
       u.full_name,
       TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL MOD(seq.n-1,14) DAY), MAKETIME(8 + MOD(FLOOR((seq.n-1)/14),4)*2,0,0)),
       TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL MOD(seq.n-1,14) DAY), MAKETIME(10 + MOD(FLOOR((seq.n-1)/14),4)*2,0,0)),
       'approved','Donnée fictive pour la démonstration R13',u.id,
       CASE MOD(seq.n,5) WHEN 0 THEN 'exam' WHEN 1 THEN 'regular_course' WHEN 2 THEN 'meeting' WHEN 3 THEN 'event' ELSE 'free_use' END,
       LEAST(25,r.capacity_max), 'Occupation de démonstration',
       CASE MOD(seq.n,5) WHEN 1 THEN 1 WHEN 0 THEN 2 WHEN 3 THEN 3 WHEN 2 THEN 4 ELSE 5 END,
       'ui'
FROM (SELECT a.d+10*b.d+100*c.d+1 AS n
      FROM (SELECT 0 d UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) a
      CROSS JOIN (SELECT 0 d UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) b
      CROSS JOIN (SELECT 0 d UNION ALL SELECT 1) c
      HAVING n<=150) seq
JOIN rooms r ON r.code=CONCAT('DEMO-R',LPAD(MOD(seq.n-1,40)+1,3,'0'))
JOIN users u ON u.registration_number='DEMO-ENS-001';

INSERT INTO maintenance_tickets(ticket_number,room_id,reporter_id,description,urgency,status,progress,provider,planned_at,quote_amount,work_received_at)
SELECT CONCAT('R13-DEMO-',LPAD(x.n,3,'0')),
       r.id,
       u.id,
       x.description,
       x.urgency,
       x.status,
       x.progress,
       x.provider,
       CASE WHEN x.planned_at IS NULL THEN NULL ELSE DATE_ADD(NOW(), INTERVAL x.planned_at DAY) END,
       x.quote_amount,
       CASE WHEN x.status IN ('received','closed') THEN NOW() ELSE NULL END
FROM (
  SELECT 1 n,'Climatisation insuffisante' description,'high' urgency,'reported' status,0 progress,NULL provider,NULL planned_at,NULL quote_amount UNION ALL
  SELECT 2,'Projecteur ne démarre pas','medium','planned',10,'Service technique',2,1200 UNION ALL
  SELECT 3,'Prise électrique endommagée','critical','in_progress',55,'Équipe électricité',1,2500 UNION ALL
  SELECT 4,'Connexion réseau instable','medium','received',100,'Équipe réseau',-2,800 UNION ALL
  SELECT 5,'Porte difficile à fermer','low','closed',100,'Maintenance bâtiment',-5,400 UNION ALL
  SELECT 6,'Fuite d’eau au plafond','high','planned',5,'Plomberie',3,3000 UNION ALL
  SELECT 7,'Éclairage défectueux','low','in_progress',40,'Équipe électricité',1,600 UNION ALL
  SELECT 8,'Tableau interactif hors service','medium','reported',0,NULL,NULL,NULL UNION ALL
  SELECT 9,'Ventilation bruyante','medium','received',100,'Climatisation',-1,1800 UNION ALL
  SELECT 10,'Fenêtre endommagée','low','closed',100,'Menuiserie',-4,900
) x
JOIN rooms r ON r.code=CONCAT('DEMO-R',LPAD(x.n,3,'0'))
JOIN users u ON u.registration_number='DEMO-ATS-001';

INSERT INTO maintenance_timeline(ticket_id,actor_id,action,details)
SELECT t.id,t.reporter_id,'seeded',CONCAT('État initial de démonstration : ',t.status)
FROM maintenance_tickets t WHERE t.ticket_number LIKE 'R13-DEMO-%';
