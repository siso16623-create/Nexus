<?php
require_once __DIR__ . '/../config/i18n.php';

require __DIR__.'/../config/database.php'; require __DIR__.'/../config/auth.php'; require __DIR__.'/../config/r13.php';
require_login(); if(!(is_ats_room_manager()||is_ats_maintenance_manager()||in_array(current_role(),['faculty_head','rectorate'],true))){http_response_code(403);exit('Accès refusé.');}
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
$ch=(string)($_GET['channel']??''); $rows=[]; $err='';
try{
  $sql="SELECT o.*,u.full_name FROM notification_outbox o LEFT JOIN users u ON u.id=o.user_id".(in_array($ch,['email','sms'],true)?" WHERE o.channel=".$pdo->quote($ch):'')." ORDER BY o.id DESC LIMIT 200";
  $rows=$pdo->query($sql)->fetchAll();
}catch(Throwable $e){$err='Journal indisponible : appliquez database/upgrade_r13_outbox_photos.sql.';}
?><!doctype html><html lang="<?= htmlspecialchars(ubma_language(), ENT_QUOTES, 'UTF-8') ?>" dir="<?= ubma_language()==="ar"?"rtl":"ltr" ?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Journal des envois</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="assets/css/style.css"><link rel="stylesheet" href="assets/css/premium-theme.css?v=2"><link rel="stylesheet" href="assets/css/lion.css?v=2"><link rel="stylesheet" href="assets/css/language-switcher.css?v=6"><link rel="stylesheet" href="assets/css/theme-mode.css?v=3"><link rel="stylesheet" href="assets/css/back-button.css?v=1"></head><body><main style="max-width:1200px;margin:28px auto;padding:0 16px"><a href="dashboard.php" class="ubma-back-button" aria-label="← Tableau de bord"><span aria-hidden="true">←</span></a><h1 class="h2 fw-bold mt-3">Journal des envois e-mail / SMS</h1><p class="text-muted">Envois simulés : chaque changement de statut produit une notification in-app, un e-mail et un SMS consignés ici (aucun envoi réel).</p>
<div class="mb-3 d-flex gap-2"><a class="btn btn-sm <?=$ch===''?'btn-primary':'btn-outline-primary'?>" href="outbox.php">Tous</a><a class="btn btn-sm <?=$ch==='email'?'btn-primary':'btn-outline-primary'?>" href="?channel=email">E-mail</a><a class="btn btn-sm <?=$ch==='sms'?'btn-primary':'btn-outline-primary'?>" href="?channel=sms">SMS</a></div>
<?php if($err):?><div class="alert alert-warning"><?=h($err)?></div><?php endif;?>
<div class="table-responsive"><table class="table table-sm align-middle"><thead><tr><th>Date</th><th>Canal</th><th>Destinataire</th><th>Objet</th><th>Message</th></tr></thead><tbody>
<?php foreach($rows as $r):?><tr><td class="text-nowrap"><?=h($r['created_at'])?></td><td><span class="badge <?=$r['channel']==='sms'?'text-bg-warning':'text-bg-info'?>"><?=h(strtoupper($r['channel']))?></span></td><td><?=h($r['recipient'])?><br><small class="text-muted"><?=h($r['full_name'])?></small></td><td><?=h($r['subject'])?></td><td><?=h($r['body'])?></td></tr><?php endforeach;?>
<?php if(!$rows&&!$err):?><tr><td colspan="5" class="text-muted">Aucun envoi pour le moment.</td></tr><?php endif;?>
</tbody></table></div></main><script src="assets/js/language-switcher.js?v=6" defer></script><script src="assets/js/theme-mode.js?v=3" defer></script></body></html>
