<?php
require_once __DIR__ . '/i18n.php';
if (!defined('UBMA_I18N_OUTPUT_HOOK')) {
    define('UBMA_I18N_OUTPUT_HOOK', true);
    ob_start(function (string $html): string {
        if ($html === '' || stripos($html, '<html') === false || stripos($html, 'application/json') !== false) return $html;
        $lang = ubma_language();
        $dir = $lang === 'ar' ? 'rtl' : 'ltr';
        $html = preg_replace_callback('/<html\b([^>]*)>/i', static function ($m) use ($lang, $dir) {
            $attrs = preg_replace('/\s+(?:lang|dir)\s*=\s*(?:\"[^\"]*\"|\'[^\']*\'|[^\s>]*)/i', '', $m[1]);
            return '<html' . $attrs . ' lang=\"' . $lang . '\" dir=\"' . $dir . '\">';
        }, $html, 1);
        $scriptName = (string)($_SERVER['SCRIPT_NAME'] ?? '');
        $assetBase = str_contains($scriptName, '/admin/') ? '../assets/' : 'assets/';
        $css = '<link rel="stylesheet" href="' . $assetBase . 'css/language-switcher.css">';
        $js = '<script src="' . $assetBase . 'js/language-switcher.js" defer></script>';
        if (stripos($html, '</head>') !== false) $html = preg_replace('/<\/head>/i', $css . '</head>', $html, 1);
        if (stripos($html, '</body>') !== false) $html = preg_replace('/<\/body>/i', $js . '</body>', $html, 1);
        return $html;
    });
}

if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }

function require_login(): void {
    if (empty($_SESSION['user_id'])) {
        header('Location: ' . (str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/admin/') ? '../login.php' : 'login.php'));
        exit;
    }
}

function current_role(): string { return (string)($_SESSION['role'] ?? 'student'); }
function current_ats_function(): string { return (string)($_SESSION['ats_function'] ?? 'room_manager'); }
function is_ats_room_manager(): bool { return current_role() === 'ats' && current_ats_function() === 'room_manager'; }
function is_ats_maintenance_manager(): bool { return current_role() === 'ats' && current_ats_function() === 'maintenance_manager'; }
function is_ats_maintenance_agent(): bool { return current_role() === 'ats' && current_ats_function() === 'maintenance_agent'; }
function role_label(?string $role = null): string {
    $labels = [
        'student' => 'Étudiant (A1)',
        'teacher' => 'Enseignant (A2)',
        'ats' => match (current_ats_function()) { 'maintenance_manager' => 'Responsable maintenance (A3)', 'maintenance_agent' => 'Agent de maintenance (A3)', default => 'Gestionnaire de salles (A3)' },
        'department_head' => 'Chef de département (N1)',
        'faculty_head' => 'Responsable de faculté (N2)',
        'rectorate' => 'Rectorat (N3)',
        'lab_director' => 'Directeur de laboratoire (N4)',
    ];
    $key = $role ?? current_role();
    return $labels[$key] ?? 'Profil non reconnu';
}
function can_request_reservation(): bool {
    return in_array(current_role(), ['teacher','ats','department_head','faculty_head','rectorate','lab_director'], true);
}
/**
 * Consultation du calendrier : distincte du droit de créer une réservation.
 * Tous les profils applicatifs authentifiés peuvent consulter le calendrier,
 * tandis que seuls les profils autorisés par can_request_reservation() peuvent réserver.
 */
function can_view_reservations_calendar(): bool {
    return !empty($_SESSION['user_id'])
        && in_array(current_role(), ['student','teacher','ats','department_head','faculty_head','rectorate','lab_director'], true);
}
function can_view_statistics(): bool {
    // M9 : uniquement les profils prévus par la matrice RBAC du CDC R13.
    // N1/N2 et A3 ont un périmètre obligatoire ; N3 dispose de la vue globale.
    $role = current_role();
    if ($role === 'rectorate') return !empty($_SESSION['user_id']);
    if ($role === 'department_head') return !empty($_SESSION['user_id']) && (int)($_SESSION['department_id'] ?? 0) > 0;
    if ($role === 'faculty_head') return !empty($_SESSION['user_id']) && (int)($_SESSION['faculty_id'] ?? 0) > 0;
    if ($role === 'ats') {
        return !empty($_SESSION['user_id'])
            && in_array(current_ats_function(), ['room_manager', 'maintenance_manager'], true)
            && (int)($_SESSION['faculty_id'] ?? 0) > 0;
    }
    // Étudiant, enseignant, directeur de laboratoire et technicien : pas de tableau M9.
    return false;
}
function require_reservation_access(): void {
    require_login();
    if (!can_request_reservation()) {
        http_response_code(403);
        exit('Accès refusé : votre profil ne permet pas de demander une réservation.');
    }
}
function can_report_breakdown(): bool { return !empty($_SESSION['user_id']); }
function can_manage_rooms(): bool {
    return is_ats_room_manager() || in_array(current_role(), ['faculty_head','rectorate'], true);
}
function can_manage_heritage(): bool {
    return is_ats_room_manager() || in_array(current_role(), ['faculty_head','rectorate'], true);
}
function can_arbitrate_faculty_conflicts(): bool {
    return in_array(current_role(), ['faculty_head','rectorate'], true);
}
function require_admin(): void {
    // Compatibilité du nom historique : aucun rôle admin n'existe dans le CDC.
    require_login();
    if (!can_manage_rooms()) {
        http_response_code(403);
        exit('Accès refusé : votre profil ne permet pas la gestion des espaces.');
    }
}
function can_manage_users(): bool { return current_role() === 'rectorate'; }
