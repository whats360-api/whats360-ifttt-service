<?php
declare(strict_types=1);

/**
 * اختبار قبول كامل لطبقة IFTTT — بيشتغل من غير إنترنت ومن غير أي رسالة واتساب حقيقية.
 *
 * التشغيل:
 *   php tests/run.php /tmp/php-static/php
 *
 * بيقوم بـ:
 *  - بناء قاعدة SQLite مؤقتة من db/schema.sqlite.sql
 *  - تشغيل API وهمي (tests/mock_api.php) بدل خدمة Whats360
 *  - تشغيل الطبقة نفسها على سيرفر PHP مدمج
 *  - تنفيذ سيناريو كامل: OAuth → token → user info → test setup → webhook → trigger → action → query
 */

$php = $argv[1] ?? PHP_BINARY;
$root = dirname(__DIR__);

$appPort  = 8090;
$mockPort = 8091;
$dbFile   = sys_get_temp_dir() . '/ifttt-w360-test-' . getmypid() . '.sqlite';
$cfgFile  = sys_get_temp_dir() . '/ifttt-w360-test-' . getmypid() . '.php';

// ===== قاعدة البيانات =====
if (is_file($dbFile)) {
    unlink($dbFile);
}
$pdo = new PDO('sqlite:' . $dbFile);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec(file_get_contents($root . '/db/schema.sqlite.sql'));

// ===== الإعدادات =====
$cfg = [
    'service_id'    => 'whats360',
    'service_key'   => 'test-service-key-123',
    'client_id'     => 'test-client-id',
    'client_secret' => 'test-client-secret',
    'base_path'     => '/ifttt',
    'public_base'   => 'http://127.0.0.1:' . $appPort . '/ifttt',
    'db_driver'     => 'sqlite',
    'db'            => ['dsn' => 'sqlite:' . $dbFile, 'user' => null, 'pass' => null],
    'enc_key'       => base64_encode(str_repeat('k', 32)),
    'service_api_base'      => 'http://127.0.0.1:' . $mockPort,
    'service_login_url'     => 'https://whats360.live/user/login',
    'service_dashboard_url' => 'https://whats360.live/user',
    'service_webhooks_url'  => 'https://whats360.live/user/webhooks',
    'test_account' => [
        'account_id'  => 'test-account',
        'instance_id' => 'test-device',
        'api_token'   => 'test-api-token',
        'token'       => 'test-access-token',
        'name'        => 'Whats360 Test',
    ],
    'dev_merchant' => [
        'account_id'  => 'demo',
        'instance_id' => 'whats360user',
        'api_token'   => 'real-looking-token',
        'name'        => 'Demo Merchant',
    ],
    'events_retention_days' => 30,
    'realtime_notify' => false,
];
file_put_contents($cfgFile, "<?php\nreturn " . var_export($cfg, true) . ";\n");

// ===== تشغيل السيرفرين =====
$procs = [];
$start = function (string $cmd) use (&$procs) {
    $procs[] = proc_open($cmd, [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes);
};
$start(escapeshellarg($php) . ' -S 127.0.0.1:' . $mockPort . ' ' . escapeshellarg($root . '/tests/mock_api.php'));
$start('W360_IFTTT_CONFIG=' . escapeshellarg($cfgFile) . ' ' . escapeshellarg($php)
    . ' -S 127.0.0.1:' . $appPort . ' ' . escapeshellarg($root . '/public/index.php'));

// سيرفر تاني بنفس الكود بس من غير dev_merchant — عشان نختبر صفحة الدخول الحقيقية.
$appPort2 = 8092;
$cfgFile2 = sys_get_temp_dir() . '/ifttt-w360-test-login-' . getmypid() . '.php';
$cfg2 = $cfg;
unset($cfg2['dev_merchant']);
file_put_contents($cfgFile2, "<?php\nreturn " . var_export($cfg2, true) . ";\n");
$start('W360_IFTTT_CONFIG=' . escapeshellarg($cfgFile2) . ' ' . escapeshellarg($php)
    . ' -S 127.0.0.1:' . $appPort2 . ' ' . escapeshellarg($root . '/public/index.php'));

register_shutdown_function(function () use (&$procs, $dbFile, $cfgFile, $cfgFile2) {
    foreach ($procs as $p) {
        if (is_resource($p)) {
            proc_terminate($p);
            proc_close($p);
        }
    }
    @unlink($dbFile);
    @unlink($cfgFile);
    @unlink($cfgFile2);
});

function http(string $method, string $url, $body = null, array $headers = []): array
{
    $ch = curl_init($url);
    $h  = array_merge(['Accept: application/json'], $headers);
    if ($body !== null) {
        if (is_array($body)) {
            $body = http_build_query($body);
            $h[]  = 'Content-Type: application/x-www-form-urlencoded';
        }
    }
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER         => true,
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_HTTPHEADER     => $h,
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_FOLLOWLOCATION => false,
    ]);
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }
    $raw = (string) curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $hs   = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    return ['status' => $code, 'headers' => substr($raw, 0, $hs), 'body' => substr($raw, $hs)];
}

