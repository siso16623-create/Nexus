<?php
require_once __DIR__ . '/../config/i18n.php';

require __DIR__ . '/../config/database.php';
require __DIR__ . '/../config/auth.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $registrationNumber = trim($_POST['registration_number'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare('SELECT id, username, registration_number, password_hash, full_name, role, ats_function, department_id, faculty_id FROM users WHERE registration_number = :registration_number AND is_active = 1 LIMIT 1');
    $stmt->execute(['registration_number' => $registrationNumber]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['username'] = $user['registration_number'];
        $_SESSION['registration_number'] = $user['registration_number'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['ats_function'] = $user['ats_function'] ?? 'room_manager';
        $_SESSION['department_id'] = $user['department_id'] !== null ? (int)$user['department_id'] : null;
        $_SESSION['faculty_id'] = $user['faculty_id'] !== null ? (int)$user['faculty_id'] : null;
        $_SESSION['auth_transition'] = 'login';
        header('Location: dashboard.php');
        exit;
    }
    $error = 'Identifiants incorrects.';
}
?>
<!doctype html>
<html lang="<?= htmlspecialchars(ubma_language(), ENT_QUOTES, 'UTF-8') ?>" dir="<?= ubma_language()==="ar"?"rtl":"ltr" ?>"><head><link rel="icon" type="image/svg+xml" href="assets/img/favicon.svg"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Connexion | UBMA Smart Rooms</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="assets/css/style.css"><style>.password-field{position:relative}.password-field input{padding-right:48px}.password-eye{position:absolute;right:10px;top:50%;transform:translateY(-50%);border:0;background:transparent;color:#64748b;padding:7px;display:grid;place-items:center}.password-eye svg{width:20px;height:20px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}</style>
<link rel="stylesheet" href="assets/css/premium-theme.css?v=2"><link rel="stylesheet" href="assets/css/lion.css?v=2">
<link rel="stylesheet" href="assets/css/language-switcher.css?v=6"><link rel="stylesheet" href="assets/css/theme-mode.css?v=3"><link rel="stylesheet" href="assets/css/back-button.css?v=1"></head>
<body class="auth-transition"><div class="login-wrap"><aside class="login-side"><div class="eyebrow">UBMA Smart Rooms</div><h1 class="display-5 fw-bold mt-3">Bienvenue dans votre espace de gestion.</h1><p class="mt-3 text-white-50">Connectez-vous pour consulter les salles, les bâtiments et les indicateurs du patrimoine universitaire.</p><a class="text-white mt-4 ubma-back-button" href="index.php" aria-label="← Retour à la page d'accueil"><span aria-hidden="true">←</span></a></aside><main class="login-form"><div class="login-box"><span class="pill">Espace sécurisé</span><h2 class="fw-bold mt-4">Connexion</h2><p class="muted">Veuillez saisir vos identifiants.</p><?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?><form method="post"><label class="form-label mt-2">Numéro d'inscription</label><input class="form-control" name="registration_number" required autocomplete="username"><label class="form-label mt-3">Mot de passe</label><div class="password-field"><input class="form-control" id="loginPassword" type="password" name="password" required autocomplete="current-password"><button class="password-eye" type="button" id="togglePassword" aria-label="Afficher le mot de passe" aria-pressed="false"><svg viewBox="0 0 24 24"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg></button></div><button class="btn btn-primary btn-lg w-100 mt-4">Se connecter</button></form></div></main></div><script>const p=document.getElementById('loginPassword'),t=document.getElementById('togglePassword');t.addEventListener('click',()=>{const show=p.type==='password';p.type=show?'text':'password';t.setAttribute('aria-pressed',String(show));t.setAttribute('aria-label',show?'Masquer le mot de passe':'Afficher le mot de passe');t.innerHTML=show?'<svg viewBox="0 0 24 24"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.1 3.8M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10 10 0 0 0 4-.8"/></svg>':'<svg viewBox="0 0 24 24"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>';});</script>
<script src="assets/js/premium-motion.js?v=2" defer></script><script src="assets/js/lion.js?v=2" defer></script>
<script src="assets/js/language-switcher.js?v=6" defer></script><script src="assets/js/theme-mode.js?v=3" defer></script></body></html>
