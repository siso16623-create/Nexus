<?php
require_once __DIR__ . '/../config/i18n.php';

require_once __DIR__ . '/../config/auth.php';
require_login();
if (!can_view_statistics()) {
    http_response_code(403);
    exit('Accès refusé : les statistiques ne sont pas accessibles à votre profil.');
}

require_once __DIR__ . '/../config/database.php';

// Périmètre M9 strict : N1 = département, N2/A3 = faculté, N3 = université.
$role = current_role();
$scopeJoin = '';
$scopeWhere = '';
$scopeArgs = [];
if ($role === 'department_head') {
    $departmentId = (int)($_SESSION['department_id'] ?? 0);
    if ($departmentId <= 0) { http_response_code(403); exit('Département non défini pour ce compte.'); }
    $scopeWhere = ' WHERE r.department_id = ?';
    $scopeArgs[] = $departmentId;
    $scopeJoin = ' JOIN buildings b ON b.id = r.building_id';
} elseif ($role === 'faculty_head' || $role === 'ats') {
    $facultyId = (int)($_SESSION['faculty_id'] ?? 0);
    if ($facultyId <= 0) { http_response_code(403); exit('Faculté non définie pour ce compte.'); }
    $scopeWhere = ' WHERE b.faculty_id = ?';
    $scopeArgs[] = $facultyId;
    $scopeJoin = ' JOIN buildings b ON b.id = r.building_id';
}

$roomBase = ' FROM rooms r' . $scopeJoin . $scopeWhere;
$roomCount = $pdo->prepare('SELECT COUNT(*)' . $roomBase);
$roomCount->execute($scopeArgs);
$totalRooms = (int)$roomCount->fetchColumn();
$availableSql = 'SELECT COUNT(*)' . $roomBase . ($scopeWhere === '' ? " WHERE r.status = 'available'" : " AND r.status = 'available'");
$availableCount = $pdo->prepare($availableSql);
$availableCount->execute($scopeArgs);
$availableRooms = (int)$availableCount->fetchColumn();
$maintenanceSql = 'SELECT COUNT(*)' . $roomBase . ($scopeWhere === '' ? " WHERE r.status = 'maintenance'" : " AND r.status = 'maintenance'");
$maintenanceCount = $pdo->prepare($maintenanceSql);
$maintenanceCount->execute($scopeArgs);
$maintenanceRooms = (int)$maintenanceCount->fetchColumn();
$capacityStmt = $pdo->prepare('SELECT COALESCE(SUM(r.capacity_nominal),0)' . $roomBase);
$capacityStmt->execute($scopeArgs);
$totalCapacity = (int)$capacityStmt->fetchColumn();

if ($role === 'rectorate') {
    $totalBuildings = (int)$pdo->query('SELECT COUNT(*) FROM buildings')->fetchColumn();
} elseif ($role === 'department_head') {
    $buildingCount = $pdo->prepare('SELECT COUNT(DISTINCT b.id) FROM buildings b JOIN rooms r ON r.building_id=b.id WHERE r.department_id=?');
    $buildingCount->execute($scopeArgs);
    $totalBuildings = (int)$buildingCount->fetchColumn();
} else {
    $buildingCount = $pdo->prepare('SELECT COUNT(*) FROM buildings WHERE faculty_id=?');
    $buildingCount->execute([(int)($_SESSION['faculty_id'] ?? 0)]);
    $totalBuildings = (int)$buildingCount->fetchColumn();
}

$typeSql = 'SELECT r.room_type, COUNT(*) AS total' . $roomBase . ' GROUP BY r.room_type ORDER BY total DESC';
$typeStmt = $pdo->prepare($typeSql);
$typeStmt->execute($scopeArgs);
$typeRows = $typeStmt->fetchAll(PDO::FETCH_ASSOC);

