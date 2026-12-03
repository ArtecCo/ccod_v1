<?php

namespace App\Filament\Resources\SystemDocModules\Pages;

use App\Filament\Resources\SystemDocModules\SystemDocModuleResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSystemDocModules extends ListRecords
{
    protected static string $resource = SystemDocModuleResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
