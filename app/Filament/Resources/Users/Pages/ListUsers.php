<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Filament\Resources\Users\UsersStyle;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    public function mount(): void
    {
        parent::mount();
        UsersStyle::register();
    }

    protected function getHeaderActions(): array
    {
        return UserResource::canCreate()
            ? [CreateAction::make()->extraAttributes(['class' => 'rb-btn rb-primary'])]
            : [];
    }
}
