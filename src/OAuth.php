<?php
declare(strict_types=1);

namespace W360\Ifttt;

/**
 * سيرفر OAuth2 صغير بالشكل اللي IFTTT بيطلبه:
 *   authorize → code → token → bearer token (بدون انتهاء، لأن IFTTT بيقبل كده)
 * مفيش PKCE — IFTTT مش بيبعته.
 */
final class OAuth
{
    public static function issueCode(string $accountId, ?string $state, ?string $redirectUri): string
    {
        $code = Crypto::randomHex(20);
        Db::pdo()->prepare(
            'INSERT INTO ifttt_auth_codes (code_hash, account_id, state, redirect_uri, created_at, used_at)
             VALUES (?, ?, ?, ?, ?, NULL)'
        )->execute([Crypto::hash($code), $accountId, $state, $redirectUri, gmdate('c')]);
        return $code;
    }

    /** @return array{ok:bool, account_id?:string, error?:string} */
    public static function exchangeCode(string $code): array
    {
        $pdo = Db::pdo();
        $st = $pdo->prepare('SELECT * FROM ifttt_auth_codes WHERE code_hash = ? LIMIT 1');
        $st->execute([Crypto::hash($code)]);
        $row = $st->fetch();
        if (!$row) {
            return ['ok' => false, 'error' => 'invalid_grant'];
        }
        if (!empty($row['used_at'])) {
            return ['ok' => false, 'error' => 'invalid_grant'];
        }
        // الكود صالح ١٠ دقايق
        if (strtotime((string) $row['created_at']) < time() - 600) {
            return ['ok' => false, 'error' => 'invalid_grant'];
        }
        $pdo->prepare('UPDATE ifttt_auth_codes SET used_at = ? WHERE code_hash = ?')
            ->execute([gmdate('c'), Crypto::hash($code)]);
        return ['ok' => true, 'account_id' => (string) $row['account_id']];
    }

    public static function issueToken(string $accountId): string
    {
        $token = Crypto::randomHex(24);
        Db::pdo()->prepare(
            'INSERT INTO ifttt_tokens (token_hash, account_id, created_at, last_used_at, revoked_at)
             VALUES (?, ?, ?, NULL, NULL)'
        )->execute([Crypto::hash($token), $accountId, gmdate('c')]);
        return $token;
    }

    public static function accountFromToken(string $token): ?string
    {
        if ($token === '') {
            return null;
        }
        $pdo = Db::pdo();
        $st = $pdo->prepare('SELECT account_id, revoked_at FROM ifttt_tokens WHERE token_hash = ? LIMIT 1');
        $st->execute([Crypto::hash($token)]);
        $row = $st->fetch();
        if (!$row || !empty($row['revoked_at'])) {
            return null;
        }
        $pdo->prepare('UPDATE ifttt_tokens SET last_used_at = ? WHERE token_hash = ?')
            ->execute([gmdate('c'), Crypto::hash($token)]);
        return (string) $row['account_id'];
    }

    public static function revokeAll(string $accountId): void
    {
        Db::pdo()->prepare('UPDATE ifttt_tokens SET revoked_at = ? WHERE account_id = ? AND revoked_at IS NULL')
            ->execute([gmdate('c'), $accountId]);
    }

    /**
     * توكن حساب الاختبار: بنخزّن الـhash بس، فالتوكن نفسه لازم يكون في config.php
     * (test_account.api_token_for_tests) عشان نقدر نرجّعه في test/setup كل مرة.
     */
    public static function ensureToken(string $accountId, string $plainToken): void
    {
        if ($plainToken === '') {
            return;
        }
        $hash = Crypto::hash($plainToken);
        $st = Db::pdo()->prepare('SELECT id FROM ifttt_tokens WHERE token_hash = ? LIMIT 1');
        $st->execute([$hash]);
        if ($st->fetch()) {
            return;
        }
        Db::pdo()->prepare(
            'INSERT INTO ifttt_tokens (token_hash, account_id, created_at, last_used_at, revoked_at)
             VALUES (?, ?, ?, NULL, NULL)'
        )->execute([$hash, $accountId, gmdate('c')]);
    }
}
