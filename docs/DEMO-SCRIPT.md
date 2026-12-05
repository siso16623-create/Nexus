# Script de démo R13 — 7 minutes

**Avant la démo** : réimporter `demo_data.sql`, `demo_accounts.sql`, `upgrade_mvp_m2_m4_m5.sql`, `demo_mvp_data.sql`, puis `demo_r13_finish.sql` le matin même (les dates des réservations sont relatives à `CURDATE()`). Vérifier la connexion internet (QR Code, Leaflet). Éviter les salles DEMO-R001 à R010 (tickets de démo déjà planifiés). `demo_mvp_data.sql` n'est pas rejouable : en cas de doute, recréer la base.

| Temps | Étape | Compte | À montrer |
|---|---|---|---|
| 0:00–0:30 | Problème en deux phrases, page de connexion | — | Sept comptes de démo |
| 0:30–1:30 | Recherche 40 places + vidéoprojecteur + PMR, réservation demain 14:00–16:00 | `DEMO-ENS-001` | Temps de recherche affiché (< 300 ms), statut « demandée » |
| 1:30–2:15 | L'étudiant tente le même créneau | `DEMO-ETU-001` | Refus + au moins 3 alternatives |
| 2:15–3:30 | Examen sur **DEMO-R017**, J+2, 10:00–12:00 (réunion déjà réservée) | `DEMO-ENS-002` (département 2) | Statut « arbitrage », escalade N2 (l'ATS ne peut pas trancher) |
| | Décision d'arbitrage | `DEMO-FAC-001` | Notification du demandeur déplacé + salles alternatives, puis `audit.php` et le journal e-mail/SMS (`outbox.php`) |
| 3:30–4:15 | Deux navigateurs sur `admin/planning.php` ; confirmer dans le premier | `DEMO-ATS-001` | Mise à jour dans le second en moins de 3 s (sondage) |
| 4:15–5:45 | Panne de climatisation avec 2 photos sur **DEMO-R020** (mobile, 360 px) | `DEMO-ETU-001` | Numéro de ticket |
| | Planification : date, prestataire, devis | `DEMO-ATS-001` | Salle en maintenance, réservations impactées + alternatives, timeline côté étudiant |
| 5:45–6:30 | `web/api/client-test.html`, jeton `demo-token-r2-edt` | — | Disponibilité (R020 = maintenance), POST réservation, rejeu idempotent, apparition dans le calendrier |
| 6:30–7:00 | Bonus en 20 s : QR Code, rapport, patrimoine, M9 ; tests de concurrence (8 processus) | — | |

## Questions probables
- **Zéro double réservation sans contrainte d'exclusion ?** MySQL n'en a pas : verrou `SELECT … FOR UPDATE` sur la salle + contrôle de chevauchement dans la même transaction.
- **Temps réel ?** Sondage de version toutes les 3 s, pas de WebSocket.
- **Tickets de démo sur salles disponibles ?** Données d'amorçage : la salle passe en maintenance dès qu'un ticket est planifié via l'interface.
