<?php
require_once __DIR__ . '/../../../config/i18n.php';
require __DIR__.'/../../../config/database.php';
header('Content-Type: application/json; charset=utf-8');
function out($d,$s=200){if(isset($d['error'])&&is_string($d['error']))$d['error']=ubma_api_message($d['error']);if(isset($d['message'])&&is_string($d['message']))$d['message']=ubma_api_message($d['message']);http_response_code($s);echo json_encode($d,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
$token='';$h=array_change_key_case(getallheaders(),CASE_LOWER);if(isset($h['authorization'])&&preg_match('/Bearer\s+(\S+)/i',$h['authorization'],$m))$token=$m[1];
if(!$token)out(['error'=>'Bearer token required'],401);
$u=$pdo->prepare('SELECT id FROM users WHERE api_token=? AND is_active=1');$u->execute([$token]);if(!$u->fetch())out(['error'=>'Invalid API token'],401);
$ids=array_values(array_unique(array_filter(array_map('intval',explode(',',(string)($_GET['room_ids']??($_GET['room_id']??'')))))));
$start=(string)($_GET['start']??'');$end=(string)($_GET['end']??'');
$ts=strtotime($start);$te=strtotime($end);
if(!$start||!$end||$ts===false||$te===false||$te<=$ts)out(['error'=>'start and end are required (end after start)'],422);
$s=date('Y-m-d H:i:s',$ts);$e=date('Y-m-d H:i:s',$te);$sd=date('Y-m-d',$ts);$ed=date('Y-m-d',$te-1);
$sql="SELECT r.id,r.code,r.name,r.status,r.capacity_max,b.id building_id,
 (SELECT COUNT(*) FROM reservations v WHERE v.room_id=r.id AND v.status IN ('pending','approved','arbitration') AND v.start_at < ? AND v.end_at > ?) busy
 FROM rooms r JOIN buildings b ON b.id=r.building_id";
$a=[$e,$s];if($ids){$sql.=' WHERE r.id IN ('.implode(',',array_fill(0,count($ids),'?')).')';$a=array_merge($a,$ids);}
$q=$pdo->prepare($sql.' ORDER BY r.code LIMIT 500');$q->execute($a);$rows=$q->fetchAll(PDO::FETCH_ASSOC);
if($ids&&!$rows)out(['error'=>'Room not found'],404);
$calendar=$pdo->prepare("SELECT event_type,title FROM university_calendar_events WHERE start_date<=? AND end_date>=? AND (department_id IS NULL OR department_id=(SELECT department_id FROM rooms WHERE id=?)) ORDER BY FIELD(event_type,'holiday','vacation') LIMIT 1");
$hours=$pdo->prepare('SELECT weekday,opens_at,closes_at,is_closed FROM building_opening_hours WHERE building_id=?');
$rooms=[];
foreach($rows as $r){
 $availability='free';$reasonCode='AVAILABLE';$reason='No conflict detected';
 if($r['status']==='maintenance'){$availability='maintenance';$reasonCode='MAINTENANCE';$reason='Room is under maintenance';}
 else {
  $calendar->execute([$ed,$sd,(int)$r['id']]);$event=$calendar->fetch(PDO::FETCH_ASSOC);
  if($event){$availability=$event['event_type']==='holiday'?'holiday':'vacation';$reasonCode=strtoupper($event['event_type']);$reason=$event['title'];}
  else {
   $hours->execute([(int)$r['building_id']]);$byDay=[];foreach($hours->fetchAll(PDO::FETCH_ASSOC) as $hrow)$byDay[(int)$hrow['weekday']]=$hrow;
   $closed=false;$cursor=strtotime($sd);$last=strtotime($ed);
   for($day=$cursor;$day<=$last;$day=strtotime('+1 day',$day)){
    $weekday=(int)date('N',$day);if(!isset($byDay[$weekday]))continue;
    $hrow=$byDay[$weekday];$from=$day===$cursor?date('H:i:s',$ts):'00:00:00';$to=$day===$last?date('H:i:s',$te):'23:59:59';
    if((int)$hrow['is_closed']===1||$hrow['opens_at']===null||$hrow['closes_at']===null||$from<$hrow['opens_at']||$to>$hrow['closes_at']){$closed=true;break;}
   }
   if($closed){$availability='closed';$reasonCode='OUTSIDE_OPENING_HOURS';$reason='Requested interval is outside building opening hours';}
   elseif((int)$r['busy']>0){$availability='occupied';$reasonCode='RESERVATION_CONFLICT';$reason='An existing reservation overlaps this interval';}
  }
 }
 $rooms[]=['id'=>(int)$r['id'],'code'=>$r['code'],'name'=>$r['name'],'capacity_max'=>(int)$r['capacity_max'],'availability'=>$availability,'reason_code'=>$reasonCode,'reason'=>$reason];
}
out(['api_version'=>'v1','start'=>$s,'end'=>$e,'rooms'=>$rooms]+(count($rooms)===1?['room'=>$rooms[0],'availability'=>$rooms[0]['availability'],'reason_code'=>$rooms[0]['reason_code']]:[]));
