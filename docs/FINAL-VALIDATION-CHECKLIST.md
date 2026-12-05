# Liste de validation finale — CDC R13 V2.0

## Avant migration
- [ ] Exporter la base `ubma_smart_rooms` en SQL depuis phpMyAdmin.
- [ ] Vérifier que l'export est présent et non vide.
- [ ] Confirmer que le projet pointe vers la base existante.

## Migration
- [ ] Importer `database/upgrade_cdc_r13_v2_safe.sql` une seule fois.
- [ ] Vérifier l'absence d'erreur dans phpMyAdmin.
- [ ] Vérifier `users.ats_function`, `users.faculty_id`, `departments.faculty_id`, `rooms.capacity_exam`.
- [ ] Vérifier les tables `academic_semesters`, `room_assignments`, `room_assignment_slots`, `inventory_items`, `inventory_movements`, `university_calendar_events`, `building_opening_hours`.
- [ ] Vérifier que les anciens comptes et réservations sont toujours présents.

## Comptes / acteurs
- [ ] Affecter chaque N1 à son département.
- [ ] Affecter chaque N2 à sa faculté.
- [ ] Affecter chaque A3 à sa faculté et à sa fonction exacte.
- [ ] Vérifier qu'un étudiant A1 ne peut pas réserver.
- [ ] Vérifier que les trois fonctions A3 ont des permissions différentes.

## Réservation
- [ ] Vérifier la règle des 24 heures et des 90 jours pour l'UI.
- [ ] Vérifier dimanche–jeudi, 07:30–18:30 et fermeture vendredi/samedi.
- [ ] Ajouter les jours fériés, vacances et périodes d'examens dans le calendrier.
- [ ] Vérifier les capacités nominale, maximale et examen.
- [ ] Vérifier les priorités hors et pendant les examens.
- [ ] Vérifier les alternatives et l'arbitrage.

## Modules restant à valider / terminer
- [ ] Écrans complets M2 d'attribution et publication semestrielles.
- [ ] Écrans M1 d'inventaire mobilier et historique des mouvements.
- [ ] Déclaration d'occupation réelle et synchronisation des ouvertures d'appel R2.
- [ ] Échéances et escalades de maintenance RG-12/RG-13.
- [ ] API AP-01 à AP-04 et webhook.
- [ ] SMTP de test et routage exact des notifications.
- [ ] Les cinq éditions D-01 à D-05.
- [ ] Les quatre tableaux de bord et leurs périmètres.
- [ ] Exécuter `php tests/run.php` et consigner la sortie.
- [ ] Exécuter le scénario officiel W1–W4 en moins de 12 minutes.
