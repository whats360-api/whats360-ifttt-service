# خطة الـ١٢ أبلت — Whats360 على IFTTT

الشرط الرسمي: «at least twelve published Applets» قبل الإطلاق (مؤكد من صفحة الـFAQ ومن صفحة Publish).
كل أبلت هنا بيستخدم حاجة واحدة من خدمتنا: إما **الـaction** بتاعنا (إرسال واتساب) أو **الـtrigger** بتاعنا (رسالة واردة/مرسلة).

---

## أ) أبلتات بتستخدم الـaction بتاعنا (خدمة تانية → واتساب)

| # | الاسم | Trigger (من خدمة تانية) | Action (عندنا) | الوصف بسطر |
|---|---|---|---|---|
| 1 | صف جديد في Google Sheets → واتساب | Google Sheets: New row in spreadsheet | Send WhatsApp message | لما يتضاف صف (أوردر، ليد، فاتورة) يوصلك على واتساب فوراً |
| 2 | إيميل جديد من عميل → واتساب | Gmail: New email matching search | Send WhatsApp message | حدّد مُرسِل أو كلمة في الموضوع، وكل إيميل جديد يوصلك واتساب |
| 3 | تذكير بموعد قبل ربع ساعة | Google Calendar: Event starts | Send WhatsApp message | تذكير على واتساب قبل أي موعد في تقويمك |
| 4 | Webhook → واتساب | Webhooks: Receive a web request | Send WhatsApp message | أي نظام عندك يقدر يبعتلك واتساب بـPOST بسيط |
| 5 | أوردر جديد من Shopify → واتساب | Shopify: New order | Send WhatsApp message | تنبيه فوري لكل أوردر جديد |
| 6 | دفعة جديدة من Stripe → واتساب | Stripe: New payment | Send WhatsApp message | تعرف بالفلوس اللي دخلت من غير ما تفتح الداشبورد |
| 7 | خبر جديد من RSS → واتساب | RSS Feed: New feed item | Send WhatsApp message | تابع أي موقع أو مدونة على واتساب |
| 8 | رسالة Slack في قناة → واتساب | Slack: New message in channel | Send WhatsApp message | اللي بيحصل في الشغل يوصل على تليفونك |

## ب) أبلتات بتستخدم الـtrigger بتاعنا (واتساب → خدمة تانية)

| # | الاسم | Trigger (عندنا) | Action (خدمة تانية) | الوصف بسطر |
|---|---|---|---|---|
| 9 | سجّل كل رسالة واردة في Google Sheets | New WhatsApp message | Google Sheets: Add row | أرشيف كامل لكل رسالة، بالاسم والرقم والوقت |
| 10 | رسالة واردة → إشعار في Slack | New WhatsApp message | Slack: Post to channel | الفريق يشوف رسائل العملاء لحظة بلحظة |
| 11 | رسالة واردة → إيميل | New WhatsApp message | Email: Send me an email | لو مش على واتساب، الرسالة توصلك على الميل |
| 12 | رسالة واردة → مهمة في Todoist | New WhatsApp message | Todoist: Create task | حوّل أي رسالة لمهمة بضغطة |

---

## ملاحظات تنفيذ
- كل أبلت لازم **لوجو أبيض 620×620 SVG على خلفية شفافة** + وصف واضح + مفيش placeholders (دي أسباب الرفض الرسمية).
- الأبلتات ٩–١٢ محتاجة الويب هوك شغال عند التاجر، لأنها بتعتمد على الـfeed. الأبلتات ١–٨ مش محتاجة الويب هوك (الـaction بس).
- **الاحتكاك:** الأبلتات ١–٨ بتشتغل أول ما التاجر يعمل connect. الأبلتات ٩–١٢ محتاجة خطوة الويب هوك، ولازم ده يتكتب في وصف الأبلت نفسه عشان التاجر ميتفاجئش.
- الأفضل نبدأ بالـ٨ بتوع الـaction لأنهم بيدّوا قيمة من غير أي خطوة زيادة.
