# Comptes de démonstration R13

Ces comptes permettent de tester les sept profils (plus un second enseignant, dans un autre département, pour l'arbitrage escaladé). Les cinq premiers couvrent le minimum explicitement demandé dans le CDC ; les deux autres permettent au jury de vérifier N2 et N4.

| Profil | Numéro d'inscription | Mot de passe |
|---|---|---|
| Étudiant (A1) | `DEMO-ETU-001` | `Etudiant@R13-26` |
| Enseignant (A2) | `DEMO-ENS-001` | `Enseignant@R13-26` |
| Personnel ATS (A3) | `DEMO-ATS-001` | `ATS@R13-26` |
| Enseignant 2 (A2, département 2) | `DEMO-ENS-002` | `Enseignant@R13-26` |
| Chef de département (N1) | `DEMO-DEP-001` | `Departement@R13-26` |
| Responsable de faculté (N2) | `DEMO-FAC-001` | `Faculte@R13-26` |
| Rectorat (N3) | `DEMO-REC-001` | `Rectorat@R13-26` |
| Directeur de laboratoire (N4) | `DEMO-LAB-001` | `Laboratoire@R13-26` |

Importer `database/demo_accounts.sql` après avoir créé la table `users` et appliqué les migrations nécessaires. Les mots de passe sont enregistrés sous forme de hash.

**Attention :** ces comptes sont destinés à une démonstration locale. Remplacez les mots de passe avant tout déploiement public.

`DEMO-ENS-002` et les coordonnées fictives (e-mail, téléphone) sont créés par `demo_r13_finish.sql`.


## Comptes supplémentaires exigés par la matrice complète des acteurs

Après migration, sur une base de démonstration uniquement, exécuter `database/demo_actor_compliance.sql`. Ce script ajoute :
- `DEMO-ATS-MGR-001` — Responsable maintenance (A3), mot de passe identique au compte ATS de démonstration.
- `DEMO-ATS-AGT-001` — Agent de maintenance (A3), mot de passe identique au compte ATS de démonstration.
- `DEMO-DEP-002` — Chef de département 2 (N1), mot de passe identique au premier chef de département.

Le script affecte les comptes de démonstration à la première faculté du jeu de données et lie les deux départements à cette faculté. Ne pas exécuter ce script sur une base réelle.
