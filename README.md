# Important — base XAMPP déjà existante

Si `ubma_smart_rooms` existe déjà, **ne suivez pas l'ordre d'installation initiale** ci-dessous. Suivez exclusivement [`docs/INSTALL-XAMPP-EXISTING-DB-AR.md`](docs/INSTALL-XAMPP-EXISTING-DB-AR.md) : sauvegarde → préflight en lecture seule → migration contrôlée → vérification. Ne réimportez jamais `schema.sql` ou les scripts `demo_*.sql` dans votre base réelle.

# UBMA Smart Rooms
### Digital Management and Geolocation of University Rooms
**Université Badji Mokhtar – Annaba (UBMA)**

## 1. Présentation générale du projet

UBMA Smart Rooms est une plateforme numérique destinée à la modernisation de la gestion et à la valorisation du patrimoine immobilier universitaire, notamment les salles pédagogiques de l'Université Badji Mokhtar – Annaba.

Le projet vise à centraliser les informations relatives aux facultés, bâtiments, départements et salles dans une base de données unique, afin de faciliter leur consultation, leur organisation et leur suivi.

À travers une interface web interactive, la plateforme permet de visualiser les bâtiments universitaires sur une carte géographique, de rechercher rapidement les salles depuis la barre intégrée à la carte et de consulter leurs informations principales, notamment leur capacité, leur type et leur état de disponibilité.

## 2. Problématique

La gestion des salles universitaires peut rencontrer plusieurs difficultés :

- La dispersion des informations concernant les salles et les bâtiments.
- La difficulté de localiser rapidement une salle dans le campus.
- Le manque de centralisation des données.
- La difficulté de suivre l'état des salles et leur disponibilité.
- La nécessité d'améliorer l'organisation et la gestion du patrimoine universitaire.

## 3. Solution proposée

Pour répondre à ces difficultés, nous proposons UBMA Smart Rooms, une plateforme qui permet de :

- Centraliser les informations des salles et des bâtiments.
- Localiser géographiquement les bâtiments sur une carte interactive.
- Rechercher des salles directement depuis la barre de recherche intégrée à la carte.
- Consulter la capacité, le type et l'état des salles.
- Visualiser des statistiques pour faciliter le suivi et la prise de décision.
- Faciliter l'administration et la mise à jour des informations.

## 4. Objectifs du projet

- Numériser le patrimoine des salles universitaires.
- Améliorer l'accès aux informations.
- Faciliter la localisation des infrastructures.
- Optimiser la gestion et l'exploitation des salles.
- Fournir un outil d'aide à la décision pour l'administration universitaire.

## 5. État actuel et perspectives

### Fonctionnalités en cours de développement

- Interface web de présentation.
- Gestion des données des facultés, bâtiments et salles.
- Base de données MySQL.
- Carte interactive avec Leaflet et OpenStreetMap.
- Recherche dynamique intégrée à la carte interactive.
- Tableau de bord et statistiques.
- Interface d'administration.

### Perspectives d'évolution

Dans les prochaines étapes, nous envisageons de développer davantage la plateforme à travers :

- L'intégration de données officielles et vérifiées sur les bâtiments et les salles.
- L'amélioration de la gestion des équipements.
- L'ajout de fonctionnalités avancées de filtrage et de recherche.
- Le développement d'un système de réservation des salles.
- L'intégration éventuelle d'une application mobile.
- L'amélioration des fonctionnalités de suivi et de gestion des infrastructures.

**Notre vision :** construire une solution numérique évolutive qui contribue à la transformation digitale de l'Université Badji Mokhtar – Annaba et à une meilleure valorisation de son patrimoine universitaire.

## 6. Technologies utilisées

- PHP
- MySQL
- HTML5 / CSS3
- JavaScript
- Bootstrap
- Leaflet
- OpenStreetMap
- Chart.js
- XAMPP



## Améliorations de l'interface

