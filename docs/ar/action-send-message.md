# الإجراء: إرسال رسالة

الصفحة الحية: https://w360oct.alwaysdata.net/ifttt-staging/docs#action-send_message

بيبعت رسالة واتساب من جهاز Whats360 المتصل بحسابك.

الـendpoint: `POST https://w360oct.alwaysdata.net/ifttt-staging/ifttt/v1/actions/send_message`

| الحقل | النوع | مطلوب | ملاحظات |
| --- | --- | --- | --- |
| message_body | نص | نعم | نص الرسالة |
| phone | نص | نعم | رقم المستلم بالصيغة الدولية |

الرد بيرجع معرّف الرسالة ورقم المستلم.
