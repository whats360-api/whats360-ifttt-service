# الاستعلام: الأجهزة المتصلة

الصفحة الحية: https://w360oct.alwaysdata.net/ifttt-staging/docs#query-connected_devices

بيرجع أجهزة واتساب المتصلة بحساب Whats360 بتاعك.

الـendpoint: `POST https://w360oct.alwaysdata.net/ifttt-staging/ifttt/v1/queries/connected_devices`

| المكوّن | النوع | الوصف |
| --- | --- | --- |
| device_name | نص | اسم جهاز واتساب المتصل |

الصفحات: لما ترجع صفحة كاملة بييجي معاها `cursor`، ابعتّه تاني عشان تقرا الصفحة اللي بعدها. و`cursor: null` في الرد معناه مفيش صفحات تانية.
