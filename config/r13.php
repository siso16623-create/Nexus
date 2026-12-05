<?php
function r13_json(array $data, int $status=200): never {
    if (function_exists('ubma_api_message')) { foreach (['error','message'] as $k) if (isset($data[$k]) && is_string($data[$k])) $data[$k]=ubma_api_message($data[$k]); }
    http_response_code($status); header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); exit;
}
function r13_priority(string $usage, bool $examPeriod=false): int {
    $outside = ['regular_course'=>1,'exam'=>2,'event'=>3,'soutenance'=>4,'meeting'=>5,'free_use'=>6];
    $during  = ['exam'=>1,'regular_course'=>2,'event'=>3,'soutenance'=>4,'meeting'=>5,'free_use'=>6];
    return ($examPeriod ? $during : $outside)[$usage] ?? 6;
}
function r13_role_can_manage(): bool { return function_exists('is_ats_room_manager') ? (is_ats_room_manager() || in_array(current_role(), ['department_head','faculty_head','rectorate'], true)) : in_array(current_role(), ['ats','department_head','faculty_head','rectorate'], true); }
function r13_role_can_maintain(): bool { return function_exists('is_ats_maintenance_manager') ? (is_ats_maintenance_manager() || in_array(current_role(), ['faculty_head','rectorate'], true)) : in_array(current_role(), ['ats','faculty_head','rectorate'], true); }
function r13_role_can_work_tickets(): bool { return (function_exists('is_ats_maintenance_manager') && (is_ats_maintenance_manager() || is_ats_maintenance_agent())) || in_array(current_role(), ['faculty_head','rectorate'], true); }
function r13_is_exam_period(PDO $pdo, string $date): bool {
    try { $q=$pdo->prepare("SELECT 1 FROM university_calendar_events WHERE event_type='exam_period' AND start_date<=? AND end_date>=? LIMIT 1"); $q->execute([$date,$date]); return (bool)$q->fetchColumn(); } catch (Throwable $e) { return false; }
}
function r13_validate_booking_window(PDO $pdo, array $p, string $start, string $end): void {
    $source=(string)($p['source']??'ui'); $role=(string)($p['role']??'student');
    if ($source==='ui' && !in_array($role,['teacher','ats','department_head','faculty_head','rectorate','lab_director'],true)) throw new RuntimeException('Le profil Étudiant (A1) ne peut pas réserver une salle.',403);
    if (!empty($p['n2_derogation']) && $role!=='faculty_head') throw new RuntimeException('Seul N2 peut accorder une dérogation au calendrier universitaire.',403);
    if ($source==='ui') { $delta=strtotime($start)-time(); if ($delta < 86400) throw new RuntimeException('Une réservation doit être demandée au moins 24 heures à l’avance (RG-10).',422); if ($delta > 90*86400) throw new RuntimeException('Une réservation UI ne peut pas dépasser 90 jours à l’avance (RG-10).',422); }
    $roomQ=$pdo->prepare('SELECT b.id AS building_id FROM rooms r JOIN buildings b ON b.id=r.building_id WHERE r.id=?'); $roomQ->execute([(int)$p['room_id']]); $buildingId=$roomQ->fetchColumn();
    if (!$buildingId) throw new RuntimeException('Bâtiment de la salle introuvable.',404);
    $cursor=new DateTimeImmutable(substr($start,0,10)); $last=new DateTimeImmutable(substr($end,0,10)); if(substr($end,11,8)==='00:00:00' && $last>$cursor) $last=$last->modify('-1 day');
    while ($cursor <= $last) { $date=$cursor->format('Y-m-d'); $dow=(int)$cursor->format('N'); if ($dow>=5) throw new RuntimeException('Le bâtiment est fermé vendredi et samedi (RG-05).',409);
        $dayStart=$date.' 07:30:00'; $dayEnd=$date.' 18:30:00';
        try { $h=$pdo->prepare('SELECT opens_at,closes_at,is_closed FROM building_opening_hours WHERE building_id=? AND weekday=? LIMIT 1'); $h->execute([(int)$buildingId,$dow]); if($hours=$h->fetch()){ if((int)$hours['is_closed']===1) throw new RuntimeException('Le bâtiment est fermé à cette date (RG-05).',409); $dayStart=$date.' '.$hours['opens_at']; $dayEnd=$date.' '.$hours['closes_at']; } } catch (PDOException $e) { if ($e->getCode()!=='42S02' && $e->getCode()!=='42S22') throw $e; }
        $segmentStart=max(strtotime($start),strtotime($date.' 00:00:00')); $nextDay=$cursor->modify('+1 day')->getTimestamp(); $segmentEnd=min(strtotime($end),$nextDay); if($segmentStart<strtotime($dayStart)||$segmentEnd>strtotime($dayEnd)) throw new RuntimeException('Le créneau dépasse les horaires d’ouverture du bâtiment (07:30–18:30, RG-05).',409);
        try { $c=$pdo->prepare("SELECT event_type FROM university_calendar_events WHERE event_type IN ('holiday','vacation') AND start_date<=? AND end_date>=? LIMIT 1"); $c->execute([$date,$date]); if($c->fetchColumn() && empty($p['n2_derogation'])) throw new RuntimeException('Réservation interdite pendant un jour férié ou des vacances (RG-04), sauf dérogation N2.',409); } catch (PDOException $e) { if ($e->getCode()!=='42S02' && $e->getCode()!=='42S22') throw $e; }
        $cursor=$cursor->modify('+1 day');
    }
}
function r13_notify(PDO $pdo, int $userId, string $title, string $message, ?string $link=null): void {
    $s=$pdo->prepare('INSERT INTO notifications(user_id,title,message,link) VALUES(?,?,?,?)'); $s->execute([$userId,$title,$message,$link]);
    // L'e-mail est mis en attente uniquement si une adresse réelle est renseignée.
    // L'envoi SMTP est effectué séparément par tools/email_outbox.php.
    try{
        $e=$pdo->prepare("INSERT INTO notification_outbox(user_id,channel,recipient,subject,body) SELECT id,'email',email,?,? FROM users WHERE id=? AND email IS NOT NULL AND email<>''");
        $e->execute([mb_substr($title,0,190),$message,$userId]);
    }catch(Throwable $x){ /* migration indisponible : notification in-app reste valide */ }
}
function r13_alternatives(PDO $pdo, int $roomId, string $start, string $end, int $headcount, array $required, int $limit=3): array {
    $sql="SELECT r.id,r.code,r.name,r.capacity_max,r.status, EXISTS(SELECT 1 FROM room_equipment re JOIN equipment e ON e.id=re.equipment_id WHERE re.room_id=r.id AND (e.code='PMR' OR LOWER(e.name) LIKE '%pmr%' OR LOWER(e.name) LIKE '%accessible%')) AS has_accessible_access FROM rooms r WHERE r.id<>? AND r.status='available' AND r.capacity_max>=? AND NOT EXISTS (SELECT 1 FROM reservations v WHERE v.room_id=r.id AND v.status IN ('pending','approved','arbitration') AND v.start_at < ? AND v.end_at > ?) ORDER BY has_accessible_access DESC, r.capacity_max ASC LIMIT 60";
    $q=$pdo->prepare($sql); $q->execute([$roomId,$headcount,$end,$start]); $rows=$q->fetchAll();
    if ($required) {
      $filtered=[]; foreach($rows as $r){$e=$pdo->prepare('SELECT e.name FROM room_equipment re JOIN equipment e ON e.id=re.equipment_id WHERE re.room_id=?');$e->execute([$r['id']]);$names=array_map('strtolower',array_column($e->fetchAll(),'name'));$ok=true;foreach($required as $need){if(!in_array(strtolower($need),$names,true)){$ok=false;break;}}if($ok)$filtered[]=$r;} $rows=$filtered;
    }
    return array_slice($rows,0,$limit);
}

