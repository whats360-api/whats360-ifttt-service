<?php
declare(strict_types=1);

namespace W360\Ifttt;

/**
 * الحسابات المربوطة: توكن Whats360 (مشفّر) + الجهاز + سر الويب هوك.
 * التوكن مش بيتعرض في أي رد ولا صفحة، ولا بيتكتب في اللوج.
 */
final class Accounts
{
    public static function upsert(string $accountId, string $instanceId, string $apiToken, string $name): void
    {
        $pdo = Db::pdo();
        $st = $pdo->prepare('SELECT account_id FROM ifttt_accounts WHERE account_id = ? LIMIT 1');
        $st->execute([$accountId]);
        $enc = Crypto::encrypt($apiToken);
        if ($st->fetch()) {
            $pdo->prepare(
                'UPDATE ifttt_accounts SET instance_id = ?, api_token_enc = ?, name = ? WHERE account_id = ?'
            )->execute([$instanceId, $enc, $name, $accountId]);
        } else {
            $pdo->prepare(
                'INSERT INTO ifttt_accounts (account_id, instance_id, api_token_enc, name, webhook_secret, created_at)
                 VALUES (?, ?, ?, ?, ?, ?)'
            )->execute([$accountId, $instanceId, $enc, $name, Crypto::randomHex(20), gmdate('c')]);
        }
    }

    /** @return array{account_id:string, instance_id:string, api_token:string, name:string}|null */
    public static function load(string $accountId): ?array
    {
        $st = Db::pdo()->prepare('SELECT * FROM ifttt_accounts WHERE account_id = ? LIMIT 1');
        $st->execute([$accountId]);
        $row = $st->fetch();
        if (!$row) {
            return null;
        }
        return [
            'account_id'  => (string) $row['account_id'],
            'instance_id' => (string) $row['instance_id'],
            'api_token'   => Crypto::decrypt((string) $row['api_token_enc']),
            'name'        => (string) ($row['name'] ?? ''),
        ];
    }

    public static function secret(string $accountId): string
    {
        $st = Db::pdo()->prepare('SELECT webhook_secret FROM ifttt_accounts WHERE account_id = ?');
        $st->execute([$accountId]);
        $row = $st->fetch();
        if ($row && !empty($row['webhook_secret'])) {
            return (string) $row['webhook_secret'];
        }
        $secret = Crypto::randomHex(20);
        if ($row) {
            Db::pdo()->prepare('UPDATE ifttt_accounts SET webhook_secret = ? WHERE account_id = ?')
                ->execute([$secret, $accountId]);
        } else {
            Db::pdo()->prepare('INSERT INTO ifttt_accounts (account_id, instance_id, api_token_enc, name, webhook_secret, created_at) VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([$accountId, '', '', '', $secret, gmdate('c')]);
        }
        return $secret;
    }

    public static function checkSecret(string $accountId, string $secret): bool
    {
        $st = Db::pdo()->prepare('SELECT webhook_secret FROM ifttt_accounts WHERE account_id = ?');
        $st->execute([$accountId]);
        $row = $st->fetch();
        return $row && !empty($row['webhook_secret']) && hash_equals((string) $row['webhook_secret'], $secret);
    }

    /** عنوان الويب هوك اللي التاجر بيلزقه في لوحة Whats360 */
    public static function webhookUrl(string $accountId): string
    {
        $base = rtrim((string) Config::get('public_base', ''), '/');
        return $base . '/hook/' . rawurlencode($accountId) . '/' . self::secret($accountId);
    }
}
