# Configuration des acteurs après migration

Le CDC R13 V2.0 impose des périmètres par département et par faculté. Après `upgrade_cdc_r13_v2_safe.sql`, les comptes existants conservent leur identifiant et leur mot de passe, mais les responsables doivent être associés à leur périmètre réel.

## Profils

| Profil officiel | `users.role` | Champs à renseigner |
|---|---|---|
| A1 Étudiant | `student` | aucun périmètre de gestion |
| A2 Enseignant | `teacher` | `department_id` selon l'affectation |
| A3 Gestionnaire de salles | `ats` | `ats_function='room_manager'`, `faculty_id` |
| A3 Responsable maintenance | `ats` | `ats_function='maintenance_manager'`, `faculty_id` |
| A3 Agent de maintenance | `ats` | `ats_function='maintenance_agent'`, `faculty_id` |
| N1 Chef de département | `department_head` | `department_id` |
| N2 Faculté | `faculty_head` | `faculty_id` |
| N3 Rectorat | `rectorate` | périmètre global |
| N4 Directeur de laboratoire | `lab_director` | `department_id` du laboratoire |

## Mise à jour des comptes existants

Remplacez les numéros d'inscription et les identifiants numériques par les valeurs réelles de votre base. Vérifiez d'abord les correspondances avec des `SELECT` ; n'exécutez pas les exemples à l'aveugle.

```sql
SELECT id, registration_number, role, department_id, faculty_id, ats_function
FROM users ORDER BY id;

SELECT id, name, faculty_id FROM departments ORDER BY id;
SELECT id, name FROM faculties ORDER BY id;

-- Exemples à adapter après vérification :
-- UPDATE users SET ats_function='room_manager', faculty_id=ID_FACULTE
-- WHERE registration_number='NUMERO_ATS_GESTIONNAIRE';
-- UPDATE users SET ats_function='maintenance_manager', faculty_id=ID_FACULTE
-- WHERE registration_number='NUMERO_RESP_MAINTENANCE';
-- UPDATE users SET ats_function='maintenance_agent', faculty_id=ID_FACULTE
-- WHERE registration_number='NUMERO_AGENT_MAINTENANCE';
-- UPDATE users SET department_id=ID_DEPARTEMENT
-- WHERE registration_number='NUMERO_CHEF_DEPARTEMENT';
-- UPDATE users SET faculty_id=ID_FACULTE
-- WHERE registration_number='NUMERO_N2';
```

Le formulaire `web/admin/users.php` permet désormais de choisir le rôle, la fonction A3, le département et la faculté pour les nouveaux comptes.

## Jeu de démonstration

Sur une base de démonstration jetable uniquement, exécuter `database/demo_actor_compliance.sql` après la migration et le chargement des données de démonstration. Ce script ajoute le deuxième N1 et les deux fonctions A3 maintenance exigées par le CDC. Ne pas l'exécuter sur une base réelle.
