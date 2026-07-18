# رفع نظام "توريد" على Render مجانًا (مع البيانات)

النظام مجهّز للنشر عبر Docker على [Render](https://render.com) مع قاعدة PostgreSQL مجانية من [Neon](https://neon.tech).
البيانات الحالية (المستخدم، المنتجات، الموردين، التجار، فواتير الشراء/البيع، الدفعات، الخزنة) تُنشأ تلقائيًا عند أول نشر عبر الـ Seeder.

## نظرة سريعة على الملفات المضافة
- `Dockerfile` — يبني الواجهة (Vite) ثم يشغّل PHP 8.3 + Apache.
- `docker/entrypoint.sh` — يضبط المنفذ، يعمل migrate، ويزرع البيانات إذا كانت القاعدة فارغة.
- `render.yaml` — إعداد خدمة Render جاهز (Blueprint).
- `.dockerignore` — يستبعد الملفات غير اللازمة من صورة Docker.

---

## الخطوة 1: أنشئ قاعدة Postgres مجانية على Neon
1. سجّل على [neon.tech](https://neon.tech) (مجاني، بدون بطاقة).
2. أنشئ Project جديد، واختر منطقة قريبة (مثلاً Frankfurt).
3. من صفحة **Connection Details** انسخ:
   - `Host` (مثال: `ep-cool-name-123.eu-central-1.aws.neon.tech`)
   - `Database` (عادة `neondb`)
   - `User`
   - `Password`
   - المنفذ `5432`

> بديل: تقدر تستخدم Render Postgres المجاني، لكنه يُحذف بعد 90 يومًا. Neon دائم.

## الخطوة 2: ارفع الكود على GitHub
```bash
git remote add origin https://github.com/<username>/tawred.git
git push -u origin main
```
(تم عمل commit محلي جاهز بالفعل.)

## الخطوة 3: أنشئ الخدمة على Render
1. سجّل على [render.com](https://render.com) بحساب GitHub.
2. **New +** ثم **Blueprint**، واختر الريبو — سيقرأ Render ملف `render.yaml` تلقائيًا.
3. في متغيرات البيئة (Environment) املأ بيانات Neon:
   - `DB_HOST` = Host من Neon
   - `DB_DATABASE` = اسم القاعدة
   - `DB_USERNAME` = المستخدم
   - `DB_PASSWORD` = كلمة المرور
   - (`DB_PORT` و`DB_SSLMODE` و`APP_KEY` مضبوطة مسبقًا)
4. اضغط **Apply / Create** وانتظر انتهاء البناء (5–10 دقائق أول مرة).

## الخطوة 4: افتح النظام
سيعطيك Render رابطًا مثل: `https://tawred-erp.onrender.com`

**بيانات الدخول:**
- البريد: `admin@tawred.test`
- كلمة المرور: `password`

> غيّر كلمة مرور المدير بعد أول دخول.

---

## ملاحظات مهمة
- **النوم بعد الخمول:** الخطة المجانية في Render تُنيم الموقع بعد 15 دقيقة خمول، ويستيقظ خلال ~30 ثانية عند أول زيارة. البيانات لا تُفقد (محفوظة في Neon).
- **البيانات دائمة:** لأن القاعدة على Neon منفصلة عن الحاوية، تبقى البيانات محفوظة عبر كل عمليات إعادة النشر.
- **إعادة الزرع:** الزرع يحدث فقط عندما تكون القاعدة فارغة (لا يكرر البيانات في كل نشر).

## نقل بيانات إضافية أدخلتها محليًا (اختياري)
لو أضفت بيانات محلية بعد التشغيل وتريد نقلها كما هي إلى Neon:
```bash
# على جهازك، بعد ضبط .env على قاعدة Neon مؤقتًا:
php artisan migrate:fresh --seed   # يعيد بناء نفس البيانات الأساسية
```
أو استخدم أداة مثل `pgloader` لنقل من SQLite إلى Postgres إن رغبت في نقل السجلات الفعلية.
