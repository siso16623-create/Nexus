# Audit de conformité — CDC Hackathon R13 V2.0

**Version de référence :** `CDC_Hackathon_R13_Patrimoine_et_occupation_des_salles_V2.0.pdf` (3 décembre 2026).

Ce document remplace les affirmations antérieures non vérifiées. La présence d’un écran ou d’une table ne prouve pas à elle seule qu’un critère d’acceptation est satisfait.

## État de vérification

| Domaine | État | Observation vérifiée dans le code source |
|---|---|---|
| Acteurs / RBAC | PARTIEL — phase 1 corrigée | Le modèle initial avait un seul rôle `ats` sans fonction et autorisait A1 à réserver. La fonction A3 est maintenant séparée en gestionnaire de salles, responsable maintenance et agent de maintenance. A1 est bloqué côté serveur. La validation des périmètres N1/N2/N3 nécessite encore une campagne de tests complète. |
| M1 Référentiel / inventaire | PARTIEL — écrans de base ajoutés | Facultés, bâtiments, salles et équipements existent. Migration V2 ajoutant capacité examen, biens d’inventaire et historique des déplacements ; écran `admin/inventory.php` ajouté. Le contrôle des 300 biens du kit et la conformité complète de la hiérarchie restent à démontrer. |
| M2 Attribution par semestre | PARTIEL — écran MVP ajouté | Tables `academic_semesters`, `room_assignments`, `room_assignment_slots` et écran `admin/allocations.php` pour préparer, copier, attribuer, partager les créneaux et publier. La validation des collisions complexes et le scénario complet W1 restent à tester sur MySQL. |
| M3 Réservation | PARTIEL | Le moteur gère demandes, conflits, alternatives et arbitrage. Les règles de délai, ouverture/calendrier et priorité selon période d’examens sont maintenant traitées dans le code, sous réserve d’appliquer la migration et de valider les scénarios MySQL. |
| M4 Occupation réelle | À TESTER / PARTIEL | Le planning existe, mais le critère RG-11 doit être vérifié contre les ouvertures d’appel R2 et les déclarations post-réservation. |
| M5 Maintenance | PARTIEL — phase 3 renforcée | Tickets désormais liés à un bien d’inventaire (si identifié), saisie du diagnostic, des pièces utilisées et de la résolution, clôture conditionnée à une résolution, notification de l’agent lors de l’affectation. Les échéances et escalades planifiées de niveau 1/2 restent dépendantes de la tâche `tools/reminders.php`. Les tests MySQL, le suivi des stocks de pièces et les alertes de récurrence sur données réelles restent à valider. |
| M6 API R2/R6 | PARTIEL | Endpoints de disponibilité et réservation présents. La couverture AP-01 à AP-04 et l’interopérabilité avec les clients de test doivent être démontrées. |
| M7 Notifications | PARTIEL | Notifications in-app et outbox présentes. Le SMTP de test doit être configuré et vérifié ; aucun SMS réel n’est envoyé. |
| M8 Éditions | PARTIEL | Rapports et exports présents, mais les cinq livrables D-01 à D-05 doivent être contrôlés contre les critères exacts. |
| M9 Tableaux de bord | PARTIEL | Le tableau de bord global existe. Les quatre vues et leurs périmètres doivent être vérifiés séparément. |

## Phase 1 — changements appliqués au code

- A1 (Étudiant) ne peut plus soumettre de réservation, y compris en appel direct du moteur métier.
- Les comptes A3 conservent le rôle officiel `ats` et portent une fonction distincte `room_manager`, `maintenance_manager` ou `maintenance_agent`.
- Le formulaire de création de compte permet de choisir la fonction A3.
- La connexion charge la fonction A3 dans la session.
- La décision des réservations N1 ne s’applique plus aux salles sans département attribué.
- Les réservations UI restent en attente d’une validation de gestionnaire ; l’approbation automatique est réservée aux flux API intégrés.
- Ajout des écrans `web/admin/allocations.php` (M2) et `web/admin/inventory.php` (M1).
- Calcul des échéances maintenance et escalades automatiques de niveau 1 et 2 via la tâche planifiée.
- Les rangs de priorité distinguent `soutenance` et l’ordre change en période d’examens.
- Les contrôles de réservation ajoutent les délais RG-10, les jours ouvrés et les horaires par bâtiment, ainsi que le blocage des jours fériés/vacances sauf dérogation N2.

## Migration de base de données

Appliquer `database/upgrade_cdc_r13_v2_safe.sql` après sauvegarde. La migration est conçue pour ajouter les colonnes/tables manquantes sans supprimer les données existantes. Elle ne doit pas être lancée sur une base de production sans sauvegarde préalable.

## Vérifications non exécutées dans cet environnement

Aucune connexion au serveur MySQL/XAMPP local de l’utilisateur n’est disponible ici. Par conséquent, les migrations SQL, tests d’intégration réels, SMTP, concurrence HTTP et scénario de démonstration ne sont pas déclarés réussis. Exécuter `php tests/run.php` après migration, puis suivre `docs/FINAL-VALIDATION-CHECKLIST.md`.
