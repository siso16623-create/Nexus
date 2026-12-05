<?php
require_once __DIR__ . '/../config/i18n.php';
require_once __DIR__ . '/../config/auth.php';
require_login();
require __DIR__ . '/../config/database.php';
header('Content-Type: application/json; charset=utf-8');

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => ubma_api_message('Identifiant invalide.')]);
    exit;
}

$stmt = $pdo->prepare("
    SELECT b.id, b.code, b.name, b.latitude, b.longitude, f.name AS faculty_name,
           COUNT(r.id) AS rooms_count,
           COALESCE(SUM(r.status = 'available'), 0) AS available_count,
           COALESCE(SUM(r.status = 'maintenance'), 0) AS maintenance_count,
           COALESCE(SUM(r.capacity_nominal), 0) AS total_capacity
    FROM buildings b
    LEFT JOIN faculties f ON f.id = b.faculty_id
    LEFT JOIN rooms r ON r.building_id = b.id
    WHERE b.id = ?
    GROUP BY b.id, b.code, b.name, b.latitude, b.longitude, f.name
");
$stmt->execute([$id]);
$building = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$building) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => ubma_api_message('Bâtiment introuvable.')]);
    exit;
}

$roomsStmt = $pdo->prepare("
    SELECT r.id, r.code, r.name, r.room_type, r.floor, r.capacity_nominal,
           r.capacity_max, r.status, r.description, d.name AS department_name
    FROM rooms r
    LEFT JOIN departments d ON d.id = r.department_id
    WHERE r.building_id = ?
    ORDER BY r.floor, r.code
");
$roomsStmt->execute([$id]);
$rooms = $roomsStmt->fetchAll(PDO::FETCH_ASSOC);

$equipmentStmt = $pdo->prepare("
    SELECT re.room_id, e.name, re.quantity
    FROM room_equipment re
    JOIN equipment e ON e.id = re.equipment_id
    JOIN rooms r ON r.id = re.room_id
    WHERE r.building_id = ?
    ORDER BY e.name
");
$equipmentStmt->execute([$id]);
$equipment = $equipmentStmt->fetchAll(PDO::FETCH_ASSOC);

$equipmentByRoom = [];
foreach ($equipment as $item) {
    $equipmentByRoom[$item['room_id']][] = [
        'name' => $item['name'],
        'quantity' => (int)$item['quantity']
    ];
}
foreach ($rooms as &$room) {
    $room['equipment'] = $equipmentByRoom[$room['id']] ?? [];
}
unset($room);

echo json_encode([
    'success' => true,
    'building' => $building,
    'rooms' => $rooms
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
