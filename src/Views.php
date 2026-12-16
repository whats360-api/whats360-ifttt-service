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

    /**
     * صفحة دخول الخدمة: خانة واحدة — توكن الـAPI بتاع Whats360.
     * نفس كلام لوحة Whats360 (المطورين ← API) عشان التاجر يلاقي التوكن بسهولة.
     */
    public static function login(string $actionUrl, array $params, string $error = ''): string
    {
        $hidden = '';
        foreach ($params as $k => $v) {
            $hidden .= '<input type="hidden" name="' . htmlspecialchars((string) $k, ENT_QUOTES, 'UTF-8')
                . '" value="' . htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8') . '">';
        }
        $err = $error === ''
            ? ''
            : '<p class="err">' . htmlspecialchars($error, ENT_QUOTES, 'UTF-8') . '</p>';

        return '<!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<title>دخول Whats360</title><style>'
            . 'body{font-family:system-ui,"Segoe UI",Tahoma,sans-serif;background:#0f172a;color:#e2e8f0;margin:0;padding:24px}'
            . '.card{max-width:520px;margin:0 auto;background:#1e293b;border-radius:16px;padding:28px}'
            . 'h1{font-size:22px;margin:0 0 8px}p{line-height:1.8;color:#cbd5e1}'
            . 'label{display:block;margin:20px 0 6px;font-size:14px;color:#a5b4fc}'
            . 'input.tok{width:100%;box-sizing:border-box;background:#0f172a;border:1px solid #334155;border-radius:10px;'
            . 'padding:12px;color:#e2e8f0;font-size:14px;font-family:ui-monospace,Menlo,monospace}'
            . 'button{cursor:pointer;border:0;border-radius:10px;padding:12px 18px;font-size:15px;margin-top:20px;'
            . 'background:#22c55e;color:#052e16;font-weight:700}'
            . '.note{font-size:13px;color:#94a3b8}.err{background:#7f1d1d;color:#fecaca;border-radius:10px;padding:10px 12px}'
            . 'a{color:#93c5fd}</style></head><body><div class="card">'
            . '<h1>دخول Whats360</h1>'
            . '<p>عشان تربط IFTTT بحساب Whats360، الصق توكن الـAPI بتاع الحساب. '
            . 'هتلاقيه في لوحة Whats360 ← <strong>المطورين (API)</strong>.</p>'
            . $err
            . '<form method="post" action="' . htmlspecialchars($actionUrl, ENT_QUOTES, 'UTF-8') . '">' . $hidden
            . '<label for="api_token">توكن الـAPI</label>'
            . '<input class="tok" id="api_token" type="password" name="api_token" dir="ltr" autocomplete="off" required>'
            . '<button type="submit">دخول وربط IFTTT</button></form>'
            . '<p class="note">التوكن بيتحقق منه عند Whats360 قبل أي حاجة، وبيتخزن مشفّر عند الخدمة عشان الأبلت يشتغل بعد كده.</p>'
            . '</div></body></html>';
    }

    /**
     * صفحة الدليل الحية اللي الخدمة نفسها بتقدمها (عربي + إنجليزي).
     * المستودع على جيت هاب بيشاور على الصفحة دي، فمفيش نسخة مكررة بتتفرّق مع الوقت.
     */
    public static function docs(): string
    {
        $base = htmlspecialchars((string) Config::get('public_base', ''), ENT_QUOTES, 'UTF-8');

        $css = 'body{font-family:system-ui,"Segoe UI",Tahoma,sans-serif;background:#0f172a;color:#e2e8f0;margin:0;padding:24px;line-height:1.9}'
            . '.wrap{max-width:880px;margin:0 auto}.card{background:#1e293b;border-radius:16px;padding:28px;margin-bottom:18px}'
            . 'h1{font-size:26px;margin:0 0 6px}h2{font-size:20px;margin:0 0 10px;color:#a5b4fc}h3{font-size:16px;color:#c7d2fe;margin:18px 0 6px}'
            . 'p,li{color:#cbd5e1}code{background:#0f172a;border:1px solid #334155;border-radius:6px;padding:2px 6px;font-size:13px;direction:ltr;display:inline-block}'
            . 'table{width:100%;border-collapse:collapse;margin:10px 0}th,td{border:1px solid #334155;padding:8px;text-align:start;font-size:14px}th{background:#0f172a;color:#a5b4fc}'
            . 'a{color:#93c5fd}.note{font-size:13px;color:#94a3b8}.ltr{direction:ltr;text-align:left}.rtl{direction:rtl;text-align:right}'
            . '.top{font-size:13px;color:#94a3b8;margin-bottom:14px}';

        $rows = static function (array $items): string {
            $out = '';
            foreach ($items as $r) {
                $out .= '<tr>';
                foreach ($r as $cell) {
                    $out .= '<td>' . htmlspecialchars((string) $cell, ENT_QUOTES, 'UTF-8') . '</td>';
                }
                $out .= '</tr>';
            }
            return $out;
        };

        // ===== إنجليزي =====
        $en = '<div class="card ltr" id="en"><h1>Whats360 for IFTTT</h1>'
            . '<p class="top">Live documentation served by the service itself. API base: <code>' . $base . '</code></p>'
            . '<h2 id="setup">Setup and connect</h2>'
            . '<ol>'
            . '<li>Open the authorize URL: <code>' . $base . '/authorize?client_id=whats360-ifttt&amp;response_type=code&amp;redirect_uri=https%3A%2F%2Fifttt.com%2Fchannels%2Fwhats360%2Fauthorize&amp;state=demo</code></li>'
            . '<li>The page asks for your Whats360 API token. In the Whats360 dashboard open <strong>Developers (API)</strong> and copy the token.</li>'
            . '<li>Paste it and press the login button. The service verifies the token against the Whats360 API, keeps only the account identity in the session and stores the token encrypted (AES-256-GCM).</li>'
            . '<li>On the permission screen press <strong>أوافق وأكمل</strong>. IFTTT receives the authorization code and exchanges it for an access token at <code>' . $base . '/token</code>.</li>'
            . '<li>Recommended: in the Whats360 dashboard open <strong>Webhooks</strong>, create a webhook with "send data", enable incoming and outgoing messages, paste the webhook URL shown on the permission screen and save. That is what makes the trigger fire immediately.</li>'
            . '</ol>'
            . '<p class="note">Revoking access: remove the app from the Whats360 dashboard, or rotate the API token there; the old connection stops working.</p>'

            . '<h2 id="trigger-new_message">Trigger: New WhatsApp message</h2>'
            . '<p>Fires every time a new WhatsApp message arrives on your connected Whats360 device. Endpoint: <code>POST ' . $base . '/ifttt/v1/triggers/new_message</code></p>'
            . '<table><tr><th>Ingredient</th><th>Type</th><th>Example</th></tr>'
            . $rows([
                ['message', 'string', 'Hello from IFTTT'],
                ['phone', 'string', '201000000000'],
                ['sender_name', 'string', 'Example Sender'],
                ['chat_jid', 'string', '201000000000@s.whatsapp.net'],
                ['media_url', 'string', '(empty when there is no media)'],
                ['created_at', 'datetime (ISO-8601)', '2026-01-01T00:00:00Z'],
            ])
            . '</table><p class="note">Every item also carries meta.id and meta.timestamp. Items come back newest first, at most limit of them; limit 0 returns an empty list.</p>'

            . '<h2 id="query-connected_devices">Query: Connected devices</h2>'
            . '<p>Returns the WhatsApp devices connected to your Whats360 account. Endpoint: <code>POST ' . $base . '/ifttt/v1/queries/connected_devices</code></p>'
            . '<table><tr><th>Ingredient</th><th>Type</th><th>Description</th></tr>'
            . $rows([['device_name', 'string', 'Name of the connected WhatsApp device']])
            . '</table><p class="note">Pagination: a full page comes back with a cursor; send it back to read the next page. cursor null means there is nothing more.</p>'

            . '<h2 id="action-send_message">Action: Send message</h2>'
            . '<p>Sends a WhatsApp message from your connected Whats360 device. Endpoint: <code>POST ' . $base . '/ifttt/v1/actions/send_message</code></p>'
            . '<table><tr><th>Field</th><th>Type</th><th>Required</th><th>Notes</th></tr>'
            . $rows([
                ['message_body', 'string', 'yes', 'The message text'],
                ['phone', 'string', 'yes', 'Recipient number in international format'],
            ])
            . '</table></div>';

        // ===== عربي =====
        $ar = '<div class="card rtl" id="ar" dir="rtl"><h1>Whats360 على IFTTT</h1>'
            . '<p class="top">الدليل الحي اللي الخدمة نفسها بتقدمه. قاعدة الـAPI: <code>' . $base . '</code></p>'
            . '<h2 id="setup-ar">الربط والتهيئة</h2>'
            . '<ol>'
            . '<li>افتح رابط التفويض: <code>' . $base . '/authorize?client_id=whats360-ifttt&amp;response_type=code&amp;redirect_uri=https%3A%2F%2Fifttt.com%2Fchannels%2Fwhats360%2Fauthorize&amp;state=demo</code></li>'
            . '<li>الصفحة بتطلب توكن الـAPI بتاع حساب Whats360. من لوحة Whats360 افتح <strong>المطورين (API)</strong> وانسخ التوكن.</li>'
            . '<li>الصقه واضغط زر الدخول. الخدمة بتتحقق من التوكن عند Whats360، وبتحفظ هوية الحساب بس في الجلسة، والتوكن بيتخزن مشفّر (AES-256-GCM).</li>'
            . '<li>في شاشة الصلاحيات اضغط <strong>أوافق وأكمل</strong>. IFTTT بياخد كود التفويض ويحوّله لتوكن وصول من <code>' . $base . '/token</code>.</li>'
            . '<li>خطوة مستحسنة: من لوحة Whats360 افتح <strong>الويب هوك</strong> ← «جديد» ← «إرسال بيانات» ← فعّل «رسالة واردة» و«رسالة مرسلة» ← الصق رابط الويب هوك اللي ظاهر في شاشة الموافقة ← حفظ. ده اللي بيخلي المشغّل يشتغل فوراً.</li>'
            . '</ol>'
            . '<p class="note">لإلغاء الوصول: احذف التطبيق من لوحة Whats360، أو غيّر التوكن من اللوحة فيبطل الربط القديم.</p>'

            . '<h2 id="trigger-new_message-ar">المشغّل: رسالة واتساب جديدة</h2>'
            . '<p>بيشتغل كل مرة توصل رسالة واتساب جديدة على جهاز Whats360 المتصل بحسابك. الـendpoint: <code>POST ' . $base . '/ifttt/v1/triggers/new_message</code></p>'
            . '<table><tr><th>المكوّن</th><th>النوع</th><th>مثال</th></tr>'
            . $rows([
                ['message', 'نص', 'Hello from IFTTT'],
                ['phone', 'نص', '201000000000'],
                ['sender_name', 'نص', 'Example Sender'],
                ['chat_jid', 'نص', '201000000000@s.whatsapp.net'],
                ['media_url', 'نص', '(فاضي لو الرسالة من غير مرفق)'],
                ['created_at', 'تاريخ ووقت ISO-8601', '2026-01-01T00:00:00Z'],
            ])
            . '</table><p class="note">كل عنصر بيرجع معاه meta.id و meta.timestamp. العناصر من الأحدث للأقدم، بعدد أقصاه limit، و limit 0 بيرجع قائمة فاضية.</p>'

            . '<h2 id="query-connected_devices-ar">الاستعلام: الأجهزة المتصلة</h2>'
            . '<p>بيرجع أجهزة واتساب المتصلة بحساب Whats360 بتاعك. الـendpoint: <code>POST ' . $base . '/ifttt/v1/queries/connected_devices</code></p>'
            . '<table><tr><th>المكوّن</th><th>النوع</th><th>الوصف</th></tr>'
            . $rows([['device_name', 'نص', 'اسم جهاز واتساب المتصل']])
            . '</table><p class="note">الصفحات: لما ترجع صفحة كاملة بييجي معاها cursor، ابعتّه تاني لقراءة الصفحة اللي بعدها. cursor فاضي معناه مفيش صفحات تانية.</p>'

            . '<h2 id="action-send_message-ar">الإجراء: إرسال رسالة</h2>'
            . '<p>بيبعت رسالة واتساب من جهاز Whats360 المتصل بحسابك. الـendpoint: <code>POST ' . $base . '/ifttt/v1/actions/send_message</code></p>'
            . '<table><tr><th>الحقل</th><th>النوع</th><th>مطلوب</th><th>ملاحظات</th></tr>'
            . $rows([
                ['message_body', 'نص', 'نعم', 'نص الرسالة'],
                ['phone', 'نص', 'نعم', 'رقم المستلم بالصيغة الدولية'],
            ])
            . '</table></div>';

        return '<!doctype html><html lang="en"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<title>Whats360 for IFTTT — documentation</title><style>' . $css . '</style></head><body>'
            . '<div class="wrap">' . $en . $ar . '</div></body></html>';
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
