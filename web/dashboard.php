<?php
require_once __DIR__ . '/../config/i18n.php';

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/r13.php';

require_login();
$showAuthTransition = (($_SESSION['auth_transition'] ?? '') === 'login');
unset($_SESSION['auth_transition']);
$role = current_role();
$roleTitle = role_label($role);
$roleDescriptions = [
 'student'=>'Consultez les salles et les informations utiles à la vie universitaire.',
 'teacher'=>'Consultez les espaces pédagogiques et le planning des salles.',
 'ats'=>['maintenance_manager'=>'Responsable maintenance : qualification des pannes, affectation des interventions et suivi des délais.','maintenance_agent'=>'Agent de maintenance : interventions techniques qui vous sont affectées.','room_manager'=>'Gestionnaire du patrimoine : salles, bâtiments, inventaire et répartition des espaces.'][current_ats_function()] ?? 'Gestion des espaces.',
 'department_head'=>'Chef de département : gérez les salles de votre département et donnez priorité aux cours réguliers.',
 'faculty_head'=>'Responsable de faculté : supervisez les départements et le suivi des salles de votre faculté.',
 'rectorate'=>'Accédez à la vue globale du patrimoine universitaire et aux indicateurs.',
 'lab_director'=>'Directeur de laboratoire : consultez les informations autorisées et réservez pour votre laboratoire.',
];
$roleDescription = $roleDescriptions[$role] ?? $roleDescriptions['student'];

/*
 * UBMA Smart Rooms - Full-screen interactive map.
 * Expected tables: buildings(id, name, code, latitude, longitude),
 * rooms(id, building_id, code, name, room_type, floor, capacity_nominal, status).
 */

