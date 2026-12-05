<?php
require_once __DIR__ . '/../config/i18n.php';
require __DIR__.'/../config/database.php';
require __DIR__.'/../config/auth.php';
require __DIR__.'/../config/r13.php';
require_login();
if (!(can_manage_heritage() || in_array(current_role(), ['faculty_head','rectorate'], true))) {
    http_response_code(403); exit('Accès refusé.');
}
function h($v): string { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }
$role = current_role();
$facultyId = ($role === 'faculty_head' || is_ats_room_manager()) ? (int)($_SESSION['faculty_id'] ?? 0) : 0;
if (($role === 'faculty_head' || is_ats_room_manager()) && $facultyId < 1) { http_response_code(403); exit('Périmètre faculté manquant.'); }
$sql = "SELECT f.name faculty, b.code building_code, b.name building, r.code room_code, r.name room,
        r.room_type, e.code equipment_code, e.name equipment, re.quantity
        FROM room_equipment re JOIN rooms r ON r.id=re.room_id
        JOIN buildings b ON b.id=r.building_id JOIN faculties f ON f.id=b.faculty_id
        JOIN equipment e ON e.id=re.equipment_id";
$args=[];
if ($facultyId) { $sql .= ' WHERE b.faculty_id=?'; $args[]=$facultyId; }
$sql .= ' ORDER BY f.name,b.name,r.code,e.name';
$stmt=$pdo->prepare($sql); $stmt->execute($args); $rows=$stmt->fetchAll(PDO::FETCH_ASSOC);
if (isset($_GET['csv'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="inventaire-mobilier-'.($facultyId ?: 'universite').'.csv"');
    $out=fopen('php://output','w'); fwrite($out,"\xEF\xBB\xBF");
    fputcsv($out,['Faculté','Code bâtiment','Bâtiment','Code local','Local','Type de local','Code équipement','Équipement','Quantité'],';');
    foreach($rows as $r) fputcsv($out,[$r['faculty'],$r['building_code'],$r['building'],$r['room_code'],$r['room'],R13_TYPE_LABELS[$r['room_type']]??$r['room_type'],$r['equipment_code'],$r['equipment'],(int)$r['quantity']],';');
    fclose($out); exit;
}
$totalUnits=0; foreach($rows as $r) $totalUnits+=(int)$r['quantity'];
?><!doctype html><html lang="<?=h(ubma_language())?>" dir="<?=ubma_language()==='ar'?'rtl':'ltr'?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Inventaire mobilier | UBMA Smart Rooms</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="assets/css/style.css"><link rel="stylesheet" href="assets/css/premium-theme.css?v=2"><link rel="stylesheet" href="assets/css/back-button.css?v=1"><style>.wrap{max-width:1200px;margin:28px auto;padding:0 16px}@media print{.no-print,a[href]{display:none!important}body{background:#fff!important}}</style></head><body><main class="wrap"><a class="ubma-back-button no-print" href="heritage.php">←</a><div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3"><div><h1 class="h2 fw-bold">Inventaire du mobilier et des équipements</h1><p class="text-muted">D-03 · Données issues des associations réelles salle-équipement</p></div><div class="d-flex gap-2 no-print"><a class="btn btn-primary" href="?csv=1">Exporter CSV</a><button class="btn btn-outline-secondary" onclick="window.print()">Imprimer / PDF</button></div></div><div class="row g-3 my-2"><div class="col-md-4"><div class="stat-card"><div class="text-muted small">Lignes d'inventaire</div><div class="stat-value"><?=count($rows)?></div></div></div><div class="col-md-4"><div class="stat-card"><div class="text-muted small">Quantité totale déclarée</div><div class="stat-value"><?=number_format($totalUnits,0,',',' ')?></div></div></div><div class="col-md-4"><div class="stat-card"><div class="text-muted small">Périmètre</div><div class="fw-bold"><?=$facultyId?'Faculté du compte':'Université'?></div></div></div></div><div class="table-responsive"><table class="table table-striped"><thead><tr><th>Faculté</th><th>Bâtiment</th><th>Local</th><th>Type</th><th>Code équipement</th><th>Équipement</th><th>Quantité</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><?=h($r['faculty'])?></td><td><?=h($r['building_code'].' — '.$r['building'])?></td><td><?=h($r['room_code'].' — '.$r['room'])?></td><td><?=h(R13_TYPE_LABELS[$r['room_type']]??$r['room_type'])?></td><td><?=h($r['equipment_code'])?></td><td><?=h($r['equipment'])?></td><td><?= (int)$r['quantity']?></td></tr><?php endforeach;?><?php if(!$rows):?><tr><td colspan="7" class="text-center text-muted">Aucun équipement associé à une salle dans ce périmètre.</td></tr><?php endif;?></tbody></table></div></main></body></html>
