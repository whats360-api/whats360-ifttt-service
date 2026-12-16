# حزمة النشر — طبقة IFTTT على whats360.live

## ١) الملفات اللي بتترفع (بالظبط)

كلها تحت مجلد واحد جديد على الموقع: `/ifttt/`

```
public_html/
└── ifttt/
    ├── index.php              ← نسخة من public/index.php
    ├── .htaccess              ← ٣ سطور (تحت)
    ├── config.php             ← نسخة من config.example.php متملّية (مش في الريبو)
    └── src/
        ├── bootstrap.php
        ├── AuthAdapter.php
        ├── Accounts.php
        ├── OAuth.php
        ├── Ifttt.php
        ├── Events.php
        ├── ServiceApi.php
        └── Views.php
```

الحجم الكلي: ~70 كيلوبايت. مفيش مكتبات خارجية، مفيش Composer.

**قاعدة البيانات:** شغّل `db/schema.mysql.sql` مرة واحدة (بيعمل ٣ جداول: `ifttt_accounts`, `ifttt_events`, `ifttt_oauth_codes`).

**config.php** لازم يتملّى فيه:
- `service_key` — الـIFTTT-Service-Key من تاب Details في لوحة IFTTT
- `client_id` / `client_secret` — `whats360-ifttt` + السر من الـvault
- `db` — بيانات قاعدة البيانات
- `enc_key` — ٣٢ بايت base64، بيتولّد مرة واحدة وبعدها ممنوع يتغيّر

## ٢) الراوتر — أصغر تغيير ممكن

الموقع الحالي **مش هيتلمس**. الراوتر بتاعه شغال على المسارات القديمة، وإحنا بنضيف مجلد مستقل بملف `.htaccess` جوّاه:

```apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteRule ^ index.php [QSA,L]
```

ولو السيرفر Apache وبيشيل هيدر `Authorization` (شائع في PHP-FPM)، ضيف سطر واحد كمان:

```apache
CGIPassAuth On
```

**لو nginx** بدل .htaccess:
```nginx
location /ifttt/ {
    try_files $uri /ifttt/index.php?$query_string;
}
```

كده أصغر تغيير على الموقع = **إضافة مجلد + ٣ سطور**. مفيش تعديل في أي ملف موجود.

## ٣) التجرية قبل اللمسة النهائية (staging)

٣ اختيارات، من الأسهل للأصعب:

**أ) مسار مخفي على نفس الموقع — الأنسب هنا**
- ارفع نفس الملفات في `/ifttt-staging/` وغيّر في config: `base_path = '/ifttt-staging'` و `public_base = 'https://whats360.live/ifttt-staging'`.
- الموقع الشغال مش بيتأثر خالص.
- **بس** اختبار IFTTT نفسه (endpoint tests) بيتكلم مع الـAPI URL المسجّل في اللوحة، فهو `https://whats360.live`. فلو عايز IFTTT تختبر الـstaging، لازم تغيّر الـAPI URL في تاب API مؤقتًا لـ`https://whats360.live/ifttt-staging` — تعديل إعداد في اللوحة، **مش نشر**، ويرجع بسطر واحد.

**ب) صب-دومين:** `ifttt-staging.whats360.live` → document root `/ifttt-staging/`. نفس الفكرة، وأنضف، بس محتاج DNS + vhost.

**ج) نفق مؤقت (tunnel):** تشغيل الطبقة على جهاز ونفق HTTPS عام، وتحط رابط النفق كـAPI URL مؤقتًا. أسرع تجربة، وأقل أمان (رابط عام مؤقت).

## ٤) بعد النشر — الترتيب

1. `GET https://whats360.live/ifttt/health` → لازم يرجّع `{"status":"ok"}`.
2. في لوحة IFTTT: تاب **API → Endpoint tests** → Run. (محتاج `service_key` و`test_account` مظبوطين).
3. تاب **API → Authentication test** → Run.
4. **Publish → Submit for review** (بموافقة المستخدم، وده اللي بيمنع أي تعديل بعد كده).

## ٥) الـSlugs النهائية اللي الكود متوافق معاها

- Action `send_message`: `phone`, `message_body`
- Query `connected_devices`: `device_name`
- Trigger `new_message` ingredients: `message`, `phone`, `sender_name`, `chat_jid`, `media_url`

الاختبارات: **47/47 نجحت** بعد ضبط الـslugs.
