<?php
// Mock REST R7 MGx : POST {"amount": 120000, "ticket": "R13-MA-..."} -> {"decision":"approved|rejected",...}
require __DIR__.'/../../../config/auth.php';
require_admin();
require __DIR__.'/../../../config/r13.php';
header('Content-Type: application/json; charset=utf-8');
$b=json_decode(file_get_contents('php://input'),true)?:[];
echo json_encode(['system'=>'R7-MGx (simulé)']+r13_r7_validate((float)($b['amount']??$_GET['amount']??0),(string)($b['ticket']??$_GET['ticket']??'TEST')),JSON_UNESCAPED_UNICODE);
