<?php
declare(strict_types=1);

namespace W360\Ifttt;

/**
 * صفحة الموافقة. الشرطين اللي IFTTT بيرفض الخدمة بسببهم:
 *  ١) لازم الصفحة تقول صريح إن IFTTT هو اللي بياخد الصلاحية.
 *  ٢) لازم توضّح الصلاحية بالظبط.
 * وفيها كمان خطوة الويب هوك، لأنها أهم حاجة في تجربة التاجر.
 */
final class Views
{
    public static function authorize(array $merchant, string $actionUrl, string $webhookUrl, array $params): string
    {
        $name  = htmlspecialchars($merchant['name'] ?: $merchant['account_id'], ENT_QUOTES, 'UTF-8');
        $hook  = htmlspecialchars($webhookUrl, ENT_QUOTES, 'UTF-8');
        $dash  = htmlspecialchars((string) Config::get('service_webhooks_url'), ENT_QUOTES, 'UTF-8');
        $hidden = '';
        foreach ($params as $k => $v) {
            $hidden .= '<input type="hidden" name="' . htmlspecialchars((string) $k, ENT_QUOTES, 'UTF-8')
                . '" value="' . htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8') . '">';
        }

        return '<!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<title>ربط Whats360 بـ IFTTT</title><style>'
            . 'body{font-family:system-ui,"Segoe UI",Tahoma,sans-serif;background:#0f172a;color:#e2e8f0;margin:0;padding:24px}'
            . '.card{max-width:640px;margin:0 auto;background:#1e293b;border-radius:16px;padding:28px}'
            . 'h1{font-size:22px;margin:0 0 8px}h2{font-size:16px;margin:24px 0 8px;color:#a5b4fc}'
            . 'p{line-height:1.8;color:#cbd5e1}ul{line-height:2;color:#cbd5e1}'
            . '.hook{display:flex;gap:8px;direction:ltr;background:#0f172a;border:1px solid #334155;border-radius:10px;padding:10px}'
            . '.hook code{flex:1;overflow:auto;white-space:nowrap;font-size:13px;color:#7dd3fc}'
            . 'button{cursor:pointer;border:0;border-radius:10px;padding:12px 18px;font-size:15px}'
            . '.allow{background:#22c55e;color:#052e16;font-weight:700}.deny{background:#334155;color:#e2e8f0}'
            . '.copy{background:#334155;color:#e2e8f0}.row{display:flex;gap:10px;margin-top:24px;flex-wrap:wrap}'
            . '.note{font-size:13px;color:#94a3b8}a{color:#93c5fd}'
            . '</style></head><body><div class="card">'
            . '<h1>ربط Whats360 بـ IFTTT</h1>'
            . '<p>أهلاً <strong>' . $name . '</strong>. IFTTT بيطلب صلاحية على حساب Whats360 بتاعك.</p>'
            . '<h2>اللي IFTTT هيقدر يعمله</h2><ul>'
            . '<li>يقرأ الرسائل الواردة والمرسلة من الجهاز المرتبط، عشان يشغّل الأبلت بتاعتك.</li>'
            . '<li>يبعت رسائل واتساب من جهازك لما أبلت يتشغّل.</li>'
            . '<li>يشوف قائمة أجهزتك.</li></ul>'
            . '<p class="note">مش بيقدر يغيّر إعدادات حسابك، ولا يشوف محادثات من غير الجهاز المرتبط.</p>'
            . '<h2>خطوة واحدة بعد الموافقة: وصّل الويب هوك</h2>'
            . '<p>IFTTT محتاج يعرف إن فيه رسالة جديدة عشان الأبلت يشتغل فوراً. انسخ الرابط ده، '
            . 'وفي لوحة Whats360 افتح <a href="' . $dash . '" target="_blank" rel="noopener">الويب هوك</a> '
            . '← «جديد» ← «إرسال بيانات» ← فعّل «رسالة واردة» و«رسالة مرسلة» ← الصق الرابط ← حفظ.</p>'
            . '<div class="hook"><code id="hook">' . $hook . '</code>'
            . '<button class="copy" type="button" onclick="navigator.clipboard.writeText(document.getElementById(\'hook\').textContent);this.textContent=\'تم النسخ\'">نسخ</button></div>'
            . '<p class="note">الرابط ده خاص بحسابك — متديهوش لحد.</p>'
            . '<form method="post" action="' . htmlspecialchars($actionUrl, ENT_QUOTES, 'UTF-8') . '">' . $hidden
            . '<div class="row"><button class="allow" type="submit" name="decision" value="allow">أوافق وأكمل</button>'
            . '<button class="deny" type="submit" name="decision" value="deny">مش موافق</button></div></form>'
            . '</div></body></html>';
    }

    public static function error(string $message): string
    {
        $m = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
        return '<!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><title>خطأ</title></head>'
            . '<body style="font-family:system-ui,Tahoma,sans-serif;background:#0f172a;color:#e2e8f0;padding:40px">'
            . '<div style="max-width:560px;margin:auto;background:#1e293b;padding:24px;border-radius:14px">'
            . '<h1 style="font-size:20px">مش قادرين نكمل</h1><p>' . $m . '</p></div></body></html>';
    }
}
