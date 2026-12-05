<?php
require_once __DIR__ . '/../config/i18n.php';
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../config/auth.php';
require __DIR__ . '/../config/r13.php';
require_login();

$canRecord = is_ats_room_manager() || is_ats_maintenance_manager() || is_ats_maintenance_agent() || in_array(current_role(), ['faculty_head','rectorate'], true);
if (!$canRecord) { http_response_code(403); exit('Accès refusé : cette page est réservée aux équipes de gestion des salles et de maintenance.'); }
if (empty($_SESSION['csrf_room_conditions'])) $_SESSION['csrf_room_conditions'] = bin2hex(random_bytes(32));
$csrf = $_SESSION['csrf_room_conditions']; $error = ''; $success = '';
function rc_h($v): string { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }

/* Les horaires sont vérifiés côté serveur avec l'horloge SQL :
   - AVANT : uniquement pendant la réservation (début inclus, fin exclue).
   - APRÈS : uniquement à partir de l'heure de fin.
   - Une phase enregistrée est définitive et ne peut plus être modifiée. */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!hash_equals($csrf, (string)($_POST['csrf'] ?? ''))) throw new RuntimeException('Session expirée. Actualisez la page.');
        $reservationId = (int)($_POST['reservation_id'] ?? 0);
        $phase = (string)($_POST['phase'] ?? '');
        $state = (string)($_POST['condition_state'] ?? '');
        $clean = (string)($_POST['cleanliness'] ?? '');
        $furniture = (string)($_POST['furniture_state'] ?? '');
        $equipment = (string)($_POST['equipment_state'] ?? '');
        $notes = trim((string)($_POST['notes'] ?? ''));
        if (!$reservationId || !in_array($phase, ['before','after'], true)) throw new RuntimeException('Réservation ou phase invalide.');
        if (!in_array($state, ['good','fair','poor','damaged'], true) || !in_array($clean, ['good','fair','poor'], true) || !in_array($furniture, ['good','fair','poor','damaged'], true) || !in_array($equipment, ['good','fair','poor','damaged'], true)) throw new RuntimeException('Choisissez un état valide pour chaque rubrique.');

        $check = $pdo->prepare("SELECT id, (start_at <= NOW() AND end_at > NOW()) AS before_window, (end_at <= NOW()) AS after_window FROM reservations WHERE id=? AND status='approved'");
        $check->execute([$reservationId]);
        $reservation = $check->fetch(PDO::FETCH_ASSOC);
        if (!$reservation) throw new RuntimeException('Réservation confirmée introuvable.');
        if ($phase === 'before' && !(bool)$reservation['before_window']) throw new RuntimeException('Le constat AVANT est disponible uniquement pendant la réservation, à partir de son heure de début.');
        if ($phase === 'after' && !(bool)$reservation['after_window']) throw new RuntimeException('Le constat APRÈS sera disponible uniquement après l’heure de fin de la réservation.');

        $existing = $pdo->prepare('SELECT id FROM reservation_room_conditions WHERE reservation_id=? AND phase=? LIMIT 1');
        $existing->execute([$reservationId, $phase]);
        if ($existing->fetchColumn()) throw new RuntimeException('Ce constat est déjà enregistré. Il est verrouillé et ne peut plus être modifié.');

        $photoPath = null; $file = $_FILES['photo'] ?? null;
        if ($file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 5 * 1024 * 1024) throw new RuntimeException('Photo invalide ou supérieure à 5 Mo.');
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
            $ext = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime] ?? null;
            if (!$ext) throw new RuntimeException('Formats autorisés : JPG, PNG, WEBP.');
            $dir = __DIR__ . '/uploads/room-condition';
            if (!is_dir($dir) && !mkdir($dir, 0755, true)) throw new RuntimeException('Dossier photo indisponible.');
            $name = bin2hex(random_bytes(16)) . '.' . $ext;
            if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) throw new RuntimeException('Impossible d’enregistrer la photo.');
            $photoPath = 'uploads/room-condition/' . $name;
        }
        // INSERT simple : aucun UPSERT, donc un constat existant ne peut jamais être écrasé.
        $sql = 'INSERT INTO reservation_room_conditions (reservation_id,phase,condition_state,cleanliness,furniture_state,equipment_state,notes,photo_path,created_by) VALUES (?,?,?,?,?,?,?,?,?)';
        $pdo->prepare($sql)->execute([$reservationId,$phase,$state,$clean,$furniture,$equipment,$notes ?: null,$photoPath,(int)$_SESSION['user_id']]);
        r13_audit($pdo, 'reservation', $reservationId, 'room_condition_' . $phase, 'État général: ' . $state . ' · Propreté: ' . $clean);
        $success = $phase === 'before' ? 'État avant utilisation enregistré et verrouillé.' : 'État après utilisation enregistré et verrouillé.';
    } catch (Throwable $e) {
        $error = $e instanceof RuntimeException ? $e->getMessage() : 'Enregistrement impossible. Le constat existe peut-être déjà ou vérifiez la migration STEP 28.';
    }
}

