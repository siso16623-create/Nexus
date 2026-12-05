<?php
/**
 * Tests automatisés R13 (sans dépendance) :  php tests/run.php
 * Option : BASE_URL=http://localhost:8080 php tests/run.php   (ajoute les tests HTTP de l'API)
 * Les données de test (salles TEST-R13-*, réservations « TEST-R13 ») sont créées puis supprimées.
 */
if(PHP_SAPI!=='cli'){
  if(!in_array($_SERVER['REMOTE_ADDR']??'',['127.0.0.1','::1'],true)){http_response_code(403);exit('Tests réservés à la machine locale.');}
  header('Content-Type: text/plain; charset=utf-8');set_time_limit(180);
  ob_start(fn($b)=>preg_replace('/\033\[[0-9;]*m/','',$b)); // pas de codes couleur dans le navigateur
}
/** Binaire PHP en ligne de commande. Sous Apache, PHP_BINARY vaut httpd.exe : il ne faut surtout pas le lancer. */
function php_cli():string{
  if(PHP_SAPI==='cli')return PHP_BINARY;
  $exe=PHP_OS_FAMILY==='Windows'?'php.exe':'php';
  foreach([getenv('PHP_CLI')?:'',PHP_BINDIR.DIRECTORY_SEPARATOR.$exe,dirname((string)php_ini_loaded_file()).DIRECTORY_SEPARATOR.$exe,'C:\\xampp\\php\\php.exe','/usr/bin/php','/usr/local/bin/php'] as $c)if($c&&is_file($c))return $c;
  return 'php';
}
ob_start();
require __DIR__.'/../config/database.php'; require __DIR__.'/../config/auth.php'; require __DIR__.'/../config/r13.php';
ob_end_clean();
$pass=0;$fail=0;$skip=0;
function ok(string $name,bool $cond,string $info=''):void{global $pass,$fail;if($cond){$pass++;echo "  \033[32m✔\033[0m $name\n";}else{$fail++;echo "  \033[31m✘ $name\033[0m $info\n";}}
function skip(string $name,string $why):void{global $skip;$skip++;echo "  \033[33m↷ $name — $why\033[0m\n";}
function throws(callable $f,int $code,string $name):void{try{$f();ok($name,false,'(aucune exception)');}catch(RuntimeException $e){ok($name,$e->getCode()===$code,'code '.$e->getCode().' : '.$e->getMessage());}}
function section(string $t):void{echo "\n\033[1m$t\033[0m\n";}
function book(PDO $pdo,array $o):array{return r13_book($pdo,$o+['purpose'=>'TEST-R13','required'=>[],'headcount'=>10,'full_name'=>'Test','source'=>'ui','usage'=>'meeting']);}
function who(PDO $pdo,string $role):?array{$s=$pdo->prepare('SELECT id,role,department_id FROM users WHERE role=? AND is_active=1 ORDER BY id LIMIT 1');$s->execute([$role]);return $s->fetch()?:null;}

