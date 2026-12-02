<?php

namespace App\Filament\Resources\UserInvitations\Pages;

use App\Filament\Resources\UserInvitations\UserInvitationResource;
use App\Models\UserInvitation;
use App\Services\AuditLogger;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\HtmlString;

class ListUserInvitations extends ListRecords
{
    protected static string $resource = UserInvitationResource::class;

    protected function getHeaderActions(): array
    {
        $plainToken = null;

        return [
            CreateAction::make()
                ->label('Create invitation')
                ->modalHeading('Create user invitation')
                ->modalDescription('Enter the employee email address. The registration link will be valid for 24 hours and can only be used once.')
                ->modalWidth('3xl')
                ->modalSubmitActionLabel('Create invitation')
                ->createAnother(false)
                ->mutateDataUsing(function (array $data) use (&$plainToken): array {
                    $plainToken = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
                    $creator = auth()->guard('web')->user();

                    $data['email'] = mb_strtolower(trim((string) $data['email']));
                    $data['token_hash'] = hash('sha256', $plainToken);
                    $data['created_by_user_id'] = $creator?->getAuthIdentifier();
                    $data['created_by_name'] = $creator?->name;
                    $data['created_by_email'] = $creator?->email;
                    $data['expires_at'] = now()->addHours(24);

                    return $data;
                })
                ->after(function (UserInvitation $record) use (&$plainToken): void {
                    app(AuditLogger::class)->log(
                        event: 'Invitation Created',
                        description: 'A one-time user registration invitation was created.',
                        subject: $record,
                        properties: [
                            'invited_email' => $record->email,
                            'expires_at' => $record->expires_at?->toIso8601String(),
                        ],
                        logName: 'Access',
                        tags: ['invitation', 'created'],
                    );

                    $url = route('invitations.register.show', ['token' => $plainToken]);

                    Notification::make()
                        ->title('Invitation created')
                        ->body(new HtmlString(
                            '<div class="space-y-2"><p>Copy and share this link with the invited employee. It expires in 24 hours and can only be used once.</p><input readonly onclick="this.select()" value="'.e($url).'" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-900" /></div>'
                        ))
                        ->persistent()
                        ->success()
                        ->send();
                }),
        ];
    }
}