function jsonResponse($data, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// Live search endpoint: return buildings and rooms as distinct result types.
if (isset($_GET['ajax']) && $_GET['ajax'] === 'search') {
    $q = trim((string)($_GET['q'] ?? ''));
    if ($q === '') { jsonResponse(['results' => []]); }
    $like = '%' . $q . '%';

    // One result per matching building, without repeating it for every room.
    $buildingStmt = $pdo->prepare("
        SELECT id AS building_id, code AS building_code, name AS building_name, latitude, longitude
        FROM buildings WHERE code IN ('DEMO-B01','UBMA-BLOCK-J','UBMA-AG','UBMA-INFORMATIQUE','UBMA-SPORT') AND (name LIKE :name OR code LIKE :code) ORDER BY name LIMIT 10
    ");
    $buildingStmt->execute(['name' => $like, 'code' => $like]);
    $buildingResults = [];
    foreach ($buildingStmt->fetchAll(PDO::FETCH_ASSOC) as $building) {
        $buildingResults[] = [
            'type' => 'building', 'building_id' => $building['building_id'],
            'building_code' => $building['building_code'], 'building_name' => $building['building_name'],
            'latitude' => $building['latitude'], 'longitude' => $building['longitude']
        ];
    }

    // Room results stay separate and navigate directly to room.php.
    $roomStmt = $pdo->prepare("
        SELECT r.id AS room_id, r.code AS room_code, r.name AS room_name, r.room_type,
               r.floor, r.capacity_nominal, r.status, b.id AS building_id,
               b.code AS building_code, b.name AS building_name, b.latitude, b.longitude
        FROM rooms r INNER JOIN buildings b ON b.id = r.building_id
        WHERE b.code IN ('DEMO-B01','UBMA-BLOCK-J','UBMA-AG','UBMA-INFORMATIQUE','UBMA-SPORT') AND (r.code LIKE :room_code OR r.name LIKE :room_name)
        ORDER BY b.name, r.code LIMIT 15
    ");
    $roomStmt->execute(['room_code' => $like, 'room_name' => $like]);
    $roomResults = [];
    foreach ($roomStmt->fetchAll(PDO::FETCH_ASSOC) as $room) {
        $room['type'] = 'room';
        $roomResults[] = $room;
    }
    jsonResponse(['results' => array_merge($buildingResults, $roomResults)]);
}

// Load all buildings with valid coordinates and room counts.
// Multiple markers are displayed when the database contains multiple geolocated buildings.
$buildingsStmt = $pdo->query("
    SELECT
        b.id,
        b.code,
        b.name,
        b.latitude,
        b.longitude,
        COUNT(r.id) AS rooms_count,
        SUM(CASE WHEN r.status = 'available' THEN 1 ELSE 0 END) AS available_count,
        SUM(CASE WHEN r.status = 'maintenance' THEN 1 ELSE 0 END) AS maintenance_count
    FROM buildings b
    LEFT JOIN rooms r ON r.building_id = b.id
    WHERE b.code IN ('DEMO-B01','UBMA-BLOCK-J','UBMA-AG','UBMA-INFORMATIQUE','UBMA-SPORT')
      AND b.latitude IS NOT NULL
      AND b.longitude IS NOT NULL
      AND b.latitude <> 0
      AND b.longitude <> 0
    GROUP BY b.id, b.code, b.name, b.latitude, b.longitude
    ORDER BY b.name
");
$buildings = $buildingsStmt->fetchAll(PDO::FETCH_ASSOC);

$totalRooms = (int)$pdo->query("SELECT COUNT(*) FROM rooms")->fetchColumn();
$availableRooms = (int)$pdo->query("SELECT COUNT(*) FROM rooms WHERE status = 'available'")->fetchColumn();
$maintenanceRooms = (int)$pdo->query("SELECT COUNT(*) FROM rooms WHERE status = 'maintenance'")->fetchColumn();
$totalBuildings = (int)$pdo->query("SELECT COUNT(*) FROM buildings")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars(ubma_language(), ENT_QUOTES, 'UTF-8') ?>" dir="<?= ubma_language()==="ar"?"rtl":"ltr" ?>">
<head><link rel="icon" type="image/svg+xml" href="assets/img/favicon.svg">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carte interactive | UBMA Smart Rooms</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --navy:#102a43; --blue:#2563eb; --muted:#64748b; --line:#e5eaf1;
            --panel:rgba(255,255,255,.96); --shadow:0 12px 36px rgba(15,23,42,.16);
        }
        * { box-sizing:border-box; }
        html, body { margin:0; width:100%; height:100%; overflow:hidden; font-family:Inter,Arial,sans-serif; color:#172b4d; }
        #map { position:fixed; inset:0; z-index:1; background:#eaf0f5; }
        .topbar {
            position:fixed; z-index:1000; top:18px; left:50%; transform:translateX(-50%);
            width:min(920px, calc(100% - 32px)); display:flex; align-items:center; gap:12px;
            padding:10px 12px; border:1px solid rgba(255,255,255,.75); border-radius:18px;
            background:var(--panel); box-shadow:var(--shadow); backdrop-filter:blur(14px);
        }
        .menu-btn {
            width:46px; height:46px; flex:0 0 46px; border:0; border-radius:14px;
            background:linear-gradient(135deg,#2563eb,#0e7490); color:#fff; font-size:20px; cursor:pointer;
            box-shadow:0 7px 16px rgba(37,99,235,.24); transition:transform .18s,filter .18s;
        }
        .brand { display:flex; flex-direction:column; min-width:150px; }
        .brand strong { font-size:14px; color:var(--navy); letter-spacing:-.2px; }
        .brand span { font-size:10px; color:var(--muted); margin-top:3px; }
        .search-wrap { position:relative; flex:1; min-width:100px; }
        .search-wrap input {
            width:100%; height:46px; border:1px solid var(--line); border-radius:13px;
            padding:0 15px 0 42px; outline:none; background:#f8fafc; font:inherit; font-size:13px;
        }
        .search-wrap input:focus { border-color:#93c5fd; box-shadow:0 0 0 3px #dbeafe; background:#fff; }
        .search-icon { position:absolute; left:15px; top:13px; color:#64748b; }
        .search-results {
            display:none; position:absolute; top:54px; left:0; right:0; max-height:55vh; overflow:auto;
            background:#fff; border:1px solid var(--line); border-radius:14px; box-shadow:var(--shadow);
        }
        .result-item { padding:12px 14px; border-bottom:1px solid #f1f5f9; cursor:pointer; }
        .result-item:last-child { border-bottom:0; }
        .result-item:hover { background:#f8fbff; }
        .result-item strong { display:block; font-size:13px; }
        .result-item small { display:block; margin-top:4px; color:var(--muted); font-size:11px; }
        .empty-result { padding:16px; color:var(--muted); font-size:12px; }
        .side-overlay { display:none; position:fixed; inset:0; z-index:1100; background:rgba(15,23,42,.35); }
        .side-overlay.open { display:block; }
        .sidebar {
            position:fixed; z-index:1101; top:0; left:0; bottom:0; width:290px; max-width:86vw;
            padding:24px 18px; background:linear-gradient(165deg,#0c203b 0%,#123c66 72%,#0d5268 100%); color:#fff; box-shadow:var(--shadow);
            transform:translateX(-105%); transition:transform .25s ease; display:flex; flex-direction:column;
            overflow-y:auto; overflow-x:hidden; overscroll-behavior:contain; -webkit-overflow-scrolling:touch;
            scrollbar-width:thin; scrollbar-color:#6b89a8 #102f50;
        }
        .sidebar.open { transform:translateX(0); }
        .side-head { display:flex; justify-content:space-between; align-items:center; padding:6px 4px 24px; }
        .side-head strong { color:#fff; font-size:16px; letter-spacing:.2px; }
        .close-btn { border:1px solid #ffffff24; color:#fff; background:#ffffff14; border-radius:11px; width:36px; height:36px; cursor:pointer; font-size:18px; }
        .admin-card { padding:16px; background:linear-gradient(135deg,#2563eb,#0891b2); color:#fff; border:1px solid #ffffff24; border-radius:16px; margin-bottom:22px; box-shadow:0 10px 24px #0002; }
        .admin-card strong { display:block; font-size:14px; }
        .admin-card span { display:block; margin-top:5px; font-size:11px; opacity:.8; }
        .nav-label { margin:15px 10px 9px; color:#91abc5; font-size:10px; font-weight:800; letter-spacing:1.5px; }
        .nav-link { display:flex; align-items:center; gap:12px; padding:12px 13px; border:1px solid transparent; border-radius:12px; color:#d8e5f2; text-decoration:none; font-size:12px; font-weight:650; transition:all .18s ease; }
        .nav-link:hover { background:#ffffff12; color:#fff; transform:translateX(2px); }
        .nav-link.active { background:linear-gradient(100deg,#2563eb,#1686bd); color:#fff; box-shadow:0 8px 20px #0002; }
        .nav-link .ico { width:22px; text-align:center; font-size:17px; }
        .side-bottom { margin-top:14px; border-top:1px solid #ffffff24; padding:14px 0 8px; position:sticky; bottom:-24px; background:linear-gradient(180deg,rgba(13,48,78,.94),#0d5268); z-index:2; flex:0 0 auto; }
        .sidebar .nav-link { flex:0 0 auto; min-height:44px; }
        .sidebar .nav-label { flex:0 0 auto; }
        @media (max-height:620px) { .sidebar { padding-top:12px; padding-bottom:12px; } .side-head { padding-bottom:12px; } .admin-card { margin-bottom:10px; padding:12px; } .nav-label { margin-top:9px; } .nav-link { padding-top:9px; padding-bottom:9px; } }
        .map-info {
            position:fixed; z-index:500; left:18px; bottom:18px; max-width:310px;
            background:var(--panel); border:1px solid rgba(255,255,255,.8); border-radius:15px;
            box-shadow:var(--shadow); padding:14px 16px; backdrop-filter:blur(12px);
        }
        .map-info strong { display:block; font-size:12px; color:var(--navy); }
        .map-add-room{position:fixed;right:28px;bottom:28px;z-index:1050;width:62px;height:62px;border:0;border-radius:20px;display:grid;place-items:center;color:#fff;text-decoration:none;background:linear-gradient(145deg,#2563eb,#0891b2);box-shadow:0 14px 30px rgba(37,99,235,.38),inset 0 1px 0 #ffffff55;transition:transform .2s,box-shadow .2s,opacity .2s;cursor:pointer;}
        .map-add-room:hover{color:#fff;transform:translateY(-4px) scale(1.03);box-shadow:0 18px 36px rgba(37,99,235,.45)}
        .map-add-room svg{width:27px;height:27px;stroke:currentColor;stroke-width:2.3;fill:none;stroke-linecap:round;stroke-linejoin:round}
        .map-add-room.is-hidden{opacity:0;visibility:hidden;pointer-events:none;transform:translateY(12px) scale(.92)}
        .map-add-menu{position:fixed;right:28px;bottom:102px;z-index:1051;width:230px;padding:9px;background:#fff;border:1px solid #e5edf6;border-radius:16px;box-shadow:0 18px 45px #0c203b25;display:none}.map-add-menu.open{display:block;animation:menuIn .16s ease-out}@keyframes menuIn{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:translateY(0)}}.map-add-choice{display:flex;align-items:center;gap:12px;padding:12px;border-radius:11px;color:#17324f;text-decoration:none;font-size:13px;font-weight:700}.map-add-choice:hover{background:#f1f6ff;color:#1d4ed8}.map-add-choice svg{width:21px;height:21px;stroke:currentColor;stroke-width:1.8;fill:none;stroke-linecap:round;stroke-linejoin:round}.map-add-menu.is-hidden{display:none!important}@media(max-width:650px){.map-add-room{right:17px;bottom:17px;width:56px;height:56px;border-radius:18px}.map-add-menu{right:17px;bottom:84px}}
        .map-info span { display:block; margin-top:5px; font-size:11px; color:var(--muted); }
        .legend { display:flex; gap:12px; margin-top:10px; font-size:10px; color:#475569; }
        .dot { display:inline-block; width:8px; height:8px; border-radius:50%; margin-right:5px; }
        .leaflet-popup-content-wrapper { border-radius:12px; }
        .popup-title { font-weight:800; margin-bottom:6px; color:#102a43; }
        .popup-line { font-size:12px; margin:3px 0; color:#475569; }

        .building-overlay{position:fixed;inset:0;z-index:1190;background:rgba(8,20,38,.28);opacity:0;visibility:hidden;transition:.22s}
        .building-overlay.open{opacity:1;visibility:visible}
        .building-panel{position:fixed;z-index:1191;right:0;top:0;height:100%;width:min(520px,94vw);background:#f7f9fc;box-shadow:-18px 0 55px rgba(15,23,42,.2);transform:translateX(105%);transition:transform .28s cubic-bezier(.2,.8,.2,1);overflow:auto}
        .building-panel.open{transform:translateX(0)}
        .building-hero{position:relative;padding:30px 28px 25px;color:white;background:radial-gradient(circle at 90% 10%,rgba(74,168,255,.5),transparent 35%),linear-gradient(135deg,#102a43,#1d4e89 70%,#167d91)}
        .building-close{position:absolute;right:18px;top:18px;border:1px solid #ffffff55;background:#ffffff20;color:#fff;width:38px;height:38px;border-radius:12px;font-size:22px;cursor:pointer}
        .building-kicker{font-size:10px;letter-spacing:1.7px;text-transform:uppercase;color:#b9e6ff;font-weight:800}
        .building-hero h2{font-size:25px;line-height:1.2;margin:10px 42px 7px 0;font-weight:800}
        .building-hero p{margin:0;color:#d9eaff;font-size:12px}
        .building-code{display:inline-flex;margin-top:15px;padding:6px 10px;border:1px solid #ffffff55;border-radius:30px;font-size:11px;font-weight:700}
        .building-content{padding:20px 22px 32px}
        .building-metrics{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin-top:-2px}
        .building-metric{background:#fff;border:1px solid #e8edf5;border-radius:15px;padding:14px;box-shadow:0 5px 18px #102a4308}
        .building-metric span{display:block;color:#64748b;font-size:10px;font-weight:700}
        .building-metric strong{display:block;color:#102a43;font-size:23px;margin-top:5px}
        .building-section-title{display:flex;align-items:center;justify-content:space-between;gap:10px;margin:25px 0 12px}
        .building-section-title h3{font-size:15px;font-weight:800;margin:0;color:#102a43}
        .building-section-title small{font-size:11px;color:#64748b}
        .building-progress{height:9px;background:#e8edf5;border-radius:20px;overflow:hidden;margin-top:14px;display:flex}
        .building-progress .available{background:#16a36a}.building-progress .maintenance{background:#f59e0b}
        .room-list{display:grid;gap:10px}
        .room-card{background:#fff;border:1px solid #e7edf5;border-radius:14px;padding:14px;text-decoration:none;color:inherit;display:block;transition:.18s}
        .room-card:hover{transform:translateY(-2px);border-color:#9fc3f5;box-shadow:0 8px 22px #1d4e8912}
        .room-card-top{display:flex;justify-content:space-between;align-items:flex-start;gap:10px}
        .room-card strong{display:block;color:#102a43;font-size:13px}
        .room-card small{display:block;color:#64748b;font-size:11px;margin-top:5px}
        .room-status{font-size:10px;font-weight:800;padding:5px 8px;border-radius:20px;white-space:nowrap}
        .room-status.available{background:#e8f8ef;color:#16834e}.room-status.maintenance{background:#fff4df;color:#a16207}
        .room-meta{display:flex;flex-wrap:wrap;gap:12px;margin-top:11px;color:#64748b;font-size:10px}
        .room-equipment{margin-top:9px;color:#475569;font-size:10px}
        .building-empty{background:white;padding:22px;border-radius:14px;text-align:center;color:#64748b;font-size:12px}
        .building-loading{padding:35px;text-align:center;color:#64748b;font-size:13px}
        .building-error{padding:20px;color:#b91c1c;font-size:13px}
        @media(max-width:650px){.building-panel{width:100vw}.building-hero{padding:25px 20px 22px}.building-content{padding:17px 15px 28px}.building-hero h2{font-size:22px}}
        @media(max-width:650px) {
            .topbar { top:10px; width:calc(100% - 20px); gap:8px; padding:8px; }
            .brand { display:none; }
            .menu-btn { width:42px; height:42px; flex-basis:42px; }
            .search-wrap input { height:42px; }
            .search-icon { top:11px; }
            .map-info { left:10px; bottom:10px; max-width:calc(100% - 20px); }
        }
    </style>

<link rel="stylesheet" href="assets/css/premium-theme.css?v=2"><link rel="stylesheet" href="assets/css/lion.css?v=2">
<link rel="stylesheet" href="assets/css/language-switcher.css?v=6"><link rel="stylesheet" href="assets/css/theme-mode.css?v=3"></head>
<body<?= $showAuthTransition ? ' class="auth-transition"' : '' ?>>
<div class="alert alert-primary rounded-0 mb-0 py-2 px-4 small">Espace : <strong><?=htmlspecialchars($roleTitle, ENT_QUOTES, 'UTF-8')?></strong> — <?=htmlspecialchars($roleDescription, ENT_QUOTES, 'UTF-8')?> <a class="float-end" href="profile.php">Mon profil</a></div>
<div id="map"></div>

<header class="topbar">
    <button class="menu-btn" id="openMenu" aria-label="Ouvrir le menu">☰</button>
    <div class="brand">
        <strong>UBMA Smart Rooms</strong>
        <span>Carte intelligente du campus</span>
    </div>
    <div class="search-wrap">
        <span class="search-icon">⌕</span>
        <input id="liveSearch" type="search" autocomplete="off" placeholder="Rechercher une salle, un bâtiment...">
        <div id="searchResults" class="search-results"></div>
    </div>
</header>

<div class="side-overlay" id="sideOverlay"></div>
<aside class="sidebar" id="sidebar">
    <div class="side-head">
        <strong>UBMA Smart Rooms</strong>
        <button class="close-btn" id="closeMenu" aria-label="Fermer">×</button>
    </div>
    <div class="admin-card">
        <strong><?=htmlspecialchars($roleTitle, ENT_QUOTES, 'UTF-8')?></strong>
        <span>Université Badji Mokhtar - Annaba</span>
    </div>
    <div class="nav-label">MENU PRINCIPAL</div>
    <?php if ($role === 'student'): ?>
    <a class="nav-link active" href="dashboard.php"><span class="ico">⌖</span> Consulter les salles</a>
    <?php if (can_view_reservations_calendar()): ?><a class="nav-link" href="admin/planning.php"><span class="ico">▦</span> Calendrier (M4)</a><?php endif; ?>
    <a class="nav-link" href="notifications.php"><span class="ico">✉</span> Notifications (M7)</a>
    <?php if (can_report_breakdown()): ?><a class="nav-link" href="maintenance.php"><span class="ico">⚒</span> Signaler une panne (M5)</a><?php endif; ?>
    <?php elseif ($role === 'teacher'): ?>
    <a class="nav-link active" href="dashboard.php"><span class="ico">⌖</span> Consulter les salles (M1)</a>
    <?php if (can_request_reservation()): ?><a class="nav-link" href="reservations.php#newReservation"><span class="ico">＋</span> Demander une réservation (M3)</a><?php endif; ?>
    <?php if (can_view_reservations_calendar()): ?><a class="nav-link" href="admin/planning.php"><span class="ico">▦</span> Calendrier (M4)</a><?php endif; ?>
    <a class="nav-link" href="notifications.php"><span class="ico">✉</span> Notifications (M7)</a>
    <?php if (can_report_breakdown()): ?><a class="nav-link" href="maintenance.php"><span class="ico">⚒</span> Signaler une panne (M5)</a><?php endif; ?>
    <a class="nav-link" href="reservations.php#myReservations"><span class="ico">☷</span> Mes réservations</a>
    <?php elseif ($role === 'ats' && current_ats_function() === 'room_manager'): ?>
    <a class="nav-link active" href="dashboard.php"><span class="ico">⌖</span> Consulter les salles et bâtiments (M1)</a>
    <a class="nav-link" href="admin/index.php"><span class="ico">▦</span> Ajouter / modifier les salles (M1)</a>
    <a class="nav-link" href="admin/blocks.php"><span class="ico">▣</span> Gérer les bâtiments et locaux (M1)</a>
    <a class="nav-link" href="admin/inventory.php"><span class="ico">▤</span> Inventaire du mobilier et équipements (M1)</a>
    <a class="nav-link" href="admin/allocations.php"><span class="ico">⇄</span> Proposition de répartition des salles (M2)</a>
    <a class="nav-link" href="heritage.php"><span class="ico">⌂</span> Consulter l'état du patrimoine (M1)</a>
    <a class="nav-link" href="report.php"><span class="ico">▤</span> Fiches des salles et rapports d'inventaire (M8)</a>
    <?php elseif ($role === 'ats' && current_ats_function() === 'maintenance_manager'): ?>
    <a class="nav-link active" href="maintenance.php"><span class="ico">⚒</span> Déclarations et suivi des pannes (M5)</a>
    <a class="nav-link" href="maintenance.php"><span class="ico">☷</span> Examiner et qualifier les interventions (M5)</a>
    <a class="nav-link" href="maintenance.php"><span class="ico">👷</span> Affecter les interventions aux techniciens (M5)</a>
    <a class="nav-link" href="preventive_maintenance.php"><span class="ico">🛠</span> Maintenance préventive et pannes récurrentes (M5)</a>
    <a class="nav-link" href="notifications.php"><span class="ico">✉</span> Notifications (M7)</a>
    <?php if (can_view_statistics()): ?><a class="nav-link" href="statistics.php"><span class="ico">▥</span> Tableau de bord maintenance (M9)</a><?php endif; ?>
    <?php elseif ($role === 'ats' && current_ats_function() === 'maintenance_agent'): ?>
    <a class="nav-link active" href="maintenance.php"><span class="ico">⚒</span> Mes interventions attribuées (M5)</a>
    <a class="nav-link" href="maintenance.php"><span class="ico">☷</span> Diagnostic et réparation (M5)</a>
    <a class="nav-link" href="maintenance.php"><span class="ico">▤</span> Mettre à jour l'état des interventions (M5)</a>
    <?php elseif ($role === 'faculty_head'): ?>
    <a class="nav-link active" href="dashboard.php"><span class="ico">⌖</span> Superviser les départements</a>
    <a class="nav-link" href="admin/allocations.php"><span class="ico">▤</span> Attribution des salles (M2)</a>
    <?php if (can_request_reservation()): ?><a class="nav-link" href="reservations.php"><span class="ico">＋</span> Gestion des réservations (M3)</a><?php endif; ?>
    <?php if (can_view_reservations_calendar()): ?><a class="nav-link" href="admin/planning.php"><span class="ico">▦</span> Calendrier (M4)</a><?php endif; ?>
    <?php if (can_view_statistics()): ?><a class="nav-link" href="statistics.php"><span class="ico">▥</span> Statistiques (M9)</a><?php endif; ?>
    <a class="nav-link" href="report.php"><span class="ico">▤</span> Rapports (M8)</a>
    <?php elseif ($role === 'lab_director'): ?>
    <a class="nav-link active" href="dashboard.php"><span class="ico">⌖</span> Consulter les espaces (M1)</a>
    <a class="nav-link" href="dashboard.php"><span class="ico">▦</span> Suivre les équipements (M1)</a>
    <?php if (can_request_reservation()): ?><a class="nav-link" href="reservations.php#newReservation"><span class="ico">＋</span> Demander une réservation (M3)</a><?php endif; ?>
    <?php if (can_view_reservations_calendar()): ?><a class="nav-link" href="admin/planning.php"><span class="ico">▦</span> Calendrier (M4)</a><?php endif; ?>
    <a class="nav-link" href="maintenance.php"><span class="ico">⚒</span> Signaler les pannes (M5)</a>
    <a class="nav-link" href="maintenance.php"><span class="ico">☷</span> Suivre la maintenance (M5)</a>
    <a class="nav-link" href="notifications.php"><span class="ico">✉</span> Notifications (M7)</a>
    <?php elseif ($role === 'rectorate'): ?>
    <a class="nav-link active" href="heritage.php"><span class="ico">⌂</span> Gestion du patrimoine (M1)</a>
    <a class="nav-link" href="admin/allocations.php"><span class="ico">▤</span> Attribution des salles (M2)</a>
    <?php if (can_request_reservation()): ?><a class="nav-link" href="reservations.php"><span class="ico">＋</span> Réservation (M3)</a><?php endif; ?>
    <?php if (can_view_reservations_calendar()): ?><a class="nav-link" href="admin/planning.php"><span class="ico">▦</span> Calendrier d'occupation (M4)</a><?php endif; ?>
    <a class="nav-link" href="maintenance.php"><span class="ico">⚒</span> Maintenance (M5)</a>
    <a class="nav-link" href="report.php"><span class="ico">▤</span> Éditions (M8)</a>
    <?php if (can_view_statistics()): ?><a class="nav-link" href="statistics.php"><span class="ico">▥</span> Tableau de bord (M9)</a><?php endif; ?>
    <?php else: ?>
    <a class="nav-link active" href="dashboard.php"><span class="ico">⌖</span> Carte interactive</a>
    <?php if (can_view_statistics()): ?><a class="nav-link" href="statistics.php"><span class="ico">▥</span> Statistiques</a><?php endif; ?>
    <?php if (can_manage_rooms()): ?>
    <a class="nav-link" href="admin/index.php"><span class="ico">▦</span> Gestion des salles</a>
    <a class="nav-link" href="admin/blocks.php"><span class="ico">▣</span> Gestion des blocs</a>
    <?php endif; ?>
    <?php if (can_view_reservations_calendar()): ?><a class="nav-link" href="admin/planning.php"><span class="ico">▦</span> Calendrier des réservations</a><?php endif; ?>
    <?php if (can_request_reservation()): ?><a class="nav-link" href="reservations.php"><span class="ico">＋</span> Réservations</a><?php endif; ?>
    <a class="nav-link" href="maintenance.php"><span class="ico">⚒</span> Pannes & maintenance</a>
    <?php if(can_manage_heritage()):?><a class="nav-link" href="heritage.php"><span class="ico">⌂</span> Patrimoine (M1)</a><?php endif;?>
    <a class="nav-link" href="notifications.php"><span class="ico">✉</span> Notifications</a>
    <?php endif; ?>
    <div class="nav-label">MON COMPTE</div>
    <a class="nav-link" href="profile.php"><span class="ico">♙</span> Profil</a>
    <div class="side-bottom">
        <a class="nav-link" href="logout.php"><span class="ico">⇥</span> Déconnexion</a>
    </div>
</aside>

<div class="map-info">
    <strong>Carte des bâtiments de l'université</strong>
    <span><?php echo count($buildings); ?> bâtiment(s) avec coordonnées GPS enregistrées</span>
    <div class="legend">
        <span><i class="dot" style="background:#2563eb"></i>Bâtiment</span>
        <span><i class="dot" style="background:#16a34a"></i>Salles disponibles</span>
    </div>
</div>


<?php if (can_manage_rooms()): ?><button class="map-add-room" id="mapAddRoom" type="button" aria-label="Ajouter un élément" title="Ajouter un élément" aria-expanded="false">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
</button>
<div class="map-add-menu" id="mapAddMenu" role="menu" aria-label="Choisir quoi ajouter">
    <a class="map-add-choice" role="menuitem" href="admin/index.php?add=1"><svg viewBox="0 0 24 24"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6M9 9h.01M15 9h.01"/></svg> Ajouter une salle</a>
    <a class="map-add-choice" role="menuitem" href="admin/blocks.php"><svg viewBox="0 0 24 24"><path d="M3 21h18M5 21V5h14v16M9 9h2m2 0h2M9 13h2m2 0h2M9 17h2m2 0h2"/></svg> Ajouter un bloc</a>
</div>

<?php endif; ?>
<div class="building-overlay" id="buildingOverlay"></div>
<aside class="building-panel" id="buildingPanel" aria-label="Détails du bâtiment" aria-hidden="true">
    <div id="buildingPanelContent" class="building-loading">Sélectionnez un bâtiment sur la carte.</div>
</aside>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const buildings = <?php echo json_encode($buildings, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;

const map = L.map('map', { zoomControl: true }).setView([36.81324, 7.71724], 15);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 20,
    attribution: '&copy; OpenStreetMap contributors'
}).addTo(map);

const markersByBuilding = new Map();
const validPoints = [];

buildings.forEach(building => {
    const lat = Number(building.latitude);
    const lng = Number(building.longitude);
    if (!Number.isFinite(lat) || !Number.isFinite(lng) || lat === 0 || lng === 0) return;

    const marker = L.marker([lat, lng]).addTo(map);
    marker.on('click', () => openBuildingPanel(building));
    markersByBuilding.set(String(building.id), marker);
    validPoints.push([lat, lng]);
});

if (validPoints.length > 0) {
    map.fitBounds(validPoints, { padding: [55, 55], maxZoom: 17 });
}

function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, ch => ({
        '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#039;'
    })[ch]);
}

const buildingPanel = document.getElementById('buildingPanel');
const buildingOverlay = document.getElementById('buildingOverlay');
const buildingPanelContent = document.getElementById('buildingPanelContent');

function closeBuildingPanel() {
    buildingPanel.classList.remove('open');
    buildingOverlay.classList.remove('open');
    buildingPanel.setAttribute('aria-hidden','true');
    syncMapAddButton();
}
buildingOverlay.addEventListener('click', closeBuildingPanel);
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeBuildingPanel(); });

function roomTypeLabel(type) {
    const labels = {
        amphitheatre:'Amphithéâtre', td_tp:'Salle TD / TP',
        teaching_lab:'Laboratoire pédagogique', meeting:'Salle de réunion',
        videoconference:'Visioconférence', sports:'Salle de sport'
    };
    return labels[type] || type || 'Type non renseigné';
}

async function openBuildingPanel(building) {
    buildingPanel.classList.add('open');
    buildingOverlay.classList.add('open');
    buildingPanel.setAttribute('aria-hidden','false');
    syncMapAddButton();
    buildingPanelContent.innerHTML = '<div class="building-loading">Chargement des informations du bâtiment…</div>';
    try {
        const response = await fetch('../api/building_details.php?id=' + encodeURIComponent(building.id));
        const data = await response.json();
        if (!response.ok || !data.success) throw new Error(data.message || 'Chargement impossible');
        const b = data.building;
        const rooms = data.rooms || [];
        const available = Number(b.available_count || 0);
        const maintenance = Number(b.maintenance_count || 0);
        const total = Number(b.rooms_count || 0);
        const percent = total ? Math.round(available / total * 100) : 0;
        buildingPanelContent.innerHTML = `
            <section class="building-hero">
                <button class="building-close" id="closeBuildingPanel" aria-label="Fermer">×</button>
                <div class="building-kicker">Fiche d'infrastructure · UBMA</div>
                <h2>${escapeHtml(b.name)}</h2>
                <p>${escapeHtml(b.faculty_name || 'Faculté non renseignée')}</p>
                <span class="building-code">Code : ${escapeHtml(b.code || 'Non renseigné')}</span>
            </section>
            <div class="building-content">
                <div class="building-metrics">
                    <div class="building-metric"><span>Nombre de salles</span><strong>${total}</strong></div>
                    <div class="building-metric"><span>Capacité nominale</span><strong>${Number(b.total_capacity || 0)}</strong></div>
                    <div class="building-metric"><span>Salles disponibles</span><strong>${available}</strong></div>
                    <div class="building-metric"><span>En maintenance</span><strong>${maintenance}</strong></div>
                </div>
                <div class="building-section-title"><h3>État du bâtiment</h3><small>${percent}% disponibles</small></div>
                <div class="building-progress"><span class="available" style="width:${total ? available/total*100 : 0}%"></span><span class="maintenance" style="width:${total ? maintenance/total*100 : 0}%"></span></div>
                <div class="building-section-title"><h3>Les salles du bâtiment</h3><small>${rooms.length} résultat(s)</small></div>
                <div class="room-list">
                    ${rooms.length ? rooms.map(room => `
                        <a class="room-card" href="room.php?id=${Number(room.id)}">
                            <div class="room-card-top">
                                <div><strong>${escapeHtml(room.code)} — ${escapeHtml(room.name)}</strong><small>${escapeHtml(roomTypeLabel(room.room_type))}</small></div>
                                <span class="room-status ${room.status === 'available' ? 'available' : 'maintenance'}">${room.status === 'available' ? 'Disponible' : 'Maintenance'}</span>
                            </div>
                            <div class="room-meta"><span>Étage : ${Number(room.floor || 0)}</span><span>Capacité : ${Number(room.capacity_nominal || 0)} / ${Number(room.capacity_max || 0)}</span><span>${escapeHtml(room.department_name || 'Département non renseigné')}</span></div>
                            ${room.equipment && room.equipment.length ? `<div class="room-equipment">Équipements : ${room.equipment.map(e => `${escapeHtml(e.name)} × ${Number(e.quantity)}`).join(' · ')}</div>` : ''}
                        </a>
                    `).join('') : '<div class="building-empty">Aucune salle enregistrée pour ce bâtiment.</div>'}
                </div>
                <div class="building-section-title"><h3>Localisation</h3></div>
                <button class="room-card" id="focusBuilding" style="width:100%;text-align:left;cursor:pointer">⌖ Recentrer la carte sur ce bâtiment</button>
            </div>`;
        document.getElementById('closeBuildingPanel').addEventListener('click', closeBuildingPanel);
        document.getElementById('focusBuilding').addEventListener('click', () => {
            map.setView([Number(b.latitude), Number(b.longitude)], 18, {animate:true});
        });
    } catch (error) {
        buildingPanelContent.innerHTML = `<div class="building-error">${escapeHtml(error.message || 'Une erreur est survenue.')}</div>`;
    }
}

// Sidebar
const sidebar = document.getElementById('sidebar');
const overlay = document.getElementById('sideOverlay');
const mapAddRoom = document.getElementById('mapAddRoom');
const mapAddMenu = document.getElementById('mapAddMenu');
function closeMapAddMenu() { if (!mapAddMenu || !mapAddRoom) return; mapAddMenu.classList.remove('open'); mapAddRoom.setAttribute('aria-expanded','false'); }
function syncMapAddButton() {
    const panelOpen = buildingPanel.classList.contains('open');
    const menuOpen = sidebar.classList.contains('open');
    if (mapAddRoom) mapAddRoom.classList.toggle('is-hidden', panelOpen || menuOpen);
    if (panelOpen || menuOpen) closeMapAddMenu();
}
if (mapAddRoom && mapAddMenu) {
    mapAddRoom.addEventListener('click', () => {
        const willOpen = !mapAddMenu.classList.contains('open');
        mapAddMenu.classList.toggle('open', willOpen);
        mapAddRoom.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
    });
    document.addEventListener('click', event => {
        if (!mapAddMenu.contains(event.target) && !mapAddRoom.contains(event.target)) closeMapAddMenu();
    });
}
function openSidebar() { sidebar.classList.add('open'); overlay.classList.add('open'); syncMapAddButton(); }
function closeSidebar() { sidebar.classList.remove('open'); overlay.classList.remove('open'); syncMapAddButton(); }
document.getElementById('openMenu').addEventListener('click', openSidebar);
document.getElementById('closeMenu').addEventListener('click', closeSidebar);
overlay.addEventListener('click', closeSidebar);

// Live search with debounce; no Search button is needed.
const searchInput = document.getElementById('liveSearch');
const resultsBox = document.getElementById('searchResults');
let searchTimer = null;
let activeController = null;

searchInput.addEventListener('input', () => {
    clearTimeout(searchTimer);
    const term = searchInput.value.trim();

    if (term.length < 1) {
        resultsBox.style.display = 'none';
        resultsBox.innerHTML = '';
        return;
    }

    searchTimer = setTimeout(() => performSearch(term), 250);
});

async function performSearch(term) {
    if (activeController) activeController.abort();
    activeController = new AbortController();

    resultsBox.style.display = 'block';
    resultsBox.innerHTML = '<div class="empty-result">Recherche en cours...</div>';

    try {
        const response = await fetch(`dashboard.php?ajax=search&q=${encodeURIComponent(term)}`, {
            headers: { 'Accept': 'application/json' },
            signal: activeController.signal
        });
        if (!response.ok) throw new Error('Erreur serveur');
        const data = await response.json();
        renderResults(data.results || []);
    } catch (error) {
        if (error.name !== 'AbortError') {
            resultsBox.innerHTML = '<div class="empty-result">Impossible de charger les résultats.</div>';
        }
    }
}

function renderResults(results) {
    if (!results.length) {
        resultsBox.innerHTML = '<div class="empty-result">Aucun résultat trouvé.</div>';
        resultsBox.style.display = 'block';
        return;
    }

    resultsBox.innerHTML = results.map(item => {
        if (item.type === 'building') {
            return `
                <div class="result-item building-result" data-type="building"
                     data-building="${escapeHtml(item.building_id)}"
                     data-lat="${escapeHtml(item.latitude)}" data-lng="${escapeHtml(item.longitude)}">
                    <strong>${escapeHtml(item.building_name)}</strong>
                </div>`;
        }
        return `
            <div class="result-item room-result" data-type="room" data-room="${escapeHtml(item.room_id)}">
                <strong>${escapeHtml(item.room_code)} — ${escapeHtml(item.room_name)}</strong>
                <small>${escapeHtml(item.building_name)} · ${escapeHtml(item.room_type)} · ${escapeHtml(item.status)}</small>
            </div>`;
    }).join('');

    resultsBox.querySelectorAll('.result-item').forEach(element => {
        element.addEventListener('click', () => {
            if (element.dataset.type === 'room') {
                const roomId = Number(element.dataset.room);
                if (Number.isInteger(roomId) && roomId > 0) {
                    window.location.href = `room.php?id=${encodeURIComponent(roomId)}`;
                }
                return;
            }

            const buildingId = String(element.dataset.building);
            const selectedBuilding = buildings.find(item => String(item.id) === buildingId);
            const lat = Number(element.dataset.lat);
            const lng = Number(element.dataset.lng);
            if (Number.isFinite(lat) && Number.isFinite(lng) && lat >= -90 && lat <= 90 &&
                lng >= -180 && lng <= 180 && (lat !== 0 || lng !== 0)) {
                map.setView([lat, lng], 18, { animate: true });
            }
            if (selectedBuilding) openBuildingPanel(selectedBuilding);
            resultsBox.style.display = 'none';
        });
    });
    resultsBox.style.display = 'block';
}

document.addEventListener('click', event => {
    if (!event.target.closest('.search-wrap')) resultsBox.style.display = 'none';
});
searchInput.addEventListener('focus', () => {
    if (searchInput.value.trim() !== '' && resultsBox.innerHTML !== '') {
        resultsBox.style.display = 'block';
    }
});
</script>

<script src="assets/js/premium-motion.js?v=2" defer></script><script src="assets/js/lion.js?v=2" defer></script>
<script src="assets/js/language-switcher.js?v=6" defer></script><script src="assets/js/theme-mode.js?v=3" defer></script></body>
</html>
