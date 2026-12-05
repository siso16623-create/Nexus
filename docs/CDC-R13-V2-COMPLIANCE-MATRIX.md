# Matrice détaillée de conformité — CDC R13 V2.0

Référence : `CDC_Hackathon_R13_Patrimoine_et_occupation_des_salles_V2.0.pdf`, version du 3 décembre 2026.

**Légende :** `PARTIEL` = une partie existe mais le critère d'acceptation complet n'est pas prouvé ; `À FAIRE` = absent ou incomplet ; `À TESTER` = implémentation repérée, test de réception non exécuté. Aucun élément n'est déclaré `CONFORME` sans test d'acceptation.

## M1 — Référentiel des espaces et inventaire

| ID | État | Vérification / reste à faire |
|---|---|---|
| SA-01 | PARTIEL | Hiérarchie faculté/bâtiment/bloc/étage/local présente dans les écrans de patrimoine. La représentation explicite Université/Rectorat et la propriété RG-01 doivent être complétées. |
| SA-02 | PARTIEL | Fiche salle, type, capacités nominale/maximale, équipements et statut présents ; capacité examen ajoutée à la migration et au formulaire. Vérifier le code unique et la lecture selon RBAC. |
| SA-03 | PARTIEL | Tables `inventory_items` et `inventory_movements` et écran `admin/inventory.php` ajoutés. Import des 300 biens du kit et test d'historique à faire. |
| SA-04 | À TESTER | Recherche multicritère existante. Mesure réelle sous 300 ms sur le jeu de démonstration non exécutée. |
| SA-05 | BONUS PARTIEL | Dépôt de plans par bâtiment présent dans le patrimoine ; plan interactif par étage non réalisé. |
| SA-06 | BONUS PARTIEL | Rapport patrimonial existe ; validation PDF et diagnostic/travaux/budget contre le critère non exécutée. |

## M2 — Attribution des salles

| ID | État | Vérification / reste à faire |
|---|---|---|
| AT-01 | PARTIEL | `academic_semesters`, `room_assignments` et écran `admin/allocations.php` ajoutés. Publication visible dans R2 et filtrage EDT par attribution doivent être raccordés/testés. |
| AT-02 | PARTIEL | `room_assignment_slots` et contrôle des chevauchements ajoutés pour les amphithéâtres. Tests multi-départements et créneaux limites à exécuter. |
| AT-03 | PARTIEL | Copie des attributions et de leurs créneaux disponible ; tests de copie modifiable et sans doublons à exécuter. |
| AT-04 | PARTIEL | Publication, notifications N1 et audit log implémentés ; vérifier tous les changements post-publication et leur notification. |

## M3 — Réservation

| ID | État | Vérification / reste à faire |
|---|---|---|
| RE-01 | PARTIEL | Formulaire et moteur présents ; A1 est bloqué côté serveur. Motifs et usages sont présents ; vérifier toutes les catégories du CDC et le lien aux équipements. |
| RE-02 | PARTIEL | Transaction/verrou, chevauchement, statut maintenance, capacité examen, horaires et calendrier ajoutés. Compatibilité détaillée type d'usage, concurrence réelle MySQL et messages de chaque règle à tester. |
| RE-03 | PARTIEL | Suggestions de salles/créneaux présentes ; jusqu'à trois salles compatibles sont proposées, avec priorité aux salles identifiées comme accessibles via équipement PMR. Le nombre dépend des disponibilités réelles ; validation des horaires et tests d'intégration restent nécessaires. |
| RE-04 | PARTIEL | Arbitrage et priorités hors/en période d'examens ajoutés ; tester tous les usages, déplacements, notifications et arbitrage N2 entre départements. |
| RE-05 | PARTIEL | Demande/confirmation/refus et motif de refus existent. Relance automatique unique après 48 h ajoutée via reservation_reminders et tools/reminders.php ; planificateur et notifications réelles à configurer/tester. |
| RE-06 | PARTIEL | Annulation et libération du créneau implémentées ; test d'intégration à exécuter. |
| RE-07 | BONUS PARTIEL | QR de réservation existe ; scan et validité doivent être testés sur téléphone. |
| RE-08 | BONUS PARTIEL | Structure `reservation_equipment` existe ; réservation atomique d'équipements mobiles non démontrée. |
| RE-09 | BONUS À FAIRE | Remise des clés, états des lieux et location externe non implémentés. |

