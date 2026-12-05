<?php
require_once __DIR__ . '/../config/i18n.php';

require_once __DIR__ . '/../config/auth.php';
require_login();

require __DIR__.'/../config/database.php';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$stmt = $pdo->prepare("SELECT b.*, f.name AS faculty_name, pi.surface_m2, pi.year_built, pi.condition_state, pi.assignment AS heritage_assignment, pi.diagnostic AS architecture_note FROM buildings b LEFT JOIN faculties f ON f.id=b.faculty_id LEFT JOIN property_info pi ON pi.unit_type='building' AND pi.unit_key=CAST(b.id AS CHAR) WHERE b.id=?");
$stmt->execute([$id ?: 0]);
$b = $stmt->fetch();
if (!$b) { http_response_code(404); exit('Bâtiment introuvable.'); }
$roomsStmt = $pdo->prepare("SELECT r.*, d.name AS department_name FROM rooms r LEFT JOIN departments d ON d.id=r.department_id WHERE r.building_id=? ORDER BY r.floor,r.code");
$roomsStmt->execute([$b['id']]); $rooms=$roomsStmt->fetchAll();
$total=count($rooms); $available=0; $maintenance=0; $capacity=0;
foreach($rooms as $r){ if($r['status']==='available')$available++; else $maintenance++; $capacity+=(int)$r['capacity_nominal']; }
function h($v){return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');}
?>
<!doctype html><html lang="<?= htmlspecialchars(ubma_language(), ENT_QUOTES, 'UTF-8') ?>" dir="<?= ubma_language()==="ar"?"rtl":"ltr" ?>"><head><link rel="icon" type="image/svg+xml" href="assets/img/favicon.svg"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=h($b['name'])?> | UBMA Smart Rooms</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
<style>
body{background:#f4f7fb}.detail-hero{background:radial-gradient(circle at 85% 15%,#3c86bd88,transparent 30%),linear-gradient(125deg,#102a43,#1d4e89);color:#fff;padding:55px 0 78px}.detail-wrap{max-width:1100px;margin:-42px auto 60px;padding:0 20px}.detail-card{background:#fff;border:1px solid #e8edf5;border-radius:22px;padding:25px;box-shadow:0 15px 45px #102a4312}.metric{padding:18px;border:1px solid #e8edf5;border-radius:16px;background:#fbfdff}.metric small{display:block;color:#718096;font-weight:700}.metric strong{font-size:27px;color:#102a43}.room-row{display:flex;justify-content:space-between;gap:15px;align-items:center;padding:16px;border:1px solid #e9eef5;border-radius:15px;background:#fff;text-decoration:none;color:inherit}.room-row:hover{border-color:#9dbcf0;transform:translateY(-1px)}.status{font-size:11px;border-radius:30px;padding:6px 10px;font-weight:800}.status.available{background:#e7f8ef;color:#15804a}.status.maintenance{background:#fff4df;color:#a16207}
</style>
<link rel="stylesheet" href="assets/css/premium-theme.css?v=2"><link rel="stylesheet" href="assets/css/lion.css?v=2">
<link rel="stylesheet" href="assets/css/language-switcher.css?v=6"><link rel="stylesheet" href="assets/css/theme-mode.css?v=3"><link rel="stylesheet" href="assets/css/back-button.css?v=1"></head><body>
<nav class="navbar navbar-dark"><div class="container"><a class="navbar-brand" href="dashboard.php">UBMA <span class="text-info">SMART ROOMS</span></a><a class="btn btn-outline-light btn-sm ubma-back-button" href="dashboard.php" aria-label="← Retour à la carte"><span aria-hidden="true">←</span></a></div></nav>
<header class="detail-hero"><div class="container"><span class="eyebrow">Fiche infrastructure</span><h1 class="display-5 fw-bold mt-2"><?=h($b['name'])?></h1><p class="mb-1 text-white-50"><?=h($b['faculty_name'] ?: 'Faculté non renseignée')?> · Code <?=h($b['code'] ?: '—')?></p></div></header>
<main class="detail-wrap"><section class="detail-card"><div class="row g-3">
<div class="col-6 col-md-3"><div class="metric"><small>Salles enregistrées</small><strong><?=$total?></strong></div></div>
<div class="col-6 col-md-3"><div class="metric"><small>Disponibles</small><strong><?=$available?></strong></div></div>
<div class="col-6 col-md-3"><div class="metric"><small>Maintenance</small><strong><?=$maintenance?></strong></div></div>
<div class="col-6 col-md-3"><div class="metric"><small>Capacité nominale</small><strong><?=$capacity?></strong></div></div>
</div>
<div class="row g-3 mt-1"><div class="col-12 col-md-4"><div class="metric"><small>Surface bâtie</small><strong style="font-size:20px"><?= $b['surface_m2']!==null ? h(number_format((float)$b['surface_m2'],2,',',' ')).' m²' : 'À relever' ?></strong></div></div><div class="col-12 col-md-8"><div class="metric h-100"><small>Informations patrimoniales / architecture</small><div class="small mt-2"><?=h($b['architecture_note'] ?: 'Informations architecturales non renseignées — relevé à effectuer sur site.')?></div></div></div></div>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-4 mb-3"><div><h2 class="h4 fw-bold mb-1">Salles de ce bâtiment</h2><p class="muted mb-0">Consultez les caractéristiques de chaque espace.</p></div><span class="pill"><?=$total?> salle(s)</span></div>
<div class="d-grid gap-2">
<?php if(!$rooms):?><div class="alert alert-light border">Aucune salle n'est encore associée à ce bâtiment.</div><?php endif;?>
<?php foreach($rooms as $r):?><a class="room-row" href="room.php?id=<?=$r['id']?>"><div><strong><?=h($r['code'])?> — <?=h($r['name'])?></strong><div class="muted small mt-1"><?=h($r['room_type'])?> · Étage <?= (int)$r['floor']?> · Capacité <?= (int)$r['capacity_nominal']?> / <?= (int)$r['capacity_max']?> · <?=h($r['department_name'] ?: 'Département non renseigné')?></div></div><span class="status <?=$r['status']==='available'?'available':'maintenance'?>"><?=$r['status']==='available'?'Disponible':'Maintenance'?></span></a><?php endforeach;?>
</div></section></main>
<script src="assets/js/premium-motion.js?v=2" defer></script><script src="assets/js/lion.js?v=2" defer></script>
<script src="assets/js/language-switcher.js?v=6" defer></script><script src="assets/js/theme-mode.js?v=3" defer></script></body></html>