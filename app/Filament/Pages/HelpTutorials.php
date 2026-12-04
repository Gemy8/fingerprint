<?php

namespace App\Filament\Pages;

use App\Support\Tutorials;
use BackedEnum;
use Filament\Pages\Page;
use UnitEnum;

class HelpTutorials extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-play-circle';

    protected static UnitEnum|string|null $navigationGroup = 'المساعدة';

    protected static ?int $navigationSort = 9999;

    protected static ?string $navigationLabel = 'الشروحات';

    protected static ?string $title = 'الشروحات';

    protected static ?string $slug = 'help';

    protected ?string $subheading = 'فيديوهات قصيرة بتشرح كل صفحة في البرنامج خطوة بخطوة.';

    protected string $view = 'filament.pages.help-tutorials';

    public static function canAccess(): bool
    {
        return auth()->check();
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }

    /** @return array<string, array<int, array<string, mixed>>> */
    public function sections(): array
    {
        return collect(Tutorials::all())->groupBy('section')->map->all()->all();
    }
}
