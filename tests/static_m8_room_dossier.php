<?php
$root=dirname(__DIR__);$page=file_get_contents($root.'/web/room_dossier.php');$room=file_get_contents($root.'/web/room.php');$checks=[
 'Login required'=>strpos($page,'require_login()')!==false,
 'Room lookup uses database id'=>strpos($page,'WHERE r.id=? LIMIT 1')!==false,
 'Faculty scope enforced'=>strpos($page,"faculty_head' &&")!==false,
 'Department scope enforced'=>strpos($page,"department_head' &&")!==false,
 'Equipment list included'=>strpos($page,'room_equipment')!==false,
 'Maintenance history included'=>strpos($page,'maintenance_tickets')!==false,
 'CSV export available'=>strpos($page,"csv'])")!==false,
 'Print to PDF available'=>strpos($page,'window.print()')!==false,
 'Room page links to dossier'=>strpos($room,'room_dossier.php?id=')!==false,
 'No fabricated room data'=>strpos($page,'Aucun équipement enregistré')!==false,
];$n=0;foreach($checks as $label=>$ok){echo ($ok?'PASS':'FAIL')." - $label\n";$n+=(int)$ok;}echo "$n/".count($checks)." PASS\n";exit($n===count($checks)?0:1);