- La sélection d'un bâtiment sur la carte ouvre désormais un panneau latéral détaillé.
- Le panneau présente les indicateurs du bâtiment, l'état des salles, la capacité nominale et la liste des salles.
- Chaque salle ouvre une fiche détaillée avec son département, ses capacités, sa description et ses équipements enregistrés.
- La page d'administration propose une recherche instantanée et un filtre par état.
- Les pages statistiques et profil utilisent une présentation harmonisée.

### Données et limites

Les indicateurs sont calculés à partir des enregistrements présents dans MySQL. Les coordonnées cartographiques doivent être vérifiées par l'établissement. Les fonctions de modification du profil, de création/modification/suppression des salles et de réservation ne sont pas présentées comme disponibles dans cette version.


## Connexion et gestion des comptes

- Connexion : `http://localhost/UBMA-Smart-Rooms/web/login.php`
- Les utilisateurs se connectent avec leur **numéro d'inscription individuel** et leur mot de passe personnel.
- Après connexion avec le profil **Rectorat**, ouvrir **Comptes utilisateurs** pour créer un compte individuel et lui attribuer son rôle. Aucun mot de passe commun n'est utilisé. Les seuls rôles disponibles sont Étudiant, Enseignant, Personnel ATS, Chef de département, Responsable de faculté, Rectorat et Directeur de laboratoire. Aucun rôle `admin` n'existe.

Pour une base existante, sauvegarder d'abord la base puis exécuter une seule fois `database/upgrade_registration_number.sql` après la migration des rôles. Les numéros existants sont conservés à partir des anciens noms d'utilisateur.

## Nouvelles fonctions — blocs et planning (mise à niveau)

Avant d'utiliser les écrans **Gestion des blocs** et **Planning des salles**, importer une seule fois le script `database/upgrade_blocks_planning.sql` dans phpMyAdmin, après avoir sélectionné la base `ubma_smart_rooms`. Cette migration ajoute les champs d'adresse, nombre d'étages et description aux bâtiments, puis crée la table `reservations`. Elle ne supprime aucune salle ni aucun bâtiment.

- Connexion : l'icône œil affiche/masque le mot de passe sur les deux écrans de connexion.
- Gestion des blocs : `web/admin/blocks.php`. La position GPS peut être choisie par clic sur la carte Leaflet ou saisie en latitude/longitude. Les champs comprennent faculté, code, nom, adresse, nombre d'étages et description.
- Planning : `web/admin/planning.php`. Les vues mois, semaine, jour et liste sont disponibles. Cliquer sur une date ou sélectionner une plage ouvre le formulaire de réservation. Un contrôle serveur refuse les chevauchements pour une même salle.
- Les réservations sont stockées dans `reservations`; le calendrier affiche les réservations `pending` et `approved`.


## Mise à jour Planning en consultation seule

Après avoir appliqué `database/upgrade_blocks_planning.sql` (mise à niveau des blocs et réservations), exécutez une seule fois `database/upgrade_planning_display.sql` dans phpMyAdmin sur la base `ubma_smart_rooms`. Cette migration ajoute les champs pédagogiques affichés dans le calendrier : enseignant, matière, type de séance (Cours/TD/TP), spécialité, niveau, faculté, département et groupe.

La page `web/admin/planning.php` est désormais en lecture seule : elle affiche les réservations en vues Mois et Semaine et ouvre leur fiche détaillée au clic. Elle ne permet plus de créer une réservation. Les anciennes réservations réutilisent `requester` comme enseignant et `title` comme matière ; les autres informations restent affichées comme non renseignées tant qu'elles ne sont pas ajoutées aux données.

Sur la carte d'accueil, le bouton `+` ouvre un choix entre `Ajouter une salle` et `Ajouter un bloc`.


