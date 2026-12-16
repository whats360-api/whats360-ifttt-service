<?php
declare(strict_types=1);

namespace W360\Ifttt;

/**
 * نقطة الربط الوحيدة مع كود Whats360 نفسه.
 *
 * كل اللي محتاجينه من الخدمة: مين التاجر اللي فاتح الجلسة دلوقتي، وتوكن الـAPI بتاعه
 * وجهازه. الكود ده بيقرأ من الـsession اللي التطبيق بيعملها بنفسه — يعني التعديل على
 * الخدمة سطر واحد: require للملف ده من الراوتر بتاعها.
 *
 * ⚠️ ممنوع نطلب من التاجر يلزق التوكن بإيده في شاشة الموافقة. التوكن بيتقرأ من
 * بيانات الخدمة نفسها بعد التأكد من الجلسة.
 */
final class AuthAdapter
{
    /**
     * @return array{account_id:string, instance_id:string, api_token:string, name:string}|null
     */
    public static function currentMerchant(): ?array
    {
        // 0) وضع الاختبار المحلي فقط: تاجر وهمي من config الاختبار.
        //    الإعداد ده مش موجود في config.php الإنتاج، فمساره مقفول.
        $dev = Config::get('dev_merchant');
        if (is_array($dev) && !empty($dev['account_id'])) {
            return [
                'account_id'  => (string) $dev['account_id'],
                'instance_id' => (string) ($dev['instance_id'] ?? $dev['account_id']),
                'api_token'   => (string) ($dev['api_token'] ?? ''),
                'name'        => (string) ($dev['name'] ?? $dev['account_id']),
            ];
        }

        // 1) الوضع الحقيقي: جلسة Whats360
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        // أسماء المفاتيح دي هي نقطة الضبط الوحيدة لو التطبيق بيسميها غير كده.
        $accountId = $_SESSION['user_id'] ?? $_SESSION['account_id'] ?? null;
        if ($accountId === null || $accountId === '') {
            return null;
        }

        $apiToken   = $_SESSION['api_token'] ?? null;
        $instanceId = $_SESSION['instance_id'] ?? $_SESSION['device'] ?? null;
        $name       = $_SESSION['user_name'] ?? $_SESSION['username'] ?? (string) $accountId;

        // لو التطبيق مش حاطط التوكن في الجلسة، بنجيبه من قاعدة بياناته.
        if (!$apiToken) {
            $apiToken = self::tokenFromServiceDb((string) $accountId);
        }
        if (!$apiToken) {
            // من غير توكن مش هنقدر نرسل ولا نسأل عن الأجهزة.
            return null;
        }
        if (!$instanceId) {
            $instanceId = (string) $accountId; // في Whats360 اسم الجهاز الافتراضي = اسم المستخدم
        }

        return [
            'account_id'  => (string) $accountId,
            'instance_id' => (string) $instanceId,
            'api_token'   => (string) $apiToken,
            'name'        => (string) $name,
        ];
    }

    /**
     * لو الجلسة مفيهاش التوكن. الجدولين دول هما اللي بيغذّوا صفحة المطورين عندهم.
     * عدّل اسم الجدول/العمود لو مختلف عندك — ده المكان الوحيد.
     */
    private static function tokenFromServiceDb(string $accountId): ?string
    {
        $table  = Config::get('service_users_table', 'users');
        $column = Config::get('service_token_column', 'api_token');
        $idCol  = Config::get('service_id_column', 'id');
        try {
            $st = Db::pdo()->prepare("SELECT {$column} AS t FROM {$table} WHERE {$idCol} = ? LIMIT 1");
            $st->execute([$accountId]);
            $row = $st->fetch();
            return $row['t'] ?? null;
        } catch (\Throwable $e) {
            return null;
        }
    }
}
