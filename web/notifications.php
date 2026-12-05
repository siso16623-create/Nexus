<?php
require_once __DIR__ . '/../config/i18n.php';

require __DIR__.'/../config/database.php';
require __DIR__.'/../config/auth.php';
require_login();

$userId = (int)($_SESSION['user_id'] ?? 0);
if (empty($_SESSION['csrf_notifications'])) {
    $_SESSION['csrf_notifications'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_notifications'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedToken = (string)($_POST['csrf'] ?? '');
    if (!hash_equals($csrf, $postedToken)) {
        http_response_code(403);
        exit('Session expirée. Actualisez la page puis réessayez.');
    }
    $action = (string)($_POST['action'] ?? 'mark_read');
    if ($action === 'mark_all') {
        $stmt = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0');
        $stmt->execute([$userId]);
    } else {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if ($id && $id > 0) {
            $stmt = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?');
            $stmt->execute([$id, $userId]);
        }
    }
    header('Location: notifications.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 100');
$stmt->execute([$userId]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);
$total = count($items);
$unread = 0;
foreach ($items as $item) if (!(int)$item['is_read']) $unread++;
$read = $total - $unread;
$name = (string)($_SESSION['full_name'] ?? 'Utilisateur');
$role = current_role();
$initial = mb_strtoupper(mb_substr($name, 0, 1, 'UTF-8'), 'UTF-8');

function h($value): string { return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8'); }
function notification_icon(array $item): array {
    $text = mb_strtolower((string)($item['title'] ?? '') . ' ' . (string)($item['message'] ?? ''), 'UTF-8');
    if (preg_match('/maintenance|panne|incident|réparation|reparation|intervention/u', $text)) return ['⚙', 'maintenance', 'Maintenance'];
    if (preg_match('/réservation|reservation|salle|créneau|creneau|planning/u', $text)) return ['▦', 'booking', 'Réservation'];
    if (preg_match('/refus|annul|échec|echec|erreur|rejet/u', $text)) return ['!', 'warning', 'Attention'];
    if (preg_match('/valid|accept|confirm|approuv/u', $text)) return ['✓', 'success', 'Confirmation'];
    return ['✦', 'general', 'Information'];
}
function safe_notification_link($value): string {
    $value = trim((string)$value);
    if ($value === '') return '';
    // Allow internal relative paths and ordinary HTTP(S) links only; reject javascript:, data:, etc.
    if (preg_match('/^(https?:\/\/|\/|[A-Za-z0-9_.-]+(?:\/[A-Za-z0-9_.-]+)*\.php(?:[?#]|$))/', $value)) return $value;
    return '';
}
?>
<!doctype html>
<html lang="<?= htmlspecialchars(ubma_language(), ENT_QUOTES, 'UTF-8') ?>" dir="<?= ubma_language()==="ar"?"rtl":"ltr" ?>">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Centre de notifications | UBMA Smart Rooms</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="assets/css/premium-theme.css?v=2"><link rel="stylesheet" href="assets/css/lion.css?v=2">
<style>
:root{--n-ink:#101d35;--n-muted:#71809a;--n-line:#e7ecf5;--n-blue:#4f72ff;--n-cyan:#29c5d8;--n-violet:#8c5cff}
*{box-sizing:border-box}body{margin:0;min-height:100vh;background:#f5f7fc;color:var(--n-ink);font-family:'DM Sans',sans-serif;overflow-x:hidden}
body:before{background:radial-gradient(ellipse at 8% 0%,rgba(65,125,255,.14),transparent 34%),radial-gradient(ellipse at 96% 15%,rgba(159,92,255,.12),transparent 30%),radial-gradient(ellipse at 55% 100%,rgba(41,197,216,.10),transparent 38%)}
.notify-shell{width:min(1240px,calc(100% - 44px));margin:0 auto;padding:26px 0 70px}
.notify-top{display:flex;align-items:center;justify-content:space-between;gap:18px;margin-bottom:36px;animation:notifyDrop .65s cubic-bezier(.2,.8,.2,1) both}
.brand-lockup{display:flex;align-items:center;gap:13px;text-decoration:none;color:var(--n-ink)}.brand-symbol{width:46px;height:46px;border-radius:15px;display:grid;place-items:center;color:#fff;font:800 19px Manrope;background:linear-gradient(135deg,#345cff,#22c4d6 65%,#7a5cff);box-shadow:0 10px 25px #496cff40;position:relative;overflow:hidden}.brand-symbol:after{content:'';position:absolute;inset:-60% -20%;background:linear-gradient(110deg,transparent 35%,#ffffff70 50%,transparent 65%);transform:translateX(-100%);animation:brandSweep 5s 1s infinite}.brand-name{font:800 15px Manrope;letter-spacing:-.5px}.brand-sub{display:block;color:#8591a7;font-size:10px;letter-spacing:1.5px;text-transform:uppercase;margin-top:2px}
.top-actions{display:flex;align-items:center;gap:10px}.back-dashboard,.user-chip{display:inline-flex;align-items:center;gap:9px;border:1px solid #e6ebf4;background:#ffffffc9;color:#34445f;border-radius:13px;padding:10px 14px;text-decoration:none;font-size:12px;font-weight:800;box-shadow:0 5px 18px #1b31500a;transition:.25s}.back-dashboard:hover{transform:translateY(-2px);border-color:#b9c8ff;color:#3158e8;box-shadow:0 10px 22px #355cff16}.user-avatar{width:30px;height:30px;border-radius:10px;display:grid;place-items:center;background:linear-gradient(135deg,#dbeafe,#d9f8fa);color:#3158b9;font-weight:800}
.notify-hero{position:relative;overflow:hidden;border-radius:30px;padding:clamp(26px,5vw,54px);color:#fff;background:radial-gradient(circle at 85% 15%,#ffffff30,transparent 24%),radial-gradient(circle at 10% 110%,#5be0e050,transparent 32%),linear-gradient(120deg,#111e3d 0%,#263f83 52%,#3566d8 100%);box-shadow:0 24px 60px #203e8b2b;isolation:isolate;animation:notifyRise .75s .08s both}
.notify-hero:before,.notify-hero:after{content:'';position:absolute;border:1px solid #ffffff22;border-radius:50%;z-index:-1}.notify-hero:before{width:370px;height:370px;right:-80px;top:-230px;box-shadow:0 0 0 34px #ffffff08,0 0 0 70px #ffffff06;animation:notifyOrbit 30s linear infinite}.notify-hero:after{width:210px;height:210px;right:18%;bottom:-170px;box-shadow:0 0 0 25px #ffffff08;animation:notifyOrbit 22s linear infinite reverse}
.hero-kicker{display:inline-flex;align-items:center;gap:8px;font-size:10px;font-weight:800;letter-spacing:2px;text-transform:uppercase;color:#c6eaff}.live-dot{width:7px;height:7px;border-radius:50%;background:#69f4cf;box-shadow:0 0 0 5px #69f4cf24;animation:livePulse 1.8s infinite}.notify-hero h1{font:800 clamp(30px,4vw,48px)/1.05 Manrope;letter-spacing:-2px;margin:17px 0 12px}.notify-hero p{max-width:560px;color:#d4e1ff;font-size:14px;line-height:1.7;margin:0}.hero-bottom{display:flex;align-items:end;justify-content:space-between;gap:20px;margin-top:28px}.hero-stats{display:flex;gap:12px;flex-wrap:wrap}.hero-stat{min-width:128px;padding:13px 16px;border:1px solid #ffffff26;border-radius:16px;background:#ffffff12;backdrop-filter:blur(10px)}.hero-stat strong{display:block;font:800 25px Manrope}.hero-stat span{display:block;color:#d2def7;font-size:10px;margin-top:3px;letter-spacing:.5px}.hero-action{border:1px solid #ffffff35;background:#ffffffed;color:#243e83;padding:12px 17px;border-radius:13px;font-size:12px;font-weight:800;white-space:nowrap;box-shadow:0 8px 22px #08183b25;transition:.25s}.hero-action:hover{transform:translateY(-3px);box-shadow:0 14px 30px #08183b40;background:#fff}
.content-head{display:flex;align-items:end;justify-content:space-between;gap:20px;margin:34px 2px 16px}.section-eyebrow{font-size:10px;font-weight:800;color:#7183a5;letter-spacing:1.8px;text-transform:uppercase}.content-head h2{font:800 23px Manrope;letter-spacing:-.8px;margin:5px 0 0}.content-head p{font-size:12px;color:var(--n-muted);margin:5px 0 0}
.notification-board{display:grid;grid-template-columns:250px minmax(0,1fr);gap:18px;align-items:start}.filter-panel,.feed-panel{border:1px solid #e8edf5;border-radius:22px;background:#ffffffd9;box-shadow:0 12px 36px #1b31500a;backdrop-filter:blur(16px)}.filter-panel{padding:18px;position:sticky;top:18px;animation:notifyRise .65s .18s both}.filter-title{font:800 12px Manrope;color:#273955;margin:2px 0 13px}.filter-btn{width:100%;display:flex;align-items:center;justify-content:space-between;gap:8px;padding:12px 12px;margin:4px 0;border:1px solid transparent;border-radius:12px;background:transparent;color:#64728b;text-align:left;font-size:12px;font-weight:700;transition:.22s}.filter-btn:hover{background:#f3f6ff;color:#385ce5;transform:translateX(3px)}.filter-btn.active{background:linear-gradient(110deg,#edf1ff,#effcff);border-color:#dce5ff;color:#3156d8;box-shadow:inset 3px 0 #5576ff}.filter-count{min-width:26px;padding:3px 7px;border-radius:8px;background:#edf1f7;color:#66758e;text-align:center;font-size:10px;font-weight:800}.filter-btn.active .filter-count{background:#dce5ff;color:#3156d8}.filter-divider{height:1px;background:#edf0f6;margin:16px 0}.filter-hint{font-size:11px;line-height:1.6;color:#8b97aa;padding:0 3px}
.feed-panel{padding:20px;min-height:400px;animation:notifyRise .7s .25s both}.feed-toolbar{display:flex;align-items:center;justify-content:space-between;gap:14px;margin-bottom:18px}.feed-toolbar strong{font:800 13px Manrope}.feed-toolbar span{font-size:11px;color:#8793a7}.search-box{position:relative;width:min(260px,55%)}.search-box input{width:100%;height:40px;border:1px solid #e8edf5;border-radius:12px;padding:0 13px 0 37px;background:#f8faff;outline:none;font:500 11px 'DM Sans';transition:.2s}.search-box input:focus{background:#fff;border-color:#9fb3ff;box-shadow:0 0 0 4px #5b7cff18}.search-box:before{content:'⌕';position:absolute;left:13px;top:6px;font-size:20px;color:#8996ad}
.notification-list{display:grid;gap:11px}.notification-card{--accent:#6881ff;--accent-soft:#eef1ff;position:relative;display:grid;grid-template-columns:46px minmax(0,1fr) auto;gap:14px;align-items:start;padding:17px;border:1px solid #e9edf5;border-radius:17px;background:#fff;transition:transform .28s cubic-bezier(.2,.8,.2,1),box-shadow .28s,border-color .28s;overflow:hidden;animation:notifyCardIn .55s both;animation-delay:calc(var(--i,0)*55ms)}.notification-card:before{content:'';position:absolute;left:0;top:14px;bottom:14px;width:3px;border-radius:0 5px 5px 0;background:var(--accent);opacity:0;transition:.25s}.notification-card.unread{background:linear-gradient(110deg,#f7f9ff,#fff 44%);border-color:#dce5ff}.notification-card.unread:before{opacity:1}.notification-card:hover{transform:translateY(-3px);border-color:#cdd8ff;box-shadow:0 14px 28px #2d4b8c12}.notification-icon{width:44px;height:44px;border-radius:14px;display:grid;place-items:center;background:var(--accent-soft);color:var(--accent);font:800 18px Manrope;box-shadow:inset 0 1px #ffffffb5}.notification-card.maintenance{--accent:#0e9f9a;--accent-soft:#e3faf7}.notification-card.booking{--accent:#5572ed;--accent-soft:#edf0ff}.notification-card.warning{--accent:#df8b2f;--accent-soft:#fff4e5}.notification-card.success{--accent:#15976d;--accent-soft:#e4f8ef}.notification-main{min-width:0}.notification-meta{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin:1px 0 6px}.notification-meta strong{font:800 13px Manrope;color:#263752}.unread-tag{padding:3px 7px;border-radius:6px;background:#e9efff;color:#4666dc;font-size:9px;font-weight:800;letter-spacing:.5px;text-transform:uppercase}.read-tag{color:#9aa5b6;font-size:9px;font-weight:700;text-transform:uppercase;letter-spacing:.6px}.notification-message{font-size:12px;line-height:1.65;color:#66748b;overflow-wrap:anywhere;margin:0}.notification-time{display:block;color:#98a3b4;font-size:10px;margin-top:9px}.notification-actions{display:flex;flex-direction:column;align-items:stretch;gap:7px;min-width:110px}.notification-actions a,.mark-read{display:inline-flex;align-items:center;justify-content:center;gap:6px;padding:8px 10px;border-radius:10px;border:1px solid #e6ebf4;background:#fff;color:#536681;text-decoration:none;font-size:10px;font-weight:800;white-space:nowrap;transition:.2s}.notification-actions a:hover{background:#eef3ff;border-color:#cbd8ff;color:#3458d9;transform:translateY(-1px)}.mark-read{background:#eff3ff;border-color:#e1e8ff;color:#3f5fd3;cursor:pointer}.mark-read:hover{background:#dfe8ff;transform:translateY(-1px)}.notification-empty{padding:70px 20px;text-align:center}.empty-orb{width:76px;height:76px;margin:0 auto 17px;border-radius:25px;display:grid;place-items:center;background:radial-gradient(circle at 30% 25%,#fff,#e8edff 75%);color:#7187ed;font-size:30px;box-shadow:0 12px 30px #536ee51c;animation:emptyFloat 3.8s ease-in-out infinite}.notification-empty h3{font:800 17px Manrope;margin:0 0 7px}.notification-empty p{font-size:12px;color:#8a96a9;margin:0}.is-filtered-out{display:none!important}
@keyframes notifyDrop{from{opacity:0;transform:translateY(-14px)}to{opacity:1;transform:translateY(0)}}@keyframes notifyRise{from{opacity:0;transform:translateY(24px)}to{opacity:1;transform:translateY(0)}}@keyframes notifyCardIn{from{opacity:0;transform:translateY(18px) scale(.985);filter:blur(3px)}to{opacity:1;transform:translateY(0) scale(1);filter:blur(0)}}@keyframes notifyOrbit{to{transform:rotate(360deg)}}@keyframes livePulse{0%,100%{box-shadow:0 0 0 4px #69f4cf20}50%{box-shadow:0 0 0 9px #69f4cf08}}@keyframes brandSweep{0%,60%{transform:translateX(-100%)}85%,100%{transform:translateX(100%)}}@keyframes emptyFloat{0%,100%{transform:translateY(0)}50%{transform:translateY(-8px)}}
@media(max-width:850px){.notification-board{grid-template-columns:1fr}.filter-panel{position:static;display:flex;align-items:center;gap:7px;flex-wrap:wrap}.filter-title{width:100%;margin-bottom:3px}.filter-btn{width:auto;margin:0}.filter-divider,.filter-hint{display:none}}
@media(max-width:600px){.notify-shell{width:calc(100% - 26px);padding-top:14px}.notify-top{margin-bottom:20px}.brand-symbol{width:40px;height:40px}.brand-name{font-size:13px}.brand-sub{font-size:8px}.user-chip{display:none}.back-dashboard{padding:9px 11px}.notify-hero{border-radius:22px;padding:25px 21px}.notify-hero h1{letter-spacing:-1.4px}.hero-bottom{align-items:start;flex-direction:column}.hero-stat{min-width:105px}.hero-stat strong{font-size:21px}.content-head{margin-top:25px}.content-head h2{font-size:20px}.feed-panel{padding:13px;border-radius:18px}.feed-toolbar{align-items:start;flex-direction:column}.search-box{width:100%}.notification-card{grid-template-columns:38px minmax(0,1fr);gap:11px;padding:13px}.notification-icon{width:38px;height:38px;border-radius:12px}.notification-actions{grid-column:2;flex-direction:row;flex-wrap:wrap;min-width:0}.notification-meta strong{font-size:12px}}
@media(prefers-reduced-motion:reduce){.notify-top,.notify-hero,.filter-panel,.feed-panel,.notification-card,.brand-symbol:after,.notify-hero:before,.notify-hero:after,.live-dot,.empty-orb{animation:none!important;transition:none!important}}
</style>
<link rel="stylesheet" href="assets/css/language-switcher.css?v=6"><link rel="stylesheet" href="assets/css/theme-mode.css?v=3"></head>
<body>
<main class="notify-shell">
 <header class="notify-top">
  <a class="brand-lockup" href="dashboard.php"><span class="brand-symbol">U</span><span class="brand-name">UBMA Smart Rooms<span class="brand-sub">Campus intelligence</span></span></a>
  <div class="top-actions"><span class="user-chip"><span class="user-avatar"><?=h($initial)?></span><?=h($name)?></span><a class="back-dashboard" href="dashboard.php"><span>←</span> Tableau de bord</a></div>
 </header>
 <section class="notify-hero">
  <div class="hero-kicker"><i class="live-dot"></i> Centre de communication</div>
  <h1>Tout ce qui compte,<br>au même endroit.</h1>
  <p>Suivez les mises à jour de vos réservations, les informations sur les salles et les interventions de maintenance de votre campus.</p>
  <div class="hero-bottom">
   <div class="hero-stats"><div class="hero-stat"><strong><?=$total?></strong><span>Notifications reçues</span></div><div class="hero-stat"><strong><?=$unread?></strong><span>Non lues</span></div><div class="hero-stat"><strong><?=$read?></strong><span>Déjà consultées</span></div></div>
   <?php if($unread>0): ?><form method="post"><input type="hidden" name="csrf" value="<?=h($csrf)?>"><input type="hidden" name="action" value="mark_all"><button class="hero-action" type="submit">✓ Tout marquer comme lu</button></form><?php endif; ?>
  </div>
 </section>
 <div class="content-head"><div><div class="section-eyebrow">Votre espace personnel</div><h2>Vos notifications</h2><p>Les 100 dernières notifications de votre compte.</p></div></div>
 <section class="notification-board">
  <aside class="filter-panel" aria-label="Filtres des notifications">
   <div class="filter-title">AFFICHER</div>
   <button type="button" class="filter-btn active" data-filter="all">Toutes <span class="filter-count"><?=$total?></span></button>
   <button type="button" class="filter-btn" data-filter="unread">Non lues <span class="filter-count"><?=$unread?></span></button>
   <button type="button" class="filter-btn" data-filter="read">Lues <span class="filter-count"><?=$read?></span></button>
   <div class="filter-divider"></div><p class="filter-hint">Astuce : utilisez la recherche pour retrouver rapidement une réservation, une salle ou une intervention.</p>
  </aside>
  <div class="feed-panel">
   <div class="feed-toolbar"><div><strong>Activité récente</strong><br><span id="visibleCount"><?=$total?> élément(s) affiché(s)</span></div><label class="search-box"><input id="notificationSearch" type="search" placeholder="Rechercher une notification…" aria-label="Rechercher une notification"></label></div>
   <div class="notification-list" id="notificationList">
    <?php foreach($items as $index=>$n): [$symbol,$kind,$kindLabel]=notification_icon($n); $isUnread=!(int)$n['is_read']; $safeLink=safe_notification_link($n['link']??''); ?>
     <article class="notification-card <?=$kind?> <?=$isUnread?'unread':'read'?>" data-state="<?=$isUnread?'unread':'read'?>" data-search="<?=h(mb_strtolower(($n['title']??'').' '.($n['message']??''), 'UTF-8'))?>" style="--i:<?=$index?>">
      <div class="notification-icon" aria-hidden="true"><?=$symbol?></div>
      <div class="notification-main"><div class="notification-meta"><strong><?=h($n['title'])?></strong><?php if($isUnread):?><span class="unread-tag">Nouveau</span><?php else:?><span class="read-tag">Consultée</span><?php endif;?></div><p class="notification-message"><?=h($n['message'])?></p><time class="notification-time" datetime="<?=h(date('c',strtotime((string)$n['created_at'])))?>">◷ &nbsp;<?=h(date('d/m/Y · H:i',strtotime((string)$n['created_at'])))?> · <?=h($kindLabel)?></time></div>
      <div class="notification-actions"><?php if($safeLink!==''):?><a href="<?=h($safeLink)?>">Ouvrir <span>↗</span></a><?php endif;?><?php if($isUnread):?><form method="post"><input type="hidden" name="csrf" value="<?=h($csrf)?>"><input type="hidden" name="action" value="mark_read"><input type="hidden" name="id" value="<?=(int)$n['id']?>"><button class="mark-read" type="submit">✓ Marquer lue</button></form><?php endif;?></div>
     </article>
    <?php endforeach; ?>
   </div>
   <div class="notification-empty" id="emptyState" <?=$total>0?'hidden':''?>><div class="empty-orb">✦</div><h3>Votre espace est calme</h3><p>Aucune notification pour le moment. Les nouvelles informations apparaîtront ici.</p></div>
   <div class="notification-empty" id="noResults" hidden><div class="empty-orb">⌕</div><h3>Aucun résultat</h3><p>Essayez un autre mot-clé ou changez le filtre.</p></div>
  </div>
 </section>
</main>
<script>
(() => {
 const cards=[...document.querySelectorAll('.notification-card')];
 const filters=[...document.querySelectorAll('[data-filter]')];
 const search=document.getElementById('notificationSearch');
 const count=document.getElementById('visibleCount');
 const noResults=document.getElementById('noResults');
 let current='all';
 function update(){
  const term=(search?.value||'').trim().toLocaleLowerCase('fr');let visible=0;
  cards.forEach(card=>{const stateOk=current==='all'||card.dataset.state===current;const textOk=!term||(card.dataset.search||'').includes(term);const show=stateOk&&textOk;card.classList.toggle('is-filtered-out',!show);if(show)visible++;});
  if(count)count.textContent=visible+' élément(s) affiché(s)';
  if(noResults)noResults.hidden=visible!==0||cards.length===0;
 }
 filters.forEach(button=>button.addEventListener('click',()=>{current=button.dataset.filter;filters.forEach(item=>item.classList.toggle('active',item===button));update();}));
 search?.addEventListener('input',update);update();
})();
</script>
<script src="assets/js/premium-motion.js?v=2" defer></script><script src="assets/js/lion.js?v=2" defer></script>
<script src="assets/js/language-switcher.js?v=6" defer></script><script src="assets/js/theme-mode.js?v=3" defer></script></body></html>