function httpc(string $jar, string $method, string $url, $body = null, array $headers = []): array
{
    $ch = curl_init($url);
    $h  = array_merge(['Accept: text/html'], $headers);
    if (is_array($body)) {
        $body = http_build_query($body);
        $h[]  = 'Content-Type: application/x-www-form-urlencoded';
    }
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER         => true,
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_HTTPHEADER     => $h,
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_COOKIEJAR      => $jar,
        CURLOPT_COOKIEFILE     => $jar,
    ]);
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }
    $raw  = (string) curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $hs   = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    return ['status' => $code, 'headers' => substr($raw, 0, $hs), 'body' => substr($raw, $hs)];
}

function jsonOf(array $r): array
{
    $j = json_decode($r['body'], true);
    return is_array($j) ? $j : [];
}

$pass = 0;
$fail = 0;
$failures = [];
function check(string $name, bool $ok, string $detail = ''): void
{
    global $pass, $fail, $failures;
    if ($ok) {
        $pass++;
        echo "  PASS  {$name}\n";
    } else {
        $fail++;
        $failures[] = $name . ($detail !== '' ? ' — ' . $detail : '');
        echo "  FAIL  {$name}" . ($detail !== '' ? "  [{$detail}]" : '') . "\n";
    }
}

// انتظر السيرفرين
$base = 'http://127.0.0.1:' . $appPort . '/ifttt';
$mock = 'http://127.0.0.1:' . $mockPort;
for ($i = 0; $i < 25; $i++) {
    $a = @file_get_contents($base . '/health');
    $b = @file_get_contents($mock . '/api/v1/instances?token=x');
    if ($a !== false && $b !== false) {
        break;
    }
    usleep(200000);
}

echo "\n== ١) فحص الحياة والرفض =================================\n";

$r = http('GET', $base . '/health');
check('health بيرجّع 200 و status=ok', $r['status'] === 200 && (jsonOf($r)['status'] ?? '') === 'ok');

$r = http('GET', $base . '/v1/user/info');
check('user/info بدون توكن → 401', $r['status'] === 401);

$r = http('POST', $base . '/v1/test/setup', ['x' => 1], ['IFTTT-Service-Key: wrong']);
check('test/setup بمفتاح خدمة غلط → 401', $r['status'] === 401);

$r = http('POST', $base . '/v1/test/setup', '{}', ['IFTTT-Service-Key: test-service-key-123']);
$setup = jsonOf($r);
check('test/setup بمفتاح صحيح → 200', $r['status'] === 200);
check('test/setup بيرجّع accessToken', ($setup['data']['accessToken'] ?? '') === 'test-access-token');
check('test/setup بيرجّع samples.triggers', isset($setup['data']['samples']['triggers']['new_message']));
check('test/setup بيرجّع samples.actions', isset($setup['data']['samples']['actions']['send_message']));
check('test/setup بيرجّع samples.queries', isset($setup['data']['samples']['queries']['connected_devices']));

echo "\n== ٢) الـtrigger (feed الأحداث) =========================\n";

$authTest = ['Authorization: Bearer test-access-token'];
$r = http('POST', $base . '/v1/triggers/new_message', '{}', $authTest);
$trig = jsonOf($r);
check('trigger → 200', $r['status'] === 200);
check('trigger بيرجّع 3 أحداث على الأقل (شرط IFTTT)', count($trig['data'] ?? []) >= 3, 'count=' . count($trig['data'] ?? []));
$ids = array_map(fn($i) => $i['meta']['id'] ?? '', $trig['data'] ?? []);
check('meta.id فريد في كل حدث', count($ids) === count(array_unique($ids)));
check('meta.timestamp رقم صحيح بالثواني', isset($trig['data'][0]['meta']['timestamp']) && is_int($trig['data'][0]['meta']['timestamp']));
$ts = array_map(fn($i) => $i['meta']['timestamp'], $trig['data'] ?? []);
$sorted = $ts;
rsort($sorted);
check('الأحداث مرتبة تنازلياً بالوقت', $ts === $sorted);

