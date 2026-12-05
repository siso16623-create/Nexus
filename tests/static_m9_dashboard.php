<?php
$src=file_get_contents(__DIR__.'/../web/statistics.php');
$checks=[
 'pending reservation indicator'=>str_contains($src,'pendingReservations'),
 'actual usage separated'=>str_contains($src,"actual_usage='used'") && str_contains($src,"actual_usage='not_used'") && str_contains($src,"actual_usage='unknown'"),
 'maintenance overdue indicator'=>str_contains($src,'overdue_count'),
 'faculty comparison from database'=>str_contains($src,'FROM faculties f LEFT JOIN buildings'),
 'no fabricated faculty records'=>str_contains($src,'count($facultyRows)!==8'),
 'central rooms limitation disclosed'=>str_contains($src,'ne sont pas isolées par un attribut dédié'),
 'department scope enforced'=>str_contains($src,'r.department_id = ?'),
 'faculty scope enforced'=>str_contains($src,'b.faculty_id = ?'),
];
$failed=0;foreach($checks as $name=>$ok){echo ($ok?'PASS':'FAIL')." - $name\n";if(!$ok)$failed++;}exit($failed?1:0);
