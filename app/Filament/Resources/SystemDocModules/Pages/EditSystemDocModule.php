<?php

namespace App\Filament\Resources\SystemDocModules\Pages;

use App\Filament\Resources\SystemDocModules\SystemDocModuleResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSystemDocModule extends EditRecord
{
    protected static string $resource = SystemDocModuleResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()->visible(fn (): bool => ! $this->record->articles()->exists())];
    }
}
