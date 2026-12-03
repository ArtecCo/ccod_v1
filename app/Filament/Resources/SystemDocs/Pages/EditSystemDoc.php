<?php

namespace App\Filament\Resources\SystemDocs\Pages;

use App\Filament\Resources\SystemDocs\SystemDocResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSystemDoc extends EditRecord
{
    protected static string $resource = SystemDocResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