// ---------- préparation ----------
$ats=who($pdo,'ats');$teacher=who($pdo,'teacher');$student=who($pdo,'student');$recto=who($pdo,'rectorate');
$teacher2q=$pdo->prepare("SELECT id,role,department_id FROM users WHERE role='teacher' AND is_active=1 AND id<>? ORDER BY id LIMIT 1");$teacher2q->execute([$teacher['id']??0]);$teacher2=$teacher2q->fetch()?:$teacher;
if(!$ats||!$teacher||!$student||!$recto){echo "Comptes de démo manquants (importez demo_accounts.sql).\n";exit(2);}
$baseNotif=(int)$pdo->query('SELECT COALESCE(MAX(id),0) FROM notifications')->fetchColumn();
try{$baseOutbox=(int)$pdo->query('SELECT COALESCE(MAX(id),0) FROM notification_outbox')->fetchColumn();}catch(Throwable $e){$baseOutbox=-1;}
$bld=(int)$pdo->query('SELECT id FROM buildings ORDER BY id LIMIT 1')->fetchColumn();
function cleanup(PDO $pdo,int $baseNotif):void{
  $ids=$pdo->query("SELECT v.id FROM reservations v JOIN rooms r ON r.id=v.room_id WHERE r.code LIKE 'TEST-R13-%'")->fetchAll(PDO::FETCH_COLUMN);
  if($ids){$in=implode(',',array_map('intval',$ids));$pdo->exec("DELETE FROM audit_log WHERE entity='reservation' AND entity_id IN ($in)");}
  try{$pdo->exec("DELETE FROM maintenance_contracts WHERE provider LIKE 'TEST-R13%'");}catch(PDOException $e){}
  $pdo->exec("DELETE FROM maintenance_tickets WHERE room_id IN (SELECT id FROM rooms WHERE code LIKE 'TEST-R13-%')");
  $pdo->exec("DELETE FROM reservations WHERE room_id IN (SELECT id FROM rooms WHERE code LIKE 'TEST-R13-%')");
  $pdo->exec("DELETE FROM rooms WHERE code LIKE 'TEST-R13-%'");
  try{$pdo->exec("DELETE FROM university_calendar_events WHERE title='TEST-R13 exam period'");}catch(Throwable $e){}
  $pdo->exec("DELETE FROM notifications WHERE id>$baseNotif");
  global $baseOutbox; if($baseOutbox>=0) $pdo->exec("DELETE FROM notification_outbox WHERE id>$baseOutbox");
}
cleanup($pdo,$baseNotif);
$mk=$pdo->prepare("INSERT INTO rooms(building_id,code,name,room_type,floor,capacity_nominal,capacity_max,status) VALUES(?,?,?,'td_tp',1,20,30,?)");
$room=function(string $code,string $status='available')use($pdo,$bld,$mk){$mk->execute([$bld,$code,'Salle de test',$status]);return (int)$pdo->lastInsertId();};
$day=(new DateTimeImmutable('today'))->modify('+30 days')->modify('next monday')->format('Y-m-d');$S="$day 10:00:00";$E="$day 12:00:00";
$_SESSION['ats_function']='room_manager'; $_SESSION['faculty_id']=(int)$pdo->query('SELECT faculty_id FROM buildings WHERE id='.(int)$bld)->fetchColumn();
try{$pdo->prepare("INSERT INTO university_calendar_events(title,event_type,start_date,end_date) VALUES('TEST-R13 exam period','exam_period',?,?)")->execute([$day,$day]);}catch(Throwable $e){}

// ---------- RE-01 / RE-02 : validations ----------
section('RE-01 / RE-02 — Règles de validation');
$r1=$room('TEST-R13-A');
throws(fn()=>book($pdo,['room_id'=>$r1,'start'=>$S,'end'=>$E,'user_id'=>$ats['id'],'role'=>'ats','headcount'=>31]),422,'Effectif > capacité maximale refusé (422)');
throws(fn()=>book($pdo,['room_id'=>$r1,'start'=>$E,'end'=>$S,'user_id'=>$ats['id'],'role'=>'ats']),422,'Fin avant début refusée (422)');
throws(fn()=>book($pdo,['room_id'=>$r1,'start'=>'2020-01-01 10:00:00','end'=>'2020-01-01 11:00:00','user_id'=>$ats['id'],'role'=>'ats']),422,'Créneau dans le passé refusé (422)');
throws(fn()=>book($pdo,['room_id'=>$r1,'start'=>$S,'end'=>$E,'user_id'=>$ats['id'],'role'=>'ats','purpose'=>'  ']),422,'Motif obligatoire (422)');
throws(fn()=>book($pdo,['room_id'=>$r1,'start'=>$S,'end'=>$E,'user_id'=>$ats['id'],'role'=>'ats','required'=>['Équipement inexistant XYZ']]),409,'Équipement manquant refusé (409)');
$rm=$room('TEST-R13-M','maintenance');
throws(fn()=>book($pdo,['room_id'=>$rm,'start'=>$S,'end'=>$E,'user_id'=>$ats['id'],'role'=>'ats']),409,'Salle en maintenance refusée (409)');

// ---------- RE-05 : validation automatique ----------
section('RE-05 — Validation automatique / en attente');
$a=book($pdo,['room_id'=>$r1,'start'=>$S,'end'=>$E,'user_id'=>$teacher['id'],'role'=>'teacher']);
ok('Enseignant : demande « pending »',$a['status']==='pending');
$tok=$pdo->query('SELECT qr_token FROM reservations WHERE id='.(int)$a['id'])->fetchColumn();
ok('QR token généré (32 car.)',is_string($tok)&&strlen($tok)===32);
$r2=$room('TEST-R13-B');
$b=book($pdo,['room_id'=>$r2,'start'=>$S,'end'=>$E,'user_id'=>$ats['id'],'role'=>'ats']);
ok('Demandeur ATS : en attente de validation (RG-03)',$b['status']==='pending');

