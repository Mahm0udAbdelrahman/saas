# نظام إدارة السناتر

نظام SaaS لإدارة سناتر الدروس الخصوصية والمدرسين: الطلاب، والمجموعات، وفريق العمل، والصلاحيات.
وجاي بعد كده: الحضور بالـ QR، والاشتراكات والتحصيل، ورسايل واتساب لأولياء الأمور.

المشروع **مشروع Laravel واحد**، والواجهة React جواه:

| الجزء | المكان | التقنية |
|---|---|---|
| الـ API | `app/`، و`routes/api.php`، و`routes/tenant.php` | Laravel 13، و[stancl/tenancy](https://tenancyforlaravel.com) (قاعدة بيانات لكل سنتر)، وSanctum |
| الواجهة | `resources/js/` | React 19، وTypeScript، وReact Query، والواجهة عربي (RTL) |

Laravel بيعرض صفحة واحدة (`resources/views/app.blade.php`)، وReact Router بيتولّى الصفحات اللي جواها. كل اللي بيبدأ بـ `/api` هو الـ API.

## الـ Multi-tenancy

- **قاعدة البيانات المركزية:** فيها جدول `tenants` بس، يعني قايمة السناتر.
- **قاعدة بيانات لكل سنتر** (`tenant_<slug>`): فيها الطلاب، والمجموعات، وفريق العمل، وتوكنات الدخول.
- كل طلب للـ API بيبعت كود السنتر في الهيدر `X-Tenant: <slug>`، وLaravel بيبدّل قاعدة البيانات على أساسه. **مش مسموح** تحديد السنتر من الـ query string.
- التسجيل (`POST /api/centers`) بيعمل السنتر، وينشئ قاعدة بياناته ويعمل لها migrate، ويعمل حساب صاحب السنتر.
- الـ Migrations الخاصة بالسناتر موجودة في `database/migrations/tenant/`. عشان تشغلها على كل السناتر: `php artisan tenants:migrate`.

## الصلاحيات

| | صاحب السنتر | مساعد | مدرس |
|---|---|---|---|
| يشوف الطلاب والمجموعات | الكل | الكل | مجموعاته وطلابها بس |
| يسجل طلاب ويضيفهم للمجموعات | ✓ | ✓ | |
| يعمل مجموعات ويحذف طلاب | ✓ | | |
| يدير فريق العمل | ✓ | | |

## التشغيل محليًا

```bash
composer install
npm install
cp .env.example .env && php artisan key:generate
php artisan migrate:fresh --seed   # بيعمل سنتر تجريبي اسمه "demo"
```

بعد كده شغّل الأمرين دول، كل واحد في ترمينال لوحده، وافتح http://localhost:8000:

```bash
php artisan serve
npm run dev
```

**بيانات الدخول التجريبية:** كود السنتر `demo`، وكلمة السر `password`، ورقم الموبايل حسب الحساب:
- `01000000000` صاحب السنتر
- `01100000000` مدرس
- `01200000000` مساعد

## الاختبارات

```bash
php artisan test
```

الاختبارات بتغطي التسجيل، والدخول، والصلاحيات، والأهم: **إن مفيش سنتر يقدر يشوف بيانات سنتر تاني، ولا يستخدم توكن سنتر تاني**.

## للإنتاج (Production)

- استخدم MySQL أو PostgreSQL، ومستخدم قاعدة البيانات لازم يكون عنده صلاحية `CREATE DATABASE`.
- شغّل Redis، وفعّل `CacheTenancyBootstrapper` في `config/tenancy.php`، وخلّي `shouldBeQueued(true)` في `TenancyServiceProvider` عشان إنشاء السناتر يتم في الخلفية.
