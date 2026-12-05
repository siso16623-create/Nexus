<?php
require_once __DIR__ . '/../../config/i18n.php';

require __DIR__.'/../../config/database.php';
require __DIR__.'/../../config/auth.php';
// Calendar viewing is separate from reservation creation. All recognized
// authenticated profiles may view the calendar; schedule settings stay restricted below.
require_login();
if (!can_view_reservations_calendar()) {
    http_response_code(403);
    exit('Accès refusé : votre profil ne permet pas de consulter le calendrier des réservations.');
}
require __DIR__.'/../../config/r13.php';

function h($value): string { return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8'); }
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token']=bin2hex(random_bytes(32));
$csrfToken=$_SESSION['csrf_token'];
$scopeRole=current_role();$scopeDepartment=(int)($_SESSION['department_id']??0);$scopeFaculty=(int)($_SESSION['faculty_id']??0);$scopeSql=$scopeRole==='department_head'?' AND r.department_id='.$scopeDepartment:(in_array($scopeRole,['faculty_head','ats'],true)?' AND b.faculty_id='.$scopeFaculty:'');

// Les paramètres du planning sont réservés exclusivement aux responsables N1/N2/N3.
$canManageSchedule = in_array($scopeRole, ['department_head','faculty_head','rectorate'], true);
$defaultSchedule = [
 ['kind'=>'class','label'=>'Slot 1','start'=>'08:00','end'=>'09:30'],
 ['kind'=>'class','label'=>'Slot 2','start'=>'09:30','end'=>'11:00'],
 ['kind'=>'class','label'=>'Slot 3','start'=>'11:00','end'=>'12:30'],
 ['kind'=>'break','label'=>'Lunch Break','start'=>'12:30','end'=>'13:00'],
 ['kind'=>'class','label'=>'Slot 4','start'=>'13:00','end'=>'14:30'],
 ['kind'=>'class','label'=>'Slot 5','start'=>'14:30','end'=>'16:00'],
 ['kind'=>'class','label'=>'Slot 6','start'=>'16:00','end'=>'17:30'],
];
$classDuration = 90;
$scheduleRows = $defaultSchedule;
$scheduleTableReady = false;
try {
    $settingRow = $pdo->query("SELECT class_duration_minutes, slots_json FROM university_schedule_settings WHERE id=1")->fetch(PDO::FETCH_ASSOC);
    $scheduleTableReady = true;
    if ($settingRow) {
        $classDuration = max(30, min(240, (int)$settingRow['class_duration_minutes']));
        $savedSlots = json_decode((string)$settingRow['slots_json'], true);
        if (is_array($savedSlots) && count($savedSlots) === 7) $scheduleRows = $savedSlots;
    }
} catch (Throwable $e) {
    // L'écran reste consultable avec les horaires par défaut tant que la migration SQL n'est pas appliquée.
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $canManageSchedule && ($_POST['action'] ?? '') === 'save_schedule') {
    if (!hash_equals((string)($_SESSION['csrf_token'] ?? ''), (string)($_POST['csrf_token'] ?? ''))) {
        $scheduleError = "Session expirée. Actualisez la page puis réessayez.";
    } elseif (!$scheduleTableReady) {
        $scheduleError = "La table des paramètres n'existe pas encore. Exécutez la migration SQL STEP 15.";
    } else {
        $duration = filter_var($_POST['class_duration'] ?? null, FILTER_VALIDATE_INT);
        $labels = ['Slot 1','Slot 2','Slot 3','Lunch Break','Slot 4','Slot 5','Slot 6'];
        $kinds = ['class','class','class','break','class','class','class'];
        $newSlots = [];
        for ($i=0; $i<7; $i++) {
            $newSlots[] = ['kind'=>$kinds[$i], 'label'=>$labels[$i],
                'start'=>trim((string)($_POST['start'][$i] ?? '')),
                'end'=>trim((string)($_POST['end'][$i] ?? ''))];
        }
        $toMinutes = static function($v) {
            if (!preg_match('/^(?:[01]\\d|2[0-3]):[0-5]\\d$/', $v)) return null;
            [$h,$m]=array_map('intval',explode(':',$v)); return $h*60+$m;
        };
        $valid = $duration !== false && $duration >= 30 && $duration <= 240;
        $previousEnd = null;
        foreach ($newSlots as $i=>$slot) {
            $a=$toMinutes($slot['start']); $b=$toMinutes($slot['end']);
            if ($a===null || $b===null || $b<=$a || ($previousEnd!==null && $a!==$previousEnd)) $valid=false;
            if ($a!==null && $b!==null && $b<=$a) $valid=false;
            if ($i===3 && $a!==null && $b!==null && $b-$a<=0) $valid=false;
            if ($i!==3 && $a!==null && $b!==null && $duration!==false && $b-$a!==$duration) $valid=false;
            if ($b!==null) $previousEnd=$b;
        }
        if (!$valid) {
            $scheduleError = "Horaires invalides : les créneaux doivent être continus, dans l'ordre, et chaque cours doit respecter la durée configurée.";
        } else {
            try {
                $stmt=$pdo->prepare("INSERT INTO university_schedule_settings (id,class_duration_minutes,slots_json,updated_by) VALUES (1,?,?,?) ON DUPLICATE KEY UPDATE class_duration_minutes=VALUES(class_duration_minutes), slots_json=VALUES(slots_json), updated_by=VALUES(updated_by)");
                $stmt->execute([$duration,json_encode($newSlots,JSON_UNESCAPED_UNICODE), (int)($_SESSION['user_id']??0)]);
                $_SESSION['flash_success']="Les paramètres du planning ont été enregistrés.";
                header('Location: planning.php'); exit;
            } catch (Throwable $e) { $scheduleError="Impossible d'enregistrer les paramètres du planning."; }
        }
    }
}
$scheduleSuccess=$_SESSION['flash_success']??''; unset($_SESSION['flash_success']);


if (isset($_GET['version'])) { // sondage léger : le client ne recharge que si la version change
    header('Content-Type: application/json; charset=utf-8');
    $x=$pdo->query('SELECT COUNT(v.id) n,MAX(v.id) m,MAX(COALESCE(v.updated_at,v.created_at)) t FROM reservations v JOIN rooms r ON r.id=v.room_id JOIN buildings b ON b.id=r.building_id WHERE 1=1'.$scopeSql)->fetch();
    echo json_encode(['v'=>md5(implode('|',$x))]); exit;
}
// Read-only calendar feed: reservations are managed elsewhere; this page only displays them.
if (isset($_GET['events'])) {
    header('Content-Type: application/json; charset=utf-8');
    try {
        $start = $_GET['start'] ?? date('Y-m-01');
        $end = $_GET['end'] ?? date('Y-m-t');
        $extra=''; $args=[];
        foreach(['room_id'=>'v.room_id','building_id'=>'r.building_id','department_id'=>'r.department_id','usage_type'=>'v.usage_type','status'=>'v.status'] as $k=>$col){ if(isset($_GET[$k])&&$_GET[$k]!==''){ $extra.=" AND $col=?"; $args[]=$_GET[$k]; } }
        $sql = "SELECT v.id, v.title, v.requester, v.start_at, v.end_at, v.status, v.usage_type,
                       r.code AS room_code, r.name AS room_name, r.floor,
                       f.name AS faculty_name, d.name AS department_name
                FROM reservations v
                JOIN rooms r ON r.id = v.room_id
                JOIN buildings b ON b.id = r.building_id
                LEFT JOIN faculties f ON f.id = b.faculty_id
                LEFT JOIN departments d ON d.id = r.department_id
                WHERE v.start_at < ? AND v.end_at > ?
                  AND v.status IN ('pending','approved','arbitration')".$scopeSql.$extra."
                ORDER BY v.start_at";
        $q = $pdo->prepare($sql);
        $q->execute(array_merge([$end, $start], $args));
        $events = [];
        foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $v) {
            $teacher = $v['requester'] ?: 'Demandeur';
            $subject = $v['title'] ?: 'Réservation';
            $usageLabels = ['regular_course'=>'Cours régulier','exam'=>'Examen','event'=>'Manifestation','soutenance'=>'Soutenance','meeting'=>'Réunion','free_use'=>'Usage libre'];
            $type = $usageLabels[$v['usage_type'] ?? 'free_use'] ?? 'Réservation';
            $color = R13_USAGE_COLORS[$v['usage_type'] ?? 'free_use'] ?? '#64748b';
            $events[] = [
                'id' => (int)$v['id'],
                'title' => $type.' · '.$v['room_code'].' · '.$teacher,
                'start' => str_replace(' ', 'T', $v['start_at']),
                'end' => str_replace(' ', 'T', $v['end_at']),
                'backgroundColor' => $color,
                'borderColor' => $v['status']==='arbitration' ? '#f97316' : $color,
                'classNames' => ['ev-'.$v['status']],
                'extendedProps' => [
                    'teacher' => $teacher,
                    'subject' => $subject,
                    'type' => $type,
                    'specialty' => '—',
                    'level' => '—',
                    'faculty' => $v['faculty_name'] ?: '—',
                    'department' => $v['department_name'] ?: '—',
                    'group' => '—',
                    'room' => trim(($v['room_code'] ?: '').' — '.($v['room_name'] ?: '')),
                    'floor' => $v['floor'] === null ? '—' : (string)$v['floor'],
                    'status' => $v['status'] === 'approved' ? 'Validée' : ($v['status'] === 'arbitration' ? 'Arbitrage' : 'En attente')
                ]
            ];
        }
        echo json_encode($events, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Impossible de charger les réservations.'], JSON_UNESCAPED_UNICODE);
    }
    exit;
}
?>
<!doctype html>
<html lang="<?= htmlspecialchars(ubma_language(), ENT_QUOTES, 'UTF-8') ?>" dir="<?= ubma_language()==="ar"?"rtl":"ltr" ?>"><head><link rel="icon" type="image/svg+xml" href="../assets/img/favicon.svg">
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Planning des salles | UBMA Smart Rooms</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
:root{--navy:#0c203b;--blue:#2563eb;--muted:#718096}*{box-sizing:border-box}body{background:#f4f7fb;font-family:Inter,Arial,sans-serif;color:#172b4d}.side{position:fixed;inset:0 auto 0 0;width:250px;padding:25px 18px;background:linear-gradient(160deg,#0c203b,#123c66);color:#fff;overflow-y:auto;overflow-x:hidden;overscroll-behavior:contain;-webkit-overflow-scrolling:touch}.side a{display:block;color:#dce9f7;text-decoration:none;padding:12px;border-radius:10px;font-size:13px}.side a.active,.side a:hover{background:#2563eb;color:#fff}.main{margin-left:250px;padding:32px;max-width:1650px}.panel{background:#fff;border:1px solid #e7edf5;border-radius:18px;padding:22px;box-shadow:0 8px 24px #102a4308}.muted{color:var(--muted);font-size:12px}.legend{display:flex;gap:18px;flex-wrap:wrap;font-size:12px;color:#64748b}.dot{display:inline-block;width:9px;height:9px;border-radius:50%;margin-right:6px}.settings-panel{margin-bottom:22px;border:1px solid #e4eaf2;background:linear-gradient(145deg,#fff,#fbfdff);border-radius:20px;padding:22px;box-shadow:0 12px 30px #102a4309}.settings-head{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;flex-wrap:wrap}.settings-grid{display:grid;grid-template-columns:minmax(180px,260px) 1fr;gap:18px;align-items:end;margin:18px 0}.schedule-table{width:100%;border-collapse:collapse}.schedule-table th{font-size:11px;text-transform:uppercase;letter-spacing:.06em;color:#7b8797;text-align:left;padding:12px 14px;border-bottom:1px solid #e7edf5}.schedule-table td{padding:10px 14px;border-bottom:1px solid #edf1f6;font-size:13px}.schedule-table input[type=time]{width:160px;max-width:100%;border:1px solid #dfe7f1;background:#f8fafc;border-radius:12px;padding:10px 12px;color:#172b4d;font:inherit}.schedule-table input:focus{outline:3px solid #dbeafe;border-color:#60a5fa}.schedule-kind{font-weight:650}.schedule-break{color:#9a6a16}.schedule-save{border:0;border-radius:12px;padding:11px 20px;color:#fff;font-weight:800;background:linear-gradient(135deg,#f5a623,#e8750b);box-shadow:0 4px 0 #b85a08;transition:.18s}.schedule-save:hover{transform:translateY(-1px);filter:brightness(1.03)}.schedule-note{font-size:12px;color:#748196;margin-top:10px}.settings-tools{display:flex;align-items:center;gap:10px}.settings-tools select{border:1px solid #dfe7f1;border-radius:10px;padding:8px 30px 8px 10px;background:#fff}.alert-schedule{border-radius:12px;padding:11px 14px;font-size:13px;margin-top:12px}.settings-panel{margin-bottom:22px;border:1px solid #e4eaf2;background:linear-gradient(145deg,#fff,#fbfdff);border-radius:20px;padding:22px;box-shadow:0 12px 30px #102a4309}.settings-head{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;flex-wrap:wrap}.settings-grid{display:grid;grid-template-columns:minmax(180px,260px) 1fr;gap:18px;align-items:end;margin:18px 0}.schedule-table{width:100%;border-collapse:collapse}.schedule-table th{font-size:11px;text-transform:uppercase;letter-spacing:.06em;color:#7b8797;text-align:left;padding:12px 14px;border-bottom:1px solid #e7edf5}.schedule-table td{padding:10px 14px;border-bottom:1px solid #edf1f6;font-size:13px}.schedule-table input[type=time]{width:160px;max-width:100%;border:1px solid #dfe7f1;background:#f8fafc;border-radius:12px;padding:10px 12px;color:#172b4d;font:inherit}.schedule-table input:focus{outline:3px solid #dbeafe;border-color:#60a5fa}.schedule-kind{font-weight:650}.schedule-break{color:#9a6a16}.schedule-save{border:0;border-radius:12px;padding:11px 20px;color:#fff;font-weight:800;background:linear-gradient(135deg,#f5a623,#e8750b);box-shadow:0 4px 0 #b85a08;transition:.18s}.schedule-save:hover{transform:translateY(-1px);filter:brightness(1.03)}.schedule-note{font-size:12px;color:#748196;margin-top:10px}.settings-tools{display:flex;align-items:center;gap:10px}.settings-tools select{border:1px solid #dfe7f1;border-radius:10px;padding:8px 30px 8px 10px;background:#fff}.alert-schedule{border-radius:12px;padding:11px 14px;font-size:13px;margin-top:12px}
.fc .fc-toolbar-title{font-size:20px;font-weight:800;color:#102a43}.fc .fc-button{border-radius:9px!important;background:#2563eb;border-color:#2563eb;font-size:12px}.fc .fc-button-active{background:#123c66!important}.fc .fc-daygrid-event,.fc .fc-timegrid-event{border-radius:6px;padding:2px 4px;font-size:11px}.fc .fc-event-title{font-weight:700}.empty-note{padding:14px 16px;background:#f8fafc;border:1px solid #e8eef6;border-radius:12px;color:#64748b;font-size:13px}.detail-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;text-align:left}.detail-item{padding:11px 12px;background:#f8fafc;border:1px solid #e9eef5;border-radius:10px;min-width:0}.detail-item small{display:block;color:#718096;font-size:10px;text-transform:uppercase;letter-spacing:.05em;margin-bottom:4px}.detail-item strong{font-size:13px;overflow-wrap:anywhere}.fc .fc-list-event-title a{color:#17324f;font-weight:600}@media(max-width:850px){.side{position:static;width:auto}.main{margin:0;padding:16px}.panel{padding:12px}.detail-grid{grid-template-columns:1fr}.settings-grid{grid-template-columns:1fr}.schedule-table th,.schedule-table td{padding:9px 7px}.schedule-table input[type=time]{width:125px;padding:8px 7px}}

.fc-event.ev-pending{background-image:repeating-linear-gradient(45deg,rgba(255,255,255,.35) 0 6px,transparent 6px 12px)!important;border-style:dashed!important}.fc-event.ev-arbitration{border-width:3px!important}#live.flash{animation:lion-pulse 1s 2}.dot{display:inline-block;width:12px;height:12px;border-radius:4px;margin-right:6px;vertical-align:-1px}
/* Local calendar fallback: no external calendar CDN required. */
#calendar{min-height:360px;color:#17324f}.cal-toolbar{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin:14px 0 18px}.cal-nav,.cal-views{display:flex;gap:6px;align-items:center;flex-wrap:wrap}.cal-btn{border:1px solid #dbe4ef;background:#fff;color:#23415f;border-radius:9px;padding:8px 12px;font-size:13px;font-weight:650}.cal-btn:hover,.cal-btn.active{background:#2563eb;border-color:#2563eb;color:#fff}.cal-title{font-size:20px;font-weight:800;text-align:center;flex:1;min-width:180px}.cal-month{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));border-top:1px solid #e5ebf3;border-left:1px solid #e5ebf3}.cal-weekday,.cal-cell{border-right:1px solid #e5ebf3;border-bottom:1px solid #e5ebf3;min-width:0}.cal-weekday{padding:10px 5px;text-align:center;background:#f8fafc;font-size:12px;font-weight:750;color:#64748b}.cal-cell{min-height:116px;padding:7px;background:#fff}.cal-cell.other-month{background:#f8fafc;color:#9aa6b6}.cal-date{font-size:12px;font-weight:750;margin-bottom:6px}.cal-event{display:block;width:100%;text-align:left;border:0;border-left:4px solid var(--event-color,#2563eb);border-radius:5px;background:#eff6ff;color:#17324f;padding:5px 6px;margin:4px 0;font-size:11px;line-height:1.35;overflow:hidden;cursor:pointer}.cal-event.pending{border-style:dashed;background:#f8fafc}.cal-event.arbitration{border-left-width:5px;background:#fff7ed}.cal-more{font-size:11px;color:#64748b;padding:3px}.cal-week,.cal-day{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:8px}.cal-day{grid-template-columns:1fr}.cal-daycol{border:1px solid #e5ebf3;border-radius:10px;min-height:170px;padding:9px;background:#fff;min-width:0}.cal-dayhead{font-weight:750;font-size:12px;color:#52657b;padding-bottom:8px;border-bottom:1px solid #edf1f6;margin-bottom:7px}.cal-empty{padding:22px;text-align:center;color:#718096;background:#f8fafc;border:1px dashed #dbe4ef;border-radius:10px}.cal-modal-backdrop{position:fixed;inset:0;background:#0b1f35a8;display:flex;align-items:center;justify-content:center;padding:18px;z-index:2000}.cal-modal{background:#fff;border-radius:16px;max-width:680px;width:100%;padding:22px;box-shadow:0 20px 60px #0003}.cal-modal h3{font-size:19px;font-weight:800;margin:0 0 14px}.cal-modal-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:9px}.cal-modal-item{background:#f8fafc;border:1px solid #e8eef6;border-radius:9px;padding:10px;overflow-wrap:anywhere}.cal-modal-item small{display:block;color:#718096;font-size:10px;text-transform:uppercase;margin-bottom:3px}.cal-modal-item strong{font-size:13px}.cal-modal-foot{text-align:right;margin-top:15px}@media(max-width:760px){.cal-cell{min-height:85px;padding:4px}.cal-event{font-size:10px;padding:4px}.cal-week{grid-template-columns:1fr}.cal-weekday{display:none}.cal-modal-grid{grid-template-columns:1fr}.cal-title{order:-1;width:100%}}
</style>
<style>/* Sidebar removed: planning uses the same full-width page layout. */.side{display:none!important}.main{margin-left:0!important;margin-right:auto!important;margin-left:auto!important;width:min(1650px,100%);padding:32px clamp(16px,3vw,36px)!important}@media(max-width:850px){.main{margin:0 auto!important;padding:16px!important}}</style>
<link rel="stylesheet" href="../assets/css/premium-theme.css?v=2"><link rel="stylesheet" href="../assets/css/lion.css?v=2">
<link rel="stylesheet" href="../assets/css/language-switcher.css?v=6"><link rel="stylesheet" href="../assets/css/theme-mode.css?v=3"><link rel="stylesheet" href="../assets/css/back-button.css?v=1"></head><body>

<main class="main">
 <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4"><div><div class="text-primary small fw-bold" data-i18n="page_eyebrow">OCCUPATION DES ESPACES · M3</div><h1 class="fw-bold mb-1" data-i18n="page_title">Planning des salles</h1><p class="muted mb-0" data-i18n="page_subtitle">Vue jour, semaine et mois des réservations, avec actualisation automatique.</p></div><div class="d-flex gap-2 align-items-center flex-wrap"><?php if (can_request_reservation()): ?><a href="../reservations.php" class="btn btn-primary">＋ Nouvelle réservation</a><?php endif; ?><a href="../dashboard.php" class="btn btn-light border ubma-back-button" data-i18n="back_map" aria-label="← Retour à la carte"><span aria-hidden="true">←</span></a></div></div>
<?php if ($canManageSchedule): ?>
 <section class="settings-panel" id="planning-settings">
  <div class="settings-head">
   <div><div class="text-primary small fw-bold" data-i18n="settings_eyebrow">PARAMÈTRES UNIVERSITAIRES</div><h2 class="h5 fw-bold mb-1" data-i18n="settings_title">Paramètres du planning</h2><p class="muted mb-0" data-i18n="settings_desc">Définissez la durée des cours et les horaires officiels de l'université.</p></div>
  </div>
  <?php if ($scheduleSuccess): ?><div class="alert alert-success alert-schedule"><?=h($scheduleSuccess)?></div><?php endif; ?>
  <?php if (!empty($scheduleError)): ?><div class="alert alert-danger alert-schedule"><?=h($scheduleError)?></div><?php endif; ?>
  <?php if (!$scheduleTableReady): ?><div class="alert alert-warning alert-schedule" data-i18n="migration_needed">Les horaires par défaut sont affichés. Exécutez la migration SQL STEP 15 pour activer l'enregistrement des paramètres.</div><?php endif; ?>
  <form method="post" class="mt-3">
   <input type="hidden" name="csrf_token" value="<?=h($csrfToken)?>"><input type="hidden" name="action" value="save_schedule">
   <div class="settings-grid"><div><label class="form-label" for="classDuration" data-i18n="class_duration">Durée d'un cours (minutes)</label><input class="form-control" type="number" min="30" max="240" step="5" id="classDuration" name="class_duration" value="<?=h($classDuration)?>" required></div><div class="schedule-note" data-i18n="schedule_rule">Les créneaux restent dans l'ordre, sans interruption entre deux lignes. La pause déjeuner est distincte des cours.</div></div>
   <div class="table-responsive"><table class="schedule-table"><thead><tr><th>#</th><th data-i18n="start">DÉBUT</th><th data-i18n="end">FIN</th></tr></thead><tbody>
   <?php foreach($scheduleRows as $i=>$slot): ?><tr><td class="schedule-kind <?=($slot['kind']??'')==='break'?'schedule-break':''?>" data-slot-label="<?=$i?>"><?=($slot['kind']??'')==='break'?'☕ '.h($slot['label']):h($slot['label'])?></td><td><input type="time" name="start[]" value="<?=h($slot['start'])?>" required aria-label="Start time"></td><td><input type="time" name="end[]" value="<?=h($slot['end'])?>" required aria-label="End time"></td></tr><?php endforeach; ?>
   </tbody></table></div>
   <div class="d-flex justify-content-end mt-3"><button class="schedule-save" type="submit" <?=!$scheduleTableReady?'disabled title="Apply STEP 15 SQL migration first"':''?> data-i18n="save">Enregistrer</button></div>
  </form>
 </section>
<?php endif; ?>
 <section class="panel">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-3"><div><h5 class="fw-bold mb-1" data-i18n="calendar_title">Calendrier des réservations</h5><div class="muted" data-i18n="calendar_hint">Cliquez sur une réservation pour consulter ses informations.</div></div><div class="legend"><span><i class="dot" style="background:#2563eb"></i><span data-i18n="legend_course">Cours</span></span><span><i class="dot" style="background:#dc2626"></i><span data-i18n="legend_exam">Examen</span></span><span><i class="dot" style="background:#7c3aed"></i><span data-i18n="legend_event">Événement</span></span><span><i class="dot" style="background:#0d9488"></i><span data-i18n="legend_meeting">Réunion</span></span><span><i class="dot" style="background:#64748b"></i><span data-i18n="legend_free">Usage libre</span></span><span><i class="dot" style="background:#fff;border:2px dashed #94a3b8"></i><span data-i18n="legend_pending">En attente</span></span><span><i class="dot" style="background:#fff;border:2px solid #f97316"></i><span data-i18n="legend_arbitration">Arbitrage</span></span></div></div>
  <form id="flt" class="row g-2 mb-3"><div class="col-md-3"><select class="form-select form-select-sm" name="building_id"><option value="" data-i18n="all_buildings">Tous les bâtiments</option><?php foreach($pdo->query("SELECT id,name FROM buildings".(in_array(current_role(),['faculty_head','ats'],true)?' WHERE faculty_id='.(int)$scopeFaculty:'')." ORDER BY name") as $o):?><option value="<?=$o['id']?>"><?=h($o['name'])?></option><?php endforeach;?></select></div><div class="col-md-3"><select class="form-select form-select-sm" name="room_id"><option value="" data-i18n="all_rooms">Toutes les salles</option><?php foreach($pdo->query("SELECT r.id,r.code FROM rooms r JOIN buildings b ON b.id=r.building_id".$scopeSql." ORDER BY r.code") as $o):?><option value="<?=$o['id']?>"><?=h($o['code'])?></option><?php endforeach;?></select></div><div class="col-md-2"><select class="form-select form-select-sm" name="department_id"><option value="" data-i18n="all_entities">Toutes les entités</option><?php foreach($pdo->query("SELECT id,name FROM departments".($scopeRole==='department_head'?' WHERE id='.(int)$scopeDepartment:(in_array($scopeRole,['faculty_head','ats'],true)?' WHERE faculty_id='.(int)$scopeFaculty:''))." ORDER BY name") as $o):?><option value="<?=$o['id']?>"><?=h($o['name'])?></option><?php endforeach;?></select></div><div class="col-md-2"><select class="form-select form-select-sm" name="usage_type"><option value="" data-i18n="all_usage">Tous les usages</option><?php foreach(R13_USAGE_LABELS as $k=>$l):?><option value="<?=$k?>"><?=h($l)?></option><?php endforeach;?></select></div><div class="col-md-2"><select class="form-select form-select-sm" name="status"><option value="" data-i18n="all_status">Tous les statuts</option><?php foreach(["pending"=>"En attente","approved"=>"Validée","arbitration"=>"Arbitrage"] as $k=>$l):?><option value="<?=$k?>"><?=$l?></option><?php endforeach;?></select></div></form>
  <div id="calendar"></div>
  <div class="empty-note mt-3"><span data-i18n="calendar_note">Calendrier en consultation : modifiez une réservation depuis la rubrique Réservations. Les horaires universitaires se règlent ci-dessus.</span> <span id="live" class="badge text-bg-success">● Actualisation automatique (3 s)</span></div>
 </section>
</main>

<script>
const PAGE_LANG = document.documentElement.lang || 'fr';
const PAGE_TEXT = {
 fr:{settings_eyebrow:'PARAMÈTRES UNIVERSITAIRES',settings_title:'Paramètres du planning',settings_desc:"Définissez la durée des cours et les horaires officiels de l'université.",migration_needed:"Les horaires par défaut sont affichés. Exécutez la migration SQL STEP 15 pour activer l'enregistrement des paramètres.",class_duration:"Durée d'un cours (minutes)",schedule_rule:"Les créneaux restent dans l'ordre, sans interruption entre deux lignes. La pause déjeuner est distincte des cours.",start:'DÉBUT',end:'FIN',save:'Enregistrer',page_eyebrow:'OCCUPATION DES ESPACES · M3',page_title:'Planning des salles',page_subtitle:'Vue jour, semaine et mois des réservations, avec actualisation automatique.',back_map:'← Retour à la carte',calendar_title:'Calendrier des réservations',calendar_hint:'Cliquez sur une réservation pour consulter ses informations.',legend_course:'Cours',legend_exam:'Examen',legend_event:'Événement',legend_meeting:'Réunion',legend_free:'Usage libre',legend_pending:'En attente',legend_arbitration:'Arbitrage',all_buildings:'Tous les bâtiments',all_rooms:'Toutes les salles',all_entities:'Toutes les entités',all_usage:'Tous les usages',all_status:'Tous les statuts',calendar_note:'Calendrier en consultation : modifiez une réservation depuis la rubrique Réservations. Les horaires universitaires se règlent ci-dessus.'},
 en:{settings_eyebrow:'UNIVERSITY SETTINGS',settings_title:'Planning settings',settings_desc:'Set class duration and the university official timetable.',migration_needed:'Default hours are displayed. Run the STEP 15 SQL migration to enable saving settings.',class_duration:'Class duration (minutes)',schedule_rule:'Slots must stay in order and contiguous. Lunch break is separate from classes.',start:'START',end:'END',save:'Save',page_eyebrow:'SPACE OCCUPANCY · M3',page_title:'Room schedule',page_subtitle:'Day, week and month views of reservations, with automatic refresh.',back_map:'← Back to map',calendar_title:'Reservation calendar',calendar_hint:'Select a reservation to view its details.',legend_course:'Class',legend_exam:'Exam',legend_event:'Event',legend_meeting:'Meeting',legend_free:'Free use',legend_pending:'Pending',legend_arbitration:'Arbitration',all_buildings:'All buildings',all_rooms:'All rooms',all_entities:'All entities',all_usage:'All uses',all_status:'All statuses',calendar_note:'Read-only calendar: edit a reservation in the Reservations section. University timetable settings are managed above.'},
 ar:{settings_eyebrow:'إعدادات الجامعة',settings_title:'إعدادات الجدول الزمني',settings_desc:'حدد مدة الحصة والتوقيت الرسمي للجامعة.',migration_needed:'يتم عرض التوقيت الافتراضي. نفّذ ترحيل قاعدة البيانات STEP 15 لتفعيل حفظ الإعدادات.',class_duration:'مدة الحصة (بالدقائق)',schedule_rule:'يجب أن تبقى الحصص مرتبة ومتتالية دون فراغات. استراحة الغداء منفصلة عن الحصص.',start:'البداية',end:'النهاية',save:'حفظ',page_eyebrow:'إشغال الفضاءات · M3',page_title:'جدول القاعات',page_subtitle:'عرض يومي وأسبوعي وشهري للحجوزات مع تحديث تلقائي.',back_map:'العودة إلى الخريطة ←',calendar_title:'تقويم الحجوزات',calendar_hint:'اضغط على الحجز للاطلاع على تفاصيله.',legend_course:'درس',legend_exam:'امتحان',legend_event:'فعالية',legend_meeting:'اجتماع',legend_free:'استعمال حر',legend_pending:'قيد الانتظار',legend_arbitration:'تحكيم',all_buildings:'كل المباني',all_rooms:'كل القاعات',all_entities:'كل الجهات',all_usage:'كل الاستعمالات',all_status:'كل الحالات',calendar_note:'التقويم للعرض فقط: عدّل الحجز من قسم الحجوزات. ويمكن تعديل التوقيت الجامعي من الإعدادات أعلاه.'}
};
document.querySelectorAll('[data-i18n]').forEach(el=>{const key=el.dataset.i18n;if(PAGE_TEXT[PAGE_LANG]?.[key])el.textContent=PAGE_TEXT[PAGE_LANG][key];});
document.querySelectorAll('[data-slot-label]').forEach(el=>{const i=Number(el.dataset.slotLabel);const labels={fr:['Slot 1','Slot 2','Slot 3','☕ Pause déjeuner','Slot 4','Slot 5','Slot 6'],en:['Slot 1','Slot 2','Slot 3','☕ Lunch Break','Slot 4','Slot 5','Slot 6'],ar:['الحصة 1','الحصة 2','الحصة 3','☕ استراحة الغداء','الحصة 4','الحصة 5','الحصة 6']};el.textContent=labels[PAGE_LANG]?.[i]||el.textContent;});
if(PAGE_LANG==='ar'){document.documentElement.dir='rtl';document.querySelectorAll('.schedule-table th').forEach(x=>x.style.textAlign='right');}

const escapeHtml = value => String(value ?? '—').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));
const calendarRoot=document.getElementById('calendar');
const lang=document.documentElement.lang||'fr';
const labels={fr:{prev:'‹',next:'›',today:"Aujourd'hui",month:'Mois',week:'Semaine',day:'Jour',noEvents:'Aucune réservation pour cette période.',loadError:'Impossible de charger les réservations. Vérifiez la connexion au serveur puis actualisez la page.',close:'Fermer',days:['Lun','Mar','Mer','Jeu','Ven','Sam','Dim']},en:{prev:'‹',next:'›',today:'Today',month:'Month',week:'Week',day:'Day',noEvents:'No reservations for this period.',loadError:'Could not load reservations. Check the server connection and refresh the page.',close:'Close',days:['Mon','Tue','Wed','Thu','Fri','Sat','Sun']},ar:{prev:'‹',next:'›',today:'اليوم',month:'شهر',week:'أسبوع',day:'يوم',noEvents:'لا توجد حجوزات خلال هذه الفترة.',loadError:'تعذر تحميل الحجوزات. تحقق من اتصال الخادم ثم حدّث الصفحة.',close:'إغلاق',days:['الإثنين','الثلاثاء','الأربعاء','الخميس','الجمعة','السبت','الأحد']}};
const L=labels[lang]||labels.fr;
let calView='dayGridMonth', calDate=new Date(), cachedEvents=[];
const pad=n=>String(n).padStart(2,'0');
const dateKey=d=>d.getFullYear()+'-'+pad(d.getMonth()+1)+'-'+pad(d.getDate());
const addDays=(d,n)=>{const x=new Date(d.getFullYear(),d.getMonth(),d.getDate());x.setDate(x.getDate()+n);return x;};
const monday=d=>{const x=new Date(d.getFullYear(),d.getMonth(),d.getDate());return addDays(x,-((x.getDay()+6)%7));};
const fmtDate=d=>new Intl.DateTimeFormat(lang==='ar'?'ar-DZ':lang==='en'?'en-GB':'fr-FR',{day:'numeric',month:'long',year:'numeric'}).format(d);
const fmtTime=d=>new Intl.DateTimeFormat(lang==='ar'?'ar-DZ':lang==='en'?'en-GB':'fr-FR',{hour:'2-digit',minute:'2-digit'}).format(d);
const parseDate=v=>new Date(String(v).replace(' ','T'));
const titleFor=()=>calView==='dayGridMonth'?new Intl.DateTimeFormat(lang==='ar'?'ar-DZ':lang==='en'?'en-GB':'fr-FR',{month:'long',year:'numeric'}).format(calDate):calView==='timeGridDay'?fmtDate(calDate):fmtDate(monday(calDate))+' – '+fmtDate(addDays(monday(calDate),6));
function rangeFor(){if(calView==='dayGridMonth'){const first=new Date(calDate.getFullYear(),calDate.getMonth(),1);const from=monday(first);return {start:from,end:addDays(from,42)};}if(calView==='timeGridWeek'){const from=monday(calDate);return {start:from,end:addDays(from,7)};}return {start:new Date(calDate.getFullYear(),calDate.getMonth(),calDate.getDate()),end:addDays(calDate,1)};}
function showDetails(ev){const p=ev.extendedProps||{};const rows=[['Enseignant',p.teacher],['Matière',p.subject],['Type',p.type],['Spécialité',p.specialty],['Niveau',p.level],['Faculté',p.faculty],['Département',p.department],['Groupe',p.group],['Salle',p.room],['Étage',p.floor],['Statut',p.status]];const st=parseDate(ev.start),en=parseDate(ev.end);const html='<div class="cal-modal-backdrop" role="dialog" aria-modal="true"><div class="cal-modal"><h3>'+escapeHtml(ev.title)+'</h3><div class="cal-modal-grid">'+rows.map(([k,v])=>'<div class="cal-modal-item"><small>'+escapeHtml(k)+'</small><strong>'+escapeHtml(v)+'</strong></div>').join('')+'</div><p class="small text-secondary mt-3 mb-0">'+escapeHtml(fmtDate(st)+' · '+fmtTime(st)+(ev.end?' – '+fmtTime(en):''))+'</p><div class="cal-modal-foot"><button type="button" class="cal-btn" id="calModalClose">'+L.close+'</button></div></div></div>';document.body.insertAdjacentHTML('beforeend',html);const back=document.body.lastElementChild;back.addEventListener('click',e=>{if(e.target===back||e.target.id==='calModalClose')back.remove();});}
function eventButton(ev){const st=parseDate(ev.start), en=parseDate(ev.end);const btn=document.createElement('button');btn.type='button';btn.className='cal-event '+(ev.classNames||[]).join(' ');btn.style.setProperty('--event-color',ev.backgroundColor||'#2563eb');btn.innerHTML='<strong>'+escapeHtml(fmtTime(st))+'</strong> '+escapeHtml(ev.title);btn.title=ev.title;btn.addEventListener('click',()=>showDetails(ev));return btn;}
function renderCalendar(){const r=rangeFor();let html='<div class="cal-toolbar"><div class="cal-nav"><button class="cal-btn" data-nav="prev">'+L.prev+'</button><button class="cal-btn" data-nav="today">'+L.today+'</button><button class="cal-btn" data-nav="next">'+L.next+'</button></div><div class="cal-title">'+escapeHtml(titleFor())+'</div><div class="cal-views">'+[['dayGridMonth',L.month],['timeGridWeek',L.week],['timeGridDay',L.day]].map(([v,t])=>'<button class="cal-btn '+(calView===v?'active':'')+'" data-view="'+v+'">'+t+'</button>').join('')+'</div></div>';
const byDay={};cachedEvents.forEach(ev=>{const k=dateKey(parseDate(ev.start));(byDay[k]||(byDay[k]=[])).push(ev);});
if(calView==='dayGridMonth'){const days=L.days.map(d=>'<div class="cal-weekday">'+d+'</div>').join('');let cells='';for(let i=0;i<42;i++){const d=addDays(r.start,i),key=dateKey(d),list=byDay[key]||[];cells+='<div class="cal-cell '+(d.getMonth()!==calDate.getMonth()?'other-month':'')+'"><div class="cal-date">'+d.getDate()+'</div>';list.slice(0,3).forEach(ev=>{cells+=eventButtonHtml(ev);});if(list.length>3)cells+='<div class="cal-more">+'+(list.length-3)+' autres</div>';cells+='</div>';}html+='<div class="cal-month">'+days+cells+'</div>';}
else {const dates=calView==='timeGridWeek'?Array.from({length:7},(_,i)=>addDays(r.start,i)):[new Date(calDate.getFullYear(),calDate.getMonth(),calDate.getDate())];html+='<div class="'+(calView==='timeGridWeek'?'cal-week':'cal-day')+'">';dates.forEach(d=>{const list=byDay[dateKey(d)]||[];html+='<div class="cal-daycol"><div class="cal-dayhead">'+escapeHtml(fmtDate(d))+'</div>';if(!list.length)html+='<div class="small text-secondary">—</div>';list.forEach(ev=>{html+=eventButtonHtml(ev);});html+='</div>';});html+='</div>';}
calendarRoot.innerHTML=html;
calendarRoot.querySelectorAll('[data-nav]').forEach(b=>b.addEventListener('click',()=>{const n=b.dataset.nav;if(n==='today')calDate=new Date();else if(calView==='dayGridMonth')calDate=new Date(calDate.getFullYear(),calDate.getMonth()+(n==='next'?1:-1),1);else calDate=addDays(calDate,(n==='next'?1:-1)*(calView==='timeGridWeek'?7:1));loadEvents();}));
calendarRoot.querySelectorAll('[data-view]').forEach(b=>b.addEventListener('click',()=>{calView=b.dataset.view;loadEvents();}));
}
function eventButtonHtml(ev){const st=parseDate(ev.start);const cls=(ev.classNames||[]).join(' ');return '<button type="button" class="cal-event '+escapeHtml(cls)+'" style="--event-color:'+escapeHtml(ev.backgroundColor||'#2563eb')+'" data-event-id="'+Number(ev.id)+'"><strong>'+escapeHtml(fmtTime(st))+'</strong> '+escapeHtml(ev.title)+'</button>';}
async function loadEvents(){const r=rangeFor();calendarRoot.innerHTML='<div class="cal-toolbar"><div class="cal-nav"><button class="cal-btn" data-nav="prev">'+L.prev+'</button><button class="cal-btn" data-nav="today">'+L.today+'</button><button class="cal-btn" data-nav="next">'+L.next+'</button></div><div class="cal-title">'+escapeHtml(titleFor())+'</div><div class="cal-views">'+[['dayGridMonth',L.month],['timeGridWeek',L.week],['timeGridDay',L.day]].map(([v,t])=>'<button class="cal-btn '+(calView===v?'active':'')+'" data-view="'+v+'">'+t+'</button>').join('')+'</div></div><div class="cal-empty">Chargement…</div>';const p=new URLSearchParams(new FormData(document.getElementById('flt')));[...p.keys()].forEach(k=>{if(p.get(k)==='')p.delete(k)});p.set('events','1');p.set('start',dateKey(r.start));p.set('end',dateKey(r.end));try{const response=await fetch('planning.php?'+p.toString(),{headers:{'Accept':'application/json'}});if(!response.ok)throw new Error('HTTP '+response.status);cachedEvents=await response.json();if(!Array.isArray(cachedEvents))throw new Error('Invalid event data');renderCalendar();calendarRoot.querySelectorAll('[data-event-id]').forEach(b=>b.addEventListener('click',()=>{const ev=cachedEvents.find(x=>Number(x.id)===Number(b.dataset.eventId));if(ev)showDetails(ev);}));}catch(e){calendarRoot.innerHTML='<div class="cal-empty text-danger">'+escapeHtml(L.loadError)+'</div>';}}
document.getElementById('flt').addEventListener('change',loadEvents);
let ver=null;async function poll(){try{const response=await fetch('planning.php?version=1',{headers:{'Accept':'application/json'}});const data=await response.json();if(ver!==null&&data.v!==ver){loadEvents();const badge=document.getElementById('live');badge.classList.add('flash');setTimeout(()=>badge.classList.remove('flash'),1500);}ver=data.v;}catch(e){}}
loadEvents();poll();setInterval(poll,3000);
</script>
<script src="../assets/js/premium-motion.js?v=2" defer></script><script src="../assets/js/lion.js?v=2" defer></script>
<script src="../assets/js/language-switcher.js?v=6" defer></script><script src="../assets/js/theme-mode.js?v=3" defer></script></body></html>