// ---------- RE-02 : aucun chevauchement ----------
section('RE-02 — Aucun chevauchement');
throws(fn()=>book($pdo,['room_id'=>$r1,'start'=>$S,'end'=>$E,'user_id'=>$student['id'],'role'=>'student','usage'=>'free_use']),403,'Étudiant A1 : réservation interdite');
throws(fn()=>book($pdo,['room_id'=>$r1,'start'=>$S,'end'=>$E,'user_id'=>$ats['id'],'role'=>'ats','usage'=>'meeting']),409,'Même priorité : refusé');
throws(fn()=>book($pdo,['room_id'=>$r1,'start'=>"$day 11:00:00",'end'=>"$day 13:00:00",'user_id'=>$ats['id'],'role'=>'ats','usage'=>'meeting']),409,'Chevauchement partiel : refusé');
$adj=book($pdo,['room_id'=>$r1,'start'=>"$day 12:00:00",'end'=>"$day 13:00:00",'user_id'=>$ats['id'],'role'=>'ats']);
ok('Créneau adjacent (12h–13h) accepté',in_array($adj['status'],['approved','pending'],true));

// ---------- RE-03 : alternatives ----------
section('RE-03 — Alternatives');
$sl=r13_free_slots($pdo,$r1,$S,$E,3);
ok('≥ 3 créneaux alternatifs proposés',count($sl)>=3,'trouvés : '.count($sl));
$overlap=false;foreach($sl as $x)if($x['start']<$E&&$x['end']>$S)$overlap=true;
ok('Aucune alternative ne chevauche le créneau demandé',!$overlap);
$sg=r13_suggestions($pdo,$r1,$S,$E,10,[]);
ok('Suggestions combinées (salles + créneaux) ≥ 3',count($sg['rooms'])+count($sg['slots'])>=3);

// ---------- RE-04 : priorités, arbitrage, escalade ----------
section('RE-04 — Priorités et arbitrage');
$_SESSION['user_id']=$teacher['id'];
$exam=book($pdo,['room_id'=>$r1,'start'=>$S,'end'=>$E,'user_id'=>$teacher2['id'],'role'=>'teacher','usage'=>'exam']);
ok('Examen sur une réunion : passe en « arbitration »',$exam['status']==='arbitration');
$n=$pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id=? AND id>? AND title LIKE 'Arbitrage%'");$n->execute([$teacher['id'],$baseNotif]);
ok('Le demandeur déplacé est notifié',(int)$n->fetchColumn()>=1);
$diffDept=$teacher['department_id']!==null&&$teacher2['department_id']!==null&&(int)$teacher['department_id']!==(int)$teacher2['department_id'];
if($diffDept){
  ok('Deux départements concernés : escaladé N2',$exam['escalated']===true);
  $_SESSION['role']='ats';$_SESSION['user_id']=$ats['id'];
  throws(fn()=>r13_decide($pdo,$exam['id'],'approve',''),0,'ATS ne peut pas trancher une demande escaladée');
  $_SESSION['role']='faculty_head';
} else {skip('Escalade N2','second enseignant d’un autre département non disponible (demo_r13_finish.sql)');$_SESSION['role']='ats';}
$_SESSION['user_id']=$recto['id'];
r13_decide($pdo,$exam['id'],'approve','Examen prioritaire');
$st=fn(int $id)=>$pdo->query('SELECT status FROM reservations WHERE id='.$id)->fetchColumn();
ok('Décision : l\'examen est confirmé',$st($exam['id'])==='approved');
ok('La réunion déplacée est annulée',$st($a['id'])==='cancelled');

