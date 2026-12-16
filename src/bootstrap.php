<?php
declare(strict_types=1);

namespace W360\Ifttt;

/**
 * تحميل الإعدادات، قاعدة البيانات، والردود. مفيش أي اعتماديات خارجية.
 */
final class Config
{
    private static array $c = [];

    public static function load(string $file): void
    {
        if (!is_file($file)) {
            throw new \RuntimeException('config.php مش موجود: ' . $file);
        }
        self::$c = require $file;
    }

    public static function get(string $key, $default = null)
    {
        return self::$c[$key] ?? $default;
    }

    public static function all(): array
    {
        return self::$c;
    }
}

final class Db
{
    private static ?\PDO $pdo = null;

    public static function pdo(): \PDO
    {
        if (self::$pdo instanceof \PDO) {
            return self::$pdo;
        }
        $cfg = Config::get('db');
        $opts = [
            \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
            \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
            \PDO::ATTR_EMULATE_PREPARES => false,
        ];
        if (str_starts_with($cfg['dsn'], 'sqlite:')) {
            $opts[\PDO::ATTR_TIMEOUT] = 5; // busy timeout قصير للاختبار المحلي
        }
        self::$pdo = new \PDO($cfg['dsn'], $cfg['user'] ?? null, $cfg['pass'] ?? null, $opts);
        return self::$pdo;
    }

    /** للاختبار: استبدال الاتصال */
    public static function set(\PDO $pdo): void
    {
        self::$pdo = $pdo;
    }

    public static function isSqlite(): bool
    {
        return self::pdo()->getAttribute(\PDO::ATTR_DRIVER_NAME) === 'sqlite';
    }
}

final class Out
{
    public static function json(array $body, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** رد الخطأ بالشكل اللي IFTTT بيقراه: errors[].message */
    public static function error(string $message, int $status = 400): void
    {
        self::json(['errors' => [['message' => $message, 'status' => (string) $status]]], $status);
    }

    public static function html(string $html, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: text/html; charset=utf-8');
        echo $html;
    }

    public static function redirect(string $url): void
    {
        header('Location: ' . $url, true, 302);
    }
}

final class Req
{
    public static function method(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    public static function path(): string
    {
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        return rtrim($uri, '/') ?: '/';
    }

    public static function query(string $k, $default = null)
    {
        return $_GET[$k] ?? $default;
    }

    /** body كـ JSON أو form-encoded، الاتنين مقبولين */
    public static function body(): array
    {
        $raw = file_get_contents('php://input') ?: '';
        if ($raw === '') {
            return $_POST ?: [];
        }
        $j = json_decode($raw, true);
        if (is_array($j)) {
            return $j;
        }
        $out = [];
        parse_str($raw, $out);
        return is_array($out) ? $out : [];
    }

    public static function header(string $name): ?string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        if (isset($_SERVER[$key])) {
            return $_SERVER[$key];
        }
        // بعض الاستضافات بتحول الهيدرز لـ REDIRECT_
        if (isset($_SERVER['REDIRECT_' . $key])) {
            return $_SERVER['REDIRECT_' . $key];
        }
        return null;
    }

    public static function bearer(): ?string
    {
        $h = self::header('Authorization');
        if ($h && preg_match('/^Bearer\s+(.+)$/i', trim($h), $m)) {
            return trim($m[1]);
        }
        return null;
    }
}

final class Crypto
{
    public static function randomHex(int $bytes = 24): string
    {
        return bin2hex(random_bytes($bytes));
    }

    public static function hash(string $value): string
    {
        return hash('sha256', $value);
    }

    /** AES-256-GCM لتوكن Whats360 المخزّن */
    public static function encrypt(string $plain): string
    {
        $key = self::key();
        $iv  = random_bytes(12);
        $tag = '';
        $ct  = openssl_encrypt($plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($ct === false) {
            throw new \RuntimeException('فشل التشفير');
        }
        return base64_encode($iv . $tag . $ct);
    }

    public static function decrypt(string $blob): string
    {
        $raw = base64_decode($blob, true);
        if ($raw === false || strlen($raw) < 29) {
            return '';
        }
        $iv  = substr($raw, 0, 12);
        $tag = substr($raw, 12, 16);
        $ct  = substr($raw, 28);
        $pt  = openssl_decrypt($ct, 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, $iv, $tag);
        return $pt === false ? '' : $pt;
    }

    private static function key(): string
    {
        $b64 = (string) Config::get('enc_key', '');
        $key = base64_decode($b64, true);
        if ($key === false || strlen($key) !== 32) {
            throw new \RuntimeException('enc_key لازم يكون 32 بايت base64 في config.php');
        }
        return $key;
    }
}
