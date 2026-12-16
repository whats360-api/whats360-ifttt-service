<?php
declare(strict_types=1);

/**
 * الـfront controller الوحيد لطبقة IFTTT.
 *
 * المسارات (كلها تحت base_path، افتراضياً /ifttt):
 *   GET  /authorize                    صفحة الموافقة
 *   POST /authorize                    قرار الموافقة → code → ifttt.com/channels/{service}/authorize
 *   POST /token                        OAuth2 token exchange
 *   GET  /v1/user/info                 بيانات المستخدم لـIFTTT
 *   POST /v1/test/setup                إعداد أداة الاختبار
 *   POST /v1/triggers/{slug}           feed الأحداث
 *   POST /v1/actions/{slug}            إرسال واتساب
 *   POST /v1/queries/{slug}            قائمة الأجهزة
 *   POST /hook/{account}/{secret}      مستقبل الويب هوك من Whats360
 *   GET  /health                       فحص حياة بدون أي بيانات
 */

// يدعم الترتيبين: public/ + src/ فوق، أو مجلد مستقل فيه index.php و src/
$__src = is_dir(__DIR__ . '/src') ? __DIR__ . '/src' : dirname(__DIR__) . '/src';
require $__src . '/bootstrap.php';
require $__src . '/Accounts.php';
require $__src . '/AuthAdapter.php';
require $__src . '/Events.php';
require $__src . '/Ifttt.php';
require $__src . '/OAuth.php';
require $__src . '/ServiceApi.php';
require $__src . '/Views.php';

use W360\Ifttt\Accounts;
use W360\Ifttt\AuthAdapter;
use W360\Ifttt\Config;
use W360\Ifttt\Events;
use W360\Ifttt\Ifttt;
use W360\Ifttt\OAuth;
use W360\Ifttt\Out;
use W360\Ifttt\Req;
use W360\Ifttt\ServiceApi;
use W360\Ifttt\Views;

$configFile = getenv('W360_IFTTT_CONFIG') ?: (is_file(__DIR__ . '/config.php') ? __DIR__ . '/config.php' : __DIR__ . '/../config.php');
Config::load($configFile);

// HTTPS بس: توكن الـAPI بيمر في جسم الطلب، فممنوع يعدي على اتصال غير مشفّر.
$httpsOn = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
$hostNow = (string) ($_SERVER['HTTP_HOST'] ?? '');
if (!$httpsOn && $hostNow !== '' && !preg_match('/^(localhost|127\.0\.0\.1)/i', $hostNow)) {
    Out::redirect('https://' . $hostNow . (string) ($_SERVER['REQUEST_URI'] ?? '/'));
    return;
}

$base = rtrim((string) Config::get('base_path', '/ifttt'), '/');
$path = Req::path();

// شيل الـbase path من أول المسار
if ($base !== '' && str_starts_with($path, $base)) {
    $path = substr($path, strlen($base)) ?: '/';
}
// IFTTT بيضيف /ifttt/v1/... على الـAPI URL، فلو الـbase_path مش من غير /ifttt
// بنشيل البادئة الزيادة عشان المسارات تتطابق.
if (str_starts_with($path, '/ifttt/') || $path === '/ifttt') {
    $path = substr($path, strlen('/ifttt')) ?: '/';
}
$path = rtrim($path, '/') ?: '/';
$method = Req::method();

