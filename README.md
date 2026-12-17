# طبقة IFTTT لـ Whats360

> **الخدمة منشورة ومقدَّمة للمراجعة على IFTTT.** الدليل الحي اللي الخدمة نفسها بتقدمه: <https://w360oct.alwaysdata.net/ifttt-staging/docs>
> كل صفحة شرح تحت بتحوّل على القسم بتاعها في الصفحة الحية، فمفيش نسخة مكررة بتتفرّق مع الوقت.

## ١) تعريف الخدمة

| الملف | إيه فيه |
|---|---|
| [`service-definition.json`](service-definition.json) | تعريف الخدمة كامل: الاسم والوصف والتصنيف، والمصادقة (API token)، والمشغّل والاستعلام والإجراء بمكوّناتهم وحقولهم. **من غير أي مفاتيح أو توكنات أو أرقام أو معرّفات حقيقية** — القيم كلها أمثلة. |
| [`service/service-definition.json`](service/service-definition.json) | نفس الملف نسخة تحت `service/` لو حبيت تستخدمه كمان في أتمتة. |

## ٢) صفحات الشرح (عربي + إنجليزي)

| الموضوع | عربي | إنجليزي | القسم في الصفحة الحية |
|---|---|---|---|
| الربط والتهيئة | [`docs/ar/setup.md`](docs/ar/setup.md) | [`docs/en/setup.md`](docs/en/setup.md) | [setup](https://w360oct.alwaysdata.net/ifttt-staging/docs#setup) |
| المشغّل: رسالة واتساب جديدة | [`docs/ar/trigger-new-message.md`](docs/ar/trigger-new-message.md) | [`docs/en/trigger-new-message.md`](docs/en/trigger-new-message.md) | [trigger-new_message](https://w360oct.alwaysdata.net/ifttt-staging/docs#trigger-new_message) |
| الاستعلام: الأجهزة المتصلة | [`docs/ar/query-connected-devices.md`](docs/ar/query-connected-devices.md) | [`docs/en/query-connected-devices.md`](docs/en/query-connected-devices.md) | [query-connected_devices](https://w360oct.alwaysdata.net/ifttt-staging/docs#query-connected_devices) |
| الإجراء: إرسال رسالة | [`docs/ar/action-send-message.md`](docs/ar/action-send-message.md) | [`docs/en/action-send-message.md`](docs/en/action-send-message.md) | [action-send_message](https://w360oct.alwaysdata.net/ifttt-staging/docs#action-send_message) |

## ٣) الكود

كود PHP مستقل بيخلّي Whats360 خدمة على IFTTT: **trigger** (رسالة واتساب واردة/مرسلة) و**action** (ابعت واتساب) و**query** (قائمة الأجهزة)، ببروتوكول IFTTT Service API.

**مفيش أي تعديل على كود Whats360 الحالي** — نقطة الربط الوحيدة ملف واحد (`src/AuthAdapter.php`) بيتقرأ منه مين التاجر وتوكنه.

## الملفات

| الملف | إيه فيه |
|---|---|
| `public/index.php` | الراوتر الوحيد. كل المسارات تحت `base_path` (افتراضي `/ifttt`) |
| `src/bootstrap.php` | الإعدادات، PDO، ردود JSON، قراءة الطلب، تشفير AES-256-GCM |
| `src/AuthAdapter.php` | **نقطة الربط مع Whats360**: التاجر الحالي + توكنه + جهازه |
| `src/Accounts.php` | الحسابات المربوطة + سر الويب هوك + رابط الويب هوك |
| `src/OAuth.php` | سيرفر OAuth2 (code → token) + توكن الاختبار |
| `src/Ifttt.php` | بروتوكول IFTTT: user info / test setup / triggers / actions / queries + خرائط الأخطاء |
| `src/Events.php` | تخزين الأحداث، الـfeed، منع التكرار، الاستبقاء، إشعار Realtime |
| `src/ServiceApi.php` | عميل الـAPI بتاع Whats360 + تحويل الأرقام لـjid |
| `src/Views.php` | صفحة الموافقة (RTL) + صفحة الخطأ |
| `db/schema.mysql.sql` | **جداول جديدة بس** — مفيش أي تعديل على جداول موجودة |
| `tests/run.php` | اختبار قبول كامل (٤٧ فحص) من غير إنترنت ومن غير أي رسالة حقيقية |

## التركيب (٥ خطوات)

1. **قاعدة البيانات:** `mysql -u USER -p DBNAME < db/schema.mysql.sql`
2. **الإعدادات:** انسخ `config.example.php` إلى `config.php` واملأ:
   - `service_id`, `service_key`, `client_id`, `client_secret` من لوحة IFTTT.
   - `db`, `enc_key` (٣٢ بايت base64).
   - `test_account.token` — توكن ثابت بيرجّعه `test/setup`.
3. **الراوتر:** ضيف في راوتر Whats360 سطر واحد قبل أي مسار تاني:
   ```php
   if (str_starts_with($_SERVER['REQUEST_URI'], '/ifttt')) {
       require __DIR__ . '/ifttt/public/index.php';
       exit;
   }
   ```
4. **عدّل `AuthAdapter`** لو أسماء مفاتيح الجلسة أو جدول التوكن مختلف.
5. **في لوحة IFTTT** (`https://ifttt.ai/services/whats360/api/authentication`):
   - Authentication: «My API authenticates users with an API token» — custom HTTP header، والصيغة: `Authorization: Bearer {token}`
   - Client ID / secret = نفس اللي في `config.php`
   - Authorization URL: `https://whats360.live/ifttt/authorize`
   - Token URL: `https://whats360.live/ifttt/token`
   - Redirect URL (ثابت من عندهم): `https://ifttt.com/channels/whats360/authorize`

## المسارات

| المسار | الغرض |
|---|---|
| `GET /ifttt/authorize` | صفحة الموافقة (بتذكر IFTTT صريح + بتعرض رابط الويب هوك) |
| `POST /ifttt/token` | OAuth2 token exchange (غير مستخدم في وضع API token) |
| `GET /ifttt/v1/user/info` | بيانات المستخدم لـIFTTT |
| `POST /ifttt/v1/test/setup` | إعداد أداة الاختبار (بيزرع ٣ أحداث للحساب التجريبي) |
| `POST /ifttt/v1/triggers/new_message` | feed الرسائل الواردة |
| `POST /ifttt/v1/triggers/message_sent` | feed الرسائل المرسلة |
| `POST /ifttt/v1/actions/send_message` | إرسال واتساب |
| `POST /ifttt/v1/queries/list_devices` | قائمة الأجهزة |
| `POST /ifttt/hook/{account}/{secret}` | مستقبل الويب هوك الصادر من Whats360 |
| `GET /ifttt/health` | فحص حياة |

## الاحتكاك الوحيد على التاجر

كل تاجر لازم يعمل **ويب هوك صادر** مرة واحدة في لوحة Whats360 (`/user/webhooks`) ويلزق رابط حسابه.
الرابط بيتعرض له في **صفحة الموافقة نفسها** بزر نسخ، قبل ما يكمّل — مش في إيميل ولا خطوة منفصلة.

## حدود معروفة

- الـfeed بيعتمد على الويب هوك. لو التاجر ماعملوش، الـtrigger بيرجّع فاضي (الـaction شغال عادي).
- مفيش API عند Whats360 بيرجّع سجل رسائل، فمفيش طريقة تانية نبني بيها الـfeed من غير الويب هوك.
- الاستبقاء ٣٠ يوم (`events_retention_days`).
- التوكن بيتخزن مشفّر (AES-256-GCM) ومش بيظهر في أي رد ولا لوج.

## الاختبار

```bash
php tests/run.php $(which php)
```

بيشغّل سيرفرين محليين (الطبقة + بديل وهمي لـAPI بتاع Whats360) وينفّذ السيناريو كامل:
API token → user info → test setup → webhook → trigger → action → query.
**٤٧ فحص، كلهم ناجحين، ومفيش أي رسالة واتساب حقيقية بتتبعت.**

## Known issue: IFTTT's authentication test in API-token mode

The IFTTT dashboard's **Authentication test** for a service on the "My API authenticates users with an API token"
option sends `Authorization: Bearer ` with an **empty** token to `/ifttt/v1/user/info` and then reports
"Authentication tests failed". It does not use the token returned by `test/setup`, and it still sends an empty
token after the service has been connected with a working token from the dashboard.

Our API is correct here: an empty or unknown token gets `401`, and a real Whats360 API token gets `200`
(verified against the live host). Do not "fix" this by accepting unauthenticated requests. The **Endpoint tests**
pass (1524 assertions, 0 failures), and they are the check that exercises our protocol.
