# UBMA Smart Rooms — Dossier de remise au comité

**Version remise : STEP 41 — candidat de démonstration**  
**Projet :** Digital Management and Geolocation of University Rooms  
**Établissement :** Université Badji Mokhtar – Annaba

## 1. Présentation

UBMA Smart Rooms est une plateforme web de centralisation et de consultation du patrimoine des salles universitaires. Elle associe une carte interactive, la recherche des bâtiments et salles, des fiches descriptives, la gestion des profils et des périmètres d'accès, ainsi que des modules de réservation, maintenance, notifications et API en cours de validation.

## 2. Parcours conseillé pour la démonstration

1. Ouvrir la page d'accueil et présenter la carte interactive.
2. Rechercher un bâtiment ou une salle et ouvrir sa fiche.
3. Montrer les informations de capacité, type, équipements et disponibilité.
4. Se connecter avec les profils de démonstration et montrer les différences de menus et de périmètres.
5. Présenter le calendrier et le module de réservation.
6. Présenter un ticket de maintenance et sa timeline.
7. Présenter les endpoints documentés et la matrice de conformité CDC.

Les comptes et mots de passe de démonstration sont listés dans `docs/DEMO-ACCOUNTS.md`. Ils sont fictifs et réservés à une instance locale isolée.

## 3. Installation locale

### Installation neuve de démonstration

Suivre les instructions de `README.md` et les scripts SQL dans l'ordre indiqué. Utiliser uniquement une base de démonstration neuve. Les scripts `demo_*.sql` contiennent des données fictives.

### Base déjà existante

Lire impérativement `docs/INSTALL-XAMPP-EXISTING-DB-AR.md`. Faire une sauvegarde complète avant toute migration. Ne jamais importer `schema.sql` ni les scripts `demo_*.sql` dans une base universitaire existante.

Démarrage Docker :

```bash
docker compose up --build
```

Puis ouvrir `http://localhost:8080`.

## 4. État de validation technique de cette archive

Contrôles exécutés dans l'environnement de préparation :

- Syntaxe PHP : tous les fichiers PHP parcourus par `php -l` ne présentent pas d'erreur de syntaxe.
- `tests/static_m6_api.php` : 9/9 contrôles.
- `tests/static_m5_workflow.php` : 8/8 contrôles.
- `tests/static_m3_reservation.php` : 6/6 contrôles.
- `tests/static_m9_rbac.php` : 11/11 contrôles.
- `tests/static_r13_v2.php` : 8/8 contrôles.

Ces contrôles sont des tests statiques. Ils ne remplacent pas une recette avec MySQL réel, un test navigateur sur le poste du comité, ni une intégration effective aux systèmes R2/R6.

## 5. Limites connues à déclarer au comité

Consulter la matrice complète `docs/CDC-R13-V2-COMPLIANCE-MATRIX.md` et l'audit `docs/R13-CDC-COVERAGE-AUDIT.md`. Les éléments ne sont pas tous conformes : plusieurs exigences sont marquées PARTIEL, À TESTER ou À FAIRE.

En particulier :
- M6 AP-01 et AP-02 sont implémentés partiellement et nécessitent validation sur MySQL réel et avec les consommateurs R2/R6.
- M6 AP-03 nécessite le raccordement/test de l'annulation API avec le client R6.
- M6 AP-04 (webhook sortant d'indisponibilité) est indiqué À FAIRE dans la matrice.
- Les notifications e-mail réelles nécessitent une configuration SMTP ; l'outbox seule ne prouve pas une livraison.
- Les données DEMO sont fictives ; les coordonnées et informations de patrimoine doivent être confirmées par l'université.

Ne pas présenter ces points comme des fonctions validées ou conformes tant que les tests d'acceptation correspondants ne sont pas réalisés.

## 6. Fichiers utiles au jury

- `README.md` — description et installation.
- `docs/CDC-R13-V2-COMPLIANCE-MATRIX.md` — état exigence par exigence.
- `docs/R13-CDC-COVERAGE-AUDIT.md` — audit de couverture.
- `docs/DEMO-ACCOUNTS.md` — comptes de démonstration.
- `docs/api/openapi.yaml` — contrat API documenté.
- `docs/api/CLIENT-TEST-R2-R6.md` — guide de test d'intégration.

**Statut de remise :** version de démonstration technique STEP 41, non déclarée comme conformité totale au CDC.


## STEP 42 — M9 dashboard (ajout)
- Les tableaux M9 distinguent les réservations en attente, l'usage déclaré (utilisé / non utilisé / inconnu) et les indicateurs de maintenance.
- Le périmètre N1/N2/A3 est appliqué aux requêtes de statistiques.
- La vue N3 compare les facultés présentes dans la base ; elle avertit si leur nombre n'est pas exactement huit.
- Les salles centrales du Rectorat ne sont pas identifiées séparément par le schéma actuel : aucun chiffre n'est inventé.
- Test statique M9 : `php tests/static_m9_dashboard.php` (8 contrôles).
- Ces ajouts restent à tester sur une base MySQL réelle et dans le navigateur.
