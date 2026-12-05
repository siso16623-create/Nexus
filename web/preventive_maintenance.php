<?php
require_once __DIR__ . '/../config/i18n.php';
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../config/auth.php';
require __DIR__ . '/../config/r13.php';
require_login();

$role = current_role();
$canInspect = is_ats_room_manager() || is_ats_maintenance_manager() || is_ats_maintenance_agent() || in_array($role, ['faculty_head','rectorate'], true);
if (!$canInspect) { http_response_code(403); exit('Accès refusé : réservé aux équipes de gestion des salles et de maintenance.'); }
if (empty($_SESSION['csrf_preventive'])) $_SESSION['csrf_preventive'] = bin2hex(random_bytes(32));
$csrf = $_SESSION['csrf_preventive']; $error = ''; $success = '';
function pm_h($v): string { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }
function pm_points(string $state): int { return ['good'=>0,'fair'=>8,'poor'=>20,'damaged'=>30][$state] ?? 0; }

// Scope: rectorate sees all rooms; faculty/ATS users see their faculty only.
$scopeSql = ''; $scopeArgs = [];
if ($role !== 'rectorate') {
    $facultyId = (int)($_SESSION['faculty_id'] ?? 0);
    if ($facultyId > 0) { $scopeSql = ' AND b.faculty_id = ?'; $scopeArgs[] = $facultyId; }
    elseif ($role === 'faculty_head' || is_ats_room_manager() || is_ats_maintenance_manager() || is_ats_maintenance_agent()) {
        http_response_code(403); exit('Aucune faculté associée à ce compte.');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!hash_equals($csrf, (string)($_POST['csrf'] ?? ''))) throw new RuntimeException('Session expirée. Actualisez la page.');
        $roomId = (int)($_POST['room_id'] ?? 0);
        $states = [];
        foreach (['electrical_state','furniture_state','equipment_state','safety_state'] as $field) {
            $value = (string)($_POST[$field] ?? '');
            if (!in_array($value, ['good','fair','poor','damaged'], true)) throw new RuntimeException('Valeur d’inspection incorrecte.');
            $states[$field] = $value;
        }
        $notes = trim((string)($_POST['observations'] ?? ''));
        $roomCheck = $pdo->prepare('SELECT r.id FROM rooms r JOIN buildings b ON b.id=r.building_id WHERE r.id=?'.$scopeSql);
        $roomCheck->execute(array_merge([$roomId], $scopeArgs));
        if (!$roomId || !$roomCheck->fetchColumn()) throw new RuntimeException('Salle introuvable ou hors de votre périmètre.');

        // Evidence-based heuristic: checklist defects + unresolved/recent tickets + last post-use report.
        $score = array_sum(array_map('pm_points', array_values($states)));
        $ticketQ = $pdo->prepare("SELECT SUM(status NOT IN ('closed')) open_count, COUNT(*) recent_count FROM maintenance_tickets WHERE room_id=? AND created_at >= DATE_SUB(NOW(), INTERVAL 90 DAY)");
        $ticketQ->execute([$roomId]); $ticketStats = $ticketQ->fetch(PDO::FETCH_ASSOC) ?: ['open_count'=>0,'recent_count'=>0];
        $score += min(30, ((int)$ticketStats['open_count'] * 15) + (max(0, (int)$ticketStats['recent_count'] - (int)$ticketStats['open_count']) * 8));
        try {
            $conditionQ = $pdo->prepare("SELECT condition_state FROM reservation_room_conditions c JOIN reservations v ON v.id=c.reservation_id WHERE v.room_id=? AND c.phase='after' ORDER BY c.created_at DESC LIMIT 1");
            $conditionQ->execute([$roomId]); $lastAfter = $conditionQ->fetchColumn();
            if (in_array($lastAfter, ['poor','damaged'], true)) $score += 15;
        } catch (Throwable $ignored) { /* STEP 28 table may not be installed yet. */ }
        $score = min(100, $score);
        $risk = $score >= 70 ? 'critical' : ($score >= 45 ? 'high' : ($score >= 20 ? 'medium' : 'low'));
        $days = $risk === 'critical' ? 3 : ($risk === 'high' ? 7 : ($risk === 'medium' ? 15 : 30));
        $overall = in_array('damaged', $states, true) ? 'damaged' : (in_array('poor', $states, true) ? 'poor' : (in_array('fair', $states, true) ? 'fair' : 'good'));
        $ins = $pdo->prepare('INSERT INTO room_preventive_inspections(room_id,inspector_id,electrical_state,furniture_state,equipment_state,safety_state,overall_state,risk_score,risk_level,observations,next_due_at) VALUES(?,?,?,?,?,?,?,?,?,?,DATE_ADD(CURDATE(), INTERVAL ? DAY))');
        $ins->execute([$roomId,(int)$_SESSION['user_id'],$states['electrical_state'],$states['furniture_state'],$states['equipment_state'],$states['safety_state'],$overall,$score,$risk,$notes ?: null,$days]);
        r13_audit($pdo, 'room', $roomId, 'preventive_inspection', 'Score '.$score.'/100 · risque '.$risk.' · prochaine inspection dans '.$days.' jours');
        $success = 'Inspection enregistrée. Niveau de risque : '.$risk.' ('.$score.'/100). Prochaine inspection dans '.$days.' jours.';
    } catch (Throwable $e) {
        $error = $e instanceof RuntimeException ? $e->getMessage() : 'Enregistrement impossible. Vérifiez que la migration STEP 29 est exécutée.';
    }
}

