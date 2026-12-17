<?php
declare(strict_types=1);

namespace W360\Ifttt;

/**
 * بروتوكول IFTTT Service API: user info / test setup / triggers / actions / queries.
 * كل الردود بالشكل اللي وثائقهم بتطلبه.
 */
final class Ifttt
{
    public const TRIGGER_NEW_MESSAGE   = 'new_message';
    public const TRIGGER_MESSAGE_SENT  = 'message_sent';
    public const ACTION_SEND_MESSAGE   = 'send_message';
    public const QUERY_LIST_DEVICES    = 'connected_devices';

    // ===== المصادقة =====

    /** @return string account_id */
    public static function requireAccount(): string
    {
        $token = Req::bearer();
        if ($token !== null && $token !== '') {
            $account = OAuth::accountFromToken($token);
            if ($account !== null) {
                return $account;
            }
            // وضع «API token» في IFTTT: التوكن بيوصل خام من المستخدم مش من تدفّق OAuth،
            // فمش موجود في ifttt_tokens. بنتحقق منه عند Whats360 مرة واحدة ونسجّله،
            // وبعد كده كل الطلبات بتمشي على المسار السريع.
            try {
                $merchant = AuthAdapter::loginWithToken($token);
            } catch (\Throwable $e) {
                // خدمة Whats360 مش متاحة أو رجّعت رد غير متوقع: نسيبها 401 مش 500.
                $merchant = null;
            }
            if ($merchant !== null) {
                OAuth::ensureToken((string) $merchant['account_id'], $token);
                return (string) $merchant['account_id'];
            }
        }
        Out::error('Unauthorized: access token غير صالح. أعد ربط الخدمة.', 401);
        exit;
    }

    public static function requireServiceKey(): void
    {
        $expected = (string) Config::get('service_key', '');
        $got      = (string) (Req::header('IFTTT-Service-Key') ?? '');
        if ($expected === '' || $got === '' || !hash_equals($expected, $got)) {
            Out::error('Unauthorized: IFTTT-Service-Key غير صحيح.', 401);
            exit;
        }
    }

    // ===== GET /ifttt/v1/user/info =====

    public static function userInfo(): void
    {
        $accountId = self::requireAccount();
        $acc = Accounts::load($accountId);
        Out::json([
            'data' => [
                'name' => $acc['name'] ?: $accountId,
                'id'   => 'w360:' . $accountId,
                'url'  => (string) Config::get('service_dashboard_url', 'https://whats360.live/user'),
            ],
        ]);
    }

    // ===== GET /ifttt/v1/status =====

    /**
     * IFTTT بيتأكد إن الخدمة عايشة. بيرجّع 200 بجسم فاضي، ومحتاج مفتاح الخدمة.
     */
    public static function status(): void
    {
        self::requireServiceKey();
        http_response_code(200);
    }

    // ===== POST /ifttt/v1/test/setup =====

    public static function testSetup(): void
    {
        self::requireServiceKey();

        $t = (array) Config::get('test_account', []);
        $accountId  = (string) ($t['account_id'] ?? 'test-account');
        $instanceId = (string) ($t['instance_id'] ?? 'test-device');
        $token      = (string) ($t['token'] ?? '');

        if ($token === '') {
            Out::error('test_account.token مش مضبوط في config.php', 500);
            return;
        }

        OAuth::ensureToken($accountId, $token);
        if (!empty($t['api_token'])) {
            Accounts::upsert($accountId, $instanceId, (string) $t['api_token'], (string) ($t['name'] ?? 'Whats360 Test'));
        }

        // أداة الاختبار بترفض أي trigger بيرجّع أقل من 3 أحداث
        Events::seedTestAccount($accountId, $instanceId, Events::TYPE_INCOMING);
        Events::seedTestAccount($accountId, $instanceId, Events::TYPE_SENT);

        Out::json([
            'data' => [
                // وضع OAuth بياخد accessToken، ووضع «API token» في IFTTT بيدوّر على
                // apiToken. بنرجّع الاتنين بنفس القيمة عشان الاختبار يعدّي في الوضعين.
                'accessToken' => $token,
                'apiToken'    => $token,
                'samples' => [
                    'triggers' => [
                        self::TRIGGER_NEW_MESSAGE  => new \stdClass(),
                        self::TRIGGER_MESSAGE_SENT => new \stdClass(),
                    ],
                    'actions' => [
                        self::ACTION_SEND_MESSAGE => [
                            'phone'        => '201000000000',
                            'message_body' => 'رسالة تجريبية من IFTTT',
                        ],
                    ],
                    'queries' => [
                        self::QUERY_LIST_DEVICES => new \stdClass(),
                    ],
                ],
            ],
        ]);
    }