// Pas de réservation future : la page ne liste que les réservations commencées ou terminées récemment.
$reservations = $pdo->query("SELECT v.id,v.title,v.start_at,v.end_at,v.status,r.id room_id,r.code room_code,r.name room_name,b.name building_name,u.full_name requester,(v.start_at <= NOW() AND v.end_at > NOW()) AS is_active,(v.end_at <= NOW()) AS is_finished FROM reservations v JOIN rooms r ON r.id=v.room_id JOIN buildings b ON b.id=r.building_id LEFT JOIN users u ON u.id=v.user_id WHERE v.status='approved' AND v.start_at <= NOW() AND v.end_at >= DATE_SUB(NOW(), INTERVAL 60 DAY) ORDER BY v.start_at DESC LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);
$conditions = [];
if ($reservations) {
    $ids = array_map(static fn($r)=>(int)$r['id'], $reservations); $marks = implode(',', array_fill(0, count($ids), '?'));
    $q = $pdo->prepare("SELECT c.*,u.full_name actor FROM reservation_room_conditions c LEFT JOIN users u ON u.id=c.created_by WHERE c.reservation_id IN ($marks) ORDER BY c.created_at DESC");
    $q->execute($ids); foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $row) $conditions[(int)$row['reservation_id']][$row['phase']] = $row;
}
$labels = ['good'=>'Bon','fair'=>'Moyen','poor'=>'Mauvais','damaged'=>'Endommagé'];
?>
<!doctype html><html lang="<?=rc_h(ubma_language())?>" dir="<?=ubma_language()==='ar'?'rtl':'ltr'?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>État des lieux — UBMA Smart Rooms</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="assets/css/style.css"><link rel="stylesheet" href="assets/css/premium-theme.css?v=2"><link rel="stylesheet" href="assets/css/lion.css?v=2"><link rel="stylesheet" href="assets/css/language-switcher.css?v=6"><link rel="stylesheet" href="assets/css/theme-mode.css?v=3"><link rel="stylesheet" href="assets/css/back-button.css?v=1"><style>body{background:#f4f7fb}.wrap{max-width:1180px;margin:28px auto;padding:0 16px}.panel{background:#fff;border:1px solid #e5eaf2;border-radius:18px;padding:20px;margin:16px 0;box-shadow:0 10px 28px #102a4309}.phase{border:1px solid #e5eaf2;border-radius:14px;padding:16px;height:100%}.phase h3{font-size:1rem;font-weight:800}.condition-photo{max-width:100%;max-height:150px;border-radius:10px;object-fit:cover}.state-pill{display:inline-block;border-radius:20px;padding:4px 9px;background:#eef2ff;font-size:.8rem;font-weight:700}.muted{color:#64748b}.form-label{font-weight:700;font-size:.88rem}.locked{background:#f1f5f9;border:1px solid #cbd5e1;border-radius:10px;padding:10px;color:#475569;font-size:.9rem}</style></head><body><main class="wrap"><a href="dashboard.php" class="ubma-back-button" aria-label="Retour au tableau de bord"><span aria-hidden="true">←</span></a><div class="mt-3"><span class="text-primary fw-bold small">PATRIMOINE · SUIVI DES SALLES</span><h1 class="h2 fw-bold mt-2">État des lieux avant et après utilisation</h1><p class="text-secondary">Le constat AVANT est disponible uniquement pendant la réservation. Le constat APRÈS devient disponible après l’heure de fin. Chaque constat est définitif après enregistrement.</p></div>
<?php if($error):?><div class="alert alert-danger"><?=rc_h($error)?></div><?php endif;?><?php if($success):?><div class="alert alert-success"><?=rc_h($success)?></div><?php endif;?>
<?php if(!$reservations):?><section class="panel"><p class="mb-0">Aucune réservation en cours ou terminée récemment. Les réservations futures ne sont pas affichées.</p></section><?php endif;?>
<?php foreach($reservations as $v): $pair=$conditions[(int)$v['id']]??[]; $isActive=(bool)$v['is_active']; $isFinished=(bool)$v['is_finished']; ?><section class="panel"><div class="d-flex flex-wrap justify-content-between gap-2"><div><h2 class="h5 fw-bold mb-1"><?=rc_h($v['room_code'])?> — <?=rc_h($v['room_name'])?></h2><div class="muted small"><?=rc_h($v['building_name'])?> · <?=rc_h($v['title'])?> · Réservation #<?=(int)$v['id']?></div></div><div class="small text-secondary"><?=rc_h($v['start_at'])?> → <?=rc_h($v['end_at'])?><br><strong><?=$isActive?'Réservation en cours':'Réservation terminée'?></strong></div></div><div class="row g-3 mt-1">
<?php foreach(['before'=>'Avant utilisation','after'=>'Après utilisation'] as $phase=>$phaseLabel): $c=$pair[$phase]??null; $eligible=$phase==='before'?$isActive:$isFinished; ?><div class="col-12 col-lg-6"><div class="phase"><div class="d-flex justify-content-between align-items-center mb-3"><h3 class="mb-0"><?=rc_h($phaseLabel)?></h3><?php if($c):?><span class="badge text-bg-success">Enregistré · verrouillé</span><?php elseif($eligible):?><span class="badge text-bg-warning">À compléter maintenant</span><?php else:?><span class="badge text-bg-secondary">Non disponible</span><?php endif;?></div>
<?php if($c):?><div class="small mb-2">État général : <span class="state-pill"><?=rc_h($labels[$c['condition_state']]??$c['condition_state'])?></span> · Propreté : <?=rc_h($labels[$c['cleanliness']]??$c['cleanliness'])?><br>Mobilier : <?=rc_h($labels[$c['furniture_state']]??$c['furniture_state'])?> · Équipements : <?=rc_h($labels[$c['equipment_state']]??$c['equipment_state'])?></div><?php if($c['notes']):?><p class="small mb-2"><?=nl2br(rc_h($c['notes']))?></p><?php endif;?><?php if($c['photo_path']):?><img class="condition-photo mb-2" src="<?=rc_h($c['photo_path'])?>" alt="Photo de l’état des lieux"><?php endif;?><div class="muted small mb-3">Par <?=rc_h($c['actor']??'—')?> · <?=rc_h($c['created_at'])?></div><div class="locked">Ce constat est définitif. La modification est désactivée.</div>
<?php elseif($eligible):?><form method="post" enctype="multipart/form-data" class="row g-2"><input type="hidden" name="csrf" value="<?=rc_h($csrf)?>"><input type="hidden" name="reservation_id" value="<?=(int)$v['id']?>"><input type="hidden" name="phase" value="<?=rc_h($phase)?>"><div class="col-12"><label class="form-label">État général</label><select class="form-select" name="condition_state" required><option value="good">Bon</option><option value="fair">Moyen</option><option value="poor">Mauvais</option><option value="damaged">Endommagé</option></select></div><div class="col-12 col-md-6"><label class="form-label">Propreté</label><select class="form-select" name="cleanliness"><option value="good">Bonne</option><option value="fair">Moyenne</option><option value="poor">Mauvaise</option></select></div><div class="col-12 col-md-6"><label class="form-label">Mobilier</label><select class="form-select" name="furniture_state"><option value="good">Bon</option><option value="fair">Moyen</option><option value="poor">Mauvais</option><option value="damaged">Endommagé</option></select></div><div class="col-12"><label class="form-label">Équipements</label><select class="form-select" name="equipment_state"><option value="good">Bons</option><option value="fair">Moyens</option><option value="poor">Mauvais</option><option value="damaged">Endommagés</option></select></div><div class="col-12"><label class="form-label">Observations / dégâts constatés</label><textarea class="form-control" name="notes" rows="2" placeholder="Décrivez l’état de la salle..."></textarea></div><div class="col-12"><label class="form-label">Photo (JPG, PNG, WEBP — 5 Mo max.)</label><input class="form-control" type="file" name="photo" accept="image/jpeg,image/png,image/webp"></div><div class="col-12"><button class="btn btn-primary w-100" type="submit">Enregistrer — <?=rc_h($phaseLabel)?></button></div></form>
<?php else:?><div class="locked"><?php if($phase==='before'):?>Le constat AVANT sera accessible à partir de l’heure de début de cette réservation, pas avant.<?php else:?>Le constat APRÈS sera accessible uniquement lorsque la réservation sera terminée.<?php endif;?></div><?php endif;?></div></div><?php endforeach;?></div>
<?php if(isset($pair['before'],$pair['after'])):?><div class="alert alert-info mt-3 mb-0"><strong>Comparaison :</strong> avant : <?=rc_h($labels[$pair['before']['condition_state']]??'')?> · après : <?=rc_h($labels[$pair['after']['condition_state']]??'')?>. Consultez les observations et les photos ci-dessus pour identifier les changements.</div><?php endif;?></section><?php endforeach;?></main><script src="assets/js/premium-motion.js?v=2" defer></script><script src="assets/js/lion.js?v=2" defer></script><script src="assets/js/language-switcher.js?v=6" defer></script><script src="assets/js/theme-mode.js?v=3" defer></script></body></html>
