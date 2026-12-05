<?php
require_once __DIR__ . '/../../config/i18n.php';

require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../config/auth.php';
require_admin();

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
$csrf = $_SESSION['csrf_token'];
$errors = [];
$success = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_success']);
$scopeFacultyId = (is_ats_room_manager() || current_role()==='faculty_head') ? (int)($_SESSION['faculty_id']??0) : 0;
$types = [
    'amphitheatre' => 'Amphithéâtre', 'td_tp' => 'Salle TD/TP',
    'teaching_lab' => 'Laboratoire pédagogique', 'meeting' => 'Salle de réunion',
    'videoconference' => 'Salle de visioconférence', 'sports' => 'Espace sportif'
];

// POST actions: create, update and delete. All writes are protected by CSRF and prepared statements.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, (string)($_POST['csrf_token'] ?? ''))) {
        $errors[] = 'Session expirée. Actualisez la page puis réessayez.';
    } else {
        $action = $_POST['action'] ?? '';
        try {
            if ($action === 'delete') {
                $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
                if (!$id) throw new RuntimeException('Salle invalide.');
                $stmt = $pdo->prepare('DELETE r FROM rooms r JOIN buildings b ON b.id=r.building_id WHERE r.id = ?'.($scopeFacultyId?' AND b.faculty_id = ?':''));
                $scopeFacultyId?$stmt->execute([$id,$scopeFacultyId]):$stmt->execute([$id]);
                if (!$stmt->rowCount()) throw new RuntimeException('Cette salle n’existe plus.');
                $_SESSION['flash_success'] = 'La salle a été supprimée.';
            } elseif ($action === 'save') {
                $id = (int)($_POST['id'] ?? 0);
                $code = trim((string)($_POST['code'] ?? ''));
                $name = trim((string)($_POST['name'] ?? ''));
                $buildingId = (int)($_POST['building_id'] ?? 0);
                $departmentRaw = trim((string)($_POST['department_id'] ?? ''));
                $departmentId = $departmentRaw === '' ? null : (int)$departmentRaw;
                $type = (string)($_POST['room_type'] ?? '');
                $floor = filter_var($_POST['floor'] ?? '0', FILTER_VALIDATE_INT);
                $nominal = filter_var($_POST['capacity_nominal'] ?? null, FILTER_VALIDATE_INT);
                $maximum = filter_var($_POST['capacity_max'] ?? null, FILTER_VALIDATE_INT);
                $examCapacity = filter_var($_POST['capacity_exam'] ?? null, FILTER_VALIDATE_INT);
                $status = (string)($_POST['status'] ?? 'available');
                $description = trim((string)($_POST['description'] ?? ''));

                if ($code === '' || mb_strlen($code) > 40) $errors[] = 'Le code est obligatoire (40 caractères maximum).';
                if ($name === '' || mb_strlen($name) > 150) $errors[] = 'Le nom est obligatoire (150 caractères maximum).';
                if ($buildingId < 1) $errors[] = 'Sélectionnez un bâtiment.';
                if (!isset($types[$type])) $errors[] = 'Type de salle invalide.';
                if ($floor === false) $errors[] = 'L’étage doit être un nombre entier.';
                if ($nominal === false || $nominal < 0 || $maximum === false || $maximum < 0 || $examCapacity === false || $examCapacity < 0 || ($maximum !== false && $nominal !== false && $maximum < $nominal) || ($examCapacity !== false && $nominal !== false && $examCapacity > $nominal)) $errors[] = 'Vérifiez les capacités : la capacité maximale doit être supérieure ou égale à la capacité nominale.';
                if (!in_array($status, ['available','maintenance'], true)) $errors[] = 'Statut invalide.';
                if ($departmentId !== null && $departmentId < 1) $errors[] = 'Département invalide.';

                if (!$errors) {
                    $check = $pdo->prepare('SELECT COUNT(*) FROM buildings WHERE id = ?'.($scopeFacultyId?' AND faculty_id = ?':''));
                    $scopeFacultyId?$check->execute([$buildingId,$scopeFacultyId]):$check->execute([$buildingId]);
                    if (!(int)$check->fetchColumn()) $errors[] = 'Le bâtiment sélectionné est introuvable.';
                    if ($departmentId !== null) {
                        $check = $pdo->prepare('SELECT COUNT(*) FROM departments WHERE id = ?'.($scopeFacultyId?' AND faculty_id = ?':''));
                        $scopeFacultyId?$check->execute([$departmentId,$scopeFacultyId]):$check->execute([$departmentId]);
                        if (!(int)$check->fetchColumn()) $errors[] = 'Le département sélectionné est introuvable.';
                    }
                }
                if (!$errors) {
                    if ($id > 0) {
                        $exists = $pdo->prepare('SELECT COUNT(*) FROM rooms r JOIN buildings b ON b.id=r.building_id WHERE r.id = ?'.($scopeFacultyId?' AND b.faculty_id = ?':''));
                        $scopeFacultyId?$exists->execute([$id,$scopeFacultyId]):$exists->execute([$id]);
                        if (!(int)$exists->fetchColumn()) throw new RuntimeException('La salle à modifier est introuvable.');
                        $stmt = $pdo->prepare('UPDATE rooms SET building_id=?, department_id=?, code=?, name=?, room_type=?, floor=?, capacity_nominal=?, capacity_max=?, capacity_exam=?, status=?, description=? WHERE id=?');
                        $stmt->execute([$buildingId,$departmentId,$code,$name,$type,$floor,$nominal,$maximum,$examCapacity,$status,$description,$id]);
                        $_SESSION['flash_success'] = 'Les modifications de la salle ont été enregistrées.';
                    } else {
                        $stmt = $pdo->prepare('INSERT INTO rooms (building_id,department_id,code,name,room_type,floor,capacity_nominal,capacity_max,capacity_exam,status,description) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
                        $stmt->execute([$buildingId,$departmentId,$code,$name,$type,$floor,$nominal,$maximum,$examCapacity,$status,$description]);
                        $_SESSION['flash_success'] = 'La nouvelle salle a été ajoutée.';
                    }
                    header('Location: index.php'); exit;
                }
            }
            if (!$errors && $action === 'delete') { header('Location: index.php'); exit; }
        } catch (PDOException $e) {
            if ((string)$e->getCode() === '23000') $errors[] = 'Ce code de salle existe déjà ou une contrainte liée empêche cette opération.';
            else $errors[] = 'Erreur de base de données. Vérifiez les données et réessayez.';
        } catch (RuntimeException $e) { $errors[] = $e->getMessage(); }
    }
}