// ---------- RE-05 / RE-06 : refus, annulation ----------
section('RE-05 / RE-06 — Refus, annulation, notifications');
$r3=$room('TEST-R13-C');
$p=book($pdo,['room_id'=>$r3,'start'=>$S,'end'=>$E,'user_id'=>$teacher['id'],'role'=>'teacher','usage'=>'free_use']);
$_SESSION['role']='ats';$_SESSION['user_id']=$ats['id'];
throws(fn()=>r13_decide($pdo,$p['id'],'reject',''),0,'Refus sans motif interdit');
r13_decide($pdo,$p['id'],'reject','Salle réservée à un autre usage');
ok('Demande refusée avec motif',$st($p['id'])==='rejected');
$n=$pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id=? AND id>? AND title LIKE 'Réservation : Refusée%'");$n->execute([$teacher['id'],$baseNotif]);
ok('Notification de refus envoyée',(int)$n->fetchColumn()===1);
$q=book($pdo,['room_id'=>$r3,'start'=>$S,'end'=>$E,'user_id'=>$teacher['id'],'role'=>'teacher','usage'=>'free_use']);
ok('Créneau libéré après refus : nouvelle demande acceptée',$q['status']==='pending');
$_SESSION['role']='teacher';$_SESSION['user_id']=$teacher['id'];
r13_decide($pdo,$q['id'],'cancel','');
ok('Annulation par le propriétaire',$st($q['id'])==='cancelled');
throws(fn()=>r13_decide($pdo,$q['id'],'cancel',''),0,'Double annulation impossible');
$_SESSION['user_id']=$ats['id'];$_SESSION['role']='ats';
$z=book($pdo,['room_id'=>$r3,'start'=>$S,'end'=>$E,'user_id'=>$teacher['id'],'role'=>'teacher','usage'=>'free_use']);
throws(fn()=>r13_decide($pdo,$z['id'],'cancel',''),0,'Un tiers ne peut pas annuler la réservation d\'autrui');

// ---------- Journal d'audit ----------
section('Sécurité — Journal d\'audit');
$tl=r13_timeline($pdo,'reservation',(int)$exam['id']);
$acts=array_column($tl,'action');
ok('Timeline : requested → approved',in_array('requested',$acts,true)&&in_array('approved',$acts,true),implode(',',$acts));
ok('Événements horodatés',$tl&&!empty($tl[0]['created_at']));

// ---------- MA-06 : mock R7 ----------
section('MA-06 — Mock R7 MGx');
ok('Devis 150 000 DA accordé',r13_r7_validate(150000,'T')['decision']==='approved');
ok('Devis 150 001 DA refusé',r13_r7_validate(150001,'T')['decision']==='rejected');
ok('Devis nul refusé',r13_r7_validate(0,'T')['decision']==='rejected');
ok('Référence déterministe',r13_r7_validate(5000,'T1')['reference']===r13_r7_validate(5000,'T1')['reference']);

// ---------- Concurrence ----------
section('Cohérence — Requêtes simultanées (8 processus, même salle, même créneau)');
$r4=$room('TEST-R13-D');$procs=[];$goAt=microtime(true)+1.5;$N=8;
for($i=0;$i<$N;$i++){
  $cmd=[php_cli(),__DIR__.'/book_worker.php',(string)$r4,"$day 14:00:00","$day 15:00:00",(string)$ats['id'],'ats',(string)$goAt];
  $ps=proc_open($cmd,[1=>['pipe','w'],2=>['pipe','w']],$pipes);$procs[]=[$ps,$pipes];
}
$res=[];$diag=[];foreach($procs as [$ps,$pipes]){
  $out=stream_get_contents($pipes[1]);$errOut=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);$exit=proc_close($ps);
  $j=preg_match('/\{[^{}]*\}\s*$/s',trim($out),$mm)?json_decode($mm[0],true):null;$res[]=$j;
  if($j===null)$diag[]='sortie='.substr(trim($out),0,160).' | stderr='.substr(trim($errOut),0,160).' | code='.$exit;}
if($diag)echo "  \033[33mDiagnostic d'un processus enfant : ".$diag[0]."\033[0m\n";
$won=count(array_filter($res,fn($x)=>!empty($x['ok'])));$lost=count(array_filter($res,fn($x)=>isset($x['ok'])&&!$x['ok']&&(int)$x['code']===409));
ok("Exactement 1 réservation acceptée sur $N demandes simultanées",$won===1,"acceptées : $won");
ok('Toutes les autres refusées pour conflit (409)',$lost===$N-1,'conflits : '.$lost.' — '.json_encode($res,JSON_UNESCAPED_UNICODE));
$cnt=(int)$pdo->query("SELECT COUNT(*) FROM reservations WHERE room_id=$r4 AND status IN ('pending','approved','arbitration')")->fetchColumn();
ok('Une seule ligne active en base',$cnt===1,"lignes : $cnt");

