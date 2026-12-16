<?php
declare(strict_types=1);

namespace W360\Ifttt;

/**
 * مخزن الأحداث + الـfeed اللي IFTTT بيقراه.
 *
 * مصدر الأحداث: الويب هوك الصادر (Outgoing) الموجود أصلاً في لوحة Whats360،
 * والتاجر بيعمله مرة واحدة. مفيش أي تعديل على الخدمة.
 */
final class Events
{
    public const TYPE_INCOMING = 'incoming';
    public const TYPE_SENT     = 'sent';
    public const TYPE_FAILED   = 'failed';
    public const TYPE_SUBSCRIPTION = 'subscription';

    /**
     * @return array{inserted:bool, event_id:?int}
     */
    public static function insert(string $accountId, array $p): array
    {
        $instanceId = (string) ($p['instance_id'] ?? '');
        $messageId  = (string) ($p['message_id'] ?? '');
        $phone      = (string) ($p['phone'] ?? '');
        $message    = (string) ($p['message'] ?? '');
        $senderName = (string) ($p['sender_name'] ?? '');
        $chatJid    = (string) ($p['chat_jid'] ?? '');
        $mediaUrl   = (string) ($p['media_url'] ?? '');
        $type       = self::normalizeType((string) ($p['event'] ?? $p['event_type'] ?? ''));

        $ts = self::toSeconds($p['timestamp'] ?? null);

        if ($messageId === '') {
            // مفيش message_id → مفتاح بديل ثابت لنفس الحدث
            $messageId = 'h-' . substr(hash('sha256', $accountId . '|' . $phone . '|' . $ts . '|' . $message), 0, 32);
        }

        $pdo = Db::pdo();
        $st = $pdo->prepare('SELECT id FROM ifttt_events WHERE account_id = ? AND message_id = ? LIMIT 1');
        $st->execute([$accountId, $messageId]);
        if ($st->fetch()) {
            return ['inserted' => false, 'event_id' => null]; // مكرر: IFTTT مش لازم يشوفه مرتين
        }

        $ins = $pdo->prepare(
            'INSERT INTO ifttt_events
             (account_id, instance_id, event_type, message_id, phone, message, sender_name, chat_jid, media_url, ts, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $ins->execute([
            $accountId, $instanceId, $type, $messageId, $phone, $message,
            $senderName, $chatJid, $mediaUrl, $ts, gmdate('c'),
        ]);
        $id = (int) $pdo->lastInsertId();

        self::maybeCleanup();

        return ['inserted' => true, 'event_id' => $id];
    }

    /** آخر الأحداث بالترتيب التنازلي — ده اللي الـtrigger بيرجّعه */
    public static function feed(string $accountId, string $type, int $limit): array
    {
        if ($limit <= 0) {
            return [];
        }
        $limit = min(50, $limit);
        $st = Db::pdo()->prepare(
            'SELECT message_id, phone, message, sender_name, chat_jid, media_url, instance_id, ts
             FROM ifttt_events
             WHERE account_id = ? AND event_type = ?
             ORDER BY ts DESC, id DESC
             LIMIT ' . $limit
        );
        $st->execute([$accountId, $type]);
        return $st->fetchAll() ?: [];
    }

    public static function count(string $accountId, string $type): int
    {
        $st = Db::pdo()->prepare('SELECT COUNT(*) AS c FROM ifttt_events WHERE account_id = ? AND event_type = ?');
        $st->execute([$accountId, $type]);
        return (int) ($st->fetch()['c'] ?? 0);
    }

    /**
     * حساب الاختبار لازم يكون عنده 3 أحداث على الأقل، وإلا أداة الاختبار بترفض
     * الـtrigger («returns at least three items»). بنزرعهم مرة واحدة بس.
     */
    public static function seedTestAccount(string $accountId, string $instanceId, string $type): void
    {
        if (self::count($accountId, $type) >= 3) {
            return;
        }
        $now = time();
        for ($i = 1; $i <= 3; $i++) {
            self::insert($accountId, [
                'instance_id' => $instanceId,
                'event'       => $type,
                'message_id'  => 'seed-' . $type . '-' . $i,
                'phone'       => '20100000000' . $i,
                'message'     => 'رسالة تجريبية رقم ' . $i,
                'sender_name' => 'Whats360 Test',
                'chat_jid'    => '20100000000' . $i . '@s.whatsapp.net',
                'timestamp'   => $now - (3 - $i) * 60,
            ]);
        }
    }

    /** إشعار IFTTT إن فيه حدث جديد، عشان الأبلت يشتغل فوراً مش بعد ساعة */
    public static function notifyRealtime(string $accountId): void
    {
        if (!Config::get('realtime_notify', true)) {
            return;
        }
        $key = (string) Config::get('service_key', '');
        if ($key === '') {
            return;
        }
        $payload = json_encode(['data' => [['user_id' => 'w360:' . $accountId]]], JSON_UNESCAPED_SLASHES);
        $ch = curl_init('https://realtime.ifttt.com/v1/notifications');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT        => 5,
            CURLOPT_HTTPHEADER     => [
                'IFTTT-Service-Key: ' . $key,
                'Content-Type: application/json',
                'X-Request-ID: ' . self::uuid(),
            ],
        ]);
        curl_exec($ch);
    }

    private static function maybeCleanup(): void
    {
        if (random_int(1, 10) !== 1) {
            return;
        }
        $days = (int) Config::get('events_retention_days', 30);
        $cut  = gmdate('c', time() - $days * 86400);
        Db::pdo()->prepare('DELETE FROM ifttt_events WHERE created_at < ?')->execute([$cut]);
    }

    private static function normalizeType(string $raw): string
    {
        $s = strtolower(trim($raw));
        return match ($s) {
            'sent', 'outgoing', 'message_sent', 'صادرة'  => self::TYPE_SENT,
            'failed', 'failure', 'send_failed', 'فشل'    => self::TYPE_FAILED,
            'subscription', 'expired', 'انتهاء'          => self::TYPE_SUBSCRIPTION,
            default                                      => self::TYPE_INCOMING,
        };
    }

    private static function toSeconds($value): int
    {
        if (is_numeric($value)) {
            $n = (int) $value;
            return $n > 9999999999 ? (int) floor($n / 1000) : $n; // ميلي ثانية → ثانية
        }
        if (is_string($value) && $value !== '') {
            $t = strtotime($value);
            if ($t !== false) {
                return $t;
            }
        }
        return time();
    }

    private static function uuid(): string
    {
        $b = random_bytes(16);
        $b[6] = chr((ord($b[6]) & 0x0f) | 0x40);
        $b[8] = chr((ord($b[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($b), 4));
    }
}
