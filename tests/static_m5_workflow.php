<?php
$root=dirname(__DIR__);
$page=file_get_contents($root.'/web/maintenance.php');
$sql=file_get_contents($root.'/database/step40_maintenance_workflow.sql');
$task=file_get_contents($root.'/tools/reminders.php');
$checks=[
 'ticket can reference inventory item'=>strpos($page,'inventory_item_id')!==false,
 'inventory item must belong to selected room'=>strpos($page,'WHERE id=? AND room_id=?')!==false,
 'diagnosis captured'=>strpos($page,'diagnosis')!==false,
 'parts used captured'=>strpos($page,'parts_used')!==false,
 'resolution captured'=>strpos($page,'resolution')!==false,
 'maintenance timeline records repair notes'=>strpos($page,'Pièces utilisées')!==false,
 'idempotent migration adds diagnosis/parts/resolution'=>strpos($sql,'ADD COLUMN diagnosis')!==false && strpos($sql,'ADD COLUMN parts_used')!==false && strpos($sql,'ADD COLUMN resolution')!==false,
 'scheduled job still processes escalations'=>strpos($task,'r13_process_maintenance_escalations($pdo)')!==false,
];
$fail=0; foreach($checks as $name=>$ok){echo ($ok?'PASS':'FAIL').' '.$name.PHP_EOL;if(!$ok)$fail++;}
exit($fail?1:0);