## M4 — Calendrier d'occupation

| ID | État | Vérification / reste à faire |
|---|---|---|
| CA-01 | PARTIEL | Vues et filtres combinés existent ; bascule sans rechargement et périmètres RBAC à tester. |
| CA-02 | PARTIEL | Polling de mise à jour périodique existe ; ce n'est pas un canal push. Test à deux navigateurs à exécuter. |
| CA-03 | PARTIEL | Couleurs par usage/statut et légende existent ; ajouter/valider la distinction maintenance et soutenance dans toutes les vues. |
| CA-04 | PARTIEL | Déclaration post-réservation `used` / `not_used` par le titulaire, après la fin d’une réservation confirmée, avec contrôle propriétaire et mise à jour conditionnelle. Les statistiques existantes comptent les déclarations ; calcul d’un taux physique fiable, appel R2 et validation terrain restent à faire. |

## M5 — Maintenance

| ID | État | Vérification / reste à faire |
|---|---|---|
| MA-01 | PARTIEL | Ticket, photos, urgence et échéance calculée ajoutés. Liaison de la panne à un bien d'inventaire via le formulaire reste à faire. |
| MA-02 | PARTIEL | Planification, prestataire, devis, affectation d'agent et caractère bloquant disponibles ; qualification complète et permissions par faculté à tester. |
| MA-03 | PARTIEL | Statut, progression, réception et timeline existent ; vérifier le parcours complet déclarant/agent. |
| MA-04 | PARTIEL | Fonction d'escalade niveau 1 et 2 appelée par `tools/reminders.php`. Planificateur Windows/cron, horloge de démonstration et SMTP à configurer/tester. |
| MA-05 | PARTIEL | Détection à la troisième panne en 30 jours ajoutée ; vérifier les dates, doublons d'alerte et routage. |
| MA-06 | PARTIEL | Salle rendue indisponible au démarrage d'une intervention bloquante et alternatives notifiées ; vérifier les séances R2/EDT et tous les titulaires. |
| MA-07 | PARTIEL | Historique et coûts visibles sur la fiche salle ; valider les totaux et l'inclusion des biens d'inventaire. |
| MA-08 | BONUS À FAIRE | QR de déclaration de panne prérempli non implémenté. |
| MA-09 | BONUS PARTIEL | Contrats préventifs, rappels et mock R7 existent ; vérifier le déclenchement réel de la tâche planifiée. |

## M6 — API R2 / R6 / R13

| ID | État | Vérification / reste à faire |
|---|---|---|
| AP-01 | PARTIEL | `GET /api/v1/assigned-rooms.php` retourne les attributions publiées par semestre, avec type, capacités et équipements ; le contrôle de périmètre est appliqué selon le jeton. Reste à valider sur une base MySQL réelle et avec les clients R2/R6. |
| AP-02 | PARTIEL | Endpoint enrichi avec les états `free`, `occupied`, `maintenance`, `closed`, `holiday`, `vacation` et les champs `reason_code`/`reason`. Les règles de calendrier et horaires doivent encore être validées sur des jeux de données réels et avec le client R2. |
| AP-03 | PARTIEL | Création, séries et idempotence existent ; annulation API ajoutée (réservations propres au jeton et à la source R2/R6), journalisée et rejouable. Tests d’intégration MySQL et raccordement réel R2/R6 restent à faire. |
| AP-04 | PARTIEL | File persistante et worker de webhooks signés HMAC pour `room.unavailable` / `room.available`, configurables séparément pour R2/R6 ; migration, HTTPS et reprises bornées ajoutés. Reste à configurer les URLs/secrets, planifier le worker et valider les accusés réels des clients R2/R6.

