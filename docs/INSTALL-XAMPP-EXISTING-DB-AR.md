# دليل التثبيت والتحديث على XAMPP — قاعدة بيانات موجودة

هذا الدليل مخصص لحالة وجود قاعدة `ubma_smart_rooms` مسبقاً. لا تستعمل تعليمات التثبيت الأولي على قاعدة مستخدمة.

## قبل البدء

1. أوقف أي تعديل على المشروع أثناء التحديث.
2. من phpMyAdmin اختر `ubma_smart_rooms` ثم **Exporter** → **Personnalisée** أو **Rapide** → SQL، واحفظ النسخة الاحتياطية في مكان خارج `htdocs`.
3. تحقق أن ملف SQL الذي تم تنزيله غير فارغ.
4. احتفظ بنسخة كاملة من مجلد المشروع القديم.
5. لا تحذف قاعدة البيانات ولا تستورد `schema.sql` أو `demo_data.sql` أو `demo_accounts.sql` فوق قاعدة حقيقية.

## الخطوة 1 — فحص القراءة فقط

1. افتح `http://localhost/phpmyadmin/`.
2. اختر قاعدة `ubma_smart_rooms` من القائمة اليسرى.
3. افتح تبويب **SQL**.
4. افتح الملف `database/preflight_cdc_r13_v2.sql` وانسخ محتواه إلى محرر SQL.
5. اضغط **Exécuter**.
6. راجع مجموعات النتائج الثلاث: الجداول المطلوبة، الأعمدة المطلوبة، وأعداد المستخدمين والقاعات والحجوزات والتذاكر.

هذا الملف للقراءة فقط ولا يغير البيانات. إذا ظهر جدول أساسي `MISSING` أو عمود أساسي مفقود (خصوصاً `rooms.capacity_nominal`, `rooms.capacity_max`, `reservations.start_at`, `reservations.end_at`, `reservations.priority_rank`) فتوقف وأرسل النتائج للمراجعة؛ لا تنفذ الترقية قبل حل الاختلاف.

## الخطوة 2 — تطبيق Migration R13 V2

نفّذ هذه الخطوة فقط بعد نجاح الفحص والاحتفاظ بالنسخة الاحتياطية:

1. اختر قاعدة `ubma_smart_rooms`.
2. افتح **Importer**.
3. اختر `database/upgrade_cdc_r13_v2_safe.sql` من نسخة المشروع الجديدة.
4. تأكد أن قاعدة البيانات المحددة هي `ubma_smart_rooms`.
5. اضغط **Exécuter**.
6. لا تغلق الصفحة حتى تظهر نتيجة التنفيذ. إذا ظهر أي خطأ SQL، لا تعاود تشغيل الملف مراراً؛ احفظ نص الخطأ وأرسل لقطة شاشة.

الترقية تضيف أعمدة وجداول مساندة، ولا تحذف الجداول أو السجلات. ومع ذلك، أوامر DDL في MySQL قد تُنفّذ جزئياً قبل حدوث خطأ؛ لذلك النسخة الاحتياطية ضرورية. تم جعل إضافة حقول الصيانة مستقلة حتى يمكن إصلاح حالة الترقية الجزئية. كما لا تعيد الترقية كتابة `priority_rank` التاريخي للحجوزات.

## الخطوة 3 — التحقق بعد الترقية

في تبويب SQL نفّذ:

```sql
SELECT TABLE_NAME, COLUMN_NAME
FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA = 'ubma_smart_rooms'
  AND ( (TABLE_NAME='users' AND COLUMN_NAME IN ('ats_function','faculty_id','department_id'))
     OR (TABLE_NAME='departments' AND COLUMN_NAME='faculty_id')
     OR (TABLE_NAME='rooms' AND COLUMN_NAME='capacity_exam')
     OR (TABLE_NAME='reservations' AND COLUMN_NAME='actual_usage')
     OR (TABLE_NAME='maintenance_tickets' AND COLUMN_NAME IN ('due_at','escalation_level','is_blocking','assigned_to','inventory_item_id')) )
ORDER BY TABLE_NAME, COLUMN_NAME;

SELECT TABLE_NAME
FROM INFORMATION_SCHEMA.TABLES
WHERE TABLE_SCHEMA='ubma_smart_rooms'
  AND TABLE_NAME IN ('academic_semesters','room_assignments','room_assignment_slots',
    'inventory_items','inventory_movements','university_calendar_events','building_opening_hours')
ORDER BY TABLE_NAME;

SELECT COUNT(*) AS users_count FROM users;
SELECT COUNT(*) AS rooms_count FROM rooms;
SELECT COUNT(*) AS reservations_count FROM reservations;
```

