<?php
// Tâche planifiée quotidienne (cron / Planificateur de tâches Windows) :  php tools/reminders.php
require __DIR__.'/../config/database.php'; require __DIR__.'/../config/r13.php';
$reminders=r13_generate_reminders($pdo,(int)($argv[1]??7));
$reservationReminders=r13_generate_reservation_reminders($pdo);
$escalations=r13_process_maintenance_escalations($pdo);
echo $reminders." rappel(s) de contrat généré(s), ".$reservationReminders." relance(s) réservation 48 h, ".$escalations." escalade(s) maintenance traitée(s)\n";