### Icône du site (favicon)
Une icône SVG UBMA Smart Rooms est disponible dans `web/assets/img/favicon.svg` et liée aux pages web, y compris les pages d’administration. Si le navigateur conserve l’ancienne icône, effectuez un rechargement forcé ou videz le cache.


## Accès selon le rôle utilisateur

La connexion web utilise un identifiant et un mot de passe uniques. Les rôles disponibles sont `student`, `teacher`, `ats`, `department_head`, `faculty_head`, `rectorate` et `lab_director`, . Pour une base déjà installée, sauvegardez-la puis exécutez `database/upgrade_role_based_access.sql`. Consultez `docs/ROLE-BASED-ACCESS.md` pour les détails.


## Conformité au CDC Hackathon R13 — état vérifié

Les sept profils officiels sont A1 Étudiant, A2 Enseignant, A3 Personnel ATS, N1 Chef de département, N2 Responsable de faculté, N3 Rectorat et N4 Directeur de laboratoire. Aucun profil `admin` n'est utilisé. Le nom de dossier `web/admin/` est uniquement un chemin technique historique.

**Attention :** la version actuelle reste un prototype partiel. Le planning existant est en lecture seule ; le workflow complet de réservation avec arbitrage/priorités, le module de tickets de maintenance et l'API R2/R6 ne sont pas encore livrés. Consultez `docs/R13-CDC-COVERAGE-AUDIT.md` avant la démonstration afin de ne pas présenter ces fonctions comme achevées.

## R13 MVP — Réservations, maintenance et API

Après l'installation initiale, exécuter dans phpMyAdmin (dans cet ordre) :

1. `database/upgrade_mvp_m2_m4_m5.sql` (une seule fois)
2. Pour une base de démonstration neuve : `database/demo_data.sql`, `database/demo_accounts.sql`, puis `database/demo_mvp_data.sql`.

Pages ajoutées :
- `web/reservations.php` — demandes, contrôle de conflit, priorités et arbitrage.
- `web/maintenance.php` — signalement, photo, tickets, planification et timeline.
- `web/notifications.php` — notifications in-app.
- `web/admin/planning.php` — calendrier jour/semaine/mois avec rafraîchissement toutes les 15 secondes.

API versionnée : `web/api/v1/availability.php` et `web/api/v1/reservations.php`. Voir `docs/api/openapi.yaml` et `docs/api/CLIENT-TEST-R2-R6.md`.

**Attention :** les données `DEMO-*` sont fictives. L'installation SQL et les scénarios de concurrence doivent être testés sur votre version MySQL/XAMPP avant la démonstration.


## Correctifs interface (décembre 2026)
- Déconnexion centralisée : suppression de la session et du cookie, redirection HTTP 303 vers la connexion, désactivation du cache des pages protégées.
- Menu latéral : défilement vertical tactile/clavier lorsque les liens dépassent la hauteur de l'écran ; le lien Déconnexion reste accessible en bas du panneau.

## Premium UI refresh

The web interface now includes a presentation-only premium theme in `web/assets/css/premium-theme.css` and non-invasive motion support in `web/assets/js/premium-motion.js`. These assets are loaded by the existing HTML pages after their page-specific styles. The refresh adds a midnight-blue/cyan/violet visual identity, animated gradients and orbital accents, refined cards/forms/tables, hover/focus feedback, and reduced-motion support. Existing PHP processing, URLs, form fields, and JavaScript workflows were intentionally left in place; visual/browser regression testing is still required on the target XAMPP installation.

## Visual refresh v2
- Rebuilt the Notifications page as a dedicated notification centre with unread/read counters, search, filters, mark-one-read and mark-all-read actions.
- Added clearer notification categories, responsive layout, motion effects and a safer allow-list for notification destinations.
- Updated the shared visual layer with stronger button states, focus feedback, hover lift, staggered entrance animations and reduced-motion support.
- Existing PHP workflows, routes, forms and role checks were retained; runtime behavior still needs validation against the local MySQL database and browser.


