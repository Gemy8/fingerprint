<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// محتاج مهمة مجدولة واحدة على السيرفر بتشغّل:  php artisan schedule:run  كل دقيقة.
// سحب البصمات من الجهاز بياخد دقيقة أو أكتر (الجهاز فيه آلاف البصمات)، فبنشغّله
// في نفس العملية بدل runInBackground عشان يشتغل حتى لو السيرفر مقفّل proc_open.
// withoutOverlapping بيمنع تشغيلين في نفس الوقت.
Schedule::command('attendance:sync')
    ->everyFiveMinutes()
    ->withoutOverlapping(10);
