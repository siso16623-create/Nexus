<?php
require_once __DIR__ . '/../../../config/i18n.php';
require __DIR__ . '/../../../config/database.php';
header('Content-Type: application/json; charset=utf-8');
function api_out(array $data, int $status=200): never {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
$headers = array_change_key_case(getallheaders(), CASE_LOWER);
$token = '';
if (isset($headers['authorization']) && preg_match('/Bearer\s+(\S+)/i', $headers['authorization'], $m)) $token = $m[1];
if ($token === '') api_out(['error'=>'Bearer token required'],401);
$auth = $pdo->prepare("SELECT id,role,department_id,faculty_id FROM users WHERE api_token=? AND is_active=1 LIMIT 1");
$auth->execute([$token]);
$actor = $auth->fetch(PDO::FETCH_ASSOC);
if (!$actor) api_out(['error'=>'Invalid API token'],401);
if (!in_array($actor['role'], ['ats','department_head','faculty_head','rectorate'], true)) api_out(['error'=>'API assigned-rooms permission denied'],403);
$semester = trim((string)($_GET['semester'] ?? ''));
if ($semester === '') api_out(['error'=>'semester is required (semester code)'],422);
$requestedDept = isset($_GET['department_id']) ? (int)$_GET['department_id'] : null;
if ($requestedDept !== null && $requestedDept < 1) api_out(['error'=>'department_id is invalid'],422);
$deptId = $requestedDept;
$facultyId = $actor['faculty_id'] !== null ? (int)$actor['faculty_id'] : null;
if ($actor['role'] === 'department_head') {
    $ownDept = $actor['department_id'] !== null ? (int)$actor['department_id'] : 0;
    if (!$ownDept || ($deptId !== null && $deptId !== $ownDept)) api_out(['error'=>'Department scope denied'],403);
    $deptId = $ownDept;
    $f = $pdo->prepare('SELECT faculty_id FROM departments WHERE id=?'); $f->execute([$ownDept]);
    $v = $f->fetchColumn(); if ($v !== false && $v !== null) $facultyId = (int)$v;
} elseif ($actor['role'] === 'faculty_head' || ($actor['role'] === 'ats' && $facultyId !== null)) {
    if (!$facultyId) api_out(['error'=>'Faculty scope is not configured'],403);
    if ($deptId !== null) {
        $check=$pdo->prepare('SELECT COUNT(*) FROM departments WHERE id=? AND faculty_id=?'); $check->execute([$deptId,$facultyId]);
        if (!(int)$check->fetchColumn()) api_out(['error'=>'Department is outside your faculty'],403);
    }
} elseif ($actor['role'] === 'ats' && $facultyId === null) {
    api_out(['error'=>'Faculty scope is not configured'],403);
}
$sql = "SELECT ra.id AS assignment_id, sem.code AS semester_code, sem.label AS semester_label,
               r.id AS room_id, r.code AS room_code, r.name AS room_name, r.room_type,
               r.capacity_nominal, r.capacity_max, r.capacity_exam, r.status AS room_status,
               b.id AS building_id, b.name AS building_name, b.faculty_id,
               d.id AS department_id, d.name AS department_name, ra.retained_by_faculty
        FROM room_assignments ra
        JOIN academic_semesters sem ON sem.id=ra.semester_id
        JOIN rooms r ON r.id=ra.room_id
        JOIN buildings b ON b.id=r.building_id
        LEFT JOIN departments d ON d.id=ra.department_id
        WHERE ra.status='published' AND sem.code=?";
$args=[$semester];
if ($deptId !== null) { $sql .= ' AND (ra.department_id=? OR (ra.retained_by_faculty=1 AND b.faculty_id=?))'; $args[]=$deptId; $args[]=$facultyId ?? 0; }
elseif ($facultyId !== null) { $sql .= ' AND b.faculty_id=?'; $args[]=$facultyId; }
$sql .= ' ORDER BY r.code';
$q=$pdo->prepare($sql); $q->execute($args); $rows=$q->fetchAll(PDO::FETCH_ASSOC);
$ids=array_map('intval',array_column($rows,'room_id'));
$equipment=[];
if ($ids) {
    $marks=implode(',',array_fill(0,count($ids),'?'));
    $eq=$pdo->prepare("SELECT re.room_id,e.code,e.name,re.quantity FROM room_equipment re JOIN equipment e ON e.id=re.equipment_id WHERE re.room_id IN ($marks) ORDER BY e.name");
    $eq->execute($ids);
    foreach ($eq->fetchAll(PDO::FETCH_ASSOC) as $item) $equipment[(int)$item['room_id']][]=['code'=>$item['code'],'name'=>$item['name'],'quantity'=>(int)$item['quantity']];
}
$rooms=[];
foreach ($rows as $r) $rooms[]=[
    'assignment_id'=>(int)$r['assignment_id'],'room'=>[
        'id'=>(int)$r['room_id'],'code'=>$r['room_code'],'name'=>$r['room_name'],'type'=>$r['room_type'],
        'capacity'=>['nominal'=>(int)$r['capacity_nominal'],'maximum'=>(int)$r['capacity_max'],'exam'=>$r['capacity_exam']===null?null:(int)$r['capacity_exam']],
        'status'=>$r['room_status'],'building'=>['id'=>(int)$r['building_id'],'name'=>$r['building_name']],
        'equipment'=>$equipment[(int)$r['room_id']]??[]
    ],
    'allocation'=>['department_id'=>$r['department_id']===null?null:(int)$r['department_id'],'department_name'=>$r['department_name'],'retained_by_faculty'=>(bool)$r['retained_by_faculty']]
];
api_out(['api_version'=>'v1','semester'=>['code'=>$semester,'label'=>$rows[0]['semester_label']??null],'count'=>count($rooms),'rooms'=>$rooms]);