## Démarrage rapide (Docker)
```bash
docker compose up --build      # puis http://localhost:8080
```
Comptes de démo : voir `docs/DEMO-ACCOUNTS.md`. Jetons API de démo : `demo-token-r2-edt` (R2) et `demo-token-r6-events` (R6) ; client de test : `http://localhost:8080/api/client-test.html`.
Installation manuelle (XAMPP) : importer dans cet ordre `schema.sql`, `users.sql`, `upgrade_blocks_planning.sql`, `upgrade_planning_display.sql`, `upgrade_mvp_m2_m4_m5.sql`, `upgrade_r13_complete.sql`, `upgrade_r13_m8_ma06.sql`, `upgrade_r13_m9.sql`, `upgrade_r13_outbox_photos.sql`, `demo_data.sql`, `demo_accounts.sql`, `demo_mvp_data.sql`, `demo_r13_finish.sql`.
État de conformité détaillé : `docs/R13-CDC-COVERAGE-AUDIT.md`.

## Tests automatisés
```bash
php tests/run.php                                   # règles métier + concurrence (8 processus simultanés)
BASE_URL=http://localhost:8080 php tests/run.php    # ajoute les tests HTTP de l'API (401, multi-salles, idempotence, 409)
docker compose exec web php tests/run.php           # depuis Docker
```
Couvre : capacité, équipements, maintenance, passé, chevauchement (total/partiel/adjacent), alternatives ≥ 3, priorités et arbitrage, escalade N2, refus avec motif, annulation et droits, notifications, journal d'audit, mock R7 et **un seul gagnant sur 8 requêtes simultanées**. Les données de test (`TEST-R13-*`) sont supprimées à la fin.

## Rappels des contrats préventifs (M9)
Les rappels sont générés à l'ouverture de `contracts.php` et par la tâche planifiée `php tools/reminders.php` (cron quotidien, ou Planificateur de tâches Windows). Un seul rappel par contrat et par échéance.

## Langues (FR / AR / EN)

Le sélecteur de langue est intégré aux pages PHP utilisant `config/auth.php`. La langue choisie est conservée dans la session (`?lang=fr|ar|en`). La couche centrale est `config/i18n.php` et son dictionnaire `config/i18n-dictionary.php` : utilisez `ubma_t('key')` pour les nouveaux libellés PHP et `ubma_content_label($value)` pour afficher les statuts métier sans modifier les valeurs stockées en base.

Le sens RTL est activé pour l'arabe au niveau du document et des styles communs. Le dictionnaire JavaScript (`web/assets/js/language-switcher.js`) traduit les libellés statiques et les éléments ajoutés dynamiquement qui figurent dans sa table. Les valeurs libres saisies par les utilisateurs et les textes arbitraires déjà enregistrés en base ne sont volontairement pas traduits automatiquement : ils doivent être associés à une clé de traduction ou à une valeur localisée explicite. Les textes non encore présents dans le dictionnaire restent en français. Les traductions automatiques externes ne sont pas utilisées.


## Mise à niveau CDC R13 V2.0 (base existante)

Avant de mettre à niveau une base déjà utilisée, exportez `ubma_smart_rooms` depuis phpMyAdmin (onglet **Exporter**, format SQL). Ensuite, sélectionnez la base existante et importez **une seule fois** `database/upgrade_cdc_r13_v2_safe.sql`. Cette migration est additive : elle ne supprime ni table ni enregistrement. Ne réimportez pas `schema.sql`, `demo_data.sql` ou `demo_accounts.sql` sur une base déjà remplie.

La migration ajoute les fonctions A3, le périmètre faculté des comptes, la capacité d'examen, les fondations de l'attribution semestrielle, l'inventaire mobilier avec historique, le calendrier universitaire et les horaires d'ouverture. Les comptes existants A3 sont initialisés comme `room_manager` ; le Rectorat doit ensuite affecter la bonne fonction A3 et le bon périmètre faculté depuis les comptes ou par mise à jour SQL contrôlée.

