<?php
$root=dirname(__DIR__);$page=file_get_contents($root.'/web/report.php');
$checks=[
 'Planning settings are read from university_schedule_settings'=>strpos($page,'FROM university_schedule_settings WHERE id=1')!==false,
 'Break slots are excluded'=>strpos($page,"!=='class'")!==false,
 'Default official teaching slots exist'=>strpos($page,"'08:00','end'=>'09:30'")!==false && strpos($page,"'16:00','end'=>'17:30'")!==false,
 'Working days are Monday through Saturday'=>strpos($page,'date(\'N\',$t)<=6')!==false,
 'Reserved minutes are clipped to official slots'=>strpos($page,'min($e0,$slotEnd)-max($s0,$slotStart)')!==false,
 'Only approved reservations are counted'=>strpos($page,"v.status='approved'")!==false,
 'Faculty scope is applied to rooms and reservations'=>substr_count($page,'b.faculty_id=')>=2,
 'CSV reports official available hours'=>strpos($page,'Heures disponibles (planning officiel)')!==false,
 'Report distinguishes booking rate from physical occupancy'=>strpos($page,'ne représente pas encore l’occupation physique mesurée')!==false,
 'PDF print remains available'=>strpos($page,'window.print()')!==false,
];$n=0;foreach($checks as $label=>$ok){echo ($ok?'PASS':'FAIL')." - $label\n";$n+=(int)$ok;}echo "$n/".count($checks)." PASS\n";exit($n===count($checks)?0:1);