$roomsSql = "SELECT r.id,r.code,r.name,b.name building_name,
    (SELECT i.inspected_at FROM room_preventive_inspections i WHERE i.room_id=r.id ORDER BY i.inspected_at DESC,i.id DESC LIMIT 1) last_inspected_at,
    (SELECT i.next_due_at FROM room_preventive_inspections i WHERE i.room_id=r.id ORDER BY i.inspected_at DESC,i.id DESC LIMIT 1) next_due_at,
    (SELECT i.risk_score FROM room_preventive_inspections i WHERE i.room_id=r.id ORDER BY i.inspected_at DESC,i.id DESC LIMIT 1) risk_score,
    (SELECT i.risk_level FROM room_preventive_inspections i WHERE i.room_id=r.id ORDER BY i.inspected_at DESC,i.id DESC LIMIT 1) risk_level,
    (SELECT COUNT(*) FROM maintenance_tickets t WHERE t.room_id=r.id AND t.status<>'closed') open_tickets,
    (SELECT COUNT(*) FROM maintenance_tickets t WHERE t.room_id=r.id AND t.created_at>=DATE_SUB(NOW(),INTERVAL 90 DAY)) recent_tickets
    FROM rooms r JOIN buildings b ON b.id=r.building_id WHERE 1=1".$scopeSql.' ORDER BY CASE WHEN next_due_at IS NULL OR next_due_at<CURDATE() THEN 0 ELSE 1 END, risk_score DESC, r.code';
