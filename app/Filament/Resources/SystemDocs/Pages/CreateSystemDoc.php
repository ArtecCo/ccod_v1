<?php

namespace App\Filament\Resources\SystemDocs\Pages;

use App\Filament\Resources\SystemDocs\SystemDocResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSystemDoc extends CreateRecord
{
    protected static string $resource = SystemDocResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['author_id'] = auth()->guard('developers')->id();

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