/* ===================== R13 — noyau métier complété ===================== */
const R13_USAGE_LABELS=['regular_course'=>'Cours réguliers','exam'=>'Examen','event'=>'Manifestation','soutenance'=>'Soutenance','meeting'=>'Réunion','free_use'=>'Usage libre'];
const R13_STATUS_LABELS=['pending'=>'Demandée','approved'=>'Confirmée','rejected'=>'Refusée','cancelled'=>'Annulée','arbitration'=>'Arbitrage'];
const R13_USAGE_COLORS=['regular_course'=>'#2563eb','exam'=>'#dc2626','event'=>'#7c3aed','soutenance'=>'#9333ea','meeting'=>'#0d9488','free_use'=>'#64748b'];
const R13_TYPE_LABELS=['amphitheatre'=>'Amphithéâtre','td_tp'=>'TD/TP','teaching_lab'=>'Laboratoire pédagogique','meeting'=>'Réunion','videoconference'=>'Visioconférence','sports'=>'Espace sportif'];

/** Journal horodaté (ms) des validations, arbitrages, annulations, tickets et appels API. */
function r13_audit(PDO $pdo,string $entity,int $id,string $action,?string $details=null,?int $actorId=null,?string $role=null): void {
    $actorId??=isset($_SESSION['user_id'])?(int)$_SESSION['user_id']:null; $role??=$_SESSION['role']??null;
    $pdo->prepare('INSERT INTO audit_log(actor_id,actor_role,entity,entity_id,action,details) VALUES(?,?,?,?,?,?)')->execute([$actorId,$role,$entity,$id,$action,$details]);
}
function r13_timeline(PDO $pdo,string $entity,int $id): array {
    $s=$pdo->prepare('SELECT a.action,a.details,a.created_at,u.full_name FROM audit_log a LEFT JOIN users u ON u.id=a.actor_id WHERE a.entity=? AND a.entity_id=? ORDER BY a.created_at,a.id');
    $s->execute([$entity,$id]); return $s->fetchAll();
}
function r13_user_dept(PDO $pdo,int $uid): ?int { $s=$pdo->prepare('SELECT department_id FROM users WHERE id=?');$s->execute([$uid]);$d=$s->fetchColumn();return $d===false||$d===null?null:(int)$d; }

