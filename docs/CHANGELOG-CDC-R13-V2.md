# Changements — révision CDC R13 V2.0

## Changements appliqués

- Blocage des réservations A1 au niveau du moteur métier, pas seulement dans l'interface.
- Séparation des trois fonctions A3 tout en conservant le rôle officiel `ats`.
- Chargement en session du rôle A3, du département et de la faculté.
- Restriction des réservations, décisions, planning et administration au périmètre département/faculté correspondant.
- Validation des horaires par bâtiment, fermeture vendredi/samedi, délai UI de 24 h à 90 jours et blocage des jours fériés/vacances, sous réserve du chargement du calendrier.
- Priorités différentes hors et pendant les périodes d'examens ; ajout de `soutenance`.
- Capacité en examen distincte et modifiable dans le formulaire salle.
- Ajout du modèle semestriel et d'un écran de préparation, copie, attribution, créneaux partagés d'amphithéâtre et publication.
- Ajout de l'écran d'inventaire mobilier et de l'historique des mouvements.
- Calcul des délais de maintenance, affectation d'agent, intervention bloquante et fonction d'escalade appelée par la tâche planifiée.
- Ajout d'une migration SQL additive et d'un jeu de comptes démo complet séparé de la migration principale.

## Contrôles exécutés dans l'environnement de développement

- Syntaxe PHP : 41 fichiers contrôlés, aucune erreur.
- Syntaxe JavaScript : `node --check` sur tous les fichiers, aucune erreur.
- Tests statiques R13 V2 : 8 contrôles réussis.
- Syntaxe YAML OpenAPI : chargement YAML réussi.

## Contrôles non exécutés

Le pilote PDO MySQL n'est pas installé dans l'environnement de préparation (`PDOException: could not find driver`) et aucun serveur MySQL/XAMPP de l'utilisateur n'est accessible. La migration SQL n'a donc pas été exécutée ; les tests d'intégration DB, concurrence, SMTP et navigateur restent à exécuter sur XAMPP après sauvegarde.

## Exigences restant à terminer / prouver

- Grille Ramadan par département.
- Vérification complète des compatibilités de type d'usage et des alternatives selon l'accessibilité.
- Validation des créneaux d'amphithéâtre partagés dans tous les cas limites.
- Déclaration et calcul de l'occupation réelle RG-11 à partir des ouvertures d'appel R2.
- Arbitrage N2 avec motif et toutes les règles de priorité en période d'examens, sur tests d'intégration.
- Réponse AP-01 à AP-04 complète, notamment webhook sortant AP-04.
- SMTP de test réellement configuré et routage exhaustif M7.
- Les cinq éditions D-01 à D-05, avec export PDF/CSV vérifié.
- Les quatre tableaux de bord M9 et cohérence des agrégats entre facultés.
- Scénario officiel W1–W4 chronométré en moins de 12 minutes.


## Correctifs de livraison et sécurité de migration
- Ajout du guide `INSTALL-XAMPP-EXISTING-DB-AR.md` et du préflight SQL strictement en lecture seule.
- Migration rendue plus tolérante aux exécutions partielles : chaque colonne et l’index d’échéance de maintenance sont ajoutés indépendamment.
- La migration ne réécrit plus les rangs de priorité historiques des réservations existantes.
- Le statut de conformité reste partiel tant que les critères marqués PARTIEL / À FAIRE / À TESTER dans la matrice n’ont pas passé leurs tests d’acceptation.


## STEP 39 — M3 réservation
- Ajout d'une relance unique après 48 h pour les demandes encore `pending` ou `arbitration`.
- La tâche `tools/reminders.php` exécute désormais aussi cette relance.
- Les salles alternatives sont classées avec priorité aux salles disposant d'un équipement identifié PMR/accessible.
- Migration additive : `database/step39_reservation_reminders.sql`.
- Test statique : `tests/static_m3_reservation.php`.


## STEP 47 — M8 D-01
- Ajout de `web/room_dossier.php` : fiche patrimoniale détaillée par salle, inventaire des équipements, historique des interventions, export CSV et impression PDF.
- Ajout du lien depuis la fiche salle et contrôle de périmètre N1/N2.
- Ajout de `tests/static_m8_room_dossier.php` (10/10 contrôles statiques).