if ($role === 'department_head') {
    $buildingSql = "SELECT b.name AS building_name, COUNT(r.id) AS total_rooms, COALESCE(SUM(r.capacity_nominal),0) AS total_capacity FROM buildings b JOIN rooms r ON r.building_id=b.id WHERE r.department_id=? GROUP BY b.id,b.name ORDER BY total_rooms DESC,b.name LIMIT 12";
} elseif ($role === 'faculty_head' || $role === 'ats') {
    $buildingSql = "SELECT b.name AS building_name, COUNT(r.id) AS total_rooms, COALESCE(SUM(r.capacity_nominal),0) AS total_capacity FROM buildings b LEFT JOIN rooms r ON r.building_id=b.id WHERE b.faculty_id=? GROUP BY b.id,b.name ORDER BY total_rooms DESC,b.name LIMIT 12";
} else {
    $buildingSql = "SELECT b.name AS building_name, COUNT(r.id) AS total_rooms, COALESCE(SUM(r.capacity_nominal),0) AS total_capacity FROM buildings b LEFT JOIN rooms r ON r.building_id=b.id GROUP BY b.id,b.name ORDER BY total_rooms DESC,b.name LIMIT 12";
}
$buildingStmt = $pdo->prepare($buildingSql);
$buildingStmt->execute(($role === 'rectorate') ? [] : $scopeArgs);
$buildingRows = $buildingStmt->fetchAll(PDO::FETCH_ASSOC);

$statusLabels = ['Disponible', 'Maintenance'];
$statusValues = [$availableRooms, $maintenanceRooms];

$typeLabels = array_map(fn($r) => $r['room_type'], $typeRows);
$typeValues = array_map(fn($r) => (int)$r['total'], $typeRows);

$buildingLabels = array_map(fn($r) => $r['building_name'], $buildingRows);
$buildingValues = array_map(fn($r) => (int)$r['total_rooms'], $buildingRows);
$capacityValues = array_map(fn($r) => (int)$r['total_capacity'], $buildingRows);

// M9 / TB-01: distinguish reserved sessions from declared actual use.
$resScope = '';
$resArgs = [];
if ($role === 'department_head') { $resScope = ' AND r.department_id = ?'; $resArgs[] = (int)$_SESSION['department_id']; }
elseif (in_array($role, ['faculty_head','ats'], true)) { $resScope = ' AND b.faculty_id = ?'; $resArgs[] = (int)$_SESSION['faculty_id']; }
$resBase = " FROM reservations v JOIN rooms r ON r.id=v.room_id JOIN buildings b ON b.id=r.building_id WHERE v.status IN ('pending','approved','arbitration')".$resScope;
$pendingQ = $pdo->prepare("SELECT COUNT(*)".$resBase." AND v.status IN ('pending','arbitration')");
$pendingQ->execute($resArgs); $pendingReservations = (int)$pendingQ->fetchColumn();
$usageQ = $pdo->prepare("SELECT SUM(v.actual_usage='used') used_count, SUM(v.actual_usage='not_used') unused_count, SUM(v.actual_usage='unknown') unknown_count".$resBase." AND v.status='approved'");
$usageQ->execute($resArgs); $usageRow = $usageQ->fetch(PDO::FETCH_ASSOC) ?: [];
$usedCount = (int)($usageRow['used_count'] ?? 0); $unusedCount = (int)($usageRow['unused_count'] ?? 0); $unknownCount = (int)($usageRow['unknown_count'] ?? 0);
// M9 / TB-02: maintenance indicators stay within the same department/faculty scope.
$ticketScope = '';
$ticketArgs = [];
if ($role === 'department_head') { $ticketScope = ' AND r.department_id=?'; $ticketArgs[] = (int)$_SESSION['department_id']; }
elseif (in_array($role, ['faculty_head','ats'], true)) { $ticketScope = ' AND b.faculty_id=?'; $ticketArgs[] = (int)$_SESSION['faculty_id']; }
$ticketQ = $pdo->prepare("SELECT COUNT(*) open_count, SUM(t.due_at IS NOT NULL AND t.due_at<NOW() AND t.status NOT IN ('closed','received')) overdue_count, COALESCE(SUM(t.final_cost),0) costs FROM maintenance_tickets t JOIN rooms r ON r.id=t.room_id JOIN buildings b ON b.id=r.building_id WHERE t.status NOT IN ('closed','received')".$ticketScope);
$ticketQ->execute($ticketArgs); $ticketStats = $ticketQ->fetch(PDO::FETCH_ASSOC) ?: ['open_count'=>0,'overdue_count'=>0,'costs'=>0];
// TB-04: render the actual faculty records in the database; never fabricate missing faculties.
$facultyRows = [];
if ($role === 'rectorate') {
  $facultyRows = $pdo->query("SELECT f.id,f.name,COUNT(DISTINCT r.id) rooms_count,COUNT(DISTINCT b.id) buildings_count,COUNT(DISTINCT CASE WHEN r.status='maintenance' THEN r.id END) maintenance_count FROM faculties f LEFT JOIN buildings b ON b.faculty_id=f.id LEFT JOIN rooms r ON r.building_id=b.id GROUP BY f.id,f.name ORDER BY f.name")->fetchAll(PDO::FETCH_ASSOC);
}

