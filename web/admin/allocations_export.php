<?php
require_once __DIR__ . '/../../config/i18n.php';
require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../config/auth.php';
require __DIR__ . '/../../config/r13.php';
require_login();
$role=current_role();
$isN3=$role==='rectorate';
$isN2=$role==='faculty_head';
if(!$isN3&&!$isN2&&!is_ats_room_manager()){http_response_code(403);exit('Accès réservé au gestionnaire de salles, N2 ou N3.');}
$facultyId=(int)($_SESSION['faculty_id']??0);
if(!$isN3&&$facultyId<1){http_response_code(403);exit('Périmètre faculté manquant.');}
function aeh($v):string{return htmlspecialchars((string)($v??''),ENT_QUOTES,'UTF-8');}
$semesterCode=trim((string)($_GET['semester']??''));
if($semesterCode===''){
 $q=$pdo->query("SELECT code FROM academic_semesters ORDER BY starts_on DESC LIMIT 1");
 $semesterCode=(string)($q->fetchColumn()?:'');
}
$sem=$pdo->prepare('SELECT id,code,label,starts_on,ends_on,status FROM academic_semesters WHERE code=?');$sem->execute([$semesterCode]);$semester=$sem->fetch(PDO::FETCH_ASSOC);
if(!$semester){http_response_code(404);exit('Semestre introuvable.');}
$sql="SELECT f.name faculty_name,b.code building_code,b.name building_name,r.code room_code,r.name room_name,r.room_type,
 d.name department_name,a.department_id,a.retained_by_faculty,a.status,a.published_at,
 GROUP_CONCAT(CONCAT(CASE s.weekday WHEN 1 THEN 'Lun' WHEN 2 THEN 'Mar' WHEN 3 THEN 'Mer' WHEN 4 THEN 'Jeu' WHEN 5 THEN 'Ven' WHEN 6 THEN 'Sam' ELSE 'Dim' END,' ',TIME_FORMAT(s.starts_at,'%H:%i'),'-',TIME_FORMAT(s.ends_at,'%H:%i')) ORDER BY s.weekday,s.starts_at SEPARATOR ' | ') slots
 FROM room_assignments a JOIN rooms r ON r.id=a.room_id JOIN buildings b ON b.id=r.building_id JOIN faculties f ON f.id=b.faculty_id
 LEFT JOIN departments d ON d.id=a.department_id LEFT JOIN room_assignment_slots s ON s.assignment_id=a.id
 WHERE a.semester_id=?";
$args=[(int)$semester['id']];
if(!$isN3){$sql.=' AND b.faculty_id=?';$args[]=$facultyId;}
$sql.=' GROUP BY a.id,f.name,b.code,b.name,r.code,r.name,r.room_type,d.name,a.department_id,a.retained_by_faculty,a.status,a.published_at ORDER BY f.name,b.name,r.code,d.name';
$q=$pdo->prepare($sql);$q->execute($args);$rows=$q->fetchAll(PDO::FETCH_ASSOC);
$csv=isset($_GET['csv']);
if($csv){
 header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="attributions-'.preg_replace('/[^A-Za-z0-9_-]/','-',(string)$semester['code']).'-'.($isN3?'universite':'faculte-'.$facultyId).'.csv"');
 $out=fopen('php://output','w');fwrite($out,"\xEF\xBB\xBF");
 fputcsv($out,['Semestre','Faculté','Code bâtiment','Bâtiment','Code salle','Salle','Type','Département','Conservation faculté','Statut','Date publication','Créneaux partagés'],';');
 foreach($rows as $r)fputcsv($out,[$semester['label'],$r['faculty_name'],$r['building_code'],$r['building_name'],$r['room_code'],$r['room_name'],R13_TYPE_LABELS[$r['room_type']]??$r['room_type'],$r['department_name']??'',(int)$r['retained_by_faculty']?'Oui':'Non',$r['status'],$r['published_at']??'',$r['slots']??''],';');
 fclose($out);exit;
}
?><!doctype html><html lang="<?=aeh(ubma_language())?>" dir="<?=ubma_language()==='ar'?'rtl':'ltr'?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Export des attributions | UBMA Smart Rooms</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="../assets/css/style.css"><link rel="stylesheet" href="../assets/css/premium-theme.css?v=2"><style>.wrap{max-width:1400px;margin:28px auto;padding:0 16px}@media print{.no-print{display:none!important}body{background:#fff!important}.table{font-size:10px}}</style></head><body><main class="wrap"><div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3"><div><h1 class="h2 fw-bold">Export des attributions semestrielles</h1><p class="text-muted mb-0">M8 · D-05 — <?=aeh($semester['label'])?> (<?=aeh($semester['code'])?>)</p><small class="text-muted">Périmètre : <?=$isN3?'Université — attributions rattachées aux facultés':'Faculté du compte'?></small></div><div class="d-flex gap-2 no-print"><a class="btn btn-primary" href="?semester=<?=rawurlencode($semesterCode)?>&csv=1">Exporter CSV</a><button class="btn btn-outline-secondary" onclick="window.print()">Imprimer / PDF</button><a class="btn btn-outline-secondary" href="allocations.php?semester_id=<?=(int)$semester['id']?>">Retour</a></div></div><div class="row g-3 mb-3"><div class="col-md-4"><div class="card card-body"><div class="text-muted">Attributions</div><strong class="fs-3"><?=count($rows)?></strong></div></div><div class="col-md-4"><div class="card card-body"><div class="text-muted">Publiées</div><strong class="fs-3"><?=count(array_filter($rows,fn($r)=>$r['status']==='published'))?></strong></div></div><div class="col-md-4"><div class="card card-body"><div class="text-muted">Brouillons</div><strong class="fs-3"><?=count(array_filter($rows,fn($r)=>$r['status']==='draft'))?></strong></div></div></div><div class="table-responsive"><table class="table table-striped table-bordered align-middle"><thead><tr><th>Faculté</th><th>Bâtiment</th><th>Salle</th><th>Type</th><th>Département / conservation</th><th>Statut</th><th>Créneaux partagés</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><?=aeh($r['faculty_name'])?></td><td><?=aeh($r['building_code'].' — '.$r['building_name'])?></td><td><?=aeh($r['room_code'].' — '.$r['room_name'])?></td><td><?=aeh(R13_TYPE_LABELS[$r['room_type']]??$r['room_type'])?></td><td><?=!empty($r['retained_by_faculty'])?'Conservée par la faculté':aeh($r['department_name']??'Non attribuée')?></td><td><?=aeh($r['status'])?></td><td><?=aeh($r['slots']??'—')?></td></tr><?php endforeach;?><?php if(!$rows):?><tr><td colspan="7" class="text-center text-muted">Aucune attribution enregistrée pour ce semestre dans ce périmètre.</td></tr><?php endif;?></tbody></table></div><p class="small text-muted">Les salles centrales du rectorat qui ne sont pas enregistrées dans room_assignments ne sont pas incluses dans cet export.</p></main></body></html>
