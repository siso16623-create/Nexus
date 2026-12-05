<?php
// Tests statiques RBAC M9 : aucun accès base de données requis.
require_once __DIR__ . '/../config/auth.php';
$cases = [
    ['student', null, null, false, 'A1 student denied'],
    ['teacher', null, null, false, 'A2 teacher denied'],
    ['lab_director', null, null, false, 'N4 lab director denied'],
    ['department_head', null, null, false, 'N1 without department denied'],
    ['department_head', null, 4, true, 'N1 with department allowed'],
    ['faculty_head', 2, null, true, 'N2 with faculty allowed'],
    ['faculty_head', null, null, false, 'N2 without faculty denied'],
    ['rectorate', null, null, true, 'N3 global allowed'],
    ['ats', 2, null, true, 'A3 room manager with faculty allowed'],
    ['ats', 2, null, true, 'A3 maintenance manager with faculty allowed'],
    ['ats', 2, null, false, 'A3 maintenance agent denied'],
];
$failed = 0;
foreach ($cases as [$role, $faculty, $department, $expected, $label]) {
    $_SESSION = ['user_id' => 10, 'role' => $role];
    if ($faculty !== null) $_SESSION['faculty_id'] = $faculty;
    if ($department !== null) $_SESSION['department_id'] = $department;
    if ($role === 'ats') $_SESSION['ats_function'] = str_contains($label, 'maintenance manager') ? 'maintenance_manager' : (str_contains($label, 'maintenance agent') ? 'maintenance_agent' : 'room_manager');
    $actual = can_view_statistics();
    $ok = $actual === $expected;
    echo ($ok ? 'PASS ' : 'FAIL ') . $label . PHP_EOL;
    if (!$ok) $failed++;
}
echo count($cases) . ' checks, ' . $failed . ' failure(s).' . PHP_EOL;
exit($failed ? 1 : 0);
