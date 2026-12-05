<?php
require_once __DIR__ . '/../../config/i18n.php';

require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../config/auth.php';
require_login();
if (!can_manage_users()) { http_response_code(403); exit('Accès réservé au profil Rectorat.'); }
if (empty($_SESSION['csrf_users'])) $_SESSION['csrf_users'] = bin2hex(random_bytes(32));
$roles = [
 'student'=>'Étudiant (A1)', 'teacher'=>'Enseignant (A2)', 'ats'=>'Personnel ATS (A3)',
 'department_head'=>'Chef de département (N1)', 'faculty_head'=>'Responsable de faculté (N2)',
 'rectorate'=>'Rectorat (N3)', 'lab_director'=>'Directeur de laboratoire (N4)',

];
$success = ''; $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_users'], (string)($_POST['csrf'] ?? ''))) { $error = 'Session expirée. Actualisez la page puis réessayez.'; }
    else {
        $name = trim((string)($_POST['full_name'] ?? ''));
        $reg = trim((string)($_POST['registration_number'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $role = (string)($_POST['role'] ?? '');
        $atsFunction = (string)($_POST['ats_function'] ?? 'room_manager');
        $departmentId = (int)($_POST['department_id'] ?? 0);
        $facultyId = (int)($_POST['faculty_id'] ?? 0);
        if (!in_array($atsFunction, ['room_manager','maintenance_manager','maintenance_agent'], true)) $atsFunction = 'room_manager';
        if ($name === '' || $reg === '' || !isset($roles[$role]) || strlen($password) < 8 || ($role === 'department_head' && !$departmentId) || (in_array($role,['faculty_head','ats'],true) && !$facultyId)) {
            $error = 'Vérifiez les champs : mot de passe de 8 caractères minimum, département obligatoire pour N1 et faculté obligatoire pour N2/A3.';
        } else {
            try {
                $stmt = $pdo->prepare('INSERT INTO users (username, registration_number, full_name, password_hash, role, ats_function, department_id, faculty_id, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)');
                $stmt->execute([$reg, $reg, $name, password_hash($password, PASSWORD_DEFAULT), $role, $role === 'ats' ? $atsFunction : null, $departmentId ?: null, $facultyId ?: null]);
                $success = 'Compte créé avec succès. Communiquez les identifiants uniquement à cette personne.';
            } catch (PDOException $e) {
                $error = $e->getCode() === '23000' ? 'Ce numéro d’inscription existe déjà. Choisissez un numéro unique.' : 'Une erreur est survenue lors de la création du compte.';
            }
        }
    }
}
$users = $pdo->query('SELECT id, full_name, registration_number, role, ats_function, is_active, created_at FROM users ORDER BY id DESC')->fetchAll();
$departments = $pdo->query('SELECT id,name FROM departments ORDER BY name')->fetchAll();
$faculties = $pdo->query('SELECT id,name FROM faculties ORDER BY name')->fetchAll();
function h(string $v): string { return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html><html lang="<?= htmlspecialchars(ubma_language(), ENT_QUOTES, 'UTF-8') ?>" dir="<?= ubma_language()==="ar"?"rtl":"ltr" ?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Comptes utilisateurs | UBMA Smart Rooms</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><style>body{background:#f3f6fb;color:#18324b;font-family:Arial,sans-serif}.wrap{max-width:1100px;margin:40px auto;padding:0 18px}.panel{background:#fff;border:1px solid #e5ebf3;border-radius:18px;padding:24px;margin-bottom:22px;box-shadow:0 8px 28px #102a4308}.form-label{font-size:13px;font-weight:700}.form-control,.form-select{padding:11px;border-radius:10px}.btn{border-radius:10px;padding:10px 16px;font-weight:700}.table{font-size:13px;vertical-align:middle}.hint{color:#64748b;font-size:12px}</style>
<link rel="stylesheet" href="../assets/css/premium-theme.css?v=2"><link rel="stylesheet" href="../assets/css/lion.css?v=2">
<link rel="stylesheet" href="../assets/css/language-switcher.css?v=6"><link rel="stylesheet" href="../assets/css/theme-mode.css?v=3"><link rel="stylesheet" href="../assets/css/back-button.css?v=1"></head><body><main class="wrap"><a href="index.php" class="text-decoration-none ubma-back-button" aria-label="← Retour au tableau de bord"><span aria-hidden="true">←</span></a><div class="mt-4 mb-4"><div class="text-primary small fw-bold">GESTION DES ACCÈS</div><h1 class="h2 fw-bold mt-2">Comptes utilisateurs</h1><p class="text-secondary">Le profil Rectorat crée les comptes individuels et attribue les profils A1, A2, A3 (avec fonction), N1, N2, N3 et N4 prévus par le CDC R13.</p></div>
<?php if($success): ?><div class="alert alert-success"><?=h($success)?></div><?php endif; ?><?php if($error): ?><div class="alert alert-danger"><?=h($error)?></div><?php endif; ?>
<section class="panel"><h2 class="h5 fw-bold mb-3">＋ Créer un compte</h2><form method="post" autocomplete="off"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf_users'])?>"><div class="row g-3"><div class="col-md-6"><label class="form-label">Nom et prénom</label><input class="form-control" name="full_name" required maxlength="150" placeholder="Ex. Amine Benali"></div><div class="col-md-6"><label class="form-label">Numéro d'inscription</label><input class="form-control" name="registration_number" required maxlength="60" placeholder="Ex. 2026-INFO-001"><div class="hint mt-1">Ce numéro doit être unique et sera utilisé pour se connecter.</div></div><div class="col-md-6"><label class="form-label">Mot de passe individuel</label><input class="form-control" type="password" name="password" required minlength="8" autocomplete="new-password"><div class="hint mt-1">8 caractères minimum. Choisissez un mot de passe différent pour chaque personne.</div></div><div class="col-md-6"><label class="form-label">Rôle officiel</label><select class="form-select" name="role" id="userRole" required><?php foreach($roles as $key=>$label): ?><option value="<?=h($key)?>"><?=h($label)?></option><?php endforeach; ?></select></div><div class="col-md-6"><label class="form-label">Département (pour N1)</label><select class="form-select" name="department_id"><option value="">Non défini</option><?php foreach($departments as $d): ?><option value="<?=$d['id']?>"><?=h($d['name'])?></option><?php endforeach; ?></select></div><div class="col-md-6"><label class="form-label">Faculté (pour N2 et A3)</label><select class="form-select" name="faculty_id"><option value="">Non définie</option><?php foreach($faculties as $f): ?><option value="<?=$f['id']?>"><?=h($f['name'])?></option><?php endforeach; ?></select></div><div class="col-md-6" id="atsFunctionWrap"><label class="form-label">Fonction A3 (uniquement pour ATS)</label><select class="form-select" name="ats_function"><option value="room_manager">Gestionnaire de salles</option><option value="maintenance_manager">Responsable maintenance</option><option value="maintenance_agent">Agent de maintenance</option></select></div></div><button class="btn btn-primary mt-4">Créer le compte</button></form></section>
<section class="panel"><h2 class="h5 fw-bold mb-3">Comptes enregistrés (<?=count($users)?>)</h2><div class="table-responsive"><table class="table"><thead><tr><th>Nom complet</th><th>Numéro d'inscription</th><th>Rôle / fonction</th><th>État</th><th>Créé le</th></tr></thead><tbody><?php foreach($users as $u): ?><tr><td><?=h($u['full_name'])?></td><td class="fw-semibold"><?=h($u['registration_number'])?></td><td><?=h($roles[$u['role']] ?? $u['role'])?><?=($u['role']==='ats'?' — '.h(['room_manager'=>'Gestionnaire de salles','maintenance_manager'=>'Responsable maintenance','maintenance_agent'=>'Agent de maintenance'][$u['ats_function']??'room_manager']):'')?></td><td><?=((int)$u['is_active']===1)?'<span class="badge text-bg-success">Actif</span>':'<span class="badge text-bg-secondary">Désactivé</span>'?></td><td><?=h((string)$u['created_at'])?></td></tr><?php endforeach; ?></tbody></table></div><p class="hint mb-0">Pour protéger les comptes, les mots de passe ne sont jamais affichés dans ce tableau : seule leur empreinte sécurisée est enregistrée.</p></section></main>
<script>const roleSelect=document.getElementById('userRole'),atsWrap=document.getElementById('atsFunctionWrap');function toggleAts(){atsWrap.hidden=roleSelect.value!=='ats'}roleSelect.addEventListener('change',toggleAts);toggleAts();</script>
<script src="../assets/js/premium-motion.js?v=2" defer></script><script src="../assets/js/lion.js?v=2" defer></script>
<script src="../assets/js/language-switcher.js?v=6" defer></script><script src="../assets/js/theme-mode.js?v=3" defer></script></body></html>
