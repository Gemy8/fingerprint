<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Filament\Resources\Users\UsersStyle;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    public function mount(): void
    {
        parent::mount();
        UsersStyle::register();
    }

    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()->extraAttributes(['class' => 'rb-btn rb-primary']);
    }

    protected function getCreateAnotherFormAction(): Action
    {
        return parent::getCreateAnotherFormAction()->extraAttributes(['class' => 'rb-btn rb-soft']);
    }

    protected function getCancelFormAction(): Action
    {
        return parent::getCancelFormAction()->extraAttributes(['class' => 'rb-btn rb-cancel']);
    }

    protected function afterCreate(): void
    {
        $roles = $this->data['roles'] ?? [];
        if ($roles) {
            $this->record->syncRoles($roles);
        }
    }
}