/** Règle de périmètre : ATS et N2/N3 partout ; N1 sur les salles de son département. Une demande escaladée n'est tranchée que par N2/N3. */
function r13_can_decide(PDO $pdo,array $res): bool {
    $role=current_role();
    if ($role==='rectorate') return true;
    if ($role==='faculty_head') { $q=$pdo->prepare('SELECT b.faculty_id FROM rooms r JOIN buildings b ON b.id=r.building_id WHERE r.id=?'); $q->execute([$res['room_id']]); $faculty=$q->fetchColumn(); return $faculty!==false && $faculty!==null && (int)$faculty===(int)($_SESSION['faculty_id']??0); }
    if (!empty($res['escalated'])) return false;
    if ($role==='ats') { if (!(function_exists('is_ats_room_manager') ? is_ats_room_manager() : true)) return false; $q=$pdo->prepare('SELECT b.faculty_id FROM rooms r JOIN buildings b ON b.id=r.building_id WHERE r.id=?'); $q->execute([$res['room_id']]); $faculty=$q->fetchColumn(); return $faculty!==false && $faculty!==null && (int)$faculty===(int)($_SESSION['faculty_id']??0); }
    if ($role==='department_head') {
        $s=$pdo->prepare('SELECT department_id FROM rooms WHERE id=?');$s->execute([$res['room_id']]);$rd=$s->fetchColumn();
        return $rd!==null && $rd!==false && (int)$rd===(r13_user_dept($pdo,(int)$_SESSION['user_id'])??-1);
    }
    return false;
}
/** Validation automatique configurée : un gestionnaire réservant un créneau libre est confirmé d'office. */
function r13_auto_approve(string $role,string $usage,string $source): bool {
    return $source!=='ui';
}
function r13_manager_ids(PDO $pdo, ?int $roomId=null): array {
    if ($roomId!==null) {
        $q=$pdo->prepare('SELECT r.department_id,b.faculty_id FROM rooms r JOIN buildings b ON b.id=r.building_id WHERE r.id=?');$q->execute([$roomId]);$scope=$q->fetch();if(!$scope)return [];
        $sql="SELECT id FROM users WHERE is_active=1 AND (role='rectorate' OR (role='faculty_head' AND faculty_id=?) OR (role='ats' AND ats_function='room_manager' AND faculty_id=?) OR (role='department_head' AND department_id=?))";
        $s=$pdo->prepare($sql);$s->execute([(int)$scope['faculty_id'],(int)$scope['faculty_id'],(int)($scope['department_id']??0)]);return array_map('intval',$s->fetchAll(PDO::FETCH_COLUMN));
    }
    return array_map('intval',$pdo->query("SELECT id FROM users WHERE is_active=1 AND (role IN ('department_head','faculty_head','rectorate') OR (role='ats' AND ats_function IN ('room_manager','maintenance_manager')))")->fetchAll(PDO::FETCH_COLUMN));
}

/** Créneaux libres de la même salle, même durée (jours suivants et plages de la journée). */
function r13_free_slots(PDO $pdo,int $roomId,string $start,string $end,int $limit=3): array {
    $dur=strtotime($end)-strtotime($start); $out=[]; $q=$pdo->prepare("SELECT 1 FROM reservations WHERE room_id=? AND status IN ('pending','approved','arbitration') AND start_at < ? AND end_at > ? LIMIT 1");
    $cands=[]; $day=date('Y-m-d',strtotime($start));
    foreach([1,2,-1,-2,3,4,5] as $dd) $cands[]=strtotime($start.' '.($dd>0?'+':'').$dd.' day');
    for($h=8;$h<=18;$h++){ $t=strtotime("$day $h:00:00"); if($t!==strtotime($start)) $cands[]=$t; }
    usort($cands,fn($a,$b)=>abs($a-strtotime($start))<=>abs($b-strtotime($start)));
    foreach($cands as $t){ if($t<time()) continue; $s=date('Y-m-d H:i:s',$t);$e=date('Y-m-d H:i:s',$t+$dur); $q->execute([$roomId,$e,$s]); if(!$q->fetch()) $out[]=['start'=>$s,'end'=>$e]; if(count($out)>=$limit) break; }
    return $out;
}
/** Suggestions combinées (≥3 si elles existent) : autres salles compatibles puis autres créneaux. */
function r13_suggestions(PDO $pdo,int $roomId,string $start,string $end,int $headcount,array $required): array {
    $rooms=r13_alternatives($pdo,$roomId,$start,$end,$headcount,$required,3);
    $slots=r13_free_slots($pdo,$roomId,$start,$end,max(3,6-count($rooms)));
    return ['rooms'=>$rooms,'slots'=>$slots];
}

