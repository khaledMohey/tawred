# توريد — ERP للموردين والمخزون

نظام ويب عربي (RTL) لإدارة المشتريات والدفعات والمخزون والمبيعات بنظام **FIFO**، مع الخزنة وأرصدة الموردين والتجار والتقارير.

## التقنيات

- Laravel 13 + Inertia.js + React + TypeScript
- Tailwind CSS
- قاعدة البيانات: **SQLite** للتطوير المحلي افتراضيًا (جاهزة للتشغيل)
- دعم **PostgreSQL** عبر تعديل `.env`

## التشغيل السريع

### المتطلبات
- PHP 8.2+ مع امتدادات: `pdo_sqlite` أو `pdo_pgsql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`
- Composer
- Node.js 18+

### التثبيت

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

ثم افتح: `http://127.0.0.1:8000`

### بيانات الدخول التجريبية

- البريد: `admin@tawred.test`
- كلمة المرور: `password`

للتطوير مع Vite:

```bash
npm run dev
```

## PostgreSQL

عدّل `.env`:

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=tawred
DB_USERNAME=postgres
DB_PASSWORD=your_password
```

ثم:

```bash
php artisan migrate:fresh --seed
```

## الوحدات الرئيسية

| الوحدة | الوظيفة |
|--------|---------|
| المنتجات | بيانات الأصناف والحد الأدنى للمخزون |
| المشتريات | فاتورة شراء متعددة البنود؛ كل بند ينشئ **دفعة** بسعر شراء وسعر بيع |
| المخزن | كروت إجمالي: كمية / قيمة شراء / قيمة بيع / ربح متوقع + تفاصيل الدفعات |
| المبيعات | بيع FIFO من أقدم دفعة وسعر بيع الدفعة |
| الموردون / التجار | كشوف حساب وسندات صرف/قبض ودفع جزئي وآجل |
| الخزنة | رصيد وحركة قبض/صرف مرتبطة بالمستندات |
| التقارير | مخزون، مشتريات، مبيعات وأرباح، أرصدة، خزنة + CSV وطباعة |

## قواعد العمل المهمة

1. المستند: **مسودة → مُرحّل → ملغى (بعكس الحركة)**
2. لا تعديل مباشر لمستند مُرحّل
3. البيع يخصم من أقدم الدفعات (`batch_date` ثم `id`) مع قفل صفوف
4. الدفع: كامل / جزئي / آجل (مع تاريخ استحقاق)
5. رصيد المورد = افتتاحي + مشتريات مرحّلة − مدفوعات
6. رصيد التاجر = افتتاحي + مبيعات مرحّلة − مقبوضات

## الاختبارات

```bash
php artisan test
```

## هيكل الدومين

```
app/Domain/
  Inventory/Services/FifoAllocator.php
  Purchases/Services/PurchaseService.php
  Sales/Services/SaleService.php
  Finance/Services/PartyPaymentService.php
  Shared/Services/CashboxService.php
  Shared/Services/DocumentNumberGenerator.php
```
