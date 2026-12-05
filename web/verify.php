<?php
require_once __DIR__ . '/../config/i18n.php';

require_once __DIR__ . '/../config/auth.php';

// Vérification publique d'un QR Code d'accès : n'expose que l'état du créneau, jamais de données personnelles.
require __DIR__.'/../config/database.php'; require __DIR__.'/../config/r13.php';
$t=preg_replace('/[^a-f0-9]/','',(string)($_GET['t']??''));
$s=$pdo->prepare("SELECT v.start_at,v.end_at,v.status,v.usage_type,r.code,r.name FROM reservations v JOIN rooms r ON r.id=v.room_id WHERE v.qr_token=?");$s->execute([$t]);$v=$s->fetch();
$now=date('Y-m-d H:i:s'); $valid=$v&&$v['status']==='approved'&&$v['start_at']<=$now&&$v['end_at']>=$now;
$msg=!$v?'QR Code inconnu':($v['status']!=='approved'?'Réservation '.mb_strtolower(R13_STATUS_LABELS[$v['status']]):($valid?'Réservation valide pour ce créneau':($now<$v['start_at']?'Créneau pas encore commencé':'Créneau terminé')));
function h($x){return htmlspecialchars((string)$x,ENT_QUOTES,'UTF-8');}
?><!doctype html><html lang="<?= htmlspecialchars(ubma_language(), ENT_QUOTES, 'UTF-8') ?>" dir="<?= ubma_language()==="ar"?"rtl":"ltr" ?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Accès salle</title><style>body{font-family:Inter,Arial;margin:0;min-height:100vh;display:grid;place-items:center;background:#0c203b}.c{background:#fff;border-radius:22px;padding:32px;max-width:380px;width:90%;text-align:center}.ok{color:#059669}.ko{color:#e11d48}.i{font-size:64px}</style><link rel="stylesheet" href="assets/css/language-switcher.css?v=6"><link rel="stylesheet" href="assets/css/theme-mode.css?v=3"></head><body><div class="c"><div class="i <?=$valid?'ok':'ko'?>"><?=$valid?'✔':'✖'?></div><h1 class="<?=$valid?'ok':'ko'?>" style="font-size:20px"><?=h($msg)?></h1><?php if($v):?><p><b><?=h($v['code'].' — '.$v['name'])?></b><br><?=h(R13_USAGE_LABELS[$v['usage_type']])?><br><?=h($v['start_at'].' → '.$v['end_at'])?></p><?php endif;?></div><script src="assets/js/language-switcher.js?v=6" defer></script><script src="assets/js/theme-mode.js?v=3" defer></script></body></html>