/**
 * Création unique d'une réservation (UI, récurrence, API R2/R6) : verrou de ligne de la salle + contrôle de chevauchement
 * dans la même transaction. Retourne ['id','status','arbitration'=>bool]. Lève RuntimeException (code 409 = conflit).
 */
function r13_book(PDO $pdo,array $p): array {
    $usage=$p['usage']; $start=date('Y-m-d H:i:s',strtotime($p['start'])); $end=date('Y-m-d H:i:s',strtotime($p['end']));
    if(!isset(R13_USAGE_LABELS[$usage])||strtotime($end)<=strtotime($start)) throw new RuntimeException('Dates ou type d’usage invalides.',422);
    $actorQ=$pdo->prepare('SELECT role,ats_function,department_id,faculty_id FROM users WHERE id=? AND is_active=1');$actorQ->execute([(int)($p['user_id']??0)]);$actor=$actorQ->fetch();
    if(!$actor) throw new RuntimeException('Compte demandeur introuvable ou désactivé.',403);
    if(isset($p['role']) && $p['role']!==$actor['role']) throw new RuntimeException('Le rôle fourni ne correspond pas au compte authentifié.',403);
    $p['role']=$actor['role'];
    if (($p['source']??'ui')==='ui' && !in_array((string)$actor['role'],['teacher','ats','department_head','faculty_head','rectorate','lab_director'],true)) throw new RuntimeException('Le profil Étudiant (A1) ne peut pas réserver une salle.',403);
    if(empty($p['allow_past'])&&strtotime($start)<time()-60) throw new RuntimeException('Le créneau est dans le passé.',422);
    if(trim((string)$p['purpose'])==='') throw new RuntimeException('Le motif est obligatoire.',422);
    r13_validate_booking_window($pdo,$p,$start,$end);
    $own=!$pdo->inTransaction(); if($own)$pdo->beginTransaction();
    try{
        $l=$pdo->prepare('SELECT r.id,r.capacity_max,r.capacity_nominal,r.status,r.room_type,r.capacity_exam,r.department_id,b.faculty_id FROM rooms r JOIN buildings b ON b.id=r.building_id WHERE r.id=? FOR UPDATE');$l->execute([(int)$p['room_id']]);$r=$l->fetch();
        if(!$r) throw new RuntimeException('Salle introuvable.',404);
        if($actor['role']==='lab_director'){ if($r['room_type']!=='teaching_lab') throw new RuntimeException('Directeur de laboratoire : la réservation est limitée aux laboratoires pédagogiques.',403); if($actor['department_id']===null || $r['department_id']===null || (int)$r['department_id']!==(int)$actor['department_id']) throw new RuntimeException('Le directeur de laboratoire ne peut réserver que les laboratoires de son département.',403); }
        if($actor['role']==='department_head' && ((int)($r['department_id']??0)!==(int)($actor['department_id']??0))) throw new RuntimeException('Cette salle ne relève pas de votre département (N1).',403);
        if($actor['role']==='faculty_head' && ((int)$r['faculty_id']!==(int)($actor['faculty_id']??0))) throw new RuntimeException('Cette salle ne relève pas de votre faculté (N2).',403);
        if($actor['role']==='ats' && ($actor['ats_function']??'room_manager')==='room_manager' && ((int)$r['faculty_id']!==(int)($actor['faculty_id']??0))) throw new RuntimeException('Cette salle ne relève pas de votre faculté A3.',403);
        if($r['status']!=='available') throw new RuntimeException('Cette salle est en maintenance.',409);
        $capacity=(int)$r['capacity_max']; if($usage==='exam') $capacity=(int)($r['capacity_exam'] ?: max(1,(int)floor((int)$r['capacity_nominal']*0.5))); if((int)$p['headcount']>$capacity) throw new RuntimeException('Effectif supérieur à la capacité applicable ('.$capacity.').',422);
        $req=array_values(array_filter(array_map('trim',(array)($p['required']??[]))));
        if($req){$e=$pdo->prepare('SELECT LOWER(e.name) FROM room_equipment re JOIN equipment e ON e.id=re.equipment_id WHERE re.room_id=?');$e->execute([$r['id']]);$have=$e->fetchAll(PDO::FETCH_COLUMN);
            $miss=array_values(array_filter($req,fn($x)=>!in_array(mb_strtolower($x),$have,true))); if($miss) throw new RuntimeException('Équipement manquant : '.implode(', ',$miss),409);}
        $c=$pdo->prepare("SELECT v.id,v.user_id,v.priority_rank,v.usage_type,u.department_id FROM reservations v LEFT JOIN users u ON u.id=v.user_id WHERE v.room_id=? AND v.status IN ('pending','approved','arbitration') AND v.start_at < ? AND v.end_at > ? FOR UPDATE");
        $c->execute([$r['id'],$end,$start]);$conf=$c->fetchAll();$examPeriod=r13_is_exam_period($pdo,substr($start,0,10));$rank=r13_priority($usage,$examPeriod);$status='pending';$escalated=0;$reason=$p['marker']??null;
        if($conf){
            foreach($conf as $x) if($rank>=r13_priority((string)($x['usage_type']??'free_use'),$examPeriod)) throw new RuntimeException('Créneau déjà occupé par une réservation de priorité égale ou supérieure.',409);
            $status='arbitration'; $myDept=r13_user_dept($pdo,(int)$p['user_id']);
            foreach($conf as $x) if($x['department_id']!==null&&$myDept!==null&&(int)$x['department_id']!==$myDept) $escalated=1;
            $reason=($reason?$reason.' | ':'').'Priorité supérieure : arbitrage'.($escalated?' escaladé au responsable de faculté (N2).':' par le responsable de salle.');
        } elseif(r13_auto_approve((string)($p['role']??'student'),$usage,(string)($p['source']??'ui'))) $status='approved';
        $i=$pdo->prepare('INSERT INTO reservations(room_id,title,requester,start_at,end_at,status,notes,user_id,usage_type,headcount,purpose,required_equipment,priority_rank,decision_reason,source,series_id,qr_token,escalated) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
        $i->execute([$r['id'],mb_substr($p['purpose'],0,180),$p['full_name'],$start,$end,$status,$p['purpose'],(int)$p['user_id'],$usage,(int)$p['headcount'],mb_substr($p['purpose'],0,255),$req?json_encode($req,JSON_UNESCAPED_UNICODE):null,$rank,$reason,$p['source']??'ui',$p['series_id']??null,bin2hex(random_bytes(16)),$escalated]);
        $id=(int)$pdo->lastInsertId();
        r13_audit($pdo,'reservation',$id,'requested','Statut initial : '.$status.' · source '.($p['source']??'ui').($escalated?' · escaladé N2':''),(int)$p['user_id'],$p['role']??null);
        foreach($conf as $x){ if($x['user_id']){ r13_notify($pdo,(int)$x['user_id'],'Arbitrage sur votre créneau','Une demande de priorité supérieure vise votre créneau. Votre réservation reste valide jusqu’à la décision.','reservations.php'); r13_audit($pdo,'reservation',(int)$x['id'],'arbitration_opened','Demande #'.$id.' de priorité supérieure',(int)$p['user_id'],$p['role']??null);} }
        r13_notify($pdo,(int)$p['user_id'],$status==='approved'?'Réservation confirmée':'Demande enregistrée',$status==='approved'?'Votre réservation est confirmée.':'Votre demande est en attente de décision.','reservations.php');
        if($status!=='approved') foreach(r13_manager_ids($pdo,(int)$r['id']) as $m) r13_notify($pdo,$m,$status==='arbitration'?'Arbitrage requis':'Nouvelle demande de réservation','Demande #'.$id.' à traiter.','reservations.php');
        if($own)$pdo->commit();
        return ['id'=>$id,'status'=>$status,'arbitration'=>$status==='arbitration','escalated'=>(bool)$escalated];
    }catch(Throwable $e){ if($own&&$pdo->inTransaction())$pdo->rollBack(); throw $e; }
}

/** Changement de statut (confirmer / refuser / annuler) avec notification et journal. */
function r13_decide(PDO $pdo,int $id,string $action,string $reason): void {
    $pdo->beginTransaction();
    try{
        $s=$pdo->prepare('SELECT * FROM reservations WHERE id=? FOR UPDATE');$s->execute([$id]);$v=$s->fetch(); if(!$v) throw new RuntimeException('Réservation introuvable.');
        $uid=(int)$_SESSION['user_id'];
        if($action==='cancel'){
            if(!in_array($v['status'],['pending','approved','arbitration'],true)) throw new RuntimeException('Cette réservation ne peut plus être annulée.');
            if((int)$v['user_id']!==$uid && !r13_can_decide($pdo,$v)) throw new RuntimeException('Annulation non autorisée.');
            $new='cancelled';
        } else {
            if(!in_array($v['status'],['pending','arbitration'],true)) throw new RuntimeException('Demande déjà traitée.');
            if(!r13_can_decide($pdo,$v)) throw new RuntimeException(!empty($v['escalated'])?'Cette demande est escaladée : seule la faculté (N2) ou le rectorat peut trancher.':'Hors de votre périmètre.');
            if($action==='reject'&&trim($reason)==='') throw new RuntimeException('Un motif est obligatoire pour refuser.');
            $new=$action==='approve'?'approved':'rejected';
            if($new==='approved'){
                $c=$pdo->prepare("SELECT id,user_id,priority_rank,usage_type FROM reservations WHERE room_id=? AND id<>? AND status IN ('pending','approved','arbitration') AND start_at < ? AND end_at > ? FOR UPDATE");$c->execute([$v['room_id'],$id,$v['end_at'],$v['start_at']]);
                foreach($c->fetchAll() as $old){
                    if($v['status']!=='arbitration'||r13_priority((string)$old['usage_type'],r13_is_exam_period($pdo,substr($v['start_at'],0,10)))<=r13_priority((string)$v['usage_type'],r13_is_exam_period($pdo,substr($v['start_at'],0,10)))) throw new RuntimeException('Conflit avec une réservation de priorité égale ou supérieure.');
                    $pdo->prepare("UPDATE reservations SET status='cancelled',decision_reason=? WHERE id=?")->execute(['Déplacée après arbitrage (demande #'.$id.').',$old['id']]);
                    r13_audit($pdo,'reservation',(int)$old['id'],'displaced','Remplacée par la demande prioritaire #'.$id);
                    if($old['user_id']){ $alt=r13_suggestions($pdo,(int)$v['room_id'],$v['start_at'],$v['end_at'],(int)$v['headcount'],[]); $txt=$alt['rooms']?' Salles alternatives : '.implode(', ',array_column($alt['rooms'],'code')).'.':''; r13_notify($pdo,(int)$old['user_id'],'Réservation déplacée après arbitrage','Une réservation plus prioritaire a été confirmée sur votre créneau.'.$txt,'reservations.php'); }
                }
            }
        }
        $pdo->prepare('UPDATE reservations SET status=?,decision_reason=? WHERE id=?')->execute([$new,$reason!==''?$reason:$v['decision_reason'],$id]);
        r13_audit($pdo,'reservation',$id,$new,$reason!==''?$reason:null);
        if($v['user_id']&&(int)$v['user_id']!==$uid) r13_notify($pdo,(int)$v['user_id'],'Réservation : '.R13_STATUS_LABELS[$new],$new==='approved'?'Votre demande est confirmée.':($new==='rejected'?'Votre demande est refusée. Motif : '.$reason:'Votre réservation a été annulée.'),'reservations.php');
        $pdo->commit();
    }catch(Throwable $e){ if($pdo->inTransaction())$pdo->rollBack(); throw $e; }
}

/** Relance unique des demandes de réservation toujours en attente après 48 heures. À exécuter par tools/reminders.php. */
function r13_generate_reservation_reminders(PDO $pdo): int {
    $q=$pdo->query("SELECT v.id,v.room_id,v.user_id,v.created_at,r.code AS room_code FROM reservations v JOIN rooms r ON r.id=v.room_id WHERE v.status IN ('pending','arbitration') AND v.created_at<=DATE_SUB(NOW(),INTERVAL 48 HOUR) AND NOT EXISTS (SELECT 1 FROM reservation_reminders rr WHERE rr.reservation_id=v.id)");
    $count=0;
    foreach($q->fetchAll() as $v){
        try { $pdo->prepare('INSERT INTO reservation_reminders(reservation_id) VALUES(?)')->execute([(int)$v['id']]); }
        catch(PDOException $e){ if((string)$e->getCode()==='23000') continue; throw $e; }
        $message='La demande #'.(int)$v['id'].' pour la salle '.$v['room_code'].' est toujours en attente après 48 heures. Merci de la traiter.';
        foreach(r13_manager_ids($pdo,(int)$v['room_id']) as $managerId){
            r13_notify($pdo,$managerId,'Relance réservation après 48 h',$message,'reservations.php');
        }
        r13_audit($pdo,'reservation',(int)$v['id'],'reminder_48h','Relance automatique après 48 heures',null,'system');
        $count++;
    }
    return $count;
}

/** Mock R7 MGx / SYGFIP (MA-06) : accord si le devis est ≤ plafond, refus sinon. Référence déterministe. */
function r13_r7_validate(float $amount,string $ticketNumber): array {
    $ceiling=150000.0; $ok=$amount>0&&$amount<=$ceiling;
    return ['decision'=>$ok?'approved':'rejected','reference'=>'R7-'.strtoupper(substr(sha1($ticketNumber.$amount),0,8)),'ceiling'=>$ceiling,'reason'=>$ok?'Crédit disponible sur la ligne maintenance.':'Montant supérieur au plafond délégué ('.number_format($ceiling,0,',',' ').' DA) : visa supérieur requis.'];
}

/** Traite les délais RG-12/RG-13. À appeler par le planificateur ; chaque niveau est notifié une seule fois. */
function r13_process_maintenance_escalations(PDO $pdo): int {
    $q=$pdo->query("SELECT t.*,r.building_id,b.faculty_id FROM maintenance_tickets t JOIN rooms r ON r.id=t.room_id JOIN buildings b ON b.id=r.building_id WHERE t.status IN ('reported','planned','in_progress') AND t.due_at IS NOT NULL AND t.due_at<=NOW() AND t.escalation_level<2");
    $changed=0;
    foreach($q->fetchAll() as $t){
        $duration=max(3600,strtotime((string)$t['due_at'])-strtotime((string)$t['created_at']));
        $level=(int)$t['escalation_level'];
        if($level<1){
            $m=$pdo->prepare("SELECT id FROM users WHERE is_active=1 AND role='ats' AND ats_function='maintenance_manager' AND faculty_id=?");$m->execute([(int)$t['faculty_id']]);
            foreach($m->fetchAll(PDO::FETCH_COLUMN) as $uid) r13_notify($pdo,(int)$uid,'Escalade maintenance — délai dépassé',$t['ticket_number'].' a dépassé son échéance '.$t['due_at'].'.','maintenance.php');
            $pdo->prepare('UPDATE maintenance_tickets SET escalation_level=1 WHERE id=? AND escalation_level=0')->execute([$t['id']]);
            r13_audit($pdo,'ticket',(int)$t['id'],'escalation_1','Délai initial dépassé : responsable maintenance');$level=1;$changed++;
        }
        if($level<2 && time()>=strtotime((string)$t['due_at'])+$duration){
            $n=$pdo->prepare("SELECT id FROM users WHERE is_active=1 AND role='faculty_head' AND faculty_id=?");$n->execute([(int)$t['faculty_id']]);
            foreach($n->fetchAll(PDO::FETCH_COLUMN) as $uid) r13_notify($pdo,(int)$uid,'Seconde escalade maintenance — N2',$t['ticket_number'].' a dépassé le double de son délai initial.','maintenance.php');
            $pdo->prepare('UPDATE maintenance_tickets SET escalation_level=2 WHERE id=? AND escalation_level=1')->execute([$t['id']]);
            r13_audit($pdo,'ticket',(int)$t['id'],'escalation_2','Double du délai dépassé : N2');$changed++;
        }
    }
    return $changed;
}

/* ===================== M9 — Contrats de maintenance préventive ===================== */
const R13_FREQ=['monthly'=>1,'quarterly'=>3,'semiannual'=>6,'annual'=>12];
const R13_FREQ_LABELS=['monthly'=>'Mensuelle','quarterly'=>'Trimestrielle','semiannual'=>'Semestrielle','annual'=>'Annuelle'];
/** overdue (échéance dépassée) | soon (≤ 14 jours) | ok | ended */
function r13_contract_state(array $c,?string $today=null): string {
    if(($c['status']??'active')!=='active') return 'ended';
    $t=strtotime($today??date('Y-m-d')); $d=strtotime($c['next_due']);
    return $d<$t?'overdue':($d<=$t+14*86400?'soon':'ok');
}
/** Génère (une seule fois par échéance) un rappel + notification aux gestionnaires pour les contrats dus dans $leadDays jours. */
function r13_generate_reminders(PDO $pdo,int $leadDays=7): int {
    $q=$pdo->prepare("SELECT c.id,c.provider,c.subject,c.next_due FROM maintenance_contracts c WHERE c.status='active' AND c.next_due<=DATE_ADD(CURDATE(),INTERVAL ? DAY) AND NOT EXISTS(SELECT 1 FROM contract_reminders r WHERE r.contract_id=c.id AND r.due_date=c.next_due)");
    $q->execute([$leadDays]); $n=0;
    foreach($q->fetchAll() as $c){
        try{ $pdo->prepare('INSERT INTO contract_reminders(contract_id,due_date) VALUES(?,?)')->execute([$c['id'],$c['next_due']]); }
        catch(PDOException $e){ continue; } // déjà généré par un autre processus
        $late=strtotime($c['next_due'])<strtotime(date('Y-m-d'));
        foreach(r13_manager_ids($pdo) as $m) r13_notify($pdo,$m,$late?'Contrat préventif en retard':'Contrat préventif à échéance',$c['subject'].' — '.$c['provider'].' · échéance '.$c['next_due'],'contracts.php');
        r13_audit($pdo,'contract',(int)$c['id'],'reminder','Échéance '.$c['next_due'],0,'system'); $n++;
    }
    return $n;
}
/** Enregistre un contrôle, avance l'échéance selon la fréquence et, si anomalies, ouvre un ticket de maintenance. Retourne la nouvelle échéance. */
function r13_record_check(PDO $pdo,int $contractId,string $date,string $result,?float $cost,string $notes,int $userId,bool $createTicket): string {
    if(!in_array($result,['ok','issues'],true)||!preg_match('/^\d{4}-\d{2}-\d{2}$/',$date)) throw new RuntimeException('Contrôle invalide.',422);
    $pdo->beginTransaction();
    try{
        $s=$pdo->prepare("SELECT * FROM maintenance_contracts WHERE id=? FOR UPDATE");$s->execute([$contractId]);$c=$s->fetch();
        if(!$c||$c['status']!=='active') throw new RuntimeException('Contrat introuvable ou clos.',404);
        $pdo->prepare('INSERT INTO contract_checks(contract_id,checked_at,result,cost,notes,performed_by) VALUES(?,?,?,?,?,?)')->execute([$contractId,$date,$result,$cost,$notes!==''?$notes:null,$userId]);
        $m=R13_FREQ[$c['frequency']]; $due=new DateTime($c['next_due']); $chk=new DateTime($date);
        do{ $due->modify("+$m month"); }while($due<=$chk);
        $new=$due->format('Y-m-d'); $pdo->prepare('UPDATE maintenance_contracts SET next_due=? WHERE id=?')->execute([$new,$contractId]);
        r13_audit($pdo,'contract',$contractId,'check_'.$result,'Contrôle du '.$date.' · prochaine échéance '.$new,$userId);
        if($result==='issues'&&$createTicket){
            $r=$pdo->prepare('SELECT room_id FROM contract_rooms WHERE contract_id=? ORDER BY room_id LIMIT 1');$r->execute([$contractId]);$room=$r->fetchColumn();
            if($room){ $tn='R13-MA-'.date('ymd').'-'.strtoupper(bin2hex(random_bytes(3)));
                $pdo->prepare('INSERT INTO maintenance_tickets(ticket_number,room_id,reporter_id,description,urgency) VALUES(?,?,?,?,?)')->execute([$tn,$room,$userId,'Contrôle préventif — anomalies ('.$c['subject'].', '.$c['provider'].') : '.($notes?:'voir contrôle'),'medium']);
                $tid=(int)$pdo->lastInsertId();$pdo->prepare('INSERT INTO maintenance_timeline(ticket_id,actor_id,action,details) VALUES(?,?,?,?)')->execute([$tid,$userId,'reported','Créé depuis le contrat préventif #'.$contractId]);
                r13_audit($pdo,'ticket',$tid,'reported','Depuis contrat #'.$contractId,$userId); }
        }
        $pdo->commit(); return $new;
    }catch(Throwable $e){ if($pdo->inTransaction())$pdo->rollBack(); throw $e; }
}

/** AP-04 : place un événement signé dans la file webhook pour les intégrations configurées. */
function r13_webhook_enqueue(PDO $pdo, string $event, array $payload): int {
    $json=json_encode(['event'=>$event,'occurred_at'=>gmdate('c'),'data'=>$payload],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    if($json===false) throw new RuntimeException('Webhook payload encoding failed.');
    $count=0;
    foreach(['R2','R6'] as $client){
        $url=trim((string)getenv('R13_WEBHOOK_'.$client.'_URL'));
        $secret=(string)getenv('R13_WEBHOOK_'.$client.'_SECRET');
        if($url==='' || $secret==='') continue;
        if(!filter_var($url,FILTER_VALIDATE_URL) || strtolower((string)parse_url($url,PHP_URL_SCHEME))!=='https') continue;
        $q=$pdo->prepare("INSERT INTO webhook_deliveries(client,event_name,target_url,payload_json,status,attempts,next_attempt_at) VALUES(?,?,?,?, 'pending',0,NOW())");
        $q->execute([$client,$event,$url,$json]); $count++;
    }
    return $count;
}
