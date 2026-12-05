<?php
$root=dirname(__DIR__);$page=file_get_contents($root.'/web/heritage_inventory_report.php');$heritage=file_get_contents($root.'/web/heritage.php');
$checks=[
 'role and scope guard'=>strpos($page,'can_manage_heritage()')!==false && strpos($page,"\$role === 'faculty_head' || is_ats_room_manager()")!==false,
 'faculty-scoped query'=>strpos($page,'WHERE b.faculty_id=?')!==false,
 'real inventory joins'=>strpos($page,'FROM room_equipment re')!==false && strpos($page,'JOIN equipment e')!==false,
 'CSV export'=>strpos($page,"isset(\$_GET['csv'])")!==false && strpos($page,'fputcsv')!==false,
 'print to PDF'=>strpos($page,'window.print()')!==false,
 'empty inventory state'=>strpos($page,'Aucun équipement associé')!==false,
 'heritage navigation'=>strpos($heritage,'heritage_inventory_report.php')!==false,
];$ok=0;foreach($checks as $name=>$pass){echo ($pass?'PASS':'FAIL')." - $name\n";$ok+=(int)$pass;}echo "$ok/".count($checks)." checks passed\n";exit($ok===count($checks)?0:1);