$buildings = $pdo->query('SELECT id, code, name FROM buildings'.($scopeFacultyId?' WHERE faculty_id='.(int)$scopeFacultyId:'').' ORDER BY name')->fetchAll();
$departments = $pdo->query('SELECT id, name FROM departments'.($scopeFacultyId?' WHERE faculty_id='.(int)$scopeFacultyId:'').' ORDER BY name')->fetchAll();
$edit = null;
if (isset($_GET['edit'])) {
    $editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
    if ($editId) {
        $stmt = $pdo->prepare('SELECT r.* FROM rooms r JOIN buildings b ON b.id=r.building_id WHERE r.id = ?'.($scopeFacultyId?' AND b.faculty_id='.(int)$scopeFacultyId:'')); $stmt->execute([$editId]); $edit = $stmt->fetch();
    }
}
$search = trim((string)($_GET['q'] ?? ''));
$statusFilter = (string)($_GET['status'] ?? '');
$typeFilter = (string)($_GET['type'] ?? '');
$sql = 'SELECT r.*, b.name AS building_name, d.name AS department_name FROM rooms r JOIN buildings b ON b.id=r.building_id LEFT JOIN departments d ON d.id=r.department_id WHERE 1=1'.($scopeFacultyId?' AND b.faculty_id='.(int)$scopeFacultyId:'');
$params = [];
if ($search !== '') { $sql .= ' AND (r.code LIKE ? OR r.name LIKE ? OR b.name LIKE ?)'; $like='%'.$search.'%'; array_push($params,$like,$like,$like); }
if (in_array($statusFilter,['available','maintenance'],true)) { $sql .= ' AND r.status=?'; $params[]=$statusFilter; }
if (isset($types[$typeFilter])) { $sql .= ' AND r.room_type=?'; $params[]=$typeFilter; }
$sql .= ' ORDER BY b.name, r.code';
$stmt=$pdo->prepare($sql); $stmt->execute($params); $rows=$stmt->fetchAll();
$scopeJoin=$scopeFacultyId?' JOIN buildings b ON b.id=rooms.building_id WHERE b.faculty_id='.(int)$scopeFacultyId:'';
$total=(int)$pdo->query('SELECT COUNT(*) FROM rooms'.$scopeJoin)->fetchColumn();
$available=(int)$pdo->query("SELECT COUNT(*) FROM rooms".$scopeJoin.($scopeFacultyId?' AND ':' WHERE ')."status='available'")->fetchColumn();
$maintenance=(int)$pdo->query("SELECT COUNT(*) FROM rooms".$scopeJoin.($scopeFacultyId?' AND ':' WHERE ')."status='maintenance'")->fetchColumn();
function h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html>
<html lang="<?= htmlspecialchars(ubma_language(), ENT_QUOTES, 'UTF-8') ?>" dir="<?= ubma_language()==="ar"?"rtl":"ltr" ?>"><head><link rel="icon" type="image/svg+xml" href="../assets/img/favicon.svg"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Gestion des salles | UBMA Smart Rooms</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{--navy:#102a43;--blue:#2563eb;--cyan:#0ea5b7;--ink:#172b4d;--muted:#718096;--line:#e7edf5;--bg:#f4f7fb}*{box-sizing:border-box}body{margin:0;background:var(--bg);font-family:Inter,Arial,sans-serif;color:var(--ink)}
.layout{min-height:100vh}.sidebar{position:fixed;inset:0 auto 0 0;width:270px;background:linear-gradient(165deg,#0c203b,#123c66 75%,#0d5268);color:#fff;padding:25px 17px;display:flex;flex-direction:column;z-index:20;overflow-y:auto;overflow-x:hidden;overscroll-behavior:contain;-webkit-overflow-scrolling:touch;scrollbar-width:thin;scrollbar-color:#6b89a8 #102f50;box-shadow:8px 0 30px #0c203b18}.brand{display:flex;align-items:center;gap:12px;padding:0 9px 25px;border-bottom:1px solid #ffffff20}.brand-mark{width:43px;height:43px;border-radius:14px;background:linear-gradient(135deg,#38bdf8,#2563eb);display:grid;place-items:center;font-size:21px;font-weight:800}.brand strong{display:block;font-size:14px;letter-spacing:.2px}.brand small{color:#b7cce2;font-size:10px}.nav-caption{font-size:10px;letter-spacing:1.5px;color:#91abc5;font-weight:800;margin:25px 10px 9px}.side-link{display:flex;align-items:center;gap:13px;color:#d8e5f2;text-decoration:none;padding:12px 13px;border-radius:12px;margin:3px 0;font-size:12px;font-weight:600;transition:.18s}.side-link .symbol{width:22px;text-align:center;font-size:17px}.side-link:hover{background:#ffffff12;color:#fff;transform:translateX(2px)}.side-link.active{background:linear-gradient(100deg,#2563eb,#1686bd);color:white;box-shadow:0 8px 20px #0002}.side-user{margin-top:auto;padding:14px 10px;border-top:1px solid #ffffff20;display:flex;gap:10px;align-items:center}.avatar{width:36px;height:36px;border-radius:50%;display:grid;place-items:center;background:#dbeafe;color:#1d4ed8;font-weight:800}.side-user strong{display:block;font-size:11px}.side-user small{color:#b7cce2;font-size:10px}.main{margin-left:270px;padding:32px clamp(18px,3vw,42px) 55px;max-width:1700px}.mobile-head{display:none}.eyebrow{color:#2563eb;font-size:10px;letter-spacing:1.5px;font-weight:800;text-transform:uppercase}.page-title{font-size:clamp(24px,3vw,32px);font-weight:800;letter-spacing:-1px;margin:7px 0}.sub{color:var(--muted);font-size:12px}.btn{border-radius:11px;font-weight:700;font-size:12px;padding:10px 14px}.btn-primary{background:linear-gradient(110deg,#2563eb,#1686bd);border:0;box-shadow:0 6px 14px #2563eb30}.btn-primary:hover{filter:brightness(.96);transform:translateY(-1px)}.btn-soft{background:#edf4ff;color:#2457d6;border:1px solid #dce9ff}.btn-soft:hover{background:#dceaff;color:#1d4ed8}.btn-danger-soft{background:#fff1f2;color:#be123c;border:1px solid #ffe0e5}.btn-danger-soft:hover{background:#ffe4e8;color:#9f1239}.stats{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin:24px 0}.stat{background:#fff;border:1px solid var(--line);border-radius:17px;padding:17px 19px;box-shadow:0 7px 22px #102a4308}.stat span{font-size:11px;color:var(--muted);font-weight:600}.stat strong{display:block;font-size:27px;margin-top:6px;color:var(--navy)}.panel{background:#fff;border:1px solid var(--line);border-radius:18px;padding:22px;box-shadow:0 8px 26px #102a4308;margin-bottom:20px}.panel-title{font-size:15px;font-weight:800;margin:0}.form-label{font-size:11px;font-weight:700;color:#52647b}.form-control,.form-select{border-radius:10px;border-color:#dfe7f1;padding:10px 12px;font-size:12px}.form-control:focus,.form-select:focus{border-color:#93c5fd;box-shadow:0 0 0 3px #dbeafe}.table{font-size:12px;vertical-align:middle;margin:0}.table thead th{font-size:10px;text-transform:uppercase;letter-spacing:.6px;color:#8090a4;background:#f8fafc;padding:13px 12px;border-bottom:1px solid var(--line);white-space:nowrap}.table tbody td{padding:13px 12px;border-color:#eff3f8}.room-code{font-weight:800;color:#1d4ed8}.room-name{font-weight:700;color:#21344d}.badge-state{border-radius:50px;padding:6px 9px;font-size:10px;font-weight:800}.state-ok{background:#e9f9ef;color:#15803d}.state-maint{background:#fff5df;color:#a16207}.actions{display:flex;gap:6px;justify-content:flex-end}.empty{text-align:center;padding:35px;color:#8090a4;font-size:12px}.filter-row{display:flex;gap:9px;flex-wrap:wrap}.filter-row .form-control{max-width:280px}.filter-row .form-select{max-width:190px}.mobile-overlay{display:none}.actions .btn{padding:7px 10px}.room-open{display:inline-flex;align-items:center;gap:7px;color:inherit;text-decoration:none;border-radius:8px;padding:2px 5px;margin-left:-5px;transition:.18s}.room-open:hover{background:#eff6ff;color:#1d4ed8;transform:translateX(2px)}.room-open .room-code,.room-open .room-name{text-decoration:none}.icon-action{width:36px;height:36px;display:inline-grid;place-items:center;border-radius:11px;border:1px solid transparent;background:#f3f7ff;color:#2563eb;transition:all .2s ease;padding:0}.icon-action svg{width:17px;height:17px;display:block}.icon-action.edit{background:linear-gradient(145deg,#eff6ff,#dbeafe);border-color:#d6e6ff;color:#1d4ed8}.icon-action.edit:hover{background:#2563eb;color:#fff;box-shadow:0 7px 16px #2563eb35;transform:translateY(-2px)}.icon-action.delete{background:linear-gradient(145deg,#fff5f5,#ffe4e6);border-color:#ffe0e3;color:#e11d48}.icon-action.delete:hover{background:#e11d48;color:#fff;box-shadow:0 7px 16px #e11d4830;transform:translateY(-2px)}.icon-action:focus-visible{outline:3px solid #93c5fd;outline-offset:2px}.row-actions{display:flex;align-items:center;gap:7px;justify-content:flex-end}.row-actions form{margin:0}.modal-content{background:#fff}.modal-header .eyebrow{margin-bottom:5px}.form-control,.form-select{border-radius:11px;padding:11px 12px;border-color:#dce5ef}.form-control:focus,.form-select:focus{border-color:#60a5fa;box-shadow:0 0 0 .2rem #2563eb18}
@media(max-width:900px){.sidebar{transform:translateX(-105%);transition:.25s}.sidebar.open{transform:translateX(0)}.main{margin-left:0;padding-top:18px}.mobile-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:25px}.mobile-menu{border:0;background:#102a43;color:#fff;border-radius:12px;width:43px;height:43px;font-size:19px}.mobile-overlay.open{display:block;position:fixed;inset:0;background:#0f172a80;z-index:19}.stats{grid-template-columns:repeat(3,1fr)}}@media(max-width:600px){.stats{grid-template-columns:1fr 1fr}.stats .stat:last-child{grid-column:1/-1}.panel{padding:15px}.main{padding-inline:13px}.page-actions{width:100%}.page-actions .btn{flex:1}.table-wrap{margin-inline:-5px}}
</style>
<style>/* Sidebar removed: keep this page as a normal full-width page. */.main{margin-left:0!important;width:100%;max-width:1700px;margin-right:auto!important;margin-left:auto!important;padding:32px clamp(18px,3vw,42px) 55px!important}.mobile-head,.mobile-overlay,.mobile-menu,.sidebar{display:none!important}</style>
<link rel="stylesheet" href="../assets/css/premium-theme.css?v=2"><link rel="stylesheet" href="../assets/css/lion.css?v=2">
<link rel="stylesheet" href="../assets/css/language-switcher.css?v=6"><link rel="stylesheet" href="../assets/css/theme-mode.css?v=3"><link rel="stylesheet" href="../assets/css/back-button.css?v=1"></head><body>

<main class="main"><div class="d-flex justify-content-between align-items-end flex-wrap gap-3"><div><div class="eyebrow">Référentiel M1 · Administration</div><h1 class="page-title">Gestion des salles</h1><p class="sub mb-0">Ajoutez, modifiez, recherchez et gérez les espaces universitaires.</p></div><div class="page-actions d-flex gap-2"><a href="../dashboard.php" class="btn btn-soft ubma-back-button" aria-label="← Retour à la carte"><span aria-hidden="true">←</span></a><button type="button" class="btn btn-primary" id="addRoomBtn">＋ Ajouter une salle</button></div></div>
<div class="stats"><div class="stat"><span>Total des salles</span><strong><?= $total ?></strong></div><div class="stat"><span>Disponibles</span><strong><?= $available ?></strong></div><div class="stat"><span>En maintenance</span><strong><?= $maintenance ?></strong></div></div>
<?php if($success):?><div class="alert alert-success border-0 rounded-4 small"><?=h($success)?></div><?php endif;?>
<?php foreach($errors as $error):?><div class="alert alert-danger border-0 rounded-4 small"><?=h($error)?></div><?php endforeach;?>
<section class="panel"><div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3"><div><h2 class="panel-title">Inventaire des salles</h2><div class="sub mt-1"><?=count($rows)?> résultat(s) affiché(s)</div></div></div>
<form method="get" class="filter-row mb-3"><input class="form-control" name="q" value="<?=h($search)?>" placeholder="Rechercher code, nom ou bâtiment…"><select class="form-select" name="status"><option value="">Tous les statuts</option><option value="available" <?=$statusFilter==='available'?'selected':''?>>Disponible</option><option value="maintenance" <?=$statusFilter==='maintenance'?'selected':''?>>Maintenance</option></select><select class="form-select" name="type"><option value="">Tous les types</option><?php foreach($types as $key=>$label):?><option value="<?=h($key)?>" <?=$typeFilter===$key?'selected':''?>><?=h($label)?></option><?php endforeach;?></select><button class="btn btn-soft">Filtrer</button><a class="btn btn-light border" href="index.php">Effacer</a></form>
<div class="table-responsive table-wrap"><table class="table"><thead><tr><th>Code / Salle</th><th>Bâtiment</th><th>Type</th><th>Capacité</th><th>État</th><th class="text-end">Actions</th></tr></thead><tbody>
<?php if(!$rows):?><tr><td colspan="6" class="empty">Aucune salle ne correspond à votre recherche.</td></tr><?php endif;?>
<?php foreach($rows as $r):?><tr><td><a class="room-open" href="../room.php?id=<?=(int)$r['id']?>" aria-label="Ouvrir la fiche de <?=h($r['code'])?>"><span><div class="room-code"><?=h($r['code'])?></div><div class="room-name"><?=h($r['name'])?></div></span></a><small class="text-secondary d-block mt-1"><?=h($r['department_name']??'Sans département')?> · Étage <?=h($r['floor'])?></small></td><td><a class="room-open" href="../room.php?id=<?=(int)$r['id']?>"><?=h($r['building_name'])?></a></td><td><?=h($types[$r['room_type']]??$r['room_type'])?></td><td><?= (int)$r['capacity_nominal'] ?> / <?= (int)$r['capacity_max'] ?></td><td><span class="badge-state <?=$r['status']==='available'?'state-ok':'state-maint'?>"><?=$r['status']==='available'?'Disponible':'Maintenance'?></span></td><td><div class="row-actions"><button type="button" class="icon-action edit edit-room" title="Modifier" aria-label="Modifier la salle <?=h($r['code'])?>" data-id="<?=(int)$r['id']?>" data-code="<?=h($r['code'])?>" data-name="<?=h($r['name'])?>" data-building="<?=(int)$r['building_id']?>" data-department="<?=(int)($r['department_id']??0)?>" data-type="<?=h($r['room_type'])?>" data-floor="<?=(int)$r['floor']?>" data-nominal="<?=(int)$r['capacity_nominal']?>" data-maximum="<?=(int)$r['capacity_max']?>" data-exam="<?=(int)($r['capacity_exam']??floor($r['capacity_nominal']*0.5))?>" data-status="<?=h($r['status'])?>" data-description="<?=h($r['description']??'')?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L8 18l-4 1 1-4Z"/><path d="m15 5 4 4"/></svg></button><form method="post" class="delete-room-form"><input type="hidden" name="csrf_token" value="<?=h($csrf)?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=(int)$r['id']?>"><button class="icon-action delete" type="submit" title="Supprimer" aria-label="Supprimer la salle <?=h($r['code'])?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="m19 6-1 14H6L5 6"/><path d="M10 11v5M14 11v5"/></svg></button></form></div></td></tr><?php endforeach;?>
</tbody></table></div></section>
<div class="modal fade" id="roomModal" tabindex="-1" aria-hidden="true">
 <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable"><div class="modal-content border-0 rounded-4 shadow-lg">
  <div class="modal-header border-0 px-4 pt-4"><div><div class="eyebrow">Gestion du patrimoine · M1</div><h2 class="modal-title fs-4 fw-bold" id="roomModalTitle">Ajouter une salle</h2><p class="sub mb-0">Complétez les informations de la salle universitaire.</p></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div>
  <form method="post" action="index.php" id="roomForm"><div class="modal-body px-4"><input type="hidden" name="csrf_token" value="<?=h($csrf)?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" id="roomId" value="0">
   <div class="row g-3">
    <div class="col-md-3"><label class="form-label">Code de la salle *</label><input class="form-control" name="code" id="roomCode" maxlength="40" required placeholder="Ex. A101"></div>
    <div class="col-md-5"><label class="form-label">Nom de la salle *</label><input class="form-control" name="name" id="roomName" maxlength="150" required placeholder="Ex. Salle de cours 1"></div>
    <div class="col-md-4"><label class="form-label">Bâtiment *</label><select class="form-select" name="building_id" id="roomBuilding" required><option value="">Choisir un bâtiment</option><?php foreach($buildings as $b):?><option value="<?=$b['id']?>"><?=h(($b['code']?$b['code'].' — ':'').$b['name'])?></option><?php endforeach;?></select></div>
    <div class="col-md-3"><label class="form-label">Type *</label><select class="form-select" name="room_type" id="roomType" required><option value="">Choisir</option><?php foreach($types as $key=>$label):?><option value="<?=h($key)?>"><?=h($label)?></option><?php endforeach;?></select></div>
    <div class="col-md-2"><label class="form-label">Étage</label><input class="form-control" type="number" name="floor" id="roomFloor" value="0"></div>
    <div class="col-md-2"><label class="form-label">Capacité nominale *</label><input class="form-control" type="number" min="0" name="capacity_nominal" id="roomNominal" required></div>
    <div class="col-md-2"><label class="form-label">Capacité maximale *</label><input class="form-control" type="number" min="0" name="capacity_max" id="roomMaximum" required></div><div class="col-md-2"><label class="form-label">Capacité examen *</label><input class="form-control" type="number" min="1" name="capacity_exam" id="roomExam" required></div>
    <div class="col-md-3"><label class="form-label">Statut *</label><select class="form-select" name="status" id="roomStatus"><option value="available">Disponible</option><option value="maintenance">En maintenance</option></select></div>
    <div class="col-md-4"><label class="form-label">Département</label><select class="form-select" name="department_id" id="roomDepartment"><option value="">Non renseigné</option><?php foreach($departments as $d):?><option value="<?=$d['id']?>"><?=h($d['name'])?></option><?php endforeach;?></select></div>
    <div class="col-md-8"><label class="form-label">Description</label><input class="form-control" name="description" id="roomDescription" placeholder="Informations complémentaires"></div>
   </div>
  </div><div class="modal-footer border-0 px-4 pb-4"><button type="button" class="btn btn-light border" data-bs-dismiss="modal">Annuler</button><button type="submit" class="btn btn-primary" id="roomSaveBtn">＋ Ajouter la salle</button></div></form>
 </div></div>
</div>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
const roomModal=new bootstrap.Modal(document.getElementById('roomModal'));
const byId=id=>document.getElementById(id);
function clearRoomForm(){byId('roomForm').reset();byId('roomId').value='0';byId('roomModalTitle').textContent='Ajouter une salle';byId('roomSaveBtn').textContent='＋ Ajouter la salle';}
document.getElementById('addRoomBtn').addEventListener('click',()=>{clearRoomForm();roomModal.show();});
if(new URLSearchParams(location.search).get('add')==='1'){clearRoomForm();roomModal.show();}
document.querySelectorAll('.edit-room').forEach(btn=>btn.addEventListener('click',()=>{
 byId('roomId').value=btn.dataset.id;byId('roomCode').value=btn.dataset.code;byId('roomName').value=btn.dataset.name;byId('roomBuilding').value=btn.dataset.building;byId('roomDepartment').value=btn.dataset.department==='0'?'':btn.dataset.department;byId('roomType').value=btn.dataset.type;byId('roomFloor').value=btn.dataset.floor;byId('roomNominal').value=btn.dataset.nominal;byId('roomMaximum').value=btn.dataset.maximum;byId('roomExam').value=btn.dataset.exam;byId('roomStatus').value=btn.dataset.status;byId('roomDescription').value=btn.dataset.description;byId('roomModalTitle').textContent='Modifier la salle · '+btn.dataset.code;byId('roomSaveBtn').textContent='Enregistrer les modifications';roomModal.show();
}));
<?php if($edit): ?>
(()=>{const r=<?=json_encode(['id'=>(int)$edit['id'],'code'=>$edit['code'],'name'=>$edit['name'],'building'=>(int)$edit['building_id'],'department'=>(int)($edit['department_id']??0),'type'=>$edit['room_type'],'floor'=>(int)$edit['floor'],'nominal'=>(int)$edit['capacity_nominal'],'maximum'=>(int)$edit['capacity_max'],'exam'=>(int)($edit['capacity_exam']??floor($edit['capacity_nominal']*0.5)),'status'=>$edit['status'],'description'=>$edit['description']??''],JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT)?>;byId('roomId').value=r.id;byId('roomCode').value=r.code;byId('roomName').value=r.name;byId('roomBuilding').value=r.building;byId('roomDepartment').value=r.department||'';byId('roomType').value=r.type;byId('roomFloor').value=r.floor;byId('roomNominal').value=r.nominal;byId('roomMaximum').value=r.maximum;byId('roomExam').value=r.exam;byId('roomStatus').value=r.status;byId('roomDescription').value=r.description;byId('roomModalTitle').textContent='Modifier la salle · '+r.code;byId('roomSaveBtn').textContent='Enregistrer les modifications';roomModal.show();})();
<?php endif; ?>
byId('roomForm').addEventListener('submit',async e=>{if(Number(byId('roomId').value)>0){e.preventDefault();const result=await Swal.fire({title:'Enregistrer les modifications ?',text:'Les informations de cette salle seront mises à jour.',icon:'question',showCancelButton:true,confirmButtonText:'Oui, modifier',cancelButtonText:'Annuler',confirmButtonColor:'#2563eb',cancelButtonColor:'#64748b'});if(result.isConfirmed)e.target.submit();}});
document.querySelectorAll('.delete-room-form').forEach(form=>form.addEventListener('submit',async e=>{e.preventDefault();const result=await Swal.fire({title:'Supprimer cette salle ?',text:'Cette action est définitive.',icon:'warning',showCancelButton:true,confirmButtonText:'Oui, supprimer',cancelButtonText:'Annuler',confirmButtonColor:'#dc2626',cancelButtonColor:'#64748b',reverseButtons:true});if(result.isConfirmed)form.submit();}));

<?php if($success): ?>Swal.fire({icon:'success',title:'Opération réussie',text:<?=json_encode($success,JSON_UNESCAPED_UNICODE)?>,timer:2300,showConfirmButton:false});<?php endif; ?>
<?php if($errors): ?>Swal.fire({icon:'error',title:'Vérification nécessaire',html:<?=json_encode(implode('<br>', $errors),JSON_UNESCAPED_UNICODE)?>});<?php endif; ?>
</script>

<script src="../assets/js/premium-motion.js?v=2" defer></script><script src="../assets/js/lion.js?v=2" defer></script>
<script src="../assets/js/language-switcher.js?v=6" defer></script><script src="../assets/js/theme-mode.js?v=3" defer></script></body></html>
