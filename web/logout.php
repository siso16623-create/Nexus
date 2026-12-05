<?php
require_once __DIR__ . '/../config/i18n.php';

// Déconnexion centralisée : détruit complètement la session et son cookie.
// Aucun include HTML/DB ici afin d'éviter tout output avant les en-têtes HTTP.
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    $cookieOptions = [
        'expires' => time() - 42000,
        'path' => $params['path'] ?: '/',
        'domain' => $params['domain'],
        'secure' => (bool)$params['secure'],
        'httponly' => (bool)$params['httponly'],
        'samesite' => $params['samesite'] ?? 'Lax',
    ];
    setcookie(session_name(), '', $cookieOptions);
}

session_unset();
session_destroy();

// Empêche le navigateur de réafficher une page protégée depuis le cache.
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Location: login.php?logged_out=1', true, 303);
exit;
