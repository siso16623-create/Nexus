<?php
/** Central FR/AR/EN localization. Persisted values remain language-neutral. */
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
function ubma_language(): string {
    if (isset($_GET['lang']) && in_array($_GET['lang'], ['fr','ar','en'], true)) $_SESSION['ubma_lang'] = $_GET['lang'];
    $lang = $_SESSION['ubma_lang'] ?? 'fr';
    return in_array($lang, ['fr','ar','en'], true) ? $lang : 'fr';
}
function ubma_set_language(string $lang): void { if (in_array($lang,['fr','ar','en'],true)) $_SESSION['ubma_lang']=$lang; }
function ubma_t(string $key, array $replace=[]): string {
    static $dict=null; if ($dict===null) $dict=require __DIR__.'/i18n-dictionary.php';
    $lang=ubma_language(); $value=$dict[$key][$lang]??$dict[$key]['fr']??$key;
    foreach($replace as $name=>$replacement) $value=str_replace(':'.$name,(string)$replacement,$value);
    return $value;
}
/** Translate controlled database enums for display; never mutate stored keys. */
function ubma_content_label(string $value): string {
    static $map=[
      'available'=>['fr'=>'Disponible','ar'=>'متاحة','en'=>'Available'], 'maintenance'=>['fr'=>'En maintenance','ar'=>'قيد الصيانة','en'=>'Under maintenance'],
      'requested'=>['fr'=>'Demandée','ar'=>'مطلوبة','en'=>'Requested'], 'confirmed'=>['fr'=>'Confirmée','ar'=>'مؤكدة','en'=>'Confirmed'],
      'rejected'=>['fr'=>'Refusée','ar'=>'مرفوضة','en'=>'Rejected'], 'cancelled'=>['fr'=>'Annulée','ar'=>'ملغاة','en'=>'Cancelled'],
      'planned'=>['fr'=>'Planifiée','ar'=>'مبرمجة','en'=>'Planned'], 'in_progress'=>['fr'=>'En cours','ar'=>'قيد التنفيذ','en'=>'In progress'],
      'closed'=>['fr'=>'Clôturée','ar'=>'مغلقة','en'=>'Closed'], 'high'=>['fr'=>'Élevée','ar'=>'مرتفعة','en'=>'High'],
      'medium'=>['fr'=>'Moyenne','ar'=>'متوسطة','en'=>'Medium'], 'low'=>['fr'=>'Faible','ar'=>'منخفضة','en'=>'Low'],
      'amphitheatre'=>['fr'=>'Amphithéâtre','ar'=>'مدرج','en'=>'Amphitheatre'], 'classroom'=>['fr'=>'Salle de cours','ar'=>'قاعة تدريس','en'=>'Classroom'],
      'td'=>['fr'=>'Salle de TD','ar'=>'قاعة أعمال موجهة','en'=>'Tutorial room'], 'tp'=>['fr'=>'Salle de TP','ar'=>'قاعة أعمال تطبيقية','en'=>'Practical room'],
      'laboratory'=>['fr'=>'Laboratoire','ar'=>'مخبر','en'=>'Laboratory'], 'meeting'=>['fr'=>'Salle de réunion','ar'=>'قاعة اجتماعات','en'=>'Meeting room'],
      'video_conference'=>['fr'=>' visioconférence','ar'=>'قاعة اجتماعات مرئية','en'=>'Video conference room'],
      'sports'=>['fr'=>'Espace sportif','ar'=>'فضاء رياضي','en'=>'Sports facility'], 'course'=>['fr'=>'Cours régulier','ar'=>'درس منتظم','en'=>'Regular course'],
      'exam'=>['fr'=>'Examen','ar'=>'امتحان','en'=>'Exam'], 'event'=>['fr'=>'Événement','ar'=>'فعالية','en'=>'Event'],
      'meeting_usage'=>['fr'=>'Réunion','ar'=>'اجتماع','en'=>'Meeting'], 'free_use'=>['fr'=>'Usage libre','ar'=>'استعمال حر','en'=>'Free use'],
      'student'=>['fr'=>'Étudiant','ar'=>'طالب','en'=>'Student'], 'teacher'=>['fr'=>'Enseignant','ar'=>'أستاذ','en'=>'Teacher'],
      'ats'=>['fr'=>'Personnel ATS','ar'=>'موظف إداري وتقني','en'=>'ATS staff'], 'department_head'=>['fr'=>'Chef de département','ar'=>'رئيس القسم','en'=>'Department head'],
      'faculty_head'=>['fr'=>'Responsable de faculté','ar'=>'مسؤول الكلية','en'=>'Faculty head'], 'rectorate'=>['fr'=>'Rectorat','ar'=>'رئاسة الجامعة','en'=>'Rectorate'],
      'lab_director'=>['fr'=>'Directeur de laboratoire','ar'=>'مدير المخبر','en'=>'Laboratory director'],
      'good'=>['fr'=>'Bon','ar'=>'جيد','en'=>'Good'], 'fair'=>['fr'=>'Moyen','ar'=>'متوسط','en'=>'Fair'], 'poor'=>['fr'=>'Dégradé','ar'=>'متدهور','en'=>'Poor']
    ]; $lang=ubma_language(); return $map[$value][$lang]??$value;
}
function ubma_localized_json(array $payload): array {
    if (isset($payload['message']) && is_string($payload['message'])) $payload['message']=ubma_t($payload['message']);
    if (isset($payload['error']) && is_string($payload['error'])) $payload['error']=ubma_t($payload['error']);
    return $payload;
}