// ---------- M9 : contrats préventifs ----------
section('M9 / MA-07 — Contrats de maintenance préventive');
ok('État « en retard »',r13_contract_state(['status'=>'active','next_due'=>'2030-01-01'],'2030-01-05')==='overdue');
ok('État « échéance proche » (≤ 14 j)',r13_contract_state(['status'=>'active','next_due'=>'2030-01-10'],'2030-01-05')==='soon');
ok('État « à jour »',r13_contract_state(['status'=>'active','next_due'=>'2030-06-01'],'2030-01-05')==='ok');
ok('État « clos »',r13_contract_state(['status'=>'ended','next_due'=>'2030-01-01'],'2030-01-05')==='ended');
try{
  $pdo->query('SELECT 1 FROM maintenance_contracts LIMIT 1');
  $r6=$room('TEST-R13-F');
  $pdo->prepare("INSERT INTO maintenance_contracts(provider,subject,frequency,start_date,next_due) VALUES('TEST-R13 Prestataire','Contrôle test','quarterly',CURDATE(),CURDATE())")->execute();$cid=(int)$pdo->lastInsertId();
  $pdo->prepare('INSERT INTO contract_rooms(contract_id,room_id) VALUES(?,?)')->execute([$cid,$r6]);
  $rc=fn()=>(int)$pdo->query("SELECT COUNT(*) FROM contract_reminders WHERE contract_id=$cid")->fetchColumn();
  r13_generate_reminders($pdo);ok('Rappel généré à l\'échéance',$rc()===1);
  r13_generate_reminders($pdo);r13_generate_reminders($pdo);ok('Rappel unique (idempotent) malgré plusieurs exécutions',$rc()===1);
  $today=date('Y-m-d');$new=r13_record_check($pdo,$cid,$today,'issues',1500.0,'Fuite détectée',(int)$ats['id'],true);
  ok('Échéance avancée de 3 mois (trimestriel)',$new===date('Y-m-d',strtotime("$today +3 month")),$new);
  ok('Historique : 1 contrôle enregistré',(int)$pdo->query("SELECT COUNT(*) FROM contract_checks WHERE contract_id=$cid")->fetchColumn()===1);
  ok('Anomalies : ticket de maintenance ouvert',(int)$pdo->query("SELECT COUNT(*) FROM maintenance_tickets WHERE room_id=$r6 AND description LIKE 'Contrôle préventif%'")->fetchColumn()===1);
  r13_generate_reminders($pdo);ok('Pas de nouveau rappel avant la prochaine échéance',$rc()===1);
  throws(fn()=>r13_record_check($pdo,$cid,'pas-une-date','ok',null,'',(int)$ats['id'],false),422,'Date de contrôle invalide refusée (422)');
}catch(PDOException $e){skip('Contrats M9','tables absentes : importer upgrade_r13_m9.sql');}

// ---------- API HTTP (optionnel) ----------

// ---------- N4 : réservation limitée aux laboratoires ----------
section('N4 — Directeur de laboratoire (lecture partielle)');
$lab=who($pdo,'lab_director');
if(!$lab){skip('Droits N4','compte lab_director absent');}
else{
  $pdo->prepare("INSERT INTO rooms(building_id,code,name,room_type,floor,capacity_nominal,capacity_max,status) VALUES(?,?,?,'teaching_lab',1,20,30,'available')")->execute([$bld,'TEST-R13-LAB','Labo de test']);
  $rLab=(int)$pdo->lastInsertId();
  $rTd=$room('TEST-R13-TD');
  throws(fn()=>book($pdo,['room_id'=>$rTd,'start'=>$S,'end'=>$E,'user_id'=>$lab['id'],'role'=>'lab_director']),403,'N4 : salle non laboratoire refusée (403)');
  $l=book($pdo,['room_id'=>$rLab,'start'=>$S,'end'=>$E,'user_id'=>$lab['id'],'role'=>'lab_director']);
  ok('N4 : laboratoire pédagogique réservable',in_array($l['status'],['pending','approved'],true));
}

