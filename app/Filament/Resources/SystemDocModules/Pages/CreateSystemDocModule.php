<?php

namespace App\Filament\Resources\SystemDocModules\Pages;

use App\Filament\Resources\SystemDocModules\SystemDocModuleResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSystemDocModule extends CreateRecord
{
    protected static string $resource = SystemDocModuleResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
