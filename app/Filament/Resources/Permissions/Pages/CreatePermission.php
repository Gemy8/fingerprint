<?php

namespace App\Filament\Resources\Permissions\Pages;

use App\Filament\Resources\Permissions\PermissionResource;
use App\Filament\Resources\Permissions\PermissionsStyle;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;

class CreatePermission extends CreateRecord
{
    protected static string $resource = PermissionResource::class;

    public function mount(): void
    {
        PermissionsStyle::register();
        parent::mount();
    }

    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()->extraAttributes(['class' => 'rb-primary']);
    }

    protected function getCreateAnotherFormAction(): Action
    {
        return parent::getCreateAnotherFormAction()->extraAttributes(['class' => 'rb-soft']);
    }

    protected function getCancelFormAction(): Action
    {
        return parent::getCancelFormAction()->extraAttributes(['class' => 'rb-cancel']);
    }
}
