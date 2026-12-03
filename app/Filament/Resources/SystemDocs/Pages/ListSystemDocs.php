<?php

namespace App\Filament\Resources\SystemDocs\Pages;

use App\Filament\Resources\SystemDocs\SystemDocResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSystemDocs extends ListRecords
{
    protected static string $resource = SystemDocResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