## M7 — Notifications

| ID | État | Vérification / reste à faire |
|---|---|---|
| N-01 | PARTIEL | Centre in-app et compteur non lus présents ; routage exact de chaque événement du tableau M7 doit être vérifié. |
| N-02 | PARTIEL | File e-mail avec états, tentatives et worker CLI via `mail()` ajoutés (STEP50). Transport SMTP/MTA réel, adresse expéditrice vérifiée et réception de bout en bout restent à configurer et tester. SMS non activé. |

## M8 — Éditions

| ID | État | Vérification / reste à faire |
|---|---|---|
| D-01 | PARTIEL | STEP 47 ajoute une fiche patrimoniale imprimable/PDF et export CSV par salle, avec caractéristiques, données `property_info`, équipements `room_equipment` et historique `maintenance_tickets`. Vérification sur base réelle et validation des champs patrimoniaux restent nécessaires. |
| D-02 | PARTIEL | STEP 48 calcule le taux de réservation approuvée par salle en intersectant les réservations avec les créneaux officiels (pauses exclues), selon `university_schedule_settings` ou les horaires par défaut. CSV/print disponibles. Parité R2 et validation MySQL réelle restent à tester ; ce taux n’est pas une mesure physique de présence. |
| D-03 | PARTIEL | Export CSV et impression/PDF navigateur de l’inventaire mobilier ajoutés (STEP 43) ; validation sur base réelle et qualité des données restantes. |
| D-04 | PARTIEL | Rapport mensuel réservé et CSV/print existent ; taux réel manquant, PDF/CSV final à valider. |
| D-05 | PARTIEL | Écran d’attribution semestrielle et export CSV / impression-PDF ajoutés (STEP 46), avec périmètre faculté N2/ATS et vue globale N3 ; validation DB réelle et intégration des salles centrales hors room_assignments restent à traiter. |

## M9 — Tableaux de bord

| ID | État | Vérification / reste à faire |
|---|---|---|
| TB-01 | PARTIEL | M9 affiche les demandes en attente et distingue les séances déclarées utilisées / non utilisées / inconnues dans le périmètre N1. Le taux horaire réservé/réel et la collecte fiable de l’usage réel restent à valider en intégration. |
| TB-02 | PARTIEL | M9 expose les tickets ouverts, les retards et les coûts finaux enregistrés dans le périmètre autorisé. Le tri complet par urgence, récurrence et analyse de coûts reste à compléter/valider. |
| TB-03 | PARTIEL | Les indicateurs M9 utilisent le faculty_id du compte N2 et restent limités à sa faculté. La ventilation détaillée par salle/département et état patrimonial reste à compléter. |
| TB-04 | PARTIEL | M9 compare les facultés réellement présentes dans la table faculties, sans fabriquer les absentes, et signale si le nombre diffère de 8. Les salles centrales ne sont pas isolées dans le schéma actuel ; comparaison exhaustive et coûts globaux restent à compléter. |

## Workflows et critères non fonctionnels

- W1 : écran de préparation/copie/attribution/publication ajouté ; scénario complet non testé.
- W2 : réservation et arbitrage présents ; relance 48 h et scénarios complets à valider.
- W3 : tickets, échéances et escalades ajoutés ; horloge accélérée et SMTP non validés.
- W4 : série hebdomadaire API présente ; test client R2/R6 à exécuter.
- Démonstration de 12 minutes : non chronométrée.
- Sécurité, performances, concurrence, compatibilité navigateur et responsive : campagne de tests complète non exécutée.


### STEP 49 — mise à jour CA-04
La déclaration post-réservation `used` / `not_used` est désormais disponible au titulaire d’une réservation confirmée après sa date de fin. Cela améliore la collecte, sans constituer une mesure physique automatique ni un raccordement R2.