**Important :** la migration fournit les structures de données, mais les écrans complets d'attribution semestrielle et de mouvement d'inventaire restent à finaliser. Le statut global du CDC est donc encore **partiel**, voir `docs/R13-CDC-COVERAGE-AUDIT.md`.


### Écrans ajoutés dans la révision CDC V2.0

- `web/admin/allocations.php` : préparation, copie, attribution par département, créneaux hebdomadaires partagés pour les amphithéâtres et publication semestrielle.
- `web/admin/inventory.php` : création des biens mobiliers, affectation à un local et journal des déplacements.
- `database/demo_actor_compliance.sql` : comptes de démonstration A3 supplémentaires et second N1 ; script facultatif réservé à une base de démonstration.

Après migration, exécuter `php tests/static_r13_v2.php` pour les contrôles sans base. Les tests intégrés `php tests/run.php` nécessitent MySQL et les données de démonstration.


## STEP 39 — M3 réservation (relance 48 h et alternatives accessibles)

1. Importer une seule fois `database/step39_reservation_reminders.sql` dans phpMyAdmin, après avoir sélectionné la base `ubma_smart_rooms`. Cette migration ajoute uniquement la table `reservation_reminders` ; elle ne modifie aucune réservation existante.
2. Configurer le Planificateur de tâches Windows (ou cron) pour exécuter quotidiennement `php tools/reminders.php` depuis le dossier du projet. La tâche traite les relances de réservation en attente depuis au moins 48 h, les rappels de contrats et les escalades de maintenance.
3. Les relances sont envoyées une seule fois par demande aux gestionnaires du périmètre de la salle et consignées dans `audit_log`. Elles apparaissent dans le centre de notifications interne ; aucun email/SMS réel n'est envoyé sans fournisseur configuré.
4. Les salles alternatives classent en premier les salles disposant d'un équipement identifié PMR/accessible. La disponibilité réelle dépend des données d'inventaire.
5. Vérification statique : `php tests/static_m3_reservation.php`.


### STEP 41 — M6 API (AP-01 / AP-02)
- Nouvel endpoint `web/api/v1/assigned-rooms.php` : attributions publiées par semestre, capacités, type et équipements ; filtre de département soumis au périmètre du jeton.
- `availability.php` distingue maintenant occupation, maintenance, fermeture horaire, jour férié et vacances, avec `reason_code` et `reason`.
- Documentation OpenAPI et guide client R2/R6 mis à jour.
- AP-03 : annulation API ajoutée en STEP 44 ; intégration réelle R2/R6 à valider. AP-04 : webhooks sortants signés et file de livraison ajoutés en STEP 45 ; configuration et tests clients réels requis.
- Appliquer aucune migration pour cette étape : elle réutilise les tables existantes `academic_semesters`, `room_assignments`, `room_assignment_slots`, `room_equipment` et `university_calendar_events`.


## STEP 42 — M9 dashboard
Le tableau de bord expose les demandes en attente, l'usage déclaré des séances et les tickets de maintenance dans le périmètre RBAC. La vue Rectorat compare les facultés réellement présentes dans `faculties` et signale toute différence avec les huit attendues. Les salles centrales ne sont pas comptabilisées séparément faute d'identifiant dédié dans le schéma actuel. Exécuter `php tests/static_m9_dashboard.php`. Validation MySQL/navigateur encore requise.


