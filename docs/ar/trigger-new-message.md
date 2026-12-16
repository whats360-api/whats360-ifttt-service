# المشغّل: رسالة واتساب جديدة

الصفحة الحية: https://w360oct.alwaysdata.net/ifttt-staging/docs#trigger-new_message

بيشتغل كل مرة توصل رسالة واتساب جديدة على جهاز Whats360 المتصل بحسابك.

الـendpoint: `POST https://w360oct.alwaysdata.net/ifttt-staging/ifttt/v1/triggers/new_message`

| المكوّن | النوع | مثال |
| --- | --- | --- |
| message | نص | Hello from IFTTT |
| phone | نص | 201000000000 |
| sender_name | نص | Example Sender |
| chat_jid | نص | 201000000000@s.whatsapp.net |
| media_url | نص | (فاضي لو الرسالة من غير مرفق) |
| created_at | تاريخ ووقت ISO-8601 | 2026-01-01T00:00:00Z |

كل عنصر بيرجع معاه `meta.id` و`meta.timestamp`. العناصر بتيجي من الأحدث للأقدم، بعدد أقصاه `limit`، و`limit: 0` بيرجع قائمة فاضية.
