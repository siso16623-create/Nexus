<?php
$root=dirname(__DIR__);$page=file_get_contents($root.'/web/reservations.php');$stats=file_get_contents($root.'/web/statistics.php');
$checks=[
 'Usage declaration action exists'=>strpos($page,'$action===\'declare_usage\'')!==false,
 'Only used and not_used are accepted'=>strpos($page,"['used','not_used']")!==false,
 'Reservation owner is enforced'=>(strpos($page,'(int)$owned[\'user_id\']!==$uid')!==false),
 'Only approved reservations can be declared'=>strpos($page,'$owned[\'status\']!==\'approved\'')!==false,
 'Declaration only after reservation end'=>strpos($page,'strtotime($owned[\'end_at\'])>time()')!==false,
 'Conditional update prevents duplicate declarations'=>strpos($page,"actual_usage='unknown'")!==false,
 'User can declare usage from reservation list'=>strpos($page,'name="action" value="declare_usage"')!==false,
 'Statistics count used and unused declarations'=>strpos($stats,"actual_usage='used'")!==false && strpos($stats,"actual_usage='not_used'")!==false,
];$n=0;foreach($checks as $label=>$ok){echo ($ok?'PASS':'FAIL')." - $label\n";$n+=(int)$ok;}echo "$n/".count($checks)." PASS\n";exit($n===count($checks)?0:1);