### STEP 45 — M6 AP-04 Webhooks sortants
- Appliquer `database/step45_webhook_outbox.sql` une seule fois après sauvegarde de la base.
- Configurer côté serveur `R13_WEBHOOK_R2_URL`, `R13_WEBHOOK_R2_SECRET`, `R13_WEBHOOK_R6_URL`, `R13_WEBHOOK_R6_SECRET`. Les URL doivent être HTTPS ; les secrets restent dans l'environnement serveur.
- Planifier `php tools/webhooks.php --limit=50` chaque minute (PHP CLI + cURL requis). Le worker expédie les événements en attente, signe le corps HMAC-SHA256, puis retente les échecs au plus six fois.
- Les événements sont émis lorsqu'une salle passe en maintenance bloquante (`room.unavailable`) ou redevient disponible après levée de la dernière intervention bloquante (`room.available`).
- Vérification statique : `php tests/static_m6_webhooks.php`. Les tests réels nécessitent endpoints HTTPS R2/R6 et configuration d'environnement.

## STEP 46 — M8 D-05 export des attributions semestrielles
- Page `web/admin/allocations_export.php` : export CSV UTF-8 et impression navigateur (enregistrement PDF).
- Données issues de `academic_semesters`, `room_assignments`, `rooms`, `buildings`, `faculties`, `departments` et `room_assignment_slots`.
- Respect du périmètre : N2 et ATS gestionnaire de salles limités à leur faculté ; N3 voit les attributions rattachées aux facultés.
- Lien ajouté dans l’écran `web/admin/allocations.php`.
- Les salles centrales du rectorat non représentées dans `room_assignments` ne sont pas artificiellement ajoutées ; elles restent hors de cet export jusqu’à modélisation dédiée.
- Test statique : `php tests/static_m8_allocations_export.php`.
- À valider sur MySQL réel avant mise en production.

## STEP 48 — M8 D-02 : taux de réservation selon les créneaux officiels

Le rapport mensuel `web/report.php` calcule désormais les minutes réservées uniquement dans les créneaux de cours du planning universitaire. Les pauses et les réservations en dehors des créneaux de cours sont exclues. Les horaires sont lus depuis `university_schedule_settings` lorsque la migration STEP 15 est présente ; sinon, l'écran utilise les six créneaux de cours par défaut (08:00–12:30 et 13:00–17:30). Les jours comptabilisés sont du lundi au samedi.

Le taux présenté est un **taux de réservation approuvée**, pas une mesure de présence physique. La parité avec le calcul R2, le fuseau horaire, les exceptions de calendrier et les données réelles restent à valider en intégration.

Test statique : `php tests/static_m8_occupancy.php`.

## STEP 49 — M4 CA-04 : déclaration d'utilisation réelle

Après la fin d'une réservation confirmée, son titulaire peut déclarer si la salle a été utilisée (`used`) ou non (`not_used`). La déclaration est protégée par le jeton CSRF, vérifie le propriétaire, le statut, la date de fin et l'état `unknown` pour empêcher une seconde déclaration. Les statistiques M9 existantes comptabilisent déjà les valeurs déclarées.

Limites : cette déclaration reste une information fournie par l'utilisateur, pas une mesure physique automatique. Le raccordement d'un événement R2, les contrôles sur site et un indicateur d'occupation physique validé restent nécessaires. La colonne `reservations.actual_usage` doit être présente via `database/upgrade_cdc_r13_v2_safe.sql` (ou le schéma/migration équivalent déjà appliqué).

## STEP 50 — M7 N-02 (email outbox delivery)

- Apply `database/step50_email_delivery.sql` after the existing outbox migration.
- Configure a real mail transport in the PHP host (`php.ini` / MTA / hosting SMTP relay) and set `R13_MAIL_FROM` to a verified sender address.
- Ensure `users.email` contains real recipient addresses. Fake `@demo.ubma.local` recipients are no longer generated.
- Schedule `php tools/email_outbox.php --limit=50` every minute (Cron / Windows Task Scheduler).
- The worker is CLI-only, validates sender/recipient addresses, records delivery state, and retries up to six times with backoff.
- This uses PHP `mail()` and the server's configured mail transport; it does not implement SMTP authentication/TLS itself. A real delivery test requires valid SMTP/MTA configuration and an authorized test mailbox. SMS remains out of scope.