قارن أعداد المستخدمين والقاعات والحجوزات مع نتائج ما قبل الترقية. يجب ألا تنقص بسبب هذه الترقية.

## الخطوة 4 — تثبيت ملفات التطبيق

1. فك ضغط `UBMA-Smart-Rooms-R13-V2-DELIVERY.zip`.
2. ضع مجلد `UBMA-Smart-Rooms` داخل `C:\xampp\htdocs\` باسم `UBMA-Smart-Rooms-R13` (أو اسم آخر، مع استخدام المسار نفسه في المتصفح).
3. لا تمسح المجلد القديم حتى تنجح اختبارات النسخة الجديدة.
4. افتح `config/database.php` وتحقق من متغيرات الاتصال. الافتراضي هو:
   - Host: `127.0.0.1`
   - Database: `ubma_smart_rooms`
   - User: `root`
   - Password: فارغ (إعداد XAMPP الافتراضي فقط).
5. إذا كان MySQL لديك بكلمة مرور، اضبط متغير البيئة `DB_PASS` أو عدّل إعداد الاتصال محلياً ولا ترفع كلمة المرور إلى GitHub.
6. شغّل Apache وMySQL من XAMPP.
7. افتح `http://localhost/UBMA-Smart-Rooms-R13/web/`.

## الخطوة 5 — ربط الحسابات بالأدوار

بعد الترقية، راجع `docs/ACTOR-SETUP.md`. لا تنفذ UPDATE الأمثلة قبل تحديد IDs الحقيقية. افحص الحسابات أولاً:

```sql
SELECT id, full_name, role, department_id, faculty_id, ats_function, is_active
FROM users ORDER BY id;
```

عيّن لكل موظف A3 وظيفته الحقيقية (room_manager أو maintenance_manager أو maintenance_agent)، ولكل N1 قسمه، ولكل N2 كليته. لا تستعمل بيانات Demo على قاعدة فعلية.

## الخطوة 6 — الفحوصات

من مجلد المشروع، افتح CMD ونفذ:

```bat
C:\xampp\php\php.exe -l config\auth.php
C:\xampp\php\php.exe tests\static_r13_v2.php
```

بعد تفعيل امتداد PDO MySQL في PHP وربط قاعدة البيانات الصحيحة، يمكن تنفيذ:

```bat
C:\xampp\php\php.exe tests\run.php
```

نفّذ اختبارات التكامل فقط على نسخة اختبار/نسخة احتياطية مستنسخة، لأن مجموعة الاختبارات تنشئ وتحذف سجلات اختبار `TEST-R13-*`.

## تنبيه حول المطابقة

وجود الجداول أو الصفحات لا يعني اكتمال كل متطلبات CDC. راجع `docs/CDC-R13-V2-COMPLIANCE-MATRIX.md` و`docs/R13-CDC-COVERAGE-AUDIT.md`. ما زالت عناصر موثقة كـ PARTIEL أو À FAIRE أو À TESTER، ومنها AP-01/AP-04، الإشغال الفعلي المتكامل مع R2، بعض التقارير ولوحات القيادة، وإثبات SMTP/السيناريو النهائي. لا تقدمها للجنة على أنها مكتملة قبل تنفيذ اختبارات القبول.

## استكشاف الأخطاء

- `could not find driver`: فعّل `extension=pdo_mysql` في `C:\xampp\php\php.ini` ثم أعد تشغيل Apache.
- `Unknown column` أو `Cannot add foreign key`: توقف، احتفظ بنص الخطأ ونتيجة preflight؛ لا تحذف الجدول ولا تعِد استيراد schema.
- `Access denied`: تحقق من بيانات اتصال MySQL في `config/database.php`.
- صفحة بيضاء: افحص `C:\xampp\php\logs\php_error_log` أو سجل Apache في لوحة XAMPP.