echo "\n== ٣) الويب هوك =========================================\n";

$secret = '';
$st = $pdo->prepare('SELECT webhook_secret FROM ifttt_accounts WHERE account_id = ?');
$st->execute(['test-account']);
$secret = (string) ($st->fetch()['webhook_secret'] ?? '');
$st->closeCursor();
$st = null; // لازم نقفل الـstatement، وإلا SQLite بيفضل ماسك قفل قراءة ويمنع الكتابة
check('اتعمل سر ويب هوك للحساب', $secret !== '');

$hookUrl = $base . '/hook/test-account/' . $secret;
$r = http('POST', $base . '/hook/test-account/wrongsecret', json_encode(['message' => 'x']), ['Content-Type: application/json']);
check('ويب هوك بسر غلط → 401', $r['status'] === 401);

$payload = json_encode([
    'event'       => 'incoming',
    'phone'       => '201234567890',
    'message'     => 'أوردر جديد #1042',
    'sender_name' => 'أحمد',
    'instance_id' => 'test-device',
    'timestamp'   => time(),
    'message_id'  => 'MSG-IN-1',
    'chat_jid'    => '201234567890@s.whatsapp.net',
    'media_url'   => '',
]);
$r = http('POST', $hookUrl, $payload, ['Content-Type: application/json']);
check('ويب هوك صحيح → 200 status=success', $r['status'] === 200 && (jsonOf($r)['status'] ?? '') === 'success', 'http=' . $r['status'] . ' body=' . substr($r['body'], 0, 160));

$r = http('POST', $hookUrl, $payload, ['Content-Type: application/json']);
$cnt = (int) $pdo->query("SELECT COUNT(*) c FROM ifttt_events WHERE message_id='MSG-IN-1'")->fetch()['c'];
check('نفس الحدث مرتين ميتسجلش مرتين (منع التكرار)', $cnt === 1, 'count=' . $cnt);

$r = http('POST', $base . '/v1/triggers/new_message', '{}', $authTest);
$trig = jsonOf($r);
check('الحدث الجديد ظهر في الـfeed', ($trig['data'][0]['meta']['id'] ?? '') === 'MSG-IN-1');
check('نص الرسالة وصل سليم بالعربي', ($trig['data'][0]['message'] ?? '') === 'أوردر جديد #1042');

$r = http('POST', $base . '/v1/triggers/message_sent', '{}', $authTest);
$sent = jsonOf($r);
check('trigger message_sent بيرجّع أحداثه لوحده', count($sent['data'] ?? []) >= 3);

echo "\n== ٤) الـaction (إرسال واتساب) ==========================\n";

$actUrl = $base . '/v1/actions/send_message';
$r = http('POST', $actUrl, json_encode(['actionFields' => ['phone' => '+201234567890', 'message_body' => 'مرحبا']]), ['Content-Type: application/json', 'Authorization: Bearer test-access-token']);
$body = jsonOf($r);
check('إرسال برقم دولي → 200', $r['status'] === 200);
check('الرد فيه data[0].id', !empty($body['data'][0]['id']));

$r = http('POST', $actUrl, json_encode(['actionFields' => ['phone' => '01030741766', 'message_body' => 'x']]), ['Content-Type: application/json', 'Authorization: Bearer test-access-token']);
check('رقم محلي بيبدأ بصفر → 400 برسالة عن كود الدولة', $r['status'] === 400 && str_contains(jsonOf($r)['errors'][0]['message'] ?? '', 'كود الدولة'));

$r = http('POST', $actUrl, json_encode(['actionFields' => ['phone' => '201111234567', 'message_body' => 'x']]), ['Content-Type: application/json', 'Authorization: Bearer test-access-token']);
$m = jsonOf($r)['errors'][0]['message'] ?? '';
check('463 → رسالة "لسه مفتحش محادثة" مفهومة', $r['status'] === 400 && str_contains($m, 'مفتحش محادثة'), $m);

