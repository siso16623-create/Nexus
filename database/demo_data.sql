USE ubma_smart_rooms;

INSERT INTO faculties(name) VALUES('Faculté de démonstration — à valider');

INSERT INTO departments(name) VALUES('Informatique — Démo'),('Sciences — Démo'),('Génie — Démo');

INSERT INTO buildings(faculty_id,code,name,latitude,longitude) VALUES
(1,'DEMO-B01','Bâtiment A — Démo',36.8210,7.7180),
(1,'DEMO-B02','Bâtiment B — Démo',36.8220,7.7200),
(1,'DEMO-B03','Bâtiment C — Démo',36.8195,7.7215);

INSERT INTO equipment(code,name) VALUES('VP','Vidéoprojecteur'),('TBI','Tableau interactif'),('AC','Climatisation'),('PMR','Accès PMR'),('NET','Réseau'),('PC','Ordinateurs');

INSERT INTO rooms(building_id,department_id,code,name,room_type,floor,capacity_nominal,capacity_max,status,description) VALUES
(1,2,'DEMO-R001','Salle démo 01','amphitheatre',0,100,110,'available','Donnée fictive'),
(1,3,'DEMO-R002','Salle démo 02','td_tp',1,30,40,'available','Donnée fictive'),
(1,1,'DEMO-R003','Salle démo 03','teaching_lab',2,24,34,'available','Donnée fictive'),
(1,2,'DEMO-R004','Salle démo 04','meeting',0,30,40,'available','Donnée fictive'),
(1,3,'DEMO-R005','Salle démo 05','videoconference',1,30,40,'available','Donnée fictive'),
(1,1,'DEMO-R006','Salle démo 06','sports',2,30,40,'available','Donnée fictive'),
(1,2,'DEMO-R007','Salle démo 07','amphitheatre',0,100,110,'available','Donnée fictive'),
(1,3,'DEMO-R008','Salle démo 08','td_tp',1,30,40,'available','Donnée fictive'),
(1,1,'DEMO-R009','Salle démo 09','teaching_lab',2,24,34,'available','Donnée fictive'),
(1,2,'DEMO-R010','Salle démo 10','meeting',0,30,40,'available','Donnée fictive'),
(1,3,'DEMO-R011','Salle démo 11','videoconference',1,30,40,'available','Donnée fictive'),
(1,1,'DEMO-R012','Salle démo 12','sports',2,30,40,'available','Donnée fictive'),
(1,2,'DEMO-R013','Salle démo 13','amphitheatre',0,100,110,'maintenance','Donnée fictive'),
(1,3,'DEMO-R014','Salle démo 14','td_tp',1,30,40,'available','Donnée fictive'),
(2,1,'DEMO-R015','Salle démo 15','teaching_lab',2,24,34,'available','Donnée fictive'),
(2,2,'DEMO-R016','Salle démo 16','meeting',0,30,40,'available','Donnée fictive'),
(2,3,'DEMO-R017','Salle démo 17','videoconference',1,30,40,'available','Donnée fictive'),
(2,1,'DEMO-R018','Salle démo 18','sports',2,30,40,'available','Donnée fictive'),
(2,2,'DEMO-R019','Salle démo 19','amphitheatre',0,100,110,'available','Donnée fictive'),
(2,3,'DEMO-R020','Salle démo 20','td_tp',1,30,40,'available','Donnée fictive'),
(2,1,'DEMO-R021','Salle démo 21','teaching_lab',2,24,34,'available','Donnée fictive'),
(2,2,'DEMO-R022','Salle démo 22','meeting',0,30,40,'available','Donnée fictive'),
(2,3,'DEMO-R023','Salle démo 23','videoconference',1,30,40,'available','Donnée fictive'),
(2,1,'DEMO-R024','Salle démo 24','sports',2,30,40,'available','Donnée fictive'),
(2,2,'DEMO-R025','Salle démo 25','amphitheatre',0,100,110,'available','Donnée fictive'),
(2,3,'DEMO-R026','Salle démo 26','td_tp',1,30,40,'available','Donnée fictive'),
(2,1,'DEMO-R027','Salle démo 27','teaching_lab',2,24,34,'available','Donnée fictive'),
(2,2,'DEMO-R028','Salle démo 28','meeting',0,30,40,'available','Donnée fictive'),
(3,3,'DEMO-R029','Salle démo 29','videoconference',1,30,40,'available','Donnée fictive'),
(3,1,'DEMO-R030','Salle démo 30','sports',2,30,40,'available','Donnée fictive'),
(3,2,'DEMO-R031','Salle démo 31','amphitheatre',0,100,110,'available','Donnée fictive'),
(3,3,'DEMO-R032','Salle démo 32','td_tp',1,30,40,'available','Donnée fictive'),
(3,1,'DEMO-R033','Salle démo 33','teaching_lab',2,24,34,'available','Donnée fictive'),
(3,2,'DEMO-R034','Salle démo 34','meeting',0,30,40,'maintenance','Donnée fictive'),
(3,3,'DEMO-R035','Salle démo 35','videoconference',1,30,40,'available','Donnée fictive'),
(3,1,'DEMO-R036','Salle démo 36','sports',2,30,40,'available','Donnée fictive'),
(3,2,'DEMO-R037','Salle démo 37','amphitheatre',0,100,110,'available','Donnée fictive'),
(3,3,'DEMO-R038','Salle démo 38','td_tp',1,30,40,'available','Donnée fictive'),
(3,1,'DEMO-R039','Salle démo 39','teaching_lab',2,24,34,'available','Donnée fictive'),
(3,2,'DEMO-R040','Salle démo 40','meeting',0,30,40,'available','Donnée fictive');

INSERT INTO room_equipment(room_id,equipment_id,quantity) SELECT id,MOD(id-1,6)+1,1 FROM rooms;