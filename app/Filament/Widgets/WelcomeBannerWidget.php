<?php

namespace App\Filament\Widgets;

use App\Models\Company;
use Filament\Widgets\Widget;

class WelcomeBannerWidget extends Widget
{
    protected string $view = 'filament.widgets.welcome-banner-widget';

    protected int | string | array $columnSpan = 'full';

    protected static ?int $sort = -100;

    protected function getViewData(): array
    {
        $now = now('Africa/Cairo');
        $hour = (int) $now->format('G');

        [$greeting, $message] = match (true) {
            $hour >= 5 && $hour < 12 => ['صباح الخير', 'يوم جديد وبداية موفقة، تابع حضور فريقك وأنجز مهامك بسهولة.'],
            $hour >= 12 && $hour < 17 => ['طاب يومك', 'نتمنى لك يومًا مثمرًا، كل ما تحتاجه عن الحضور والرواتب في مكان واحد.'],
            $hour >= 17 && $hour < 22 => ['مساء الخير', 'راجع ملخص اليوم قبل نهاية العمل، وكل شيء واضح أمامك.'],
            default => ['مساء الخير', 'نتمنى لك مساءً هادئًا، بياناتك محدثة وجاهزة عند الحاجة.'],
        };

        $user = auth()->user();
        $companyName = null;

        if ($user && ! ($user->hasRole('super_admin') ?? false) && ! empty($user->company_id)) {
            $companyName = Company::query()->whereKey($user->company_id)->value('name');
        }

        return [
            'greeting' => $greeting,
            'message' => $message,
            'userName' => $user?->name,
            'companyName' => $companyName,
            'dateLabel' => $now->locale('ar')->translatedFormat('l j F Y'),
        ];
    }
}