// ---------- Journal e-mail / SMS simulés ----------
section('Notifications — journal e-mail / SMS simulés');
try{
  $o0=(int)$pdo->query('SELECT COALESCE(MAX(id),0) FROM notification_outbox')->fetchColumn();
  r13_notify($pdo,(int)$teacher['id'],'Test journal','Message de test du journal.','reservations.php');
  $o=$pdo->prepare("SELECT channel,recipient,body FROM notification_outbox WHERE id>? AND user_id=? ORDER BY id");$o->execute([$o0,$teacher['id']]);$rowsO=$o->fetchAll();
  $ch=array_column($rowsO,'channel');
  ok('Un e-mail et un SMS consignés par notification',in_array('email',$ch,true)&&in_array('sms',$ch,true),json_encode($ch));
  $sms=array_values(array_filter($rowsO,fn($x)=>$x['channel']==='sms'))[0]['body']??'';
  ok('SMS limité à 160 caractères',$sms!==''&&mb_strlen($sms)<=160);
  $mail=array_values(array_filter($rowsO,fn($x)=>$x['channel']==='email'))[0]['recipient']??'';
  ok('Adresse du destinataire renseignée',str_contains($mail,'@'),$mail);
}catch(Throwable $e){skip('Journal des envois','migration upgrade_r13_outbox_photos.sql non appliquée');}

section('AP-01 / AP-02 — API HTTP');
$base=getenv('BASE_URL')?:(PHP_SAPI!=='cli'?'http://'.($_SERVER['HTTP_HOST']??'localhost').preg_replace('#/tests/[^/]*$#','/web',$_SERVER['SCRIPT_NAME']??''):false);
if(!$base){skip('Tests HTTP','définir BASE_URL (ex. http://localhost:8080)');}
else{
  $call=function(string $m,string $path,?array $body=null,array $h=[])use($base){
    $ctx=stream_context_create(['http'=>['method'=>$m,'ignore_errors'=>true,'header'=>implode("\r\n",array_merge(['Authorization: Bearer demo-token-r2-edt','Content-Type: application/json'],$h)),'content'=>$body?json_encode($body):null]]);
    $raw=@file_get_contents(rtrim($base,'/').$path,false,$ctx);$code=(int)(preg_match('#HTTP/\S+\s+(\d+)#',$http_response_header[0]??'',$mm)?$mm[1]:0);return [$code,json_decode((string)$raw,true)];};
  $ctx=stream_context_create(['http'=>['ignore_errors'=>true]]);@file_get_contents(rtrim($base,'/').'/api/v1/availability.php?start=a&end=b',false,$ctx);
  ok('Sans jeton : 401',strpos($http_response_header[0]??'','401')!==false);
  [$c,$d]=$call('GET',"/api/v1/availability.php?room_ids=$r1,$r2,$rm&start=2031-03-10T10:00&end=2031-03-10T12:00");
  ok('Disponibilité multi-salles : 200',$c===200&&count($d['rooms']??[])===3,"HTTP $c");
  $by=[];foreach($d['rooms']??[] as $x)$by[$x['code']]=$x['availability'];
  ok('Statuts : occupied / occupied / maintenance',($by['TEST-R13-A']??'')==='occupied'&&($by['TEST-R13-M']??'')==='maintenance',json_encode($by));
  $key='test-'.bin2hex(random_bytes(6));$r5=$room('TEST-R13-E');
  $body=['room_id'=>$r5,'start_at'=>"$day 16:00:00",'end_at'=>"$day 17:00:00",'usage_type'=>'regular_course','headcount'=>10,'purpose'=>'TEST-R13 API','source'=>'R2'];
  [$c1,$d1]=$call('POST','/api/v1/reservations.php',$body,["Idempotency-Key: $key"]);[$c2,$d2]=$call('POST','/api/v1/reservations.php',$body,["Idempotency-Key: $key"]);
  ok('POST R2 : 201',$c1===201,"HTTP $c1 ".json_encode($d1));
  ok('Rejeu idempotent : même réservation',($d2['reservation_id']??0)===($d1['reservation_id']??-1)&&!empty($d2['idempotent_replay']));
  [$c3,$d3]=$call('POST','/api/v1/reservations.php',$body,['Idempotency-Key: '.$key.'-bis']);
  ok('Créneau pris : 409 avec suggestions',$c3===409&&isset($d3['suggestions']),"HTTP $c3");
  [$c4]=$call('POST','/api/v1/reservations.php',$body);ok('Sans Idempotency-Key : 422',$c4===422,"HTTP $c4");
}

cleanup($pdo,$baseNotif);
echo "\n".str_repeat('─',48)."\n\033[1mRésultat : $pass réussis, $fail échoués, $skip ignorés\033[0m\n";
exit($fail?1:0);
