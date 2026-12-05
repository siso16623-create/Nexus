<?php
require __DIR__.'/../config/auth.php';
require_login();
require __DIR__.'/../config/database.php';header('Content-Type: application/json; charset=utf-8');
$sql="SELECT r.*,b.name building_name FROM rooms r JOIN buildings b ON b.id=r.building_id WHERE 1=1";$p=[];
if(!empty($_GET['building'])){$sql.=" AND b.id=:b";$p['b']=(int)$_GET['building'];}
if(!empty($_GET['q'])){
    $sql .= " AND (r.code LIKE :room_code OR r.name LIKE :room_name OR b.name LIKE :building_name)";
    $like = '%' . trim($_GET['q']) . '%';
    $p['room_code'] = $like;
    $p['room_name'] = $like;
    $p['building_name'] = $like;
}
$s=$pdo->prepare($sql);$s->execute($p);echo json_encode(['success'=>true,'data'=>$s->fetchAll()],JSON_UNESCAPED_UNICODE);