$roomQ = $pdo->prepare($roomsSql); $roomQ->execute($scopeArgs); $rooms = $roomQ->fetchAll(PDO::FETCH_ASSOC);
$history = [];
if ($rooms) {
    $ids = array_map(static fn($r)=>(int)$r['id'], $rooms); $marks = implode(',', array_fill(0,count($ids),'?'));
    $hq = $pdo->prepare("SELECT i.*,r.code room_code,u.full_name inspector FROM room_preventive_inspections i JOIN rooms r ON r.id=i.room_id JOIN users u ON u.id=i.inspector_id WHERE i.room_id IN ($marks) ORDER BY i.inspected_at DESC,i.id DESC LIMIT 80");
    $hq->execute($ids); $history = $hq->fetchAll(PDO::FETCH_ASSOC);
}
$dueCount=0; $highCount=0; $openCount=0;
foreach($rooms as $r){ if(empty($r['next_due_at']) || $r['next_due_at'] < date('Y-m-d')) $dueCount++; if(in_array($r['risk_level'],['high','critical'],true)) $highCount++; $openCount+=(int)$r['open_tickets']; }
$selectedRoom = (int)($_GET['room_id'] ?? 0);
$statesLabels=['good'=>'Bon','fair'=>'Moyen','poor'=>'Mauvais','damaged'=>'Endommagé'];
$riskLabels=['low'=>'Faible','medium'=>'Modéré','high'=>'Élevé','critical'=>'Critique'];
?>
<!doctype html><html lang="<?=pm_h(ubma_language())?>" dir="<?=ubma_language()==='ar'?'rtl':'ltr'?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Maintenance préventive — UBMA Smart Rooms</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="assets/css/style.css"><link rel="stylesheet" href="assets/css/premium-theme.css?v=2"><link rel="stylesheet" href="assets/css/lion.css?v=2"><link rel="stylesheet" href="assets/css/language-switcher.css?v=6"><link rel="stylesheet" href="assets/css/theme-mode.css?v=3"><link rel="stylesheet" href="assets/css/back-button.css?v=1"><style>body{background:#f3f6fb}.wrap{max-width:1240px;margin:28px auto;padding:0 16px}.panel{background:#fff;border:1px solid #e5eaf3;border-radius:18px;padding:20px;margin:16px 0;box-shadow:0 10px 28px #102a4309}.metric{border:1px solid #e5eaf3;border-radius:14px;padding:16px;background:#fff}.metric strong{font-size:1.7rem}.risk{font-weight:800;border-radius:30px;padding:5px 10px;font-size:.8rem}.risk-low{background:#dcfce7;color:#166534}.risk-medium{background:#fef3c7;color:#92400e}.risk-high{background:#ffedd5;color:#9a3412}.risk-critical{background:#fee2e2;color:#991b1b}.due{color:#b45309;font-weight:700}.muted{color:#64748b;font-size:.88rem}.form-label{font-weight:700;font-size:.9rem}</style></head><body><main class="wrap"><a href="dashboard.php" class="ubma-back-button" aria-label="Retour"><span aria-hidden="true">←</span></a><div class="mt-3"><span class="text-primary fw-bold small">PATRIMOINE · MAINTENANCE</span><h1 class="h2 fw-bold mt-2">Surveillance et maintenance préventive</h1><p class="text-secondary">Effectuez une inspection périodique des salles pour repérer les signes d’usure avant qu’ils ne deviennent des pannes. Le score est une alerte indicative basée sur les contrôles et l’historique disponible, pas un diagnostic automatique.</p></div>
<?php if($error):?><div class="alert alert-danger"><?=pm_h($error)?></div><?php endif;?><?php if($success):?><div class="alert alert-success"><?=pm_h($success)?></div><?php endif;?>
<div class="row g-3"><div class="col-6 col-lg-3"><div class="metric"><div class="muted">Salles à inspecter</div><strong><?=$dueCount?></strong></div></div><div class="col-6 col-lg-3"><div class="metric"><div class="muted">Risque élevé / critique</div><strong><?=$highCount?></strong></div></div><div class="col-6 col-lg-3"><div class="metric"><div class="muted">Tickets ouverts</div><strong><?=$openCount?></strong></div></div><div class="col-6 col-lg-3"><div class="metric"><div class="muted">Salles suivies</div><strong><?=count($rooms)?></strong></div></div></div>
<section class="panel"><h2 class="h5 fw-bold">Planning des inspections</h2><p class="muted">Première inspection : à effectuer maintenant. Ensuite, la fréquence s’adapte au risque : 3 jours (critique), 7 jours (élevé), 15 jours (modéré), 30 jours (faible).</p><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Salle</th><th>Bâtiment</th><th>Dernière inspection</th><th>Prochaine échéance</th><th>Risque</th><th>Tickets ouverts</th><th>Action</th></tr></thead><tbody><?php foreach($rooms as $r): $due=empty($r['next_due_at'])||$r['next_due_at']<date('Y-m-d'); $level=$r['risk_level']??'low';?><tr><td><strong><?=pm_h($r['code'])?></strong><div class="muted"><?=pm_h($r['name'])?></div></td><td><?=pm_h($r['building_name'])?></td><td><?=pm_h($r['last_inspected_at']??'Jamais')?></td><td class="<?=$due?'due':''?>"><?=pm_h($r['next_due_at']??'À planifier')?><?=$due?' · À faire':''?></td><td><?php if($r['risk_level']!==null):?><span class="risk risk-<?=pm_h($level)?>"><?=pm_h($riskLabels[$level]??$level)?> · <?= (int)$r['risk_score']?>/100</span><?php else:?><span class="risk risk-medium">Non évalué</span><?php endif;?></td><td><?=(int)$r['open_tickets']?> <span class="muted">(<?= (int)$r['recent_tickets']?> / 90 j)</span></td><td><a class="btn btn-sm btn-primary" href="#inspection" onclick="document.getElementById('room_id').value='<?= (int)$r['id']?>'">Inspecter</a></td></tr><?php endforeach;?><?php if(!$rooms):?><tr><td colspan="7" class="text-center text-secondary">Aucune salle dans votre périmètre.</td></tr><?php endif;?></tbody></table></div></section>
<section class="panel" id="inspection"><h2 class="h5 fw-bold">Enregistrer une inspection périodique</h2><form method="post" class="row g-3"><input type="hidden" name="csrf" value="<?=pm_h($csrf)?>"><div class="col-md-6"><label class="form-label">Salle à inspecter</label><select class="form-select" name="room_id" id="room_id" required><option value="">Choisir une salle</option><?php foreach($rooms as $r):?><option value="<?=(int)$r['id']?>"<?=($selectedRoom===(int)$r['id'])?' selected':''?>><?=pm_h($r['code'].' — '.$r['name'])?></option><?php endforeach;?></select></div><?php foreach(['electrical_state'=>'Électricité et prises','furniture_state'=>'Mobilier et fixation','equipment_state'=>'Équipements (PC, vidéoprojecteur, climatisation)','safety_state'=>'Sécurité (issues, extincteur, câbles)'] as $field=>$label):?><div class="col-md-6"><label class="form-label"><?=pm_h($label)?></label><select class="form-select" name="<?=pm_h($field)?>" required><option value="good">Bon</option><option value="fair">À surveiller</option><option value="poor">Dégradé</option><option value="damaged">Défectueux / dangereux</option></select></div><?php endforeach;?><div class="col-12"><label class="form-label">Observations et signes d’usure</label><textarea class="form-control" name="observations" rows="3" placeholder="Bruit anormal, échauffement, câble abîmé, fuite, mobilier instable…"></textarea></div><div class="col-12"><button class="btn btn-primary">Enregistrer l’inspection et calculer le niveau de risque</button></div></form></section>
<section class="panel"><h2 class="h5 fw-bold">Historique des inspections</h2><?php if(!$history):?><p class="muted mb-0">Aucune inspection enregistrée.</p><?php else:?><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Date</th><th>Salle</th><th>Inspecteur</th><th>État général</th><th>Score / risque</th><th>Prochaine inspection</th><th>Observations</th></tr></thead><tbody><?php foreach($history as $h):?><tr><td><?=pm_h($h['inspected_at'])?></td><td><?=pm_h($h['room_code'])?></td><td><?=pm_h($h['inspector'])?></td><td><?=pm_h($statesLabels[$h['overall_state']]??$h['overall_state'])?></td><td><span class="risk risk-<?=pm_h($h['risk_level'])?>"><?= (int)$h['risk_score']?>/100 · <?=pm_h($riskLabels[$h['risk_level']]??$h['risk_level'])?></span></td><td><?=pm_h($h['next_due_at'])?></td><td><?=pm_h($h['observations'])?></td></tr><?php endforeach;?></tbody></table></div><?php endif;?></section>
</main><script src="assets/js/premium-motion.js?v=2" defer></script><script src="assets/js/lion.js?v=2" defer></script><script src="assets/js/language-switcher.js?v=6" defer></script><script src="assets/js/theme-mode.js?v=3" defer></script></body></html>
