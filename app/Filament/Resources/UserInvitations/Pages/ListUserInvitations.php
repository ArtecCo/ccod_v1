<?php

namespace App\Filament\Resources\UserInvitations\Pages;

use App\Filament\Resources\UserInvitations\UserInvitationResource;
use App\Models\Developer;
use App\Models\User;
use App\Models\UserInvitation;
use App\Services\AuditLogger;
use Filament\Actions\CreateAction;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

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
                ->successNotification(null)
                ->mutateDataUsing(function (array $data) use (&$plainToken): array {
                    $plainToken = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
                    $guard = Filament::getCurrentPanel()?->getAuthGuard() ?? 'web';
                    $creator = auth()->guard($guard)->user();

                    $data['email'] = mb_strtolower(trim((string) $data['email']));
                    $data['token_hash'] = hash('sha256', $plainToken);
                    $data['created_by_user_id'] = $creator instanceof User ? $creator->getAuthIdentifier() : null;
                    $data['created_by_developer_id'] = $creator instanceof Developer ? $creator->getAuthIdentifier() : null;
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
                            'created_by_type' => $record->created_by_developer_id ? 'developer' : 'user',
                            'expires_at' => $record->expires_at?->toIso8601String(),
                        ],
                        logName: 'Access',
                        tags: ['invitation', 'created'],
                    );

                    $url = route('invitations.register.show', ['token' => $plainToken]);
                    session()->put('user_invitation_links.'.$record->getKey(), $url);

                    Notification::make()
                        ->title('Invitation created')
                        ->body('The invitation for '.$record->email.' is ready. Use Copy link in the invitation row to share it.')
                        ->success()
                        ->send();
                }),
        ];
    }
}