    // ===== POST /ifttt/v1/triggers/{slug} =====

    public static function trigger(string $slug, array $body): void
    {
        $accountId = self::requireAccount();
        $type = match ($slug) {
            self::TRIGGER_NEW_MESSAGE  => Events::TYPE_INCOMING,
            self::TRIGGER_MESSAGE_SENT => Events::TYPE_SENT,
            default => null,
        };
        if ($type === null) {
            Out::error('trigger غير معروف: ' . $slug, 404);
            return;
        }

        $limit = isset($body['limit']) ? (int) $body['limit'] : 50;
        $rows  = Events::feed($accountId, $type, $limit);

        $data = [];
        foreach ($rows as $r) {
            $data[] = [
                'message'     => (string) $r['message'],
                'phone'       => (string) $r['phone'],
                'sender_name' => (string) $r['sender_name'],
                'chat_jid'    => (string) $r['chat_jid'],
                'media_url'   => (string) $r['media_url'],
                // IFTTT بيتوقع created_at كـingredient نوعه datetime بصيغة ISO-8601
                'created_at'  => gmdate('Y-m-d\TH:i:s\Z', (int) $r['ts']),
                'meta' => [
                    'id'        => (string) $r['message_id'],
                    'timestamp' => (int) $r['ts'],
                ],
            ];
        }

        Out::json(['data' => $data]);
    }

    // ===== POST /ifttt/v1/actions/{slug} =====

    public static function action(string $slug, array $body): void
    {
        $accountId = self::requireAccount();
        if ($slug !== self::ACTION_SEND_MESSAGE) {
            Out::error('action غير معروف: ' . $slug, 404);
            return;
        }

        $fields  = (array) ($body['actionFields'] ?? []);
        $phone   = trim((string) ($fields['phone'] ?? ''));
        $message = trim((string) ($fields['message_body'] ?? $fields['message'] ?? ''));

        if ($phone === '' || $message === '') {
            Out::error('لازم رقم المستقبل ونص الرسالة.', 400);
            return;
        }

        $jid = ServiceApi::toJid($phone);
        if ($jid === null) {
            Out::error('الرقم لازم يكون بالصيغة الدولية مع كود الدولة، مثال: 201234567890 (من غير + أو أصفار في الأول).', 400);
            return;
        }

        $acc = Accounts::load($accountId);
        if (!$acc || $acc['api_token'] === '') {
            Out::error('الحساب مش مربوط صح. افصل خدمة Whats360 من IFTTT وأعد ربطها.', 401);
            return;
        }

        $api  = new ServiceApi((string) Config::get('service_api_base', 'https://whats360.live'));
        $isTestAccount = $accountId === (string) (Config::get('test_account', [])['account_id'] ?? 'test-account');
        $res  = $api->sendText($acc['api_token'], $acc['instance_id'], $jid, $message, $isTestAccount);

        if ($res['ok']) {
            $id = '';
            if (is_array($res['data'])) {
                $id = (string) ($res['data']['response']['id'] ?? $res['data']['message_id'] ?? '');
            }
            Out::json(['data' => [[
                'id'  => $id !== '' ? $id : Crypto::randomHex(8),
                'url' => (string) Config::get('service_dashboard_url', 'https://whats360.live/user'),
            ]]]);
            return;
        }

        [$msg, $status] = self::mapSendError((int) $res['status'], (string) ($res['error'] ?? ''));
        Out::error($msg, $status);
    }

