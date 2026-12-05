(() => {
 'use strict';
 const D={
 'Tableau de bord':['لوحة التحكم','Dashboard'],'Accueil':['الرئيسية','Home'],'Salles':['القاعات','Rooms'],'Salle':['قاعة','Room'],'Bâtiments':['المباني','Buildings'],'Bâtiment':['المبنى','Building'],'Réservations':['الحجوزات','Reservations'],'Réservation':['حجز','Reservation'],'Calendrier':['التقويم','Calendar'],'Maintenance':['الصيانة','Maintenance'],'Patrimoine':['الممتلكات','Heritage'],'Statistiques':['الإحصائيات','Statistics'],'Notifications':['الإشعارات','Notifications'],'Mon profil':['ملفي الشخصي','My profile'],'Déconnexion':['تسجيل الخروج','Log out'],'Connexion':['تسجيل الدخول','Log in'],'Rechercher':['بحث','Search'],'Enregistrer':['حفظ','Save'],'Annuler':['إلغاء','Cancel'],'Supprimer':['حذف','Delete'],'Modifier':['تعديل','Edit'],'Ajouter':['إضافة','Add'],'Détails':['التفاصيل','Details'],'Statut':['الحالة','Status'],'Disponible':['متاحة','Available'],'En maintenance':['قيد الصيانة','Under maintenance'],'Aucun résultat':['لا توجد نتائج','No results'],'Bienvenue':['مرحباً','Welcome'],'Choisir la langue':['اختر اللغة','Choose language'],
 'Nom':['الاسم','Name'],'Prénom':['الاسم الشخصي','First name'],'Email':['البريد الإلكتروني','Email'],'Mot de passe':['كلمة المرور','Password'],'Date':['التاريخ','Date'],'Heure':['الوقت','Time'],'Capacité':['السعة','Capacity'],'Type':['النوع','Type'],'Équipements':['التجهيزات','Equipment'],'Description':['الوصف','Description'],'Envoyer':['إرسال','Send'],'Fermer':['إغلاق','Close'],'Retour':['رجوع','Back'],'Demandée':['مطلوبة','Requested'],'Confirmée':['مؤكدة','Confirmed'],'Refusée':['مرفوضة','Rejected'],'Annulée':['ملغاة','Cancelled'],'Planifiée':['مبرمجة','Planned'],'En cours':['قيد التنفيذ','In progress'],'Clôturée':['مغلقة','Closed'],'Élevée':['مرتفعة','High'],'Moyenne':['متوسطة','Medium'],'Faible':['منخفضة','Low'],
 'Gestion des salles':['إدارة القاعات','Room management'],'Gestion des blocs':['إدارة الأجنحة','Block management'],'Comptes utilisateurs':['حسابات المستخدمين','User accounts'],'Journal des envois e-mail / SMS':['سجل إرسال البريد الإلكتروني والرسائل القصيرة','Email / SMS delivery log'],'Journal d’audit':['سجل التدقيق','Audit log'],'Journal d\'audit':['سجل التدقيق','Audit log'],'Rapport d’occupation':['تقرير الإشغال','Occupancy report'],'Rapport annuel d’état':['التقرير السنوي للحالة','Annual condition report'],'Registre du patrimoine':['سجل الممتلكات','Asset register'],
 'Créer une réservation':['إنشاء حجز','Create reservation'],'Nouvelle réservation':['حجز جديد','New reservation'],'Demande de réservation':['طلب حجز','Reservation request'],'Mes réservations':['حجوزاتي','My reservations'],'Mes notifications':['إشعاراتي','My notifications'],'Aucune réservation':['لا توجد حجوزات','No reservations'],'Aucune notification':['لا توجد إشعارات','No notifications'],'Aucune salle trouvée':['لم يتم العثور على قاعات','No rooms found'],
 'Rechercher une salle':['البحث عن قاعة','Search for a room'],'Recherche de salles':['البحث عن القاعات','Room search'],'Filtrer':['تصفية','Filter'],'Réinitialiser':['إعادة ضبط','Reset'],'Toutes':['الكل','All'],'Tous':['الكل','All'],'Tous les bâtiments':['كل المباني','All buildings'],'Toutes les salles':['كل القاعات','All rooms'],'Bâtiment et salle':['المبنى والقاعة','Building and room'],
 'Date de début':['تاريخ البداية','Start date'],'Date de fin':['تاريخ النهاية','End date'],'Début':['البداية','Start'],'Fin':['النهاية','End'],'Motif':['السبب','Purpose'],'Effectif':['عدد الحاضرين','Attendees'],'Priorité':['الأولوية','Priority'],'Salle demandée':['القاعة المطلوبة','Requested room'],'Équipements requis':['التجهيزات المطلوبة','Required equipment'],'Vidéoprojecteur':['جهاز العرض','Projector'],'Tableau interactif':['سبورة تفاعلية','Interactive whiteboard'],'Climatisation':['تكييف','Air conditioning'],'Accès PMR':['ولوج ذوي الحركة المحدودة','Accessible access'],
 'Déclarer une panne':['التبليغ عن عطل','Report a fault'],'Signaler une panne':['الإبلاغ عن عطل','Report a fault'],'Nouvelle panne':['عطل جديد','New fault'],'Niveau d’urgence':['مستوى الاستعجال','Urgency level'],'Urgence':['الاستعجال','Urgency'],'Photo':['صورة','Photo'],'Photos':['صور','Photos'],'Intervention':['التدخل','Intervention'],'Prestataire':['مقدم الخدمة','Service provider'],'Devis':['عرض السعر','Quotation'],'Avancement':['التقدم','Progress'],'Historique':['السجل','History'],'Clôturer':['إغلاق','Close ticket'],'Planifier':['برمجة','Schedule'],
 'Taux d’occupation par salle':['معدل إشغال كل قاعة','Occupancy rate by room'],'Taux d\'occupation par salle':['معدل إشغال كل قاعة','Occupancy rate by room'],'Sous-utilisée':['ضعيفة الاستخدام','Underused'],'Heures de pointe':['ساعات الذروة','Peak hours'],'Surface':['المساحة','Area'],'État':['الحالة','Condition'],'Niveau':['الطابق','Floor'],'Capacité maximale':['السعة القصوى','Maximum capacity'],'Capacité nominale':['السعة الاسمية','Nominal capacity'],
 'Créer le contrat':['إنشاء العقد','Create contract'],'Contrats préventifs':['عقود الصيانة الوقائية','Preventive maintenance contracts'],'Diagnostic par bâtiment':['التشخيص حسب المبنى','Building diagnostics'],'Locaux dégradés':['المحلات المتدهورة','Deteriorated rooms'],'Tickets ouverts':['التذاكر المفتوحة','Open tickets'],'Budget travaux':['ميزانية الأشغال','Works budget'],'Dépensé':['المصروف','Spent'],'État général':['الحالة العامة','General condition'],
 'Étudiant':['طالب','Student'],'Enseignant':['أستاذ','Teacher'],'Personnel ATS':['موظفو ATS','ATS staff'],'Chef de département':['رئيس القسم','Department head'],'Rectorat':['رئاسة الجامعة','Rectorate'],'Faculté':['الكلية','Faculty'],'Directeur de laboratoire':['مدير المخبر','Laboratory director'],
 'Aucun envoi réel':['لا يوجد إرسال فعلي','No real delivery'],'Envois simulés':['إرسالات تجريبية','Simulated deliveries'],'E-mail':['البريد الإلكتروني','Email'],'SMS':['رسالة قصيرة','SMS'],'In-app':['داخل التطبيق','In-app'],'Destinataire':['المستلم','Recipient'],'Message':['الرسالة','Message'],'Horodatage':['التوقيت','Timestamp'],'Acteur':['المنفذ','Actor'],'Objet':['العنصر','Item'],'Action':['الإجراء','Action'],'Détails':['التفاصيل','Details'],
 'Enregistrer les modifications':['حفظ التغييرات','Save changes'],'Mettre à jour':['تحديث','Update'],'Confirmer':['تأكيد','Confirm'],'Confirmer la réservation':['تأكيد الحجز','Confirm reservation'],'Refuser':['رفض','Reject'],'Annuler la réservation':['إلغاء الحجز','Cancel reservation'],'Voir les détails':['عرض التفاصيل','View details'],'Voir le calendrier':['عرض التقويم','View calendar'],'Aperçu':['معاينة','Preview'],'Imprimer':['طباعة','Print'],'Exporter':['تصدير','Export'],'Exporter en CSV':['تصدير CSV','Export CSV'],'Télécharger':['تنزيل','Download'],'Aucun élément à afficher':['لا توجد عناصر للعرض','Nothing to display'],
 'Connectez-vous pour continuer':['سجّل الدخول للمتابعة','Log in to continue'],'Identifiants incorrects':['بيانات الدخول غير صحيحة','Incorrect credentials'],'Une erreur est survenue':['حدث خطأ','An error occurred'],'Opération effectuée avec succès':['تمت العملية بنجاح','Operation completed successfully'],'Champ obligatoire':['حقل إجباري','Required field'],'Veuillez remplir tous les champs obligatoires':['يرجى ملء جميع الحقول الإجبارية','Please fill in all required fields'],'Accès refusé':['تم رفض الوصول','Access denied'],'Page introuvable':['الصفحة غير موجودة','Page not found']
 };

 // Additional page, workflow, form, table and server-feedback phrases.
 Object.assign(D, {
 'Carte interactive':['الخريطة التفاعلية','Interactive map'],'Espace personnel':['المساحة الشخصية','Personal space'],'Gestion des salles':['إدارة القاعات','Room management'],'Gestion des blocs':['إدارة الأجنحة','Block management'],'Planning des salles':['جدول القاعات','Room schedule'],'Comptes utilisateurs':['حسابات المستخدمين','User accounts'],'Gestion des accès':['إدارة الصلاحيات','Access management'],'Registre du patrimoine':['سجل الممتلكات','Heritage register'],'Rapport annuel d’état':['التقرير السنوي للحالة','Annual condition report'],'Rapport annuel d\'état':['التقرير السنوي للحالة','Annual condition report'],'Journal des envois e-mail / SMS':['سجل إرسال البريد الإلكتروني والرسائل القصيرة','Email / SMS delivery log'],'Journal des envois':['سجل الإرسال','Delivery log'],'Journal d’audit horodaté':['سجل التدقيق المؤرخ','Timestamped audit log'],
 'Fiche détaillée de salle':['بطاقة القاعة التفصيلية','Detailed room record'],'État du bâtiment':['حالة المبنى','Building condition'],'Les salles du bâtiment':['قاعات المبنى','Building rooms'],'Localisation':['الموقع','Location'],'Bâtiment et salle':['المبنى والقاعة','Building and room'],'Créer et localiser les bâtiments de l’université.':['إنشاء مباني الجامعة وتحديد مواقعها.','Create and locate university buildings.'],'Le profil Rectorat crée les comptes individuels et attribue uniquement les sept rôles prévus par le CDC R13.':['يقوم حساب رئاسة الجامعة بإنشاء الحسابات الفردية وإسناد الأدوار السبعة المحددة في دفتر شروط R13 فقط.','The Rectorate profile creates individual accounts and assigns only the seven roles defined in the R13 specification.'],
 'Déclaration et suivi des pannes':['التبليغ عن الأعطال ومتابعتها','Fault reporting and tracking'],'Le signalement est ouvert à tous les utilisateurs connectés. La planification est réservée aux profils gestionnaires.':['التبليغ متاح لجميع المستخدمين المسجلين. أما برمجة التدخل فهي مخصصة للمستخدمين المسيرين.','Fault reporting is available to all signed-in users. Scheduling is restricted to management roles.'],'Aucune salle n’est encore associée à ce bâtiment.':['لا توجد قاعات مرتبطة بهذا المبنى بعد.','No rooms are associated with this building yet.'],'Aucune salle n\'est encore associée à ce bâtiment.':['لا توجد قاعات مرتبطة بهذا المبنى بعد.','No rooms are associated with this building yet.'],
 'Nom complet':['الاسم الكامل','Full name'],'Numéro d’inscription':['رقم التسجيل','Registration number'],'Numéro d\'inscription':['رقم التسجيل','Registration number'],'Établissement':['المؤسسة','Institution'],'Protection du compte':['حماية الحساب','Account protection'],'Votre session est authentifiée. La modification des informations personnelles et le changement du mot de passe ne sont pas encore disponibles dans cette version.':['تم التحقق من جلستك. تعديل المعلومات الشخصية وتغيير كلمة المرور غير متاحين في هذه النسخة.','Your session is authenticated. Editing personal information and changing the password are not yet available in this version.'],'Consulter les statistiques':['عرض الإحصائيات','View statistics'],'Se déconnecter':['تسجيل الخروج','Sign out'],'Informations du compte':['معلومات الحساب','Account information'],'Compte connecté':['الحساب متصل','Signed-in account'],
 'Aucune description renseignée pour cette salle.':['لا يوجد وصف مسجل لهذه القاعة.','No description has been provided for this room.'],'Aucun équipement enregistré.':['لا توجد تجهيزات مسجلة.','No equipment recorded.'],'Équipements disponibles':['التجهيزات المتاحة','Available equipment'],'Historique des interventions':['سجل التدخلات','Intervention history'],'Coûts cumulés :':['التكاليف التراكمية:','Cumulative costs:'],'Réserver cette salle':['احجز هذه القاعة','Book this room'],'Aucune intervention.':['لا توجد تدخلات.','No interventions.'],'Capacité nominale':['السعة الاسمية','Nominal capacity'],'Capacité maximale':['السعة القصوى','Maximum capacity'],'Département':['القسم','Department'],'État général':['الحالة العامة','General condition'],'Locaux dégradés':['المرافق المتدهورة','Deteriorated facilities'],'Tickets ouverts':['التذاكر المفتوحة','Open tickets'],'Budget travaux':['ميزانية الأشغال','Works budget'],'Diagnostic par bâtiment':['التشخيص حسب المبنى','Building diagnosis'],'Diagnostic':['التشخيص','Diagnosis'],'Dépensé':['المبلغ المصروف','Spent'],
 'Créer le contrat':['إنشاء العقد','Create contract'],'Contrats préventifs':['عقود الصيانة الوقائية','Preventive maintenance contracts'],'Fréquence':['التكرار','Frequency'],'Coût DA':['التكلفة بالدينار','Cost (DZD)'],'Ex. Entretien de la climatisation':['مثال: صيانة التكييف','E.g. air-conditioning maintenance'],'Planifier l’intervention':['برمجة التدخل','Schedule intervention'],'Suivi de l’intervention mis à jour.':['تم تحديث متابعة التدخل.','Intervention tracking updated.'],'Signalement enregistré. Numéro du ticket :':['تم تسجيل البلاغ. رقم التذكرة:','Report saved. Ticket number:'],'Session expirée.':['انتهت الجلسة.','Session expired.'],'Erreur technique pendant le traitement.':['حدث خطأ تقني أثناء المعالجة.','A technical error occurred while processing.'],'Photo invalide ou supérieure à 5 Mo.':['الصورة غير صالحة أو يتجاوز حجمها 5 ميغابايت.','Invalid photo or larger than 5 MB.'],'Fichier invalide ou supérieur à 10 Mo.':['الملف غير صالح أو يتجاوز حجمه 10 ميغابايت.','Invalid file or larger than 10 MB.'],'Chargement impossible':['تعذر التحميل','Unable to load'],'Supprimer cette salle ?':['هل تريد حذف هذه القاعة؟','Delete this room?'],'Cette action est définitive.':['هذا الإجراء نهائي.','This action is permanent.'],'Oui, supprimer':['نعم، احذف','Yes, delete'],
 'Rechercher une salle, un bâtiment...':['ابحث عن قاعة أو مبنى...','Search for a room or building...'],'Rechercher une notification…':['ابحث عن إشعار…','Search notifications…'],'Tous les statuts':['كل الحالات','All statuses'],'Toutes les priorités':['كل الأولويات','All priorities'],'Aucune donnée disponible':['لا توجد بيانات متاحة','No data available'],'Aucun résultat trouvé.':['لم يتم العثور على نتائج.','No results found.'],'Afficher':['عرض','Show'],'AFFICHER':['عرض','SHOW'],'Masquer':['إخفاء','Hide'],'Aucun envoi réel':['لا يوجد إرسال فعلي','No real delivery'],'Envois simulés : chaque changement de statut produit une notification in-app, un e-mail et un SMS consignés ici (aucun envoi réel).':['إرسالات تجريبية: كل تغيير للحالة ينشئ إشعاراً داخل التطبيق وبريداً إلكترونياً ورسالة SMS مسجلة هنا (لا يتم إرسال شيء فعلياً).','Simulated deliveries: each status change creates an in-app notification, an email and an SMS logged here (nothing is actually sent).'],
 'Demandée':['مطلوبة','Requested'],'Confirmée':['مؤكدة','Confirmed'],'Refusée':['مرفوضة','Rejected'],'Annulée':['ملغاة','Cancelled'],'Planifiée':['مبرمجة','Planned'],'En cours':['قيد التنفيذ','In progress'],'Clôturée':['مغلقة','Closed'],'Disponible':['متاحة','Available'],'En maintenance':['قيد الصيانة','Under maintenance'],'Bon':['جيد','Good'],'Moyen':['متوسط','Fair'],'Dégradé':['متدهور','Poor'],'Amphithéâtre':['مدرج','Amphitheatre'],'Salle de cours':['قاعة تدريس','Classroom'],'Salle de TD':['قاعة أعمال موجهة','Tutorial room'],'Salle de TP':['قاعة أعمال تطبيقية','Practical room'],'Laboratoire':['مخبر','Laboratory'],'Salle de réunion':['قاعة اجتماعات','Meeting room'],'Visioconférence':['اجتماع مرئي','Video conference'],'Espace sportif':['فضاء رياضي','Sports facility'],
 'Cours régulier':['درس منتظم','Regular course'],'Examen':['امتحان','Exam'],'Événement':['فعالية','Event'],'Réunion':['اجتماع','Meeting'],'Usage libre':['استعمال حر','Free use'],'Étudiant':['طالب','Student'],'Enseignant':['أستاذ','Teacher'],'Personnel ATS':['موظف إداري وتقني','ATS staff'],'Chef de département':['رئيس القسم','Department head'],'Responsable de faculté':['مسؤول الكلية','Faculty head'],'Rectorat':['رئاسة الجامعة','Rectorate'],'Directeur de laboratoire':['مدير المخبر','Laboratory director'],
 'E-mail envoyé':['تم إرسال البريد الإلكتروني','Email sent'],'E-mail simulé':['بريد إلكتروني تجريبي','Simulated email'],'SMS simulé':['رسالة SMS تجريبية','Simulated SMS'],'Notification envoyée':['تم إرسال الإشعار','Notification sent'],'Notification créée':['تم إنشاء الإشعار','Notification created'],'Réservation créée avec succès.':['تم إنشاء الحجز بنجاح.','Reservation created successfully.'],'Réservation confirmée.':['تم تأكيد الحجز.','Reservation confirmed.'],'Réservation refusée.':['تم رفض الحجز.','Reservation rejected.'],'Réservation annulée.':['تم إلغاء الحجز.','Reservation cancelled.'],'Conflit de réservation détecté.':['تم اكتشاف تعارض في الحجز.','Reservation conflict detected.'],'Salle indisponible.':['القاعة غير متاحة.','Room unavailable.'],'Capacité maximale dépassée.':['تم تجاوز السعة القصوى.','Maximum capacity exceeded.'],'Accès refusé.':['تم رفض الوصول.','Access denied.'],'Données enregistrées.':['تم حفظ البيانات.','Data saved.'],'Identifiant invalide.':['المعرّف غير صالح.','Invalid identifier.'],'Bâtiment introuvable.':['المبنى غير موجود.','Building not found.'],'Jeton Bearer requis':['رمز Bearer مطلوب','Bearer token required'],'Jeton API invalide':['رمز API غير صالح','Invalid API token'],'Salle introuvable':['القاعة غير موجودة','Room not found'],'Élément introuvable':['العنصر غير موجود','Not found'],'Méthode GET ou POST requise':['يجب استخدام GET أو POST','GET or POST required'],'JSON invalide':['بيانات JSON غير صالحة','Invalid JSON'],'Erreur interne':['خطأ داخلي','Internal error'],'Modifications enregistrées.':['تم حفظ التعديلات.','Changes saved.']
 });

 // Extended coverage: common labels, dashboard cards, room/building forms,
 // administration, allocation, inventory, reporting and validation messages.
 Object.assign(D, {
 'AFFICHER':['عرض','SHOW'],'Administration':['الإدارة','Administration'],'Activité récente':['النشاط الأخير','Recent activity'],'Actif':['نشط','Active'],'Actions':['الإجراءات','Actions'],'Afficher':['عرض','Show'],'Affectation':['التخصيص','Assignment'],'Adresse / emplacement':['العنوان / الموقع','Address / location'],'Agent de maintenance':['عون الصيانة','Maintenance agent'],'Alternatives compatibles':['بدائل متوافقة','Compatible alternatives'],'Anomalies':['الاختلالات','Anomalies'],'Arbitrage':['التحكيم','Arbitration'],'Astuce : utilisez la recherche pour retrouver rapidement une réservation, une salle ou une intervention.':['نصيحة: استخدم البحث للعثور بسرعة على حجز أو قاعة أو تدخل.','Tip: use search to quickly find a reservation, room or intervention.'],'Attention :':['تنبيه:','Warning:'],'Année':['السنة','Year'],'Bloc':['الجناح','Block'],'Budget estimatif (DA)':['الميزانية التقديرية (دج)','Estimated budget (DZD)'],'Budget travaux (DA)':['ميزانية الأشغال (دج)','Works budget (DZD)'],'Calendrier des réservations':['تقويم الحجوزات','Reservations calendar'],'Campus intelligence':['ذكاء الحرم الجامعي','Campus intelligence'],'Canal':['القناة','Channel'],'Capacité en examen':['السعة أثناء الامتحان','Exam capacity'],'Capacité examen *':['سعة الامتحان *','Exam capacity *'],'Capacité min.':['السعة الدنيا','Minimum capacity'],'Capacité selon':['السعة حسب','Capacity according to'],'Caractéristiques de la salle':['خصائص القاعة','Room features'],'Carte des bâtiments de l’université':['خريطة مباني الجامعة','University buildings map'],'Carte intelligente du campus':['الخريطة الذكية للحرم الجامعي','Smart campus map'],'Ce numéro doit être unique et sera utilisé pour se connecter.':['يجب أن يكون هذا الرقم فريداً وسيُستخدم لتسجيل الدخول.','This number must be unique and will be used to sign in.'],'Chargement des informations du bâtiment…':['جارٍ تحميل معلومات المبنى…','Loading building information…'],'Choisir':['اختر','Choose'],'Cliquez sur la carte pour placer le marqueur, ou saisissez les coordonnées GPS manuellement.':['انقر على الخريطة لوضع العلامة، أو أدخل إحداثيات GPS يدوياً.','Click the map to place the marker, or enter GPS coordinates manually.'],'Cliquez sur une réservation pour consulter ses informations.':['انقر على الحجز لعرض معلوماته.','Click a reservation to view its details.'],'Clôturé':['مغلق','Closed'],'Code / Nom':['الرمز / الاسم','Code / name'],'Code / Salle':['الرمز / القاعة','Code / room'],'Code de la salle *':['رمز القاعة *','Room code *'],'Code du bloc *':['رمز الجناح *','Block code *'],'Complétez les informations de la salle universitaire.':['أكمل معلومات قاعة الجامعة.','Complete the university room information.'],'Compte connecté':['الحساب المتصل','Signed-in account'],'Conforme':['مطابق','Compliant'],'Consulter le type, la capacité, l’étage, l’état et les équipements de chaque espace.':['اطّلع على نوع كل مساحة وسعتها وطابقها وحالتها وتجهيزاتها.','View each space’s type, capacity, floor, condition and equipment.'],'Consulter les statistiques':['عرض الإحصائيات','View statistics'],'Consulter une carte interactive et retrouver les sites universitaires. Les positions des bâtiments sont validées avant publication.':['استخدم خريطة تفاعلية للعثور على المواقع الجامعية. يتم التحقق من مواقع المباني قبل نشرها.','Use an interactive map to find university sites. Building locations are validated before publication.'],'Consultez les caractéristiques de chaque espace.':['اطّلع على خصائص كل مساحة.','View the features of each space.'],'Consultez les informations du compte actuellement connecté.':['اطّلع على معلومات الحساب المتصل حالياً.','View the currently signed-in account information.'],'Conserver l’affectation actuelle':['الاحتفاظ بالتخصيص الحالي','Keep current assignment'],'Conserver l\'affectation actuelle':['الاحتفاظ بالتخصيص الحالي','Keep current assignment'],'Contrats':['العقود','Contracts'],'Coordonnées':['الإحداثيات','Coordinates'],'Cours':['درس','Course'],'CSV':['CSV','CSV'],'DA':['دج','DZD'],'Département non renseigné':['القسم غير محدد','Department not specified'],'Données enregistrées.':['تم حفظ البيانات.','Data saved.'],'Étage':['الطابق','Floor'],'Échéance':['الأجل','Due date'],'Équipement':['تجهيز','Equipment'],'Équipements requis':['التجهيزات المطلوبة','Required equipment'],'Erreur lors du chargement des données.':['حدث خطأ أثناء تحميل البيانات.','Error loading data.'],'Faculté non renseignée':['الكلية غير محددة','Faculty not specified'],'Fichier':['ملف','File'],'Gestion des accès':['إدارة الصلاحيات','Access management'],'Gestion des blocs':['إدارة الأجنحة','Block management'],'Gestion des salles':['إدارة القاعات','Room management'],'Historique des déplacements':['سجل التنقلات','Movement history'],'Informations générales':['معلومات عامة','General information'],'Inventaire mobilier (M1)':['جرد الأثاث (M1)','Furniture inventory (M1)'],'Journal e-mail/SMS':['سجل البريد الإلكتروني والرسائل القصيرة','Email/SMS log'],'Localisation GPS':['الموقع الجغرافي GPS','GPS location'],'Mauvais':['سيئ','Poor'],'Mes demandes':['طلباتي','My requests'],'Mes interventions':['تدخلاتي','My interventions'],'Mes informations':['معلوماتي','My information'],'Mise à jour effectuée.':['تم التحديث.','Update completed.'],'Non renseigné':['غير محدد','Not specified'],'Non spécifié':['غير محدد','Unspecified'],'Nombre de salles':['عدد القاعات','Number of rooms'],'Nouvelle intervention':['تدخل جديد','New intervention'],'Ouvrir un ticket':['فتح تذكرة','Open a ticket'],'Patrimoine universitaire':['ممتلكات الجامعة','University assets'],'Pannes & maintenance (M4)':['الأعطال والصيانة (M4)','Faults & maintenance (M4)'],'Planning des salles':['جدول القاعات','Room schedule'],'Profil':['الملف الشخصي','Profile'],'Rapport d’occupation (M8)':['تقرير الإشغال (M8)','Occupancy report (M8)'],'Recherche de salles (M1)':['البحث عن القاعات (M1)','Room search (M1)'],'Réservations (M2)':['الحجوزات (M2)','Reservations (M2)'],'Résultat(s) affiché(s)':['النتائج المعروضة','Displayed results'],'Salle(s)':['قاعة / قاعات','Room(s)'],'Sélectionner':['حدد','Select'],'Site universitaire':['موقع جامعي','University site'],'Tous les utilisateurs':['جميع المستخدمين','All users'],'Type de salle':['نوع القاعة','Room type'],'Utilisateur':['مستخدم','User'],'Utilisateurs':['المستخدمون','Users'],'Valeur':['القيمة','Value'],'Veuillez sélectionner une option.':['يرجى اختيار خيار.','Please select an option.'],'Votre session a expiré. Veuillez vous reconnecter.':['انتهت جلستك. يرجى تسجيل الدخول مجدداً.','Your session has expired. Please sign in again.'],
 'Aucun bloc enregistré.':['لا يوجد أي جناح مسجل.','No block has been registered.'],'Aucun contrat.':['لا توجد عقود.','No contracts.'],'Aucun envoi pour le moment.':['لا توجد عمليات إرسال حالياً.','No deliveries yet.'],'Aucun ticket pour le moment.':['لا توجد تذاكر حالياً.','No tickets yet.'],'Aucun équipement enregistré.':['لا توجد تجهيزات مسجلة.','No equipment registered.'],'Aucune demande en attente dans votre périmètre.':['لا توجد طلبات معلقة ضمن نطاق صلاحياتك.','No pending requests within your scope.'],'Aucune intervention.':['لا توجد تدخلات.','No interventions.'],'Aucune notification pour le moment. Les nouvelles informations apparaîtront ici.':['لا توجد إشعارات حالياً. ستظهر المعلومات الجديدة هنا.','No notifications yet. New information will appear here.'],'Aucune réservation.':['لا توجد حجوزات.','No reservations.'],'Aucune salle enregistrée pour ce bâtiment.':['لا توجد قاعات مسجلة لهذا المبنى.','No rooms registered for this building.'],'Aucune salle ne correspond à votre recherche.':['لا توجد قاعة تطابق بحثك.','No room matches your search.'],'Bienvenue dans votre espace de gestion.':['مرحباً بك في مساحة التسيير الخاصة بك.','Welcome to your management workspace.'],'Connectez-vous pour consulter les salles, les bâtiments et les indicateurs du patrimoine universitaire.':['سجّل الدخول للاطلاع على القاعات والمباني ومؤشرات ممتلكات الجامعة.','Sign in to view rooms, buildings and university asset indicators.'],'Ajoutez, modifiez, recherchez et gérez les espaces universitaires.':['أضف وعدّل وابحث وسيّر المساحات الجامعية.','Add, edit, search and manage university spaces.'],'Consultez les informations du compte actuellement connecté.':['اطّلع على معلومات الحساب المتصل حالياً.','View the currently signed-in account information.'],'Les données affichées dépendent des droits de votre compte.':['تعتمد البيانات المعروضة على صلاحيات حسابك.','Displayed data depends on your account permissions.']
 });

 const originalText = new WeakMap();
 const originalAttrs = new WeakMap();
 const skipTags = new Set(['SCRIPT','STYLE','CODE','PRE','NOSCRIPT']);
 const reverse = {ar:new Map(),en:new Map()};
 Object.entries(D).forEach(([fr,values])=>{
   if(Array.isArray(values)){ reverse.ar.set(values[0],fr); reverse.en.set(values[1],fr); }
 });
 // Extra complete phrases used across the room, reservation, maintenance and reporting pages.
 Object.assign(D, {
  'Vue globale et indicateurs clés du patrimoine des salles de l’université.':['عرض شامل ومؤشرات أساسية لممتلكات قاعات الجامعة.','Overview and key indicators for the university room assets.'],
  'Vue globale et indicateurs clés du patrimoine des salles de l\'université.':['عرض شامل ومؤشرات أساسية لممتلكات قاعات الجامعة.','Overview and key indicators for the university room assets.'],
  'Toutes catégories confondues':['جميع الأصناف','All categories'],
  'Nombre total de salles':['العدد الإجمالي للقاعات','Total number of rooms'],
  'Salles disponibles':['القاعات المتاحة','Available rooms'],
  'Bâtiments':['المباني','Buildings'],
  'Capacité nominale :':['السعة الاسمية:','Nominal capacity:'],
  'État des salles':['حالة القاعات','Room status'],
  'Répartition entre disponibilité et maintenance':['التوزيع بين القاعات المتاحة والقاعات قيد الصيانة','Distribution between available rooms and rooms under maintenance'],
  'Taux de disponibilité':['معدل التوفر','Availability rate'],
  'Taux de maintenance':['معدل الصيانة','Maintenance rate'],
  'Répartition par type':['التوزيع حسب النوع','Distribution by type'],
  'Nombre de salles pour chaque catégorie':['عدد القاعات في كل فئة','Number of rooms in each category'],
  'Nombre de salles par bâtiment':['عدد القاعات حسب المبنى','Number of rooms by building'],
  'Comparaison des bâtiments (12 premiers au maximum)':['مقارنة المباني (12 مبنى كحد أقصى)','Building comparison (up to 12)'],
  'Capacité des bâtiments':['سعة المباني','Building capacity'],
  'Courbe comparative de la capacité nominale par bâtiment':['مقارنة السعة الاسمية حسب المبنى','Nominal capacity comparison by building'],
  'Toutes les catégories':['جميع الفئات','All categories'],
  'Aucune donnée disponible':['لا توجد بيانات متاحة','No data available'],
  'Aucun enregistrement trouvé.':['لم يتم العثور على أي سجل.','No records found.'],
  'Aucun résultat trouvé.':['لم يتم العثور على نتائج.','No results found.'],
  'Veuillez réessayer.':['يرجى المحاولة مرة أخرى.','Please try again.'],
  'Créer un compte':['إنشاء حساب','Create account'],
  'Se connecter':['تسجيل الدخول','Sign in'],
  'Numéro d’inscription':['رقم التسجيل','Registration number'],
  'Numéro d\'inscription':['رقم التسجيل','Registration number'],
  'Mot de passe oublié ?':['هل نسيت كلمة المرور؟','Forgot password?'],
  'Aucun bâtiment trouvé':['لم يتم العثور على مبانٍ','No buildings found'],
  'Aucune salle disponible':['لا توجد قاعات متاحة','No rooms available'],
  'Choisir un bâtiment':['اختر مبنى','Choose a building'],
  'Choisir une salle':['اختر قاعة','Choose a room'],
  'Sélectionner une date':['حدد تاريخاً','Select a date'],
  'Sélectionner une heure':['حدد وقتاً','Select a time'],
  'Confirmer la suppression ?':['تأكيد الحذف؟','Confirm deletion?'],
  'Cette action est irréversible.':['هذا الإجراء لا يمكن التراجع عنه.','This action cannot be undone.'],
  'Retour au tableau de bord':['العودة إلى لوحة التحكم','Back to dashboard'],
  'Retour à la liste':['العودة إلى القائمة','Back to list'],
  'Aucune intervention enregistrée.':['لا توجد تدخلات مسجلة.','No interventions recorded.'],
  'Aucune réservation enregistrée.':['لا توجد حجوزات مسجلة.','No reservations recorded.'],
  'Les données affichées dépendent des droits de votre compte.':['البيانات المعروضة تعتمد على صلاحيات حسابك.','Displayed data depends on your account permissions.'],
  'Attribution des salles par semestre (M2)':['توزيع القاعات حسب السداسي (M2)','Room allocation by semester (M2)'],
  'Préparation, copie, attribution départementale, créneaux partagés et publication selon W1.':['التحضير والنسخ والتوزيع على الأقسام والفترات المشتركة والنشر وفق W1.','Preparation, copying, department assignment, shared time slots and publication according to W1.'],
  'Créer un semestre':['إنشاء سداسي','Create a semester'],
  'Semestre créé.':['تم إنشاء السداسي.','Semester created.'],
  'Préparer les salles':['تحضير القاعات','Prepare rooms'],
  'Copier le semestre précédent':['نسخ السداسي السابق','Copy previous semester'],
  'Publier les attributions':['نشر التوزيعات','Publish allocations'],
  'Aucune attribution pour ce semestre. Créez des attributions ou copiez le semestre précédent.':['لا توجد توزيعات لهذا السداسي. أنشئ توزيعات أو انسخ السداسي السابق.','No allocations for this semester. Create allocations or copy the previous semester.'],
  'Inventaire mobilier (M1 / RG-15)':['جرد الأثاث (M1 / RG-15)','Furniture inventory (M1 / RG-15)'],
  'Numéro d’inventaire, état, local actuel et historique des déplacements.':['رقم الجرد والحالة والموقع الحالي وسجل عمليات النقل.','Inventory number, condition, current location and movement history.'],
  'Ajouter un bien':['إضافة ممتلك','Add an asset'],
  'Biens enregistrés':['الممتلكات المسجلة','Registered assets'],
  'Inventaire':['الجرد','Inventory'],
  'Désignation':['التسمية','Designation'],
  'Local':['المحل','Room'],
  'Déplacement':['النقل','Move'],
  'Déplacer':['نقل','Move'],
  'Motif':['السبب','Reason'],
  'Non affecté':['غير مخصص','Unassigned'],
  'Historique':['السجل','History'],
  'Bon':['جيد','Good'],
  'Moyen':['متوسط','Fair'],
  'Mauvais':['سيئ','Poor'],
  'Critique':['حرج','Critical'],
  'Choisir un département':['اختر قسماً','Choose a department'],
  'Conservée par la faculté':['محتفظ بها من طرف الكلية','Retained by the faculty'],
  'Ajouter créneau partagé':['إضافة فترة مشتركة','Add shared time slot'],
  'Créneaux partagés :':['الفترات المشتركة:','Shared time slots:'],
  'Département :':['القسم:','Department:'],
  'Semestre sélectionné':['السداسي المحدد','Selected semester'],
  'Aucune salle n’est disponible.':['لا توجد قاعات متاحة.','No rooms are available.'],
  'Vérifiez le code, le libellé et les dates du semestre.':['تحقق من الرمز والتسمية وتواريخ السداسي.','Check the semester code, label and dates.'],
  'Complétez les informations du bien.':['أكمل معلومات الممتلك.','Complete the asset information.'],
  'Bien ajouté à l’inventaire.':['تمت إضافة الممتلك إلى الجرد.','Asset added to inventory.'],
  'Déplacement enregistré et historisé.':['تم تسجيل عملية النقل وحفظها في السجل.','Movement saved to the history.']
 });
 // Landing page: university profile and project introduction.
 Object.assign(D, {
  'L’Université':['الجامعة','The University'],
  'Facultés':['الكليات','Faculties'],
  'Notre plateforme':['منصتنا','Our platform'],
  'Site officiel ↗':['الموقع الرسمي ↗','Official website ↗'],
  'Un campus à découvrir. Des espaces à mieux valoriser.':['حرم جامعي يستحق الاكتشاف. ومساحات تستحق تثميناً أفضل.','A campus to discover. Spaces to make better use of.'],
  'Bienvenue sur UBMA Smart Rooms, la plateforme qui rapproche la communauté universitaire de son campus et facilite la découverte des bâtiments, des salles et de leurs informations.':['مرحباً بكم في UBMA Smart Rooms، المنصة التي تقرّب الأسرة الجامعية من حرمها وتسهّل اكتشاف المباني والقاعات ومعلوماتها.','Welcome to UBMA Smart Rooms, a platform that connects the university community with its campus and makes it easier to discover buildings, rooms and their information.'],
  'Accéder à la plateforme':['الدخول إلى المنصة','Access the platform'],
  'Découvrir l’université':['اكتشف الجامعة','Discover the university'],
  'Une initiative numérique au service du patrimoine universitaire.':['مبادرة رقمية في خدمة الممتلكات الجامعية.','A digital initiative serving university assets.'],
  'Une université, une histoire, un avenir':['جامعة، تاريخ، ومستقبل','A university, a history, a future'],
  'À propos de l’Université Badji Mokhtar – Annaba':['نبذة عن جامعة باجي مختار – عنابة','About Badji Mokhtar – Annaba University'],
  'Un établissement public d’enseignement supérieur et de recherche, ouvert sur son environnement scientifique, social et économique.':['مؤسسة عمومية للتعليم العالي والبحث العلمي، منفتحة على محيطها العلمي والاجتماعي والاقتصادي.','A public higher education and research institution, open to its scientific, social and economic environment.'],
  'Depuis près d’un demi-siècle, au service du savoir':['منذ قرابة نصف قرن في خدمة المعرفة','Serving knowledge for nearly half a century'],
  'L’Université Badji Mokhtar – Annaba a été créée par l’ordonnance n° 28/75 du 29 avril 1975, à partir des infrastructures de l’Institut des Mines et de la Métallurgie d’Annaba. Depuis sa création, elle a progressivement élargi ses formations et ses activités de recherche.':['أُنشئت جامعة باجي مختار – عنابة بموجب الأمر رقم 28/75 المؤرخ في 29 أفريل 1975، انطلاقاً من هياكل معهد المناجم والميتالورجيا بعنابة. ومنذ ذلك الحين وسّعت تدريجياً عروض التكوين وأنشطة البحث.','Badji Mokhtar – Annaba University was established by Ordinance No. 28/75 of 29 April 1975, using the facilities of the Annaba Institute of Mines and Metallurgy. Since then, it has progressively expanded its academic programs and research activities.'],
  'Son parcours associe sciences, technologies, santé, lettres, sciences humaines, droit et économie, favorisant les échanges entre disciplines et avec son environnement.':['يجمع مسارها بين العلوم والتكنولوجيا والصحة والآداب والعلوم الإنسانية والقانون والاقتصاد، بما يعزز التبادل بين التخصصات ومحيطها.','Its academic scope spans science, technology, health, humanities, law and economics, encouraging exchange across disciplines and with its wider environment.'],
  'Lire l’historique officiel ↗':['اقرأ التاريخ الرسمي ↗','Read the official history ↗'],
  'La mission de l’UBMA':['رسالة الجامعة','The university’s mission'],
  'Former, chercher et innover':['التكوين والبحث والابتكار','Educate, research and innovate'],
  'Formation':['التكوين','Education'],
  'Développer les compétences et accompagner les parcours universitaires.':['تطوير الكفاءات ومرافقة المسارات الجامعية.','Develop skills and support academic journeys.'],
  'Recherche scientifique':['البحث العلمي','Scientific research'],
  'Encourager la production scientifique et l’innovation.':['تشجيع الإنتاج العلمي والابتكار.','Encourage scientific output and innovation.'],
  'Ouverture':['الانفتاح','Openness'],
  'Renforcer les liens avec la société et le monde socio-économique.':['تعزيز الروابط مع المجتمع والمحيط الاقتصادي والاجتماعي.','Strengthen links with society and the socio-economic environment.'],
  'L’UBMA en chiffres':['الجامعة بالأرقام','UBMA in numbers'],
  'Une communauté universitaire dynamique':['أسرة جامعية حيوية','A dynamic university community'],
  'Indicateurs affichés sur le portail officiel de l’université.':['مؤشرات منشورة على البوابة الرسمية للجامعة.','Indicators published on the university’s official portal.'],
  'Étudiants':['الطلبة','Students'],
  'Doctorants':['طلبة الدكتوراه','PhD students'],
  'Enseignants':['الأساتذة','Faculty members'],
  'Laboratoires':['المخابر','Laboratories'],
  'Source : portail officiel de l’UBMA — chiffres publiés sur la page institutionnelle consultée.':['المصدر: البوابة الرسمية لجامعة باجي مختار – عنابة؛ الأرقام المنشورة في الصفحة المؤسسية التي تمت مراجعتها.','Source: UBMA official portal — figures published on the institutional page consulted.'],
  'Une offre pluridisciplinaire':['عرض تكويني متعدد التخصصات','A multidisciplinary offering'],
  'Les facultés de l’université':['كليات الجامعة','The university’s faculties'],
  'L’UBMA réunit plusieurs domaines de formation et de recherche, des sciences et technologies aux sciences humaines et sociales.':['تجمع الجامعة مجالات متعددة للتكوين والبحث، من العلوم والتكنولوجيا إلى العلوم الإنسانية والاجتماعية.','UBMA brings together several fields of education and research, from science and technology to the humanities and social sciences.'],
  'Faculté des Sciences':['كلية العلوم','Faculty of Sciences'],
  'Sciences fondamentales et naturelles':['العلوم الأساسية والطبيعية','Fundamental and natural sciences'],
  'Faculté de Technologie':['كلية التكنولوجيا','Faculty of Technology'],
  'Sciences et ingénierie':['العلوم والهندسة','Science and engineering'],
  'Faculté des Sciences de la Terre':['كلية علوم الأرض','Faculty of Earth Sciences'],
  'Terre, environnement et aménagement':['الأرض والبيئة والتهيئة','Earth, environment and planning'],
  'Faculté de Médecine':['كلية الطب','Faculty of Medicine'],
  'Formation dans les sciences médicales':['التكوين في العلوم الطبية','Medical sciences education'],
  'Faculté de Droit et des Sciences Politiques':['كلية الحقوق والعلوم السياسية','Faculty of Law and Political Science'],
  'Droit et institutions politiques':['القانون والمؤسسات السياسية','Law and political institutions'],
  'Faculté des Sciences Économiques, Commerciales et des Sciences de Gestion':['كلية العلوم الاقتصادية والتجارية وعلوم التسيير','Faculty of Economic, Commercial and Management Sciences'],
  'Économie, commerce et gestion':['الاقتصاد والتجارة والتسيير','Economics, commerce and management'],
  'Faculté des Lettres et des Langues':['كلية الآداب واللغات','Faculty of Letters and Languages'],
  'Langues, littérature et traduction':['اللغات والأدب والترجمة','Languages, literature and translation'],
  'Faculté des Sciences Humaines et Sociales':['كلية العلوم الإنسانية والاجتماعية','Faculty of Humanities and Social Sciences'],
  'Société, histoire et sciences humaines':['المجتمع والتاريخ والعلوم الإنسانية','Society, history and humanities'],
  'Consulter les facultés sur le site officiel ↗':['الاطلاع على الكليات في الموقع الرسمي ↗','View faculties on the official website ↗'],
  'Le campus en version numérique':['الحرم الجامعي في نسخته الرقمية','The campus in digital form'],
  'Découvrez UBMA Smart Rooms':['اكتشف UBMA Smart Rooms','Discover UBMA Smart Rooms'],
  'Une plateforme web conçue pour faciliter la consultation du patrimoine des salles universitaires : repérer les bâtiments sur une carte interactive, rechercher une salle et consulter les informations disponibles sur les espaces.':['منصة ويب صُممت لتسهيل الاطلاع على ممتلكات القاعات الجامعية: تحديد المباني على خريطة تفاعلية، والبحث عن قاعة، ومراجعة المعلومات المتاحة حول الفضاءات.','A web platform designed to make university room assets easier to consult: locate buildings on an interactive map, search for a room and view available space information.'],
  'Carte interactive':['خريطة تفاعلية','Interactive map'],
  'Repérage des bâtiments':['تحديد مواقع المباني','Building locations'],
  'Recherche des salles':['البحث عن القاعات','Room search'],
  'Accès rapide aux espaces':['وصول سريع إلى الفضاءات','Quick access to spaces'],
  'Informations centralisées':['معلومات مركزية','Centralized information'],
  'Consultation du patrimoine':['الاطلاع على الممتلكات','Asset information'],
  'Entrer dans mon espace':['الدخول إلى فضائي','Enter my workspace'],
  'L’accès aux fonctions dépend du profil et des autorisations du compte.':['يعتمد الوصول إلى الوظائف على نوع الحساب وصلاحياته.','Access to features depends on the account profile and permissions.'],
  'Une initiative numérique pour mieux découvrir et valoriser les espaces de l’Université Badji Mokhtar – Annaba.':['مبادرة رقمية لاكتشاف فضاءات جامعة باجي مختار – عنابة وتثمينها بشكل أفضل.','A digital initiative to better discover and enhance the spaces of Badji Mokhtar – Annaba University.'],
  'Au service d’un campus mieux organisé.':['في خدمة حرم جامعي أكثر تنظيماً.','Towards a better-organized campus.']
 });
 // Rebuild reverse indexes after adding the extended dictionary.
 Object.entries(D).forEach(([fr,values])=>{
   if(Array.isArray(values)){ reverse.ar.set(values[0],fr); reverse.en.set(values[1],fr); }
 });
 const lang=()=>{
   const fromUrl=new URLSearchParams(location.search).get('lang');
   const saved=localStorage.getItem('ubma_language');
   return ['fr','ar','en'].includes(fromUrl)?fromUrl:(['fr','ar','en'].includes(saved)?saved:'fr');
 };
 function sourceText(node){
   if(!originalText.has(node)) originalText.set(node,node.nodeValue);
   return originalText.get(node);
 }
 function translateText(node,l){
   const source=sourceText(node);
   if(!source || !source.trim()) return;
   const trimmed=source.trim();
   let translated=source;
   if(l==='fr') translated=source;
   else {
     const idx=l==='ar'?0:1;
     let key=trimmed;
     if(!D[key]) key=reverse[l].get(trimmed)||trimmed;
     if(D[key]) translated=source.replace(trimmed,D[key][idx]);
     // Translate only complete, known interface strings. Never rewrite arbitrary
     // text or values originating from the database/user (names, descriptions,
     // room codes, notes, inventory labels, etc.). Add missing UI phrases to D.
   }
   if(node.nodeValue!==translated) node.nodeValue=translated;
 }
 function translate(root,l){
   if(!root) return;
   const walker=document.createTreeWalker(root,NodeFilter.SHOW_TEXT);
   const nodes=[]; while(walker.nextNode()) nodes.push(walker.currentNode);
   nodes.forEach(node=>{
     const parent=node.parentElement;
     if(!parent || skipTags.has(parent.tagName) || parent.closest('#ubma-language-switcher,[contenteditable="true"],[data-no-translate],[translate="no"]')) return;
     translateText(node,l);
   });
   const elements=root.querySelectorAll ? root.querySelectorAll('input[placeholder],textarea[placeholder],select[aria-label],input[aria-label],button[title],[aria-label],[title],[alt],input[type=submit][value],button[value],option[title]') : [];
   elements.forEach(el=>{
     if(el.closest('#ubma-language-switcher,[data-no-translate],[translate="no"]')) return;
     ['placeholder','title','aria-label','alt','value'].forEach(attr=>{
       if(!el.hasAttribute(attr)) return;
       let values=originalAttrs.get(el); if(!values){values={};originalAttrs.set(el,values);}
       if(!(attr in values)) values[attr]=el.getAttribute(attr);
       const original=values[attr];
       if(l==='fr'){el.setAttribute(attr,original);return;}
       const idx=l==='ar'?0:1;
       const key=D[original]?original:(reverse[l].get(original)||original);
       if(D[key]) el.setAttribute(attr,D[key][idx]);
     });
   });
 }
 function apply(l){
   if(!['fr','ar','en'].includes(l)) l='fr';
   localStorage.setItem('ubma_language',l);
   document.documentElement.lang=l;
   document.documentElement.dir=l==='ar'?'rtl':'ltr';
   document.body.classList.toggle('ubma-rtl',l==='ar');
   translate(document.body,l);
   if(document.title){ const titleKey=document.title.trim(); const titleEntry=D[titleKey] || (l!=='fr' ? reverse[l].get(titleKey) : null); if(l==='fr') document.title=titleKey; else if(titleEntry && D[titleEntry]) document.title=D[titleEntry][l==='ar'?0:1]; }
   let box=document.getElementById('ubma-language-switcher');
   if(!box){
     box=document.createElement('div'); box.id='ubma-language-switcher'; box.className='ubma-language-switcher';
     box.innerHTML='<span class="ubma-language-icon" aria-hidden="true">🌐</span><select id="ubma-language-select" aria-label="Change language" title="Change language"><option value="fr">Français</option><option value="ar">العربية</option><option value="en">English</option></select>';
     document.body.appendChild(box);
     box.querySelector('select').addEventListener('change',e=>{
       const u=new URL(location.href); u.searchParams.set('lang',e.target.value); location.href=u.toString();
     });
   }
   box.querySelector('select').value=l;
   box.classList.toggle('is-rtl',l==='ar');
 }
 document.addEventListener('DOMContentLoaded',()=>{
   apply(lang());
   const observer=new MutationObserver(records=>records.forEach(record=>record.addedNodes.forEach(node=>{
     if(node.nodeType===Node.ELEMENT_NODE) translate(node,lang());
     else if(node.nodeType===Node.TEXT_NODE && node.parentElement && !node.parentElement.closest('#ubma-language-switcher')) translateText(node,lang());
   })));
   observer.observe(document.body,{childList:true,subtree:true});
 });
})();
