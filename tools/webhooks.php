<?php
// AP-04 worker. Exécution CLI uniquement : php tools/webhooks.php [--limit=50]
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../config/database.php';
$limit=50;foreach($argv as $arg)if(preg_match('/^--limit=(\d+)$/',$arg,$m))$limit=max(1,min(200,(int)$m[1]));
$q=$pdo->prepare("SELECT * FROM webhook_deliveries WHERE status IN ('pending','failed') AND next_attempt_at<=NOW() AND attempts<6 ORDER BY id LIMIT ".(int)$limit);
$q->execute();$rows=$q->fetchAll(PDO::FETCH_ASSOC);$sent=0;$failed=0;
foreach($rows as $row){
  $secret=(string)getenv('R13_WEBHOOK_'.$row['client'].'_SECRET');
  if($secret===''){ $pdo->prepare("UPDATE webhook_deliveries SET status='failed',last_error='Webhook secret is not configured',attempts=6 WHERE id=?")->execute([$row['id']]);$failed++;continue; }
  // Claim atomically to avoid two cron workers sending the same delivery.
  $claim=$pdo->prepare("UPDATE webhook_deliveries SET status='processing',attempts=attempts+1 WHERE id=? AND status IN ('pending','failed')");$claim->execute([$row['id']]);if(!$claim->rowCount())continue;
  $signature=hash_hmac('sha256',$row['payload_json'],$secret);
  $ch=curl_init($row['target_url']);curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$row['payload_json'],CURLOPT_HTTPHEADER=>['Content-Type: application/json','X-R13-Event: '.$row['event_name'],'X-R13-Signature: sha256='.$signature,'X-R13-Delivery: '.$row['id']],CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>15,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS]);
  $body=curl_exec($ch);$code=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);$err=curl_error($ch);curl_close($ch);
  if($body!==false&&$code>=200&&$code<300){$pdo->prepare("UPDATE webhook_deliveries SET status='delivered',response_code=?,last_error=NULL,delivered_at=NOW() WHERE id=?")->execute([$code,$row['id']]);$sent++;}
  else{$attempt=(int)$row['attempts']+1;$delay=min(3600,30*(2**min(7,$attempt-1)));$msg=substr($err?:('HTTP '.$code),0,500);$pdo->prepare("UPDATE webhook_deliveries SET status='failed',response_code=?,last_error=?,next_attempt_at=DATE_ADD(NOW(),INTERVAL ? SECOND) WHERE id=?")->execute([$code?:null,$msg,$delay,$row['id']]);$failed++;}
}
echo json_encode(['processed'=>count($rows),'delivered'=>$sent,'failed'=>$failed],JSON_UNESCAPED_SLASHES).PHP_EOL;
