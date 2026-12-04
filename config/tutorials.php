<?php

/*
 | شروحات الفيديو. الصق رابط الفيديو في خانة 'url' لكل شرح.
 | يقبل: رابط يوتيوب عادي (watch) أو youtu.be أو embed أو shorts، أو أي رابط تضمين https (مثل Bunny Stream).
 | لو الخانة فاضية: الكارت يظهر "قريباً" وزرار "شرح الصفحة" ما بيظهرش في الصفحة.
 | 'path' هو مسار الصفحة داخل لوحة الأدمن (مثلاً admin/shifts).
 */

return [
    [
        'key' => 'shifts',
        'section' => 'التهيئة',
        'title' => 'الورديات',
        'description' => 'إزاي تضيف وردية وتحدد مواعيدها وأيام العمل.',
        'path' => 'shifts',
        'url' => 'https://youtu.be/2QI2qgowu-0?si=u5DBbV0YB1nUPcjG',
    ],
    [
        'key' => 'departments',
        'section' => 'التهيئة',
        'title' => 'الأقسام',
        'description' => 'إضافة الأقسام وربط الموظفين بيها.',
        'path' => 'departments',
        'url' => 'https://youtu.be/yukgSegHs3Y?si=AczRe3j9LVfHijdT',
    ],
    [
        'key' => 'payroll-settings',
        'section' => 'التهيئة',
        'title' => 'إعداد المرتبات',
        'description' => 'سياسة التأخير والانصراف المبكر والساعات الإضافية وأيام الشهر.',
        'path' => 'payroll-settings',
        'url' => 'https://youtu.be/qQxCSASaor8?si=Mb34wa-vvXNNYQdQ',
    ],
    [
        'key' => 'employees',
        'section' => 'التهيئة',
        'title' => 'الموظفون',
        'description' => 'إضافة موظف وبياناته ومرتبه ورصيد إجازاته ووردياته.',
        'path' => 'employees',
        'url' => 'https://youtu.be/mWtnFDDTQsA?si=PPVhotGNA4qsp5K7',
    ],
    [
        'key' => 'bulk-shifts',
        'section' => 'التهيئة',
        'title' => 'تعيين ورديات جماعي',
        'description' => 'تعيين وردية لعدة موظفين مرة واحدة في تواريخ من التقويم.',
        'path' => 'bulk-shift-assignment',
        'url' => 'https://youtu.be/OGjWgKAoB9c?si=kdvNH-PA9ftMDflQ',
    ],
    [
        'key' => 'official-holidays',
        'section' => 'التهيئة',
        'title' => 'الإجازات الرسمية',
        'description' => 'تسجيل الإجازات الرسمية وتأثيرها على الحضور.',
        'path' => 'official-holidays',
        'url' => 'https://youtu.be/Itsxf4qUuXg?si=ZZ-zfaLlPA-gZMsy',
    ],
    [
        'key' => 'attendance-upload',
        'section' => 'التشغيل',
        'title' => 'رفع ملف الحضور',
        'description' => 'رفع ملف البصمة ومراجعة التعارضات واعتماد الاستيراد.',
        'path' => 'excel-import',
        'url' => 'https://youtu.be/Wy3nBQvwOyo?si=R5lrvQqHAeX5COqP',
    ],
    [
        'key' => 'payroll',
        'section' => 'التشغيل',
        'title' => 'كشف المرتبات',
        'description' => 'حساب كشف المرتبات وفهم المستحقات والخصومات والصافي.',
        'path' => 'payroll-calculator',
        'url' => 'https://youtu.be/DUSMVn-WqoA?si=voN7JooZwL14uih9',
    ],
    [
        'key' => 'loans',
        'section' => 'التشغيل',
        'title' => 'سلف الموظفين',
        'description' => 'تسجيل سلفة وتقسيطها على شهور ومتابعة حالتها.',
        'path' => 'employee-loans',
        'url' => 'https://youtu.be/4i_uTDLFV7E?si=77MTfHED2G9748c8',
    ],
    [
        'key' => 'leaves',
        'section' => 'التشغيل',
        'title' => 'الإجازات والأذونات',
        'description' => 'تسجيل طلب إجازة أو إذن ومراجعته واعتماده.',
        'path' => 'leave-requests',
        'url' => 'https://youtu.be/waMrCW7xo04?si=dGdUh_dI0rgmIffH',
    ],
    [
        'key' => 'adjustments',
        'section' => 'التشغيل',
        'title' => 'المكافآت والخصومات',
        'description' => 'إضافة مكافأة أو خصم لموظف وتأثيرها على المرتب.',
        'path' => 'payroll-adjustments',
        'url' => 'https://youtu.be/9Bi1M8ltI6M?si=6yyDb-Os-c6o7jA2',
    ],
];
