<?php
require_once __DIR__ . '/../config/i18n.php';

require __DIR__.'/../config/database.php'; require __DIR__.'/../config/auth.php'; require __DIR__.'/../config/r13.php';
require_login(); $reportAllowed=is_ats_room_manager()||in_array(current_role(),['faculty_head','rectorate'],true);if(!$reportAllowed){http_response_code(403);exit('Accès refusé : rapport réservé aux responsables de périmètre.');}
$reportFaculty=(is_ats_room_manager()||current_role()==='faculty_head')?(int)($_SESSION['faculty_id']??0):0;
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
$month=preg_match('/^\d{4}-\d{2}$/',(string)($_GET['month']??''))?$_GET['month']:date('Y-m');
$from=strtotime($month.'-01 00:00:00');$to=strtotime('+1 month',$from);
// Capacité théorique basée sur le planning universitaire configuré.
// Les pauses ne sont pas comptées. À défaut de migration STEP 15, les 6 créneaux
// de cours par défaut (08:00–12:30 et 13:00–17:30) sont utilisés.
$defaultSlots = [
 ['kind'=>'class','start'=>'08:00','end'=>'09:30'],
 ['kind'=>'class','start'=>'09:30','end'=>'11:00'],
 ['kind'=>'class','start'=>'11:00','end'=>'12:30'],
 ['kind'=>'break','start'=>'12:30','end'=>'13:00'],
 ['kind'=>'class','start'=>'13:00','end'=>'14:30'],
 ['kind'=>'class','start'=>'14:30','end'=>'16:00'],
 ['kind'=>'class','start'=>'16:00','end'=>'17:30'],
];
$scheduleSource='horaires par défaut';
try {
    $setting=$pdo->query("SELECT slots_json FROM university_schedule_settings WHERE id=1")->fetch(PDO::FETCH_ASSOC);
    $configured=json_decode((string)($setting['slots_json']??''),true);
    if(is_array($configured) && count($configured)>0) {
        $validSlots=[];
        foreach($configured as $slot) {
            if(($slot['kind']??'')!=='class') continue;
            $a=(string)($slot['start']??''); $b=(string)($slot['end']??'');
            if(preg_match('/^(?:[01]\\d|2[0-3]):[0-5]\\d$/',$a) && preg_match('/^(?:[01]\\d|2[0-3]):[0-5]\\d$/',$b) && $b>$a) $validSlots[]=['start'=>$a,'end'=>$b];
        }
        if($validSlots){$defaultSlots=$validSlots;$scheduleSource='horaires universitaires configurés';}
    }
} catch(Throwable $e) { /* Migration STEP 15 facultative : conserver les horaires documentés par défaut. */ }
$classSlots=array_values(array_filter($defaultSlots,fn($x)=>($x['kind']??'class')==='class'));
$workingDates=[];
for($t=$from;$t<$to;$t=strtotime('+1 day',$t)) if((int)date('N',$t)<=6) $workingDates[]=date('Y-m-d',$t);
$availableMinutes=count($workingDates)*array_sum(array_map(function($slot){[$h1,$m1]=array_map('intval',explode(':',$slot['start']));[$h2,$m2]=array_map('intval',explode(':',$slot['end']));return ($h2*60+$m2)-($h1*60+$m1);},$classSlots));
$avail=round($availableMinutes/60,2);
$rooms=$pdo->query('SELECT r.id,r.code,r.name,r.room_type,b.name building FROM rooms r JOIN buildings b ON b.id=r.building_id'.($reportFaculty?' WHERE b.faculty_id='.(int)$reportFaculty:'').' ORDER BY r.code')->fetchAll();
$stat=[];foreach($rooms as $r)$stat[$r['id']]=['h'=>0.0,'n'=>0]+$r;$peak=array_fill(8,12,0.0);
$q=$pdo->prepare("SELECT v.room_id,v.start_at,v.end_at FROM reservations v JOIN rooms r ON r.id=v.room_id JOIN buildings b ON b.id=r.building_id WHERE v.status='approved' AND v.start_at < ? AND v.end_at > ?".($reportFaculty?' AND b.faculty_id='.(int)$reportFaculty:''));$q->execute([date('Y-m-d H:i:s',$to),date('Y-m-d H:i:s',$from)]);
foreach($q->fetchAll() as $v){
 $s0=max(strtotime($v['start_at']),$from);$e0=min(strtotime($v['end_at']),$to);if($e0<=$s0||!isset($stat[$v['room_id']]))continue;
 $reserved=0;
 foreach($workingDates as $day) foreach($classSlots as $slot) {
   $slotStart=strtotime($day.' '.$slot['start'].':00');$slotEnd=strtotime($day.' '.$slot['end'].':00');
   $overlap=max(0,min($e0,$slotEnd)-max($s0,$slotStart));
   if($overlap>0)$reserved+=$overlap/60;
 }
 $stat[$v['room_id']]['h']+=$reserved/60;
 if($reserved>0)$stat[$v['room_id']]['n']++;
 for($t=strtotime(date('Y-m-d H:00:00',$s0));$t<$e0;$t+=3600){$hr=(int)date('G',$t);if(isset($peak[$hr]))$peak[$hr]+=(min($e0,$t+3600)-max($s0,$t))/3600;}
}
foreach($stat as &$x){$x['rate']=$availableMinutes?min(100,round(($x['h']*60)/$availableMinutes*100,1)):0;} unset($x);
usort($stat,fn($a,$b)=>$b['rate']<=>$a['rate']);
if(isset($_GET['csv'])){header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="occupation-'.$month.'.csv"');$o=fopen('php://output','w');fwrite($o,"\xEF\xBB\xBF");
 fputcsv($o,['Salle','Nom','Bâtiment','Type','Réservations','Heures réservées','Heures disponibles (planning officiel)','Taux d\'occupation %'],';');
 foreach($stat as $x)fputcsv($o,[$x['code'],$x['name'],$x['building'],R13_TYPE_LABELS[$x['room_type']]??$x['room_type'],$x['n'],round($x['h'],1),$avail,$x['rate']],';');exit;}