$availabilityRate = $totalRooms > 0 ? round(($availableRooms / $totalRooms) * 100, 1) : 0;
$maintenanceRate = $totalRooms > 0 ? round(($maintenanceRooms / $totalRooms) * 100, 1) : 0;
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars(ubma_language(), ENT_QUOTES, 'UTF-8') ?>" dir="<?= ubma_language()==="ar"?"rtl":"ltr" ?>">
<head><link rel="icon" type="image/svg+xml" href="assets/img/favicon.svg">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Statistiques | UBMA Smart Rooms</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <style>
        * { box-sizing:border-box; }
        body { margin:0; background:#f4f7fb; color:#172b4d; font-family:Inter,Arial,sans-serif; }
        .backbar{max-width:1200px;margin:0 auto;padding:26px 22px 0}.back{display:inline-flex;align-items:center;gap:9px;text-decoration:none;color:#173b63;background:#fff;border:1px solid #e3eaf3;border-radius:13px;padding:11px 16px;font-weight:700;font-size:12px;box-shadow:0 6px 20px #102a4309;transition:.2s}.back:hover{transform:translateX(-3px);color:#2563eb}
        .container { max-width:1200px; margin:0 auto; padding:24px 22px 55px; }
        h1 { margin:0; font-size:27px; letter-spacing:-.8px; color:#102a43; }
        .subtitle { color:#64748b; font-size:13px; margin:8px 0 25px; }
        .cards { display:grid; grid-template-columns:repeat(4,1fr); gap:16px; margin-bottom:20px; }
        .metric { position:relative;overflow:hidden;background:linear-gradient(145deg,#fff,#f8fbff);border:1px solid #e6edf6;border-radius:20px;padding:22px;box-shadow:0 10px 28px rgba(15,23,42,.055);transition:.2s }.metric:hover,.panel:hover{transform:translateY(-3px);box-shadow:0 16px 35px rgba(15,23,42,.09)}.metric:after{content:'';position:absolute;width:90px;height:90px;border-radius:50%;right:-35px;top:-40px;background:#dbeafe80}
        .metric .label { color:#64748b; font-size:12px; font-weight:600; }
        .metric .value { font-size:29px; font-weight:800; margin-top:10px; color:#102a43; letter-spacing:-1px; }
        .metric .hint { color:#94a3b8; font-size:11px; margin-top:5px; }
        .charts { display:grid; grid-template-columns:1fr 1fr; gap:18px; }
        .panel { background:#fff;border:1px solid #e6edf6;border-radius:20px;padding:22px;box-shadow:0 10px 28px rgba(15,23,42,.05);min-width:0;transition:.2s }
        .panel.wide { grid-column:1 / -1; }
        .panel-head { display:flex; justify-content:space-between; align-items:center; gap:12px; margin-bottom:15px; }
        .panel h2 { margin:0; font-size:15px; color:#102a43; }
        .panel p { margin:5px 0 0; color:#94a3b8; font-size:11px; }
        .chart-wrap { position:relative; height:285px; }
        .wide .chart-wrap { height:340px; }
        .rate-row { display:flex; gap:14px; flex-wrap:wrap; margin-top:14px; }
        .rate { flex:1; min-width:130px; background:#f8fafc; padding:12px; border-radius:12px; }
        .rate strong { display:block; font-size:18px; color:#102a43; }
        .rate span { color:#64748b; font-size:11px; }
        @media(max-width:850px) { .cards { grid-template-columns:repeat(2,1fr); } }
        @media(max-width:650px) { .charts { grid-template-columns:1fr; } .panel.wide { grid-column:auto; } h1 { font-size:23px; } .backbar{padding:18px 14px 0}.container{padding:20px 14px 40px} }
        @media(max-width:420px) { .cards { grid-template-columns:1fr 1fr; gap:9px; } .metric { padding:14px; } .metric .value { font-size:23px; } }
    </style>

<link rel="stylesheet" href="assets/css/premium-theme.css?v=2"><link rel="stylesheet" href="assets/css/lion.css?v=2">
<link rel="stylesheet" href="assets/css/language-switcher.css?v=6"><link rel="stylesheet" href="assets/css/theme-mode.css?v=3"><link rel="stylesheet" href="assets/css/back-button.css?v=1"></head>
<body>
<div class="backbar"><a class="back ubma-back-button" href="dashboard.php" aria-label="← Retour"><span aria-hidden="true">←</span></a></div>

<main class="container">
    <h1><?= $role === 'rectorate' ? 'Tableau de bord global — Rectorat' : ($role === 'department_head' ? 'Tableau de bord — Département' : ($role === 'faculty_head' ? 'Tableau de bord — Faculté' : 'Tableau de bord — ATS')) ?></h1>
    <p class="subtitle" style="margin-bottom:25px">Indicateurs limités au périmètre autorisé pour votre profil.</p>

    <section class="cards">
        <article class="metric">
            <div class="label">Nombre total de salles</div>
            <div class="value"><?php echo $totalRooms; ?></div>
            <div class="hint">Toutes catégories confondues</div>
        </article>
        <article class="metric">
            <div class="label">Salles disponibles</div>
            <div class="value"><?php echo $availableRooms; ?></div>
            <div class="hint"><?php echo $availabilityRate; ?> % du parc</div>
        </article>
        <article class="metric">
            <div class="label">En maintenance</div>
            <div class="value"><?php echo $maintenanceRooms; ?></div>
            <div class="hint"><?php echo $maintenanceRate; ?> % du parc</div>
        </article>
        <article class="metric">
            <div class="label">Bâtiments</div>
            <div class="value"><?php echo $totalBuildings; ?></div>
            <div class="hint">Capacité nominale : <?php echo $totalCapacity; ?> places</div>
        </article>
    </section>

    <section class="cards">
      <article class="metric"><div class="label">Demandes en attente</div><div class="value"><?php echo $pendingReservations; ?></div><div class="hint">En attente / arbitrage dans votre périmètre</div></article>
      <article class="metric"><div class="label">Séances déclarées utilisées</div><div class="value"><?php echo $usedCount; ?></div><div class="hint">Usage réel déclaré uniquement</div></article>
      <article class="metric"><div class="label">Séances non utilisées</div><div class="value"><?php echo $unusedCount; ?></div><div class="hint">Usage réel déclaré comme absent</div></article>
      <article class="metric"><div class="label">Usage non renseigné</div><div class="value"><?php echo $unknownCount; ?></div><div class="hint">Ne doit pas être assimilé à une occupation réelle</div></article>
    </section>
    <section class="cards">
      <article class="metric"><div class="label">Tickets de maintenance ouverts</div><div class="value"><?php echo (int)$ticketStats['open_count']; ?></div><div class="hint">Dans votre périmètre autorisé</div></article>
      <article class="metric"><div class="label">Tickets en retard</div><div class="value"><?php echo (int)$ticketStats['overdue_count']; ?></div><div class="hint">Échéance dépassée</div></article>
      <article class="metric"><div class="label">Coûts finaux enregistrés</div><div class="value"><?php echo number_format((float)$ticketStats['costs'],2,',',' '); ?></div><div class="hint">Somme des coûts finaux des tickets ouverts</div></article>
    </section>
    <?php if ($role === 'rectorate'): ?>
    <section class="panel wide" style="margin:18px 0">
      <h2>Comparaison des facultés — données enregistrées</h2><p>Liste issue de la table faculties ; aucune faculté manquante n'est inventée.</p>
      <div style="overflow:auto"><table style="width:100%;border-collapse:collapse;margin-top:14px"><thead><tr><th style="text-align:left;padding:10px">Faculté</th><th>Salles</th><th>Bâtiments</th><th>Salles en maintenance</th></tr></thead><tbody>
      <?php foreach ($facultyRows as $fr): ?><tr><td style="padding:10px;border-top:1px solid #e6edf6"><?php echo htmlspecialchars($fr['name'],ENT_QUOTES,'UTF-8'); ?></td><td style="text-align:center;border-top:1px solid #e6edf6"><?php echo (int)$fr['rooms_count']; ?></td><td style="text-align:center;border-top:1px solid #e6edf6"><?php echo (int)$fr['buildings_count']; ?></td><td style="text-align:center;border-top:1px solid #e6edf6"><?php echo (int)$fr['maintenance_count']; ?></td></tr><?php endforeach; ?>
      </tbody></table></div>
      <?php if (count($facultyRows)!==8): ?><p style="color:#b45309">Attention : la base contient <?php echo count($facultyRows); ?> faculté(s), alors que le CDC indique 8. Compléter/valider le référentiel avant de présenter une comparaison exhaustive.</p><?php endif; ?>
      <p style="margin-top:10px">Les salles centrales du Rectorat ne sont pas isolées par un attribut dédié dans le schéma consulté ; elles ne sont donc pas présentées comme un total vérifié.</p>
    </section>
    <?php endif; ?>

    <section class="charts">
        <article class="panel">
            <div class="panel-head">
                <div>
                    <h2>État des salles</h2>
                    <p>Répartition entre disponibilité et maintenance</p>
                </div>
            </div>
            <div class="chart-wrap"><canvas id="statusChart"></canvas></div>
            <div class="rate-row">
                <div class="rate"><strong><?php echo $availabilityRate; ?>%</strong><span>Taux de disponibilité</span></div>
                <div class="rate"><strong><?php echo $maintenanceRate; ?>%</strong><span>Taux de maintenance</span></div>
            </div>
        </article>

        <article class="panel">
            <div class="panel-head">
                <div>
                    <h2>Répartition par type</h2>
                    <p>Nombre de salles pour chaque catégorie</p>
                </div>
            </div>
            <div class="chart-wrap"><canvas id="typeChart"></canvas></div>
        </article>

        <article class="panel wide">
            <div class="panel-head">
                <div>
                    <h2>Nombre de salles par bâtiment</h2>
                    <p>Comparaison des bâtiments (12 premiers au maximum)</p>
                </div>
            </div>
            <div class="chart-wrap"><canvas id="buildingBarChart"></canvas></div>
        </article>

        <article class="panel wide">
            <div class="panel-head">
                <div>
                    <h2>Capacité des bâtiments</h2>
                    <p>Courbe comparative de la capacité nominale par bâtiment</p>
                </div>
            </div>
            <div class="chart-wrap"><canvas id="capacityLineChart"></canvas></div>
        </article>
    </section>
</main>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
const statusLabels = <?php echo json_encode($statusLabels, JSON_UNESCAPED_UNICODE); ?>;
const statusValues = <?php echo json_encode($statusValues); ?>;
const typeLabels = <?php echo json_encode($typeLabels, JSON_UNESCAPED_UNICODE); ?>;
const typeValues = <?php echo json_encode($typeValues); ?>;
const buildingLabels = <?php echo json_encode($buildingLabels, JSON_UNESCAPED_UNICODE); ?>;
const buildingValues = <?php echo json_encode($buildingValues); ?>;
const capacityValues = <?php echo json_encode($capacityValues); ?>;

Chart.defaults.font.family = 'Inter, Arial, sans-serif';
Chart.defaults.color = '#64748b';

new Chart(document.getElementById('statusChart'), {
    type: 'doughnut',
    data: {
        labels: statusLabels,
        datasets: [{
            data: statusValues,
            backgroundColor: ['#16a34a', '#f59e0b'],
            borderWidth: 0,
            hoverOffset: 8
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '70%',
        plugins: {
            legend: { position: 'bottom', labels: { usePointStyle: true, padding: 20 } }
        }
    }
});

new Chart(document.getElementById('typeChart'), {
    type: 'pie',
    data: {
        labels: typeLabels,
        datasets: [{
            data: typeValues,
            backgroundColor: ['#2563eb','#7c3aed','#06b6d4','#f59e0b','#ec4899','#14b8a6','#64748b'],
            borderWidth: 2,
            borderColor: '#fff'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, padding: 14 } } }
    }
});

new Chart(document.getElementById('buildingBarChart'), {
    type: 'bar',
    data: {
        labels: buildingLabels,
        datasets: [{
            label: 'Nombre de salles',
            data: buildingValues,
            backgroundColor: '#3b82f6',
            borderRadius: 8,
            maxBarThickness: 48
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        indexAxis: 'y',
        scales: {
            x: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#edf2f7' } },
            y: { grid: { display: false } }
        },
        plugins: { legend: { display: false } }
    }
});

new Chart(document.getElementById('capacityLineChart'), {
    type: 'line',
    data: {
        labels: buildingLabels,
        datasets: [{
            label: 'Capacité nominale (places)',
            data: capacityValues,
            borderColor: '#7c3aed',
            backgroundColor: 'rgba(124,58,237,.12)',
            fill: true,
            tension: .38,
            pointRadius: 4,
            pointHoverRadius: 7
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: { beginAtZero: true, grid: { color: '#edf2f7' } },
            x: { grid: { display: false } }
        },
        plugins: { legend: { position: 'bottom' } }
    }
});
</script>

<script src="assets/js/premium-motion.js?v=2" defer></script><script src="assets/js/lion.js?v=2" defer></script>
<script src="assets/js/language-switcher.js?v=6" defer></script><script src="assets/js/theme-mode.js?v=3" defer></script></body>
</html>
