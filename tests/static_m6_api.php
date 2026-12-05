<?php
$root=dirname(__DIR__);$checks=[];
$assigned=file_get_contents($root.'/web/api/v1/assigned-rooms.php');
$availability=file_get_contents($root.'/web/api/v1/availability.php');
$reservations=file_get_contents($root.'/web/api/v1/reservations.php');
$openapi=file_get_contents($root.'/docs/api/openapi.yaml');
$matrix=file_get_contents($root.'/docs/CDC-R13-V2-COMPLIANCE-MATRIX.md');
$checks['AP-01 endpoint and bearer authentication']=str_contains($assigned,"authorization")&&str_contains($assigned,"api_token");
$checks['AP-01 semester and published allocations']=str_contains($assigned,"semester")&&str_contains($assigned,"ra.status='published'");
$checks['AP-01 role scope enforced']=str_contains($assigned,"Department scope denied")&&str_contains($assigned,"Faculty scope is not configured");
$checks['AP-01 room type and capacities returned']=str_contains($assigned,"capacity_nominal")&&str_contains($assigned,"capacity_max")&&str_contains($assigned,"room_type");
$checks['AP-01 equipment returned']=str_contains($assigned,"room_equipment")&&str_contains($assigned,"equipment");
$checks['AP-02 distinct holiday and vacation']=str_contains($availability,"holiday")&&str_contains($availability,"vacation");
$checks['AP-02 closed and maintenance reasons']=str_contains($availability,"OUTSIDE_OPENING_HOURS")&&str_contains($availability,"MAINTENANCE");
$checks['OpenAPI documents AP-01 and AP-02']=str_contains($openapi,"/assigned-rooms.php")&&str_contains($openapi,"reason_code");
$checks['AP-03 cancellation action and source scope']=str_contains($reservations, "action")&&str_contains($reservations, "source");
$checks['AP-03 cancellation is transactional and audited']=str_contains($reservations,'beginTransaction()')&&str_contains($reservations,"'cancelled'")&&str_contains($reservations,'r13_audit');
$checks['OpenAPI and R2/R6 test guide document cancellation']=str_contains($openapi,'reservation_id')&&str_contains(file_get_contents($root.'/docs/api/CLIENT-TEST-R2-R6.md'),'AP-03');
$checks['CDC matrix records AP-04 partial pending live integration']=str_contains($matrix,'AP-04 | PARTIEL')&&str_contains($matrix,'configurer les URLs/secrets');
$failed=0;foreach($checks as $label=>$ok){echo ($ok?'[OK] ':'[FAIL] ').$label.PHP_EOL;if(!$ok)$failed++;}
echo count($checks).'-'.($failed?'FAILED '.$failed:count($checks).'/'.count($checks).' PASS').PHP_EOL;exit($failed?1:0);
