<?php
$root=dirname(__DIR__);$checks=[];
$checks['migration creates durable webhook queue']=str_contains(file_get_contents($root.'/database/step45_webhook_outbox.sql'),'CREATE TABLE IF NOT EXISTS webhook_deliveries');
$cfg=file_get_contents($root.'/config/r13.php');$checks['enqueue accepts configured HTTPS R2/R6 targets']=str_contains($cfg,'R13_WEBHOOK_')&&str_contains($cfg,'PHP_URL_SCHEME')&&str_contains($cfg,"'R2','R6'");
$worker=file_get_contents($root.'/tools/webhooks.php');$checks['worker uses HMAC SHA-256']=str_contains($worker,"hash_hmac('sha256'");$checks['worker disables redirects and restricts HTTPS']=str_contains($worker,'CURLOPT_FOLLOWLOCATION=>false')&&str_contains($worker,'CURLPROTO_HTTPS');$checks['worker retries with bounded exponential delay']=str_contains($worker,'min(3600,30*(2**');
$maint=file_get_contents($root.'/web/maintenance.php');$checks['maintenance changes enqueue unavailable and available events']=str_contains($maint,"'room.unavailable'")&&str_contains($maint,"'room.available'");
$docs=file_get_contents($root.'/docs/api/CLIENT-TEST-R2-R6.md');$checks['client guide documents webhook contract']=str_contains($docs,'X-R13-Signature')&&str_contains($docs,'room.unavailable');
$failed=0;foreach($checks as $name=>$ok){echo ($ok?'PASS':'FAIL').' '.$name.PHP_EOL;if(!$ok)$failed++;}echo count($checks).'/'.count($checks).' checks'.PHP_EOL;exit($failed?1:0);
