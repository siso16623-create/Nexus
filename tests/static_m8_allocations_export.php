<?php
$base=dirname(__DIR__);$f=file_get_contents($base.'/web/admin/allocations_export.php');$page=file_get_contents($base.'/web/admin/allocations.php');
$checks=[
 'role gate'=>str_contains($f,'is_ats_room_manager()')&&str_contains($f,"faculty_head")&&str_contains($f,"rectorate"),
 'faculty scope'=>str_contains($f,'b.faculty_id=?'),
 'semester code lookup'=>str_contains($f,'WHERE code=?'),
 'real assignment joins'=>str_contains($f,'FROM room_assignments a')&&str_contains($f,'JOIN rooms r')&&str_contains($f,'JOIN buildings b'),
 'department and shared slots'=>str_contains($f,'LEFT JOIN departments d')&&str_contains($f,'room_assignment_slots'),
 'CSV export'=>str_contains($f,'text/csv')&&str_contains($f,'fputcsv'),
 'print to PDF'=>str_contains($f,'window.print()'),
 'empty state and central-room caveat'=>str_contains($f,'Aucune attribution enregistrée')&&str_contains($f,'salles centrales'),
 'linked from allocation screen'=>str_contains($page,'allocations_export.php?semester=')
];$fail=0;foreach($checks as $name=>$ok){echo ($ok?'PASS':'FAIL').' '.$name.PHP_EOL;if(!$ok)$fail++;}echo count($checks).'/'.count($checks).' checks'.PHP_EOL;exit($fail?1:0);
