<?php
declare(strict_types=1);

namespace W360\Ifttt;

/**
 * عميل الـAPI بتاع Whats360 (endpoints موجودة وشغالة، مفيش أي تعديل عليها):
 *   GET /api/v1/send-text?token=&instance_id=&jid=&msg=
 *   GET /api/v1/instances?token=
 *
 * كل استدعاء بيرجع array موحّد:
 *   ['ok' => bool, 'status' => int, 'data' => mixed, 'error' => ?string, 'retryable' => bool]
 */
final class ServiceApi
{
    public function __construct(private string $base)
    {
    }

    /**
     * $sandbox=true بيخلي Whats360 تتحقق من الطلب من غير ما تبعت رسالة فعلية.
     * بنستخدمه لحساب الاختبار بتاع IFTTT عشان مايبعتش رسايل حقيقية.
     */
    public function sendText(string $apiToken, string $instanceId, string $jid, string $message, bool $sandbox = false): array
    {
        $payload = [
            'token'       => $apiToken,
            'instance_id' => $instanceId,
            'jid'         => $jid,
            'msg'         => $message,
        ];
        if ($sandbox) {
            $payload['sandbox'] = 'true';
        }
        return $this->call('/api/v1/send-text', $payload);
    }

    public function listInstances(string $apiToken): array
    {
        return $this->call('/api/v1/instances', ['token' => $apiToken]);
    }

    /**
     * تحويل رقم لصيغة jid. بترجع null لو الرقم مش دولي — بنرفضه برسالة واضحة
     * بدل ما نخمّن كود الدولة.
     */
    public static function toJid(string $raw): ?string
    {
        $s = trim($raw);
        if ($s === '') {
            return null;
        }
        // نقبل 00 أو + في الأول
        $s = preg_replace('/[\s\-().]/', '', $s) ?? '';
        if (str_starts_with($s, '+')) {
            $s = substr($s, 1);
        } elseif (str_starts_with($s, '00')) {
            $s = substr($s, 2);
        }
        if (!preg_match('/^\d+$/', $s)) {
            return null;
        }
        // رقم محلي بيبدأ بصفر = ناقص كود الدولة. مش بنخمّن.
        if (str_starts_with($s, '0')) {
            return null;
        }
        if (strlen($s) < 10 || strlen($s) > 15) {
            return null;
        }
        return $s . '@s.whatsapp.net';
    }

    private function call(string $path, array $query): array
    {
        $url = rtrim($this->base, '/') . $path . '?' . http_build_query($query);
        $ch  = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HTTPHEADER     => ['Accept: application/json'],
        ]);
        $raw    = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err    = curl_error($ch);

        if ($raw === false) {
            return ['ok' => false, 'status' => 0, 'data' => null, 'error' => 'transport: ' . $err, 'retryable' => true];
        }

        $json = json_decode((string) $raw, true);
        $svcError = is_array($json) && isset($json['error']) ? (string) $json['error'] : null;

        if ($status >= 200 && $status < 300 && (!is_array($json) || ($json['success'] ?? true) !== false)) {
            return ['ok' => true, 'status' => $status, 'data' => $json, 'error' => null, 'retryable' => false];
        }

        return [
            'ok'        => false,
            'status'    => $status,
            'data'      => $json,
            'error'     => $svcError ?? 'http_' . $status,
            'retryable' => in_array($status, [0, 429, 500, 502, 503, 504], true),
        ];
    }
}
