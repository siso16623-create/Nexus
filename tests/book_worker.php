<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
// Processus enfant du test de concurrence : attend l'instant GO puis tente la même réservation.
ob_start();
try { require __DIR__.'/../config/database.php'; require __DIR__.'/../config/auth.php'; require __DIR__.'/../config/r13.php'; }
catch (Throwable $e) { ob_end_clean(); echo json_encode(['ok'=>false,'code'=>-1,'msg'=>'chargement : '.$e->getMessage()]); exit(1); }
ob_end_clean();
[, $room, $start, $end, $uid, $role, $goAt] = $argv;
while (microtime(true) < (float)$goAt) usleep(200);
try {
  $r = r13_book($pdo, ['room_id'=>(int)$room,'start'=>$start,'end'=>$end,'usage'=>'meeting','headcount'=>5,'purpose'=>'TEST-R13 concurrence','required'=>[],'user_id'=>(int)$uid,'full_name'=>'Test','role'=>$role,'source'=>'ui']);
  echo json_encode(['ok'=>true,'id'=>$r['id'],'status'=>$r['status']]);
} catch (Throwable $e) { echo json_encode(['ok'=>false,'code'=>$e->getCode(),'msg'=>$e->getMessage()]); }
