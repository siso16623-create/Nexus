<?php require_once __DIR__ . '/../config/i18n.php'; ?>
<!doctype html>
<html lang="<?= htmlspecialchars(ubma_language(), ENT_QUOTES, 'UTF-8') ?>" dir="<?= ubma_language()==="ar"?"rtl":"ltr" ?>">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="description" content="Découvrez l’Université Badji Mokhtar–Annaba et UBMA Smart Rooms, une plateforme de découverte et de gestion des espaces universitaires.">
  <title>UBMA Smart Rooms | Université Badji Mokhtar – Annaba</title>
  <link rel="icon" type="image/svg+xml" href="assets/img/favicon.svg">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="assets/css/premium-theme.css?v=2">
  <link rel="stylesheet" href="assets/css/lion.css?v=2">
  <link rel="stylesheet" href="assets/css/language-switcher.css?v=6">
  <link rel="stylesheet" href="assets/css/theme-mode.css?v=3">
  <style>
    .landing-nav .nav-link{color:#dbeafe;font-weight:600}.landing-nav .nav-link:hover{color:#67e8f9}
    .hero{position:relative;isolation:isolate;padding:clamp(76px,10vw,126px) 0;overflow:hidden}
    .hero:before{content:"";position:absolute;inset:0;z-index:-1;opacity:.16;background-image:linear-gradient(rgba(255,255,255,.12) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.12) 1px,transparent 1px);background-size:42px 42px;mask-image:linear-gradient(90deg,#000,transparent)}
    .hero-content{max-width:780px}.hero h1{max-width:760px}.hero .lead{max-width:690px}
    .hero-tag{display:inline-flex;align-items:center;gap:9px;border:1px solid #ffffff38;background:#ffffff12;border-radius:99px;padding:8px 14px;color:#d8f7ff;font-size:.86rem;font-weight:700}
    .hero-actions{display:flex;flex-wrap:wrap;gap:12px;margin-top:28px}
    .section-kicker{color:#0e91a8;text-transform:uppercase;font-size:.76rem;letter-spacing:.15em;font-weight:800}
    .history-card{height:100%;padding:26px;border:1px solid #e4ebf4;border-radius:20px;background:linear-gradient(145deg,#fff,#f7fbff);box-shadow:0 12px 35px #1027460b}
    .history-year{font-size:2rem;font-weight:900;letter-spacing:-.06em;color:#1763a5}
    .stat-grid .stat-card{text-align:center;height:100%;padding:24px 14px}.stat-grid .stat-value{font-size:clamp(1.8rem,3vw,2.5rem)}
    .faculty-card{height:100%;padding:20px;border:1px solid #e5edf6;border-radius:16px;background:var(--ux-surface,#fff);display:flex;gap:14px;align-items:flex-start}
    .faculty-icon{flex:0 0 42px;height:42px;border-radius:13px;display:grid;place-items:center;background:#e7f5fb;color:#087e9b;font-size:1.2rem}
    .project-band{background:radial-gradient(circle at 90% 15%,#22d3ee38,transparent 30%),linear-gradient(120deg,#0b2340,#154c79 65%,#087e8e);color:#fff;border-radius:24px;padding:clamp(26px,5vw,48px);overflow:hidden}
    .project-band p{color:#d7e9f7}.footer a{color:#bcecf5;text-decoration:none}.footer a:hover{text-decoration:underline}
    @media(max-width:767px){.landing-nav{padding-top:12px}.hero{padding:65px 0}.hero-actions .btn{width:100%}.faculty-card{padding:16px}}
  </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark landing-nav">
  <div class="container">
    <a class="navbar-brand" href="index.php">◈ UBMA <span class="text-info">SMART ROOMS</span></a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#landingNav" aria-controls="landingNav" aria-expanded="false" aria-label="Ouvrir le menu"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="landingNav">
      <div class="navbar-nav ms-auto align-items-lg-center gap-lg-3">
        <a class="nav-link" href="#university">L’Université</a>
        <a class="nav-link" href="#faculties">Facultés</a>
        <a class="nav-link" href="#project">Notre plateforme</a>
        <a class="btn btn-outline-light ms-lg-2" href="https://www.univ-annaba.dz/" target="_blank" rel="noopener">Site officiel ↗</a>
        <a class="btn btn-light ms-lg-2" href="login.php">Connexion</a>
      </div>
    </div>
  </div>
</nav>

<header class="hero">
  <div class="container"><div class="hero-content">
    <div class="hero-tag mb-4"><span>✦</span> Université Badji Mokhtar – Annaba</div>
    <h1>Un campus à découvrir. Des espaces à mieux valoriser.</h1>
    <p class="lead">Bienvenue sur UBMA Smart Rooms, la plateforme qui rapproche la communauté universitaire de son campus et facilite la découverte des bâtiments, des salles et de leurs informations.</p>
    <div class="hero-actions">
      <a class="btn btn-light btn-lg" href="login.php">Accéder à la plateforme <span aria-hidden="true">→</span></a>
      <a class="btn btn-outline-light btn-lg" href="#university">Découvrir l’université</a>
    </div>
    <div class="mt-4 small text-white-50">Une initiative numérique au service du patrimoine universitaire.</div>
  </div></div>
</header>

<section id="university" class="section">
  <div class="container">
    <div class="row align-items-end g-3 mb-4">
      <div class="col-lg-8"><div class="section-kicker">Une université, une histoire, un avenir</div><h2 class="fw-bold mt-2">À propos de l’Université Badji Mokhtar – Annaba</h2></div>
      <div class="col-lg-4"><p class="muted mb-0">Un établissement public d’enseignement supérieur et de recherche, ouvert sur son environnement scientifique, social et économique.</p></div>
    </div>
    <div class="row g-4 align-items-stretch">
      <div class="col-lg-7"><div class="history-card">
        <div class="history-year">1975</div>
        <h3 class="h4 fw-bold mt-2">Depuis près d’un demi-siècle, au service du savoir</h3>
        <p class="muted">L’Université Badji Mokhtar – Annaba a été créée par l’ordonnance n° 28/75 du 29 avril 1975, à partir des infrastructures de l’Institut des Mines et de la Métallurgie d’Annaba. Depuis sa création, elle a progressivement élargi ses formations et ses activités de recherche.</p>
        <p class="muted mb-0">Son parcours associe sciences, technologies, santé, lettres, sciences humaines, droit et économie, favorisant les échanges entre disciplines et avec son environnement.</p>
        <a class="btn btn-outline-primary mt-4" href="https://www.univ-annaba.dz/historique/" target="_blank" rel="noopener">Lire l’historique officiel ↗</a>
      </div></div>
      <div class="col-lg-5"><div class="history-card h-100" style="background:linear-gradient(145deg,#eef8ff,#f7fbff)">
        <div class="section-kicker">La mission de l’UBMA</div><h3 class="h4 fw-bold mt-2">Former, chercher et innover</h3>
        <ul class="list-unstyled mt-4 mb-0">
          <li class="d-flex gap-3 mb-3"><span class="faculty-icon">▣</span><div><strong>Formation</strong><div class="muted small">Développer les compétences et accompagner les parcours universitaires.</div></div></li>
          <li class="d-flex gap-3 mb-3"><span class="faculty-icon">⌕</span><div><strong>Recherche scientifique</strong><div class="muted small">Encourager la production scientifique et l’innovation.</div></div></li>
          <li class="d-flex gap-3"><span class="faculty-icon">◎</span><div><strong>Ouverture</strong><div class="muted small">Renforcer les liens avec la société et le monde socio-économique.</div></div></li>
        </ul>
      </div></div>
    </div>
  </div>
</section>

<section class="section pt-0">
  <div class="container">
    <div class="text-center mb-4"><div class="section-kicker">L’UBMA en chiffres</div><h2 class="fw-bold mt-2">Une communauté universitaire dynamique</h2><p class="muted">Indicateurs affichés sur le portail officiel de l’université.</p></div>
    <div class="row g-3 stat-grid">
      <div class="col-6 col-lg-3"><div class="stat-card"><div class="stat-value">39 916</div><div class="muted fw-semibold">Étudiants</div></div></div>
      <div class="col-6 col-lg-3"><div class="stat-card"><div class="stat-value">2 904</div><div class="muted fw-semibold">Doctorants</div></div></div>
      <div class="col-6 col-lg-3"><div class="stat-card"><div class="stat-value">2 427</div><div class="muted fw-semibold">Enseignants</div></div></div>
      <div class="col-6 col-lg-3"><div class="stat-card"><div class="stat-value">89</div><div class="muted fw-semibold">Laboratoires</div></div></div>
    </div>
    <p class="text-end small muted mt-3 mb-0">Source : portail officiel de l’UBMA — chiffres publiés sur la page institutionnelle consultée.</p>
  </div>
</section>

<section id="faculties" class="section pt-0">
  <div class="container">
    <div class="text-center mb-5"><div class="section-kicker">Une offre pluridisciplinaire</div><h2 class="fw-bold mt-2">Les facultés de l’université</h2><p class="muted mx-auto" style="max-width:720px">L’UBMA réunit plusieurs domaines de formation et de recherche, des sciences et technologies aux sciences humaines et sociales.</p></div>
    <div class="row g-3">
      <div class="col-md-6 col-lg-3"><div class="faculty-card"><span class="faculty-icon">⌬</span><div><strong>Faculté des Sciences</strong><div class="muted small">Sciences fondamentales et naturelles</div></div></div></div>
      <div class="col-md-6 col-lg-3"><div class="faculty-card"><span class="faculty-icon">⚙</span><div><strong>Faculté de Technologie</strong><div class="muted small">Sciences et ingénierie</div></div></div></div>
      <div class="col-md-6 col-lg-3"><div class="faculty-card"><span class="faculty-icon">⌂</span><div><strong>Faculté des Sciences de la Terre</strong><div class="muted small">Terre, environnement et aménagement</div></div></div></div>
      <div class="col-md-6 col-lg-3"><div class="faculty-card"><span class="faculty-icon">✚</span><div><strong>Faculté de Médecine</strong><div class="muted small">Formation dans les sciences médicales</div></div></div></div>
      <div class="col-md-6 col-lg-3"><div class="faculty-card"><span class="faculty-icon">⚖</span><div><strong>Faculté de Droit et des Sciences Politiques</strong><div class="muted small">Droit et institutions politiques</div></div></div></div>
      <div class="col-md-6 col-lg-3"><div class="faculty-card"><span class="faculty-icon">▤</span><div><strong>Faculté des Sciences Économiques, Commerciales et des Sciences de Gestion</strong><div class="muted small">Économie, commerce et gestion</div></div></div></div>
      <div class="col-md-6 col-lg-3"><div class="faculty-card"><span class="faculty-icon">✎</span><div><strong>Faculté des Lettres et des Langues</strong><div class="muted small">Langues, littérature et traduction</div></div></div></div>
      <div class="col-md-6 col-lg-3"><div class="faculty-card"><span class="faculty-icon">◎</span><div><strong>Faculté des Sciences Humaines et Sociales</strong><div class="muted small">Société, histoire et sciences humaines</div></div></div></div>
    </div>
    <div class="text-center mt-4"><a href="https://www.univ-annaba.dz/nos-facultes/" target="_blank" rel="noopener" class="btn btn-outline-primary">Consulter les facultés sur le site officiel ↗</a></div>
  </div>
</section>

<section id="project" class="section pt-0">
  <div class="container"><div class="project-band">
    <div class="row align-items-center g-4">
      <div class="col-lg-8"><div class="text-info fw-bold small text-uppercase" style="letter-spacing:.14em">Le campus en version numérique</div><h2 class="fw-bold mt-2">Découvrez UBMA Smart Rooms</h2>
        <p class="mb-4">Une plateforme web conçue pour faciliter la consultation du patrimoine des salles universitaires : repérer les bâtiments sur une carte interactive, utiliser la barre de recherche intégrée à la carte et consulter les informations disponibles sur les espaces.</p>
        <div class="row g-3">
          <div class="col-sm-4"><div class="fw-bold">⌖ Carte interactive</div><div class="small text-white-50">Repérage des bâtiments</div></div>
          <div class="col-sm-4"><div class="fw-bold">⌕ Recherche intégrée</div><div class="small text-white-50">Recherche directement depuis la carte</div></div>
          <div class="col-sm-4"><div class="fw-bold">▤ Informations centralisées</div><div class="small text-white-50">Consultation du patrimoine</div></div>
        </div>
      </div>
      <div class="col-lg-4 text-lg-end"><a class="btn btn-light btn-lg" href="login.php">Entrer dans mon espace →</a><div class="small text-white-50 mt-3">L’accès aux fonctions dépend du profil et des autorisations du compte.</div></div>
    </div>
  </div></div>
</section>

<footer class="footer">
  <div class="container">
    <div class="row g-4 align-items-start">
      <div class="col-md-7"><div class="fw-bold fs-5">◈ UBMA <span class="text-info">SMART ROOMS</span></div><p class="small mt-2 mb-0">Une initiative numérique pour mieux découvrir et valoriser les espaces de l’Université Badji Mokhtar – Annaba.</p></div>
      <div class="col-md-5 text-md-end"><div class="fw-semibold">Université Badji Mokhtar – Annaba</div><div class="small">B.P. 12, Annaba 23000, Algérie</div><a class="small" href="https://www.univ-annaba.dz/" target="_blank" rel="noopener">www.univ-annaba.dz</a></div>
    </div>
    <hr class="border-light opacity-25 my-4"><div class="d-flex flex-wrap justify-content-between gap-2 small"><span>© UBMA Smart Rooms — Projet universitaire</span><span>Au service d’un campus mieux organisé.</span></div>
  </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" defer></script>
<script src="assets/js/premium-motion.js?v=2" defer></script><script src="assets/js/lion.js?v=2" defer></script>
<script src="assets/js/language-switcher.js?v=7" defer></script><script src="assets/js/theme-mode.js?v=3" defer></script>
</body></html>
