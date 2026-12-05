<?php
$root=dirname(__DIR__);
$r13=file_get_contents($root.'/config/r13.php');
$task=file_get_contents($root.'/tools/reminders.php');
$sql=file_get_contents($root.'/database/step39_reservation_reminders.sql');
$checks=[
 'relance après 48 heures'=>strpos($r13,'INTERVAL 48 HOUR')!==false,
 'relance unique par réservation'=>strpos($r13,'reservation_reminders')!==false && strpos($sql,'UNIQUE KEY uq_reservation_reminder')!==false,
 'notification aux gestionnaires du périmètre'=>strpos($r13,'r13_manager_ids')!==false && strpos($r13,'Relance réservation après 48 h')!==false,
 'audit de la relance'=>strpos($r13,"'reminder_48h'")!==false,
 'tâche planifiée appelle la relance'=>strpos($task,'r13_generate_reservation_reminders($pdo)')!==false,
 'priorité aux salles accessibles dans les alternatives'=>strpos($r13,'has_accessible_access DESC')!==false,
];
$fail=0; foreach($checks as $name=>$ok){echo ($ok?'PASS':'FAIL').' '.$name.PHP_EOL;if(!$ok)$fail++;}
exit($fail?1:0);
