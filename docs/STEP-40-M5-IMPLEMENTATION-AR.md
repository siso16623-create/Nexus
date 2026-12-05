# STEP 40 — M5 Maintenance (phase 3)

## Changements
- Le ticket de panne peut référencer un bien d'inventaire (`inventory_item_id`). Le serveur vérifie que le bien appartient bien au local sélectionné.
- La fiche de ticket affiche le numéro d'inventaire et la désignation du bien associé.
- Le responsable/technicien peut saisir le diagnostic, les pièces utilisées et la résolution ; ces informations sont ajoutées à la timeline.
- La clôture (`closed`) exige une résolution renseignée et force l'avancement à 100 %.
- Lorsqu'un ticket est affecté à un nouvel agent, celui-ci reçoit une notification in-app.
- L'étiquette du module sur la page est corrigée en M5.

## Migration requise
Après sauvegarde de la base, importer `database/step40_maintenance_workflow.sql` dans phpMyAdmin.
Cette migration suppose que `database/upgrade_cdc_r13_v2_safe.sql` a déjà été appliquée (tables `inventory_items` et colonne `maintenance_tickets.inventory_item_id`). Elle ajoute uniquement trois colonnes facultatives et une table de traçabilité de récurrence ; aucune donnée métier existante n'est supprimée.

## Exécution planifiée
Les échéances et escalades déjà présentes continuent d'être exécutées par `php tools/reminders.php`. Configurer le Planificateur de tâches Windows (ou cron) pour lancer la commande régulièrement.

## Limites non revendiquées
- Les pièces utilisées sont enregistrées en texte libre ; le décrément réel d'un stock de pièces détachées n'est pas implémenté.
- Les alertes et escalades doivent être validées avec MySQL et des comptes réels.
- Les notifications sont in-app/outbox ; aucun envoi SMTP/SMS réel n'est garanti.
- La page doit être testée avec les comptes ATS manager, agent, N2 et N3 sur la base migrée.
