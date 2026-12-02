<?php

namespace App\Filament\Resources\UserInvitations\Pages;

use App\Filament\Resources\UserInvitations\UserInvitationResource;
use App\Services\AuditLogger;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class CreateUserInvitation extends CreateRecord
{
    protected static string $resource = UserInvitationResource::class;

    private ?string $plainToken = null;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->plainToken = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $creator = auth()->guard('web')->user();

        $data['email'] = mb_strtolower(trim((string) $data['email']));
        $data['token_hash'] = hash('sha256', $this->plainToken);
        $data['created_by_user_id'] = $creator?->getAuthIdentifier();
        $data['created_by_name'] = $creator?->name;
        $data['created_by_email'] = $creator?->email;
        $data['expires_at'] = now()->addHours(24);

        return $data;
    }

    protected function afterCreate(): void
    {
        app(AuditLogger::class)->log(
            event: 'Invitation Created',
            description: 'A one-time user registration invitation was created.',
            subject: $this->record,
            properties: [
                'invited_email' => $this->record->email,
                'expires_at' => $this->record->expires_at?->toIso8601String(),
            ],
            logName: 'Access',
            tags: ['invitation', 'created'],
        );

        $url = route('invitations.register.show', ['token' => $this->plainToken]);

        Notification::make()
            ->title('Invitation created')
            ->body(new HtmlString(
                '<div class="space-y-2"><p>Copy and share this link with the invited employee. It expires in 24 hours and can only be used once.</p><input readonly onclick="this.select()" value="'.e($url).'" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-900" /></div>'
            ))
            ->persistent()
            ->success()
            ->send();
    }

    protected function getRedirectUrl(): string
    {
        return UserInvitationResource::getUrl('index');
    }
}