$r = http('POST', $actUrl, json_encode(['actionFields' => ['phone' => '209999234567', 'message_body' => 'x']]), ['Content-Type: application/json', 'Authorization: Bearer test-access-token']);
$m403 = jsonOf($r)['errors'][0]['message'] ?? '';
check('403 → رسالة الحد الأقصى (بتذكر حساب Whats360)', $r['status'] === 400 && str_contains($m403, 'Whats360'), 'http=' . $r['status'] . ' msg=' . $m403);

$r = http('POST', $actUrl, json_encode(['actionFields' => ['phone' => '208888234567', 'message_body' => 'x']]), ['Content-Type: application/json', 'Authorization: Bearer test-access-token']);
check('401 → رسالة إعادة الربط', $r['status'] === 401 && str_contains(jsonOf($r)['errors'][0]['message'] ?? '', 'أعد ربطها'));

$r = http('POST', $actUrl, json_encode(['actionFields' => ['phone' => '', 'message_body' => '']]), ['Content-Type: application/json', 'Authorization: Bearer test-access-token']);
check('حقول ناقصة → 400', $r['status'] === 400);

echo "\n== ٥) الـquery (قائمة الأجهزة) ==========================\n";

$r = http('POST', $base . '/v1/queries/connected_devices', '{}', $authTest);
$q = jsonOf($r);
check('query → 200', $r['status'] === 200);
check('query بيرجّع صفوف الأجهزة', count($q['data'] ?? []) === 2, 'rows=' . count($q['data'] ?? []));
check('صف الجهاز فيه id/name/status', isset($q['data'][0]['id'], $q['data'][0]['name'], $q['data'][0]['status']));

echo "\n== ٦) OAuth =============================================\n";

$authUrl = $base . '/authorize?' . http_build_query([
    'client_id' => 'test-client-id', 'response_type' => 'code', 'scope' => 'ifttt',
    'state' => 'st-123', 'redirect_uri' => 'https://ifttt.com/channels/whats360/authorize',
]);
$r = http('GET', $authUrl);
check('صفحة الموافقة → 200', $r['status'] === 200);
check('الصفحة بتذكر IFTTT صريح (شرط المراجعة)', str_contains($r['body'], 'IFTTT'));
check('الصفحة فيها رابط الويب هوك بتاع الحساب', str_contains($r['body'], '/hook/demo/'));
check('الصفحة فيها نص الصلاحية', str_contains($r['body'], 'يبعت رسائل واتساب'));

$r = http('GET', $base . '/authorize?client_id=wrong&response_type=code');
check('client_id غلط → 400', $r['status'] === 400);

$r = http('POST', $authUrl, ['decision' => 'deny']);
check('رفض → redirect بـerror=access_denied', $r['status'] === 302 && str_contains($r['headers'], 'error=access_denied'));

$r = http('POST', $authUrl, ['decision' => 'allow']);
preg_match('/Location: (.+)/i', $r['headers'], $mm);
$loc = trim($mm[1] ?? '');
check('موافقة → redirect لـifttt.com/channels/whats360/authorize', str_starts_with($loc, 'https://ifttt.com/channels/whats360/authorize?'));
check('الـredirect فيه code و state', str_contains($loc, 'code=') && str_contains($loc, 'state=st-123'));
parse_str((string) parse_url($loc, PHP_URL_QUERY), $qq);
$code = (string) ($qq['code'] ?? '');

$r = http('POST', $base . '/token', ['grant_type' => 'authorization_code', 'code' => $code,
    'client_id' => 'test-client-id', 'client_secret' => 'wrong']);
check('token بسر عميل غلط → 401', $r['status'] === 401);

$r = http('POST', $base . '/token', ['grant_type' => 'authorization_code', 'code' => $code,
    'client_id' => 'test-client-id', 'client_secret' => 'test-client-secret']);
$tok = jsonOf($r);
check('token exchange → 200 و Bearer', $r['status'] === 200 && ($tok['token_type'] ?? '') === 'Bearer');
$access = (string) ($tok['access_token'] ?? '');
check('التوكن مش فاضي', $access !== '');

$r = http('POST', $base . '/token', ['grant_type' => 'authorization_code', 'code' => $code,
    'client_id' => 'test-client-id', 'client_secret' => 'test-client-secret']);
check('نفس الكود تاني → 400 invalid_grant', $r['status'] === 400 && (jsonOf($r)['error'] ?? '') === 'invalid_grant');

$r = http('GET', $base . '/v1/user/info', null, ['Authorization: Bearer ' . $access]);
$ui = jsonOf($r);
check('user/info بالتوكن → 200', $r['status'] === 200);
check('user/info.id ثابت وشكله w360:<account>', ($ui['data']['id'] ?? '') === 'w360:demo');
check('user/info فيه url', !empty($ui['data']['url']));