$under=array_filter($stat,fn($x)=>$x['rate']<15);$maxPeak=max($peak)?:1;$avg=$stat?round(array_sum(array_column($stat,'rate'))/count($stat),1):0;
?><!doctype html><html lang="<?= htmlspecialchars(ubma_language(), ENT_QUOTES, 'UTF-8') ?>" dir="<?= ubma_language()==="ar"?"rtl":"ltr" ?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Rapport d'occupation | UBMA Smart Rooms</title><link rel="icon" type="image/svg+xml" href="assets/img/favicon.svg"><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="assets/css/style.css">
<style>.wrap{max-width:1200px;margin:28px auto;padding:0 16px}.panel{margin-bottom:20px}.muted{color:#64748b;font-size:13px}.bar{height:10px;border-radius:8px;background:#e8eef7;overflow:hidden}.bar i{display:block;height:100%;border-radius:8px;background:linear-gradient(90deg,#22d3ee,#2563eb);transform-origin:left;animation:grow 1s cubic-bezier(.16,1,.3,1) both}@keyframes grow{from{transform:scaleX(0)}}.col-h{display:flex;align-items:flex-end;gap:8px;height:150px}.col-h div{flex:1;text-align:center;font-size:11px;color:#64748b}.col-h i{display:block;border-radius:8px 8px 0 0;background:linear-gradient(180deg,#a78bfa,#2563eb);animation:up 1s cubic-bezier(.16,1,.3,1) both;transform-origin:bottom}@keyframes up{from{transform:scaleY(0)}}@media print{form,a[href],.lion-aurora,.lion-progress,.lion-top{display:none!important}body{background:#fff!important}body::after{display:none}}
</style>
<link rel="stylesheet" href="assets/css/premium-theme.css?v=2"><link rel="stylesheet" href="assets/css/lion.css?v=2"><link rel="stylesheet" href="assets/css/language-switcher.css?v=6"><link rel="stylesheet" href="assets/css/theme-mode.css?v=3"><link rel="stylesheet" href="assets/css/back-button.css?v=1"></head><body><main class="wrap"><a href="dashboard.php" class="ubma-back-button" aria-label="← Tableau de bord"><span aria-hidden="true">←</span></a>
<div class="d-flex justify-content-between flex-wrap gap-2 mt-3"><h1 class="h2 fw-bold">Rapport mensuel d'occupation <small class="text-primary">M7</small></h1><form class="d-flex gap-2"><input class="form-control" type="month" name="month" value="<?=h($month)?>" onchange="this.form.submit()"><a class="btn btn-outline-primary" href="?month=<?=h($month)?>&csv=1">Export CSV</a><button type="button" class="btn btn-outline-secondary" onclick="window.print()">Export PDF</button></form></div>
<div class="row g-3 my-1"><div class="col-md-4"><div class="stat-card"><div class="muted">Taux moyen · créneaux de cours uniquement</div><div class="stat-value"><?=$avg?>%</div></div></div><div class="col-md-4"><div class="stat-card"><div class="muted">Salles sous-utilisées (&lt; 15 %)</div><div class="stat-value"><?=count($under)?></div></div></div><div class="col-md-4"><div class="stat-card"><div class="muted">Heure de pointe</div><div class="stat-value"><?=array_search(max($peak),$peak)?> h</div></div></div></div>
<section class="panel mt-3"><p class="muted mb-2">Base de calcul : <?=h($scheduleSource)?> · <?=count($workingDates)?> jours ouvrés (lundi–samedi) · <?=round($avail,2)?> heures théoriques par salle. Les pauses et les réservations hors créneaux de cours sont exclues. Ce taux est calculé à partir des réservations approuvées dans R13 ; il ne représente pas encore l’occupation physique mesurée.</p><h2 class="h5 fw-bold">Heures de pointe</h2><div class="col-h"><?php foreach($peak as $hr=>$v):?><div><i style="height:<?=round($v/$maxPeak*120)+2?>px" title="<?=round($v,1)?> h"></i><?=$hr?>h</div><?php endforeach;?></div></section>
<section class="panel"><h2 class="h5 fw-bold">Taux d'occupation par salle</h2><div class="table-responsive"><table class="table"><thead><tr><th>Salle</th><th>Bâtiment</th><th>Réserv.</th><th>Heures</th><th style="width:34%">Taux</th></tr></thead><tbody><?php foreach($stat as $x):?><tr><td><b><?=h($x['code'])?></b> <span class="muted"><?=h(R13_TYPE_LABELS[$x['room_type']]??'')?></span></td><td><?=h($x['building'])?></td><td><?=$x['n']?></td><td><?=round($x['h'],1)?></td><td><div class="d-flex align-items-center gap-2"><div class="bar flex-grow-1"><i style="width:<?=$x['rate']?>%"></i></div><b><?=$x['rate']?>%</b><?=$x['rate']<15?'<span class="badge text-bg-warning">Sous-utilisée</span>':''?></div></td></tr><?php endforeach;?></tbody></table></div></section></main><script src="assets/js/premium-motion.js?v=2" defer></script><script src="assets/js/lion.js?v=2" defer></script><script src="assets/js/language-switcher.js?v=6" defer></script><script src="assets/js/theme-mode.js?v=3" defer></script></body></html>