/** Localize controlled server/API feedback; business payloads and user-authored text stay untouched. */
function ubma_api_message(string $message): string {
    static $messages = [
      'Bearer token required'=>['fr'=>'Jeton Bearer requis','ar'=>'رمز Bearer مطلوب','en'=>'Bearer token required'],
      'Invalid API token'=>['fr'=>'Jeton API invalide','ar'=>'رمز API غير صالح','en'=>'Invalid API token'],
      'API reservation permission denied'=>['fr'=>'Droit de réservation API refusé','ar'=>'ليست لديك صلاحية الحجز عبر API','en'=>'API reservation permission denied'],
      'Not found'=>['fr'=>'Élément introuvable','ar'=>'العنصر غير موجود','en'=>'Not found'],
      'GET or POST required'=>['fr'=>'Méthode GET ou POST requise','ar'=>'يجب استخدام GET أو POST','en'=>'GET or POST required'],
      'Invalid JSON'=>['fr'=>'JSON invalide','ar'=>'بيانات JSON غير صالحة','en'=>'Invalid JSON'],
      'Idempotency-Key required'=>['fr'=>'En-tête Idempotency-Key requis','ar'=>'ترويسة Idempotency-Key مطلوبة','en'=>'Idempotency-Key required'],
      'source must be R2 or R6'=>['fr'=>'La source doit être R2 ou R6','ar'=>'يجب أن يكون المصدر R2 أو R6','en'=>'source must be R2 or R6'],
      'Internal error'=>['fr'=>'Erreur interne','ar'=>'خطأ داخلي','en'=>'Internal error'],
      'start and end are required (end after start)'=>['fr'=>'Les dates de début et de fin sont requises (la fin doit suivre le début)','ar'=>'تاريخا البداية والنهاية مطلوبان (يجب أن تكون النهاية بعد البداية)','en'=>'start and end are required (end after start)'],
      'Room not found'=>['fr'=>'Salle introuvable','ar'=>'القاعة غير موجودة','en'=>'Room not found'],
      'Identifiant invalide.'=>['fr'=>'Identifiant invalide.','ar'=>'المعرّف غير صالح.','en'=>'Invalid identifier.'],
      'Bâtiment introuvable.'=>['fr'=>'Bâtiment introuvable.','ar'=>'المبنى غير موجود.','en'=>'Building not found.'],
    ];
    $lang=ubma_language(); return $messages[$message][$lang] ?? $message;
}
