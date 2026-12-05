<?php
$root=dirname(__DIR__);$r=file_get_contents($root.'/config/r13.php');$w=file_get_contents($root.'/tools/email_outbox.php');$m=file_get_contents($root.'/database/step50_email_delivery.sql');
$checks=[
 'email queue only for real email addresses'=>str_contains($r,"email IS NOT NULL AND email<>''"),
 'demo fake addresses removed'=>!str_contains($r,'@demo.ubma.local'),
 'worker is CLI only'=>str_contains($w,"PHP_SAPI !== 'cli'"),
 'sender address validated'=>str_contains($w,'FILTER_VALIDATE_EMAIL'),
 'message transport uses PHP mail'=>str_contains($w,'mail($to,$subject'),
 'retry limit enforced'=>str_contains($w,'attempts<6'),
 'backoff configured'=>str_contains($w,'DATE_ADD(NOW(),INTERVAL ? MINUTE)'),
 'outbox delivery states added'=>str_contains($m,"'processing'") && str_contains($m,"'sent'") && str_contains($m,"'failed'"),
];$bad=0;foreach($checks as $name=>$ok){echo ($ok?'PASS':'FAIL')." $name\n";if(!$ok)$bad++;}echo count($checks)." checks, ".$bad." failure(s).\n";exit($bad?1:0);
