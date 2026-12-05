# R13 — Implémentation MVP ajoutée

## M2 Réservations
- Formulaire de demande, vérification de salle disponible, capacité maximale et chevauchement.
- Verrouillage de la ligne de salle (`SELECT ... FOR UPDATE`) dans une transaction InnoDB pour sérialiser les demandes concurrentes sur la même salle.
- Statuts `pending`, `approved`, `rejected`, `cancelled`, `arbitration`.
- Hiérarchie de priorité codée : cours réguliers (1), examens (2), événements (3), réunions (4), usage libre (5).
- Demande plus prioritaire sur un créneau existant : passe en arbitrage, sans déplacer automatiquement la réservation existante. La décision humaine est nécessaire.
- Page `web/reservations.php`.

## M3 Calendrier
- Vues mois, semaine et jour.
- Actualisation périodique des événements toutes les 15 secondes (quasi temps réel, pas WebSocket).
- Accès au calendrier pour les profils connectés.

## M4 Maintenance
- Signalement accessible à tout utilisateur connecté, photo JPG/PNG/WEBP jusqu'à 5 Mo, urgence, numéro de ticket.
- Gestion réservée à ATS, Chef de département, Responsable de faculté et Rectorat.
- Timeline horodatée, planification, prestataire, devis, avancement et réception/clôture.
- Passage de la salle en maintenance pendant planification/en cours, puis retour disponible à la clôture.
- Notifications in-app et signalement des réservations à risque.
- Page `web/maintenance.php`.

## M5 API
- `GET /web/api/v1/availability.php`
- `POST /web/api/v1/reservations.php`
- Authentification par Bearer token stocké dans `users.api_token`.
- Clé `Idempotency-Key` exigée pour la création.
- Documentation OpenAPI : `docs/api/openapi.yaml`.
- Guide de test R2/R6 : `docs/api/CLIENT-TEST-R2-R6.md`.

## Installation
1. Importer le schéma et les migrations précédentes du projet si la base n'existe pas.
2. Exécuter `database/upgrade_mvp_m2_m4_m5.sql` une seule fois sur la base existante.
3. Ouvrir `web/reservations.php` et `web/maintenance.php` après connexion.
4. Générer un jeton API selon le guide client de test.

## Limites à valider avant le jury
- Le contrôle transactionnel doit être testé avec deux sessions simultanées sur le serveur MySQL réel.
- L'arbitrage en cas de priorité supérieure est soumis à une décision humaine ; aucune réservation existante n'est déplacée automatiquement.
- La notification e-mail n'est pas configurée ; seules les notifications in-app sont implémentées.
- Le calendrier se rafraîchit toutes les 15 secondes et n'utilise pas WebSocket/SSE.
- Les filtres combinés avancés, les alternatives par équipements, la règle exacte de périmètre organisationnel et la matrice complète par salle restent à finaliser.
- Les modules bonus M6–M9 ne sont pas inclus.