$r = http('POST', $base . '/v1/actions/send_message', json_encode(['actionFields' => ['phone' => '201234567890', 'message_body' => 'من أبلت']]), ['Content-Type: application/json', 'Authorization: Bearer ' . $access]);
check('action بالتوكن الجديد شغال', $r['status'] === 200);

$r = http('GET', $base . '/v1/user/info', null, ['Authorization: Bearer nope']);
check('توكن غلط → 401', $r['status'] === 401);

// ===== صفحة الدليل الحي =====
$r = http('GET', $base . '/docs');
check('صفحة /docs بتشتغل', $r['status'] === 200 && str_contains($r['body'], 'Setup and connect') && str_contains($r['body'], 'الربط والتهيئة'), 'status=' . $r['status']);
check('الدليل فيه الثلاثة (trigger/query/action)', str_contains($r['body'], 'new_message') && str_contains($r['body'], 'connected_devices') && str_contains($r['body'], 'send_message'));
// الأرقام الممنوعة بتيجي من متغير البيئة BANNED_NUMBERS (مفصولة بفاصلة أو مسافة)،
// مش من الملف ده، عشان الرقم نفسه ميبقاش مكتوب في المستودع.
$banned = [];
foreach (preg_split('/[\s,;]+/', (string) getenv('BANNED_NUMBERS')) ?: [] as $n) {
    $n = trim($n);
    if ($n !== '') {
        $banned[] = $n;
    }
}
$leaked = [];
foreach ($banned as $n) {
    if (str_contains($r['body'], $n)) {
        $leaked[] = substr($n, 0, 4) . '****' . substr($n, -2);
    }
}
check(
    'الدليل مفيهوش أي رقم حقيقي',
    $banned !== [] && $leaked === [],
    $banned === [] ? 'BANNED_NUMBERS مش متظبط' : implode(', ', $leaked)
);

// ===== تسجيل الدخول الخاص بالخدمة (توكن الـAPI) =====
$jar   = sys_get_temp_dir() . '/ifttt-w360-cookies-' . getmypid() . '.txt';
@unlink($jar);
$base2 = 'http://127.0.0.1:' . $appPort2 . '/ifttt';
$auth2 = $base2 . '/authorize?' . http_build_query([
    'client_id' => 'test-client-id', 'response_type' => 'code',
    'state' => 'st-login', 'redirect_uri' => 'https://ifttt.com/channels/whats360/authorize',
]);

$r = httpc($jar, 'GET', $auth2);
check('صفحة الدخول بتظهر لما مفيش جلسة', $r['status'] === 200 && str_contains($r['body'], 'توكن الـAPI'), 'status=' . $r['status']);

$r = httpc($jar, 'POST', $auth2, ['api_token' => '']);
check('توكن فاضي → 401', $r['status'] === 401, 'status=' . $r['status']);

$r = httpc($jar, 'POST', $auth2, ['api_token' => 'real-looking-token']);
check('توكن صحيح → redirect لنفس صفحة الموافقة', $r['status'] === 302 && str_contains($r['headers'], '/authorize?'), 'status=' . $r['status']);

$r = httpc($jar, 'GET', $auth2);
check('بعد الدخول صفحة الموافقة بتظهر', $r['status'] === 200 && str_contains($r['body'], 'أوافق وأكمل'), 'status=' . $r['status']);
check('صفحة الموافقة بتعرض اسم الجهاز من التوكن', str_contains($r['body'], 'Whats360 User'));

$r = httpc($jar, 'POST', $auth2, ['decision' => 'allow'] + [
    'client_id' => 'test-client-id', 'response_type' => 'code',
    'state' => 'st-login', 'redirect_uri' => 'https://ifttt.com/channels/whats360/authorize',
]);
check('موافقة بعد الدخول → كود في الـredirect', $r['status'] === 302 && str_contains($r['headers'], 'code='), 'status=' . $r['status']);
@unlink($jar);

echo "\n=========================================================\n";
echo "النتيجة: {$pass} نجح، {$fail} فشل\n";
if ($fail > 0) {
    echo "\nاللي فشل:\n";
    foreach ($failures as $f) {
        echo ' - ' . $f . "\n";
    }
    exit(1);
}
echo "كل الاختبارات نجحت.\n";