    /**
     * أكواد Whats360 → رسالة مفهومة للمستخدم في IFTTT.
     * 463 = الرقم لسه مفتحش محادثة: أهم واحدة، لأنها بتحصل كتير ومش عيب في النظام.
     */
    private static function mapSendError(int $status, string $serviceError): array
    {
        return match ($status) {
            400 => ['الخدمة رفضت الطلب: الرقم أو نص الرسالة غير صالح. (' . $serviceError . ')', 400],
            401 => ['توكن Whats360 مرفوض. افصل خدمة Whats360 من IFTTT وأعد ربطها.', 401],
            403 => ['تم الوصول للحد الأقصى للرسائل أو الطلبات في حساب Whats360.', 400],
            404 => ['الجهاز المرتبط بالحساب غير موجود في Whats360. أعد ربط الخدمة.', 400],
            463 => ['الرقم ده لسه مفتحش محادثة معاك على واتساب. ابعت له رسالة من تليفونك مرة واحدة، وبعدها الأبلت هيشتغل عادي.', 400],
            0   => ['مقدرناش نوصل لخدمة Whats360. هنجرّب تاني بعد شوية.', 503],
            500, 502, 503, 504 => ['خدمة Whats360 مش متاحة دلوقتي. هنجرّب تاني بعد شوية.', 503],
            default => ['فشل إرسال الرسالة (كود ' . $status . ').', 400],
        };
    }

    // ===== POST /ifttt/v1/queries/{slug} =====

    public static function query(string $slug, array $body): void
    {
        $accountId = self::requireAccount();
        if ($slug !== self::QUERY_LIST_DEVICES) {
            Out::error('query غير معروفة: ' . $slug, 404);
            return;
        }

        $acc = Accounts::load($accountId);
        if (!$acc || $acc['api_token'] === '') {
            Out::error('الحساب مش مربوط صح. أعد ربط الخدمة.', 401);
            return;
        }

        $api = new ServiceApi((string) Config::get('service_api_base', 'https://whats360.live'));
        $res = $api->listInstances($acc['api_token']);
        if (!$res['ok']) {
            Out::error('مقدرناش نجيب أجهزة الحساب من Whats360.', $res['retryable'] ? 503 : 400);
            return;
        }

        // وضع الاختبار عند IFTTT: بنضيف جهاز تجريبي تاني عشان اختبار الـpagination
        // (cursor) يلاقي عنصر في الصفحة اللي بعدها. مش بيأثر على الـapplets الحقيقية.
        if ((string) (Req::header('IFTTT-Test-Mode') ?? '') === '1') {
            $res['data']['instances'][] = [
                'id'     => 'test-device-2',
                'name'   => 'Whats360 Test Device',
                'status' => 'connected',
            ];
        }

        $raw  = $res['data']['instances'] ?? $res['data']['response'] ?? $res['data']['data'] ?? $res['data'] ?? [];
        $rows = [];
        foreach ((array) $raw as $item) {
            if (!is_array($item)) {
                continue;
            }
            $name  = (string) ($item['name'] ?? $item['phone'] ?? $item['id'] ?? '');
            $rows[] = [
                'id'          => (string) ($item['id'] ?? $item['instance_id'] ?? ''),
                'name'        => $name,
                'device_name' => $name,
                'status'      => (string) ($item['status'] ?? $item['connectionStatus'] ?? ''),
            ];
        }

        // الصفحات: IFTTT بيطلب cursor مش فاضي طالما رجعنا عدد = الـlimit
        $limit  = isset($body['limit']) ? (int) $body['limit'] : 50;
        $limit  = $limit > 0 ? min(50, $limit) : count($rows);
        $cursor = $body['cursor'] ?? null;
        $offset = (is_string($cursor) && ctype_digit($cursor)) ? (int) $cursor : 0;

        $page = array_slice($rows, $offset, $limit);
        // لو رجّعنا عدد = الـlimit لازم نبعت cursor (حتى لو دي آخر صفحة) — IFTTT بيتحقق من كده
        $next = (count($page) > 0 && count($page) >= $limit)
            ? (string) ($offset + count($page))
            : null;

        Out::json(['data' => array_values($page), 'cursor' => $next]);
    }
}
