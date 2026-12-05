<?php
require __DIR__.'/../config/auth.php';
require_login();
require __DIR__.'/../config/database.php';header('Content-Type: application/json; charset=utf-8');
$q=$pdo->query("SELECT b.id,b.name,b.latitude,b.longitude,COUNT(r.id) room_count,SUM(CASE WHEN r.status='maintenance' THEN 1 ELSE 0 END) maintenance_count FROM buildings b LEFT JOIN rooms r ON r.building_id=b.id WHERE b.code IN ('DEMO-B01','UBMA-BLOCK-J','UBMA-AG','UBMA-INFORMATIQUE','UBMA-SPORT') GROUP BY b.id");
echo json_encode(['success'=>true,'data'=>$q->fetchAll()],JSON_UNESCAPED_UNICODE);
