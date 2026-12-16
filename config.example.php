<?php
/**
 * إعدادات طبقة IFTTT لـ Whats360.
 * انسخ الملف ده إلى config.php في نفس المجلد، واملأ القيم.
 * ملف config.php ممنوع يدخل الريبو.
 */
return [
    // ===== هوية الخدمة عند IFTTT (من لوحة ifttt.ai/services/new) =====
    'service_id'    => 'whats360',            // الـslug بتاع الخدمة
    'service_key'   => '',                    // IFTTT-Service-Key من تاب Details
    'client_id'     => '',                    // IFTTT client id
    'client_secret' => '',                    // IFTTT client secret

    // ===== عنوان الطبقة نفسها =====
    // المسار الأساسي اللي هيتركب عليه الـroutes (بدون / في الآخر)
    'base_path'     => '/ifttt',
    // العنوان الكامل اللي IFTTT هيشوفه — لازم HTTPS
    'public_base'   => 'https://whats360.live/ifttt',

    // ===== قاعدة البيانات =====
    // الإنتاج: mysql. الاختبار المحلي: sqlite.
    'db_driver' => 'mysql',
    'db' => [
        'dsn'  => 'mysql:host=localhost;dbname=DBNAME;charset=utf8mb4',
        'user' => 'DBUSER',
        'pass' => 'DBPASS',
    ],
    // 'db' => ['dsn' => 'sqlite:/tmp/ifttt-w360.sqlite', 'user' => null, 'pass' => null],

    // مفتاح تشفير توكن Whats360 المخزّن (32 بايت base64). ولّده مرة واحدة ومتغيّرهوش بعد كده.
    'enc_key' => '',

    // ===== الخدمة اللي بنكلّمها =====
    'service_api_base' => 'https://whats360.live',
    'service_login_url' => 'https://whats360.live/user/login',
    'service_dashboard_url' => 'https://whats360.live/user',
    'service_webhooks_url' => 'https://whats360.live/user/webhooks',

    // ===== حساب الاختبار =====
    // الحساب اللي IFTTT بيستخدمه في أداة الـendpoint tests.
    // بيتزرع له 3 أحداث تلقائياً لو مفيش، لأن الاختبار بيرفض أقل من 3.
    'test_account' => [
        'account_id'  => 'test-account',
        'instance_id' => 'test-device',
        'token'       => '',   // IFTTT access token للـtest account (قيمة عشوائية ثابتة)
        'api_token'   => '',
        'name'        => 'Whats360 Test',
    ],

    // استبقاء الأحداث بالأيام
    'events_retention_days' => 30,

    // هل نبعت إشعار Realtime لـIFTTT بعد كل حدث (مستحسن، بيخلي الأبلت يشتغل فوراً)
    'realtime_notify' => true,
];
