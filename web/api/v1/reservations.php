<?php
require_once __DIR__ . '/../../../config/i18n.php';
require __DIR__.'/../../../config/database.php';require __DIR__.'/../../../config/r13.php';
header('Content-Type: application/json; charset=utf-8');
function out($d,$s=200){if(isset($d['error'])&&is_string($d['error']))$d['error']=ubma_api_message($d['error']);if(isset($d['message'])&&is_string($d['message']))$d['message']=ubma_api_message($d['message']);http_response_code($s);echo json_encode($d,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
$hd=array_change_key_case(getallheaders(),CASE_LOWER);$token='';if(isset($hd['authorization'])&&preg_match('/Bearer\s+(\S+)/i',$hd['authorization'],$m))$token=$m[1];if(!$token)out(['error'=>'Bearer token required'],401);
$u=$pdo->prepare('SELECT id,role,full_name FROM users WHERE api_token=? AND is_active=1');$u->execute([$token]);$user=$u->fetch();if(!$user)out(['error'=>'Invalid API token'],401);
if(!in_array($user['role'],['ats','department_head','faculty_head','rectorate'],true))out(['error'=>'API reservation permission denied'],403);
if($_SERVER['REQUEST_METHOD']==='GET'){ // lecture d'une réservation créée (suivi par R2/R6)
 $id=(int)($_GET['id']??0);$q=$pdo->prepare('SELECT id,room_id,start_at,end_at,status,usage_type,source,series_id FROM reservations WHERE id=?');$q->execute([$id]);$r=$q->fetch();$r?out($r):out(['error'=>'Not found'],404);}
if($_SERVER['REQUEST_METHOD']!=='POST')out(['error'=>'GET or POST required'],405);
$body=json_decode(file_get_contents('php://input'),true);if(!is_array($body))out(['error'=>'Invalid JSON'],400);
// AP-03 — annulation API : un client R2/R6 ne peut annuler que ses propres réservations
// créées par la même intégration. La clé d'idempotence rend les retries sûrs.
if(($body['action']??'')==='cancel'){
 $id=(int)($body['reservation_id']??0);$key=trim((string)($hd['idempotency-key']??$body['idempotency_key']??''));
 if($id<1)out(['error'=>'reservation_id is required'],422);
 if($key==='')out(['error'=>'Idempotency-Key required'],422);
 try{
  $pdo->beginTransaction();
  $q=$pdo->prepare('SELECT id,user_id,source,status FROM reservations WHERE id=? FOR UPDATE');$q->execute([$id]);$r=$q->fetch();
  if(!$r){$pdo->rollBack();out(['error'=>'Not found'],404);}
  if((int)$r['user_id']!==(int)$user['id'] || $r['source']!==($body['source']??'')){$pdo->rollBack();out(['error'=>'Reservation is outside this API client scope'],403);}
  if($r['status']==='cancelled'){
   $pdo->commit();out(['reservation_id'=>$id,'status'=>'cancelled','idempotent_replay'=>true]);
  }
  if(!in_array($r['status'],['pending','approved','arbitration'],true)){$pdo->rollBack();out(['error'=>'Reservation cannot be cancelled in its current state'],409);}
  $reason=trim((string)($body['reason']??'Annulation demandée par '.$r['source'].' via API'));
  $pdo->prepare("UPDATE reservations SET status='cancelled',decision_reason=? WHERE id=?")->execute([$reason,$id]);
  r13_audit($pdo,'reservation',$id,'cancelled','Annulation API '.$r['source'].' · clé '.$key,(int)$user['id'],$user['role']);
  if(!empty($r['user_id']))r13_notify($pdo,(int)$r['user_id'],'Réservation annulée','La réservation #'.$id.' a été annulée via '.$r['source'].'.','reservations.php');
  $pdo->commit();out(['reservation_id'=>$id,'status'=>'cancelled','source'=>$r['source'],'idempotent_replay'=>false],200);
 }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();out(['error'=>'Cancellation failed'],500);}
}
$key=trim((string)($hd['idempotency-key']??$body['idempotency_key']??''));if($key==='')out(['error'=>'Idempotency-Key required'],422);
$source=(string)($body['source']??'R2');if(!in_array($source,['R2','R6'],true))out(['error'=>'source must be R2 or R6'],422);
$marker='IDEMPOTENCY:'.$user['id'].':'.$key;
$dup=$pdo->prepare('SELECT id,status FROM reservations WHERE decision_reason LIKE ? AND source=? LIMIT 1');$dup->execute([$marker.'%',$source]);
if($old=$dup->fetch())out(['reservation_id'=>(int)$old['id'],'status'=>$old['status'],'idempotent_replay'=>true]);
// Série hebdomadaire (R2, workflow W3) : "weeks" > 1 réserve les occurrences libres et renvoie celles en conflit.
$weeks=max(1,min(26,(int)($body['weeks']??1)));$series=$weeks>1?bin2hex(random_bytes(16)):null;$ok=[];$ko=[];
for($i=0;$i<$weeks;$i++){
 $s=date('Y-m-d H:i:s',strtotime(($body['start_at']??'').' +'.$i.' week'));$e=date('Y-m-d H:i:s',strtotime(($body['end_at']??'').' +'.$i.' week'));
 try{$r=r13_book($pdo,['room_id'=>(int)($body['room_id']??0),'start'=>$s,'end'=>$e,'usage'=>(string)($body['usage_type']??'regular_course'),'headcount'=>max(1,(int)($body['headcount']??1)),'purpose'=>trim((string)($body['purpose']??'Réservation '.$source)),'required'=>(array)($body['required_equipment']??[]),'user_id'=>(int)$user['id'],'full_name'=>$user['full_name'],'role'=>$user['role'],'source'=>$source,'series_id'=>$series,'marker'=>$i===0?$marker:$marker.'#'.$i,'allow_past'=>!empty($body['allow_past'])]);$ok[]=['reservation_id'=>$r['id'],'status'=>$r['status'],'start_at'=>$s];}
 catch(RuntimeException $x){ if($weeks===1)out(['error'=>$x->getMessage(),'suggestions'=>$x->getCode()===409?r13_suggestions($pdo,(int)($body['room_id']??0),$s,$e,max(1,(int)($body['headcount']??1)),(array)($body['required_equipment']??[])):null],in_array($x->getCode(),[404,409,422],true)?$x->getCode():409); $ko[]=['start_at'=>$s,'reason'=>$x->getMessage()]; }
 catch(Throwable $x){out(['error'=>'Internal error'],500);}
}
if($weeks===1)out(['reservation_id'=>$ok[0]['reservation_id'],'status'=>$ok[0]['status'],'source'=>$source,'idempotent_replay'=>false],201);
out(['series_id'=>$series,'created'=>$ok,'conflicts'=>$ko],207);