try {
    // ===== health =====
    if ($path === '/health' && $method === 'GET') {
        Out::json(['status' => 'ok']);
        return;
    }

    // GET /docs — الدليل الحي اللي الخدمة نفسها بتقدمه (عربي + إنجليزي)
    if (($path === '/docs' || $path === '/docs/') && $method === 'GET') {
        Out::html(Views::docs(), 200);
        return;
    }

    // GET /v1/status — بيتأكد إن الخدمة عايشة (IFTTT Protocol)
    if ($path === '/v1/status' && $method === 'GET') {
        Ifttt::status();
        return;
    }

    // ===== OAuth: authorize =====
    if ($path === '/authorize') {
        $params = [
            'client_id'     => (string) Req::query('client_id', ''),
            'response_type' => (string) Req::query('response_type', 'code'),
            'scope'         => (string) Req::query('scope', 'ifttt'),
            'state'         => (string) Req::query('state', ''),
            'redirect_uri'  => (string) Req::query('redirect_uri', ''),
        ];

        if (!hash_equals((string) Config::get('client_id', ''), $params['client_id'])) {
            Out::html(Views::error('client_id غير معروف.'), 400);
            return;
        }

        $here = (string) Config::get('public_base', '') . '/authorize?' . http_build_query($params);

        $merchant = AuthAdapter::currentMerchant();
        if ($merchant === null) {
            // مش داخل: صفحة دخول الخدمة نفسها — التاجر بيلزق توكن الـAPI بتاعه،
            // وبنحققه عند Whats360 قبل ما نحفظه في الـsession بتاعتنا.
            if ($method === 'POST') {
                $who = AuthAdapter::loginWithToken((string) ($_POST['api_token'] ?? ''));
                if ($who === null) {
                    Out::html(Views::login($here, $params, 'التوكن مش صحيح. هاته من لوحة Whats360 ← المطورين (API) وحاول تاني.'), 401);
                    return;
                }
                Out::redirect($here);
                return;
            }
            Out::html(Views::login($here, $params), 200);
            return;
        }

        $serviceId = (string) Config::get('service_id', 'whats360');
        $returnTo  = 'https://ifttt.com/channels/' . rawurlencode($serviceId) . '/authorize';

        if ($method === 'POST') {
            $decision = (string) ($_POST['decision'] ?? '');
            if ($decision !== 'allow') {
                Out::redirect($returnTo . '?error=access_denied');
                return;
            }
            Accounts::upsert(
                $merchant['account_id'],
                $merchant['instance_id'],
                $merchant['api_token'],
                $merchant['name']
            );
            $code = OAuth::issueCode($merchant['account_id'], $params['state'] ?: null, $params['redirect_uri'] ?: null);
            $q = ['code' => $code];
            if ($params['state'] !== '') {
                $q['state'] = $params['state'];
            }
            Out::redirect($returnTo . '?' . http_build_query($q));
            return;
        }

        $actionUrl = (string) Config::get('public_base', '') . '/authorize?' . http_build_query($params);
        Out::html(Views::authorize($merchant, $actionUrl, Accounts::webhookUrl($merchant['account_id']), $params));
        return;
    }

    // ===== OAuth: token =====
    if ($path === '/token' && $method === 'POST') {
        $in = Req::body();
        $clientId     = (string) ($in['client_id'] ?? '');
        $clientSecret = (string) ($in['client_secret'] ?? '');
        $grantType    = (string) ($in['grant_type'] ?? '');

        if (!hash_equals((string) Config::get('client_id', ''), $clientId)
            || !hash_equals((string) Config::get('client_secret', ''), $clientSecret)) {
            Out::json(['error' => 'invalid_client'], 401);
            return;
        }
        if ($grantType !== 'authorization_code') {
            Out::json(['error' => 'unsupported_grant_type'], 400);
            return;
        }
        $res = OAuth::exchangeCode((string) ($in['code'] ?? ''));
        if (!$res['ok']) {
            Out::json(['error' => 'invalid_grant', 'error_description' => 'الكود غير صالح أو مستخدم'], 400);
            return;
        }
        $token = OAuth::issueToken((string) $res['account_id']);
        Out::json(['token_type' => 'Bearer', 'access_token' => $token]);
        return;
    }

    // ===== IFTTT protocol =====
    if ($path === '/v1/user/info' && $method === 'GET') {
        Ifttt::userInfo();
        return;
    }
    if ($path === '/v1/test/setup' && $method === 'POST') {
        Ifttt::testSetup();
        return;
    }
    if (preg_match('#^/v1/triggers/([a-z0-9_]+)$#', $path, $m) && $method === 'POST') {
        Ifttt::trigger($m[1], Req::body());
        return;
    }
    if (preg_match('#^/v1/actions/([a-z0-9_]+)$#', $path, $m) && $method === 'POST') {
        Ifttt::action($m[1], Req::body());
        return;
    }
    if (preg_match('#^/v1/queries/([a-z0-9_]+)$#', $path, $m) && $method === 'POST') {
        Ifttt::query($m[1], Req::body());
        return;
    }

    // ===== مستقبل الويب هوك =====
    if (preg_match('#^/hook/([A-Za-z0-9._-]+)/([A-Za-z0-9]+)$#', $path, $m) && $method === 'POST') {
        [, $accountId, $secret] = $m;
        if (!Accounts::checkSecret($accountId, $secret)) {
            Out::json(['status' => 'error', 'message' => 'unauthorized'], 401);
            return;
        }
        $payload = Req::body();
        $res = Events::insert($accountId, $payload);
        if ($res['inserted']) {
            Events::notifyRealtime($accountId);
        }
        Out::json(['status' => 'success', 'message' => 'Webhook received successfully']);
        return;
    }

    Out::error('المسار غير موجود: ' . $path, 404);
} catch (\Throwable $e) {
    // بنكتب التفاصيل في اللوج بس، ومش بنسرّب أي قيمة سرية في الرد
    error_log('[ifttt-w360] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    Out::error('خطأ داخلي في خدمة Whats360. جرّب تاني.', 500);
}
