<?php

namespace App\Filament\Resources\DeveloperInvitations\Pages;

use App\Filament\Resources\DeveloperInvitations\DeveloperInvitationResource;
use App\Models\Developer;
use App\Models\DeveloperInvitation;
use App\Services\AuditLogger;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListDeveloperInvitations extends ListRecords
{
    protected static string $resource = DeveloperInvitationResource::class;

    protected function getHeaderActions(): array
    {
        $plainToken = null;

        return [
            CreateAction::make()
                ->label('Create Developer invitation')
                ->modalHeading('Invite a Developer')
                ->modalDescription('The registration link will be valid for 24 hours and can only be used once.')
                ->modalWidth('3xl')
                ->modalSubmitActionLabel('Create invitation')
                ->createAnother(false)
                ->successNotification(null)
                ->mutateDataUsing(function (array $data) use (&$plainToken): array {
                    $plainToken = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
                    /** @var Developer $creator */
                    $creator = auth()->guard('developers')->user();

                    $data['email'] = mb_strtolower(trim((string) $data['email']));
                    $data['token_hash'] = hash('sha256', $plainToken);
                    $data['created_by_developer_id'] = $creator->getAuthIdentifier();
                    $data['created_by_name'] = $creator->name;
                    $data['created_by_email'] = $creator->email;
                    $data['expires_at'] = now()->addHours(24);

                    return $data;
                })
                ->after(function (DeveloperInvitation $record) use (&$plainToken): void {
                    app(AuditLogger::class)->log(
                        event: 'Developer Invitation Created',
                        description: 'A one-time Developer registration invitation was created.',
                        subject: $record,
                        properties: ['invited_email' => $record->email, 'expires_at' => $record->expires_at?->toIso8601String()],
                        logName: 'Access',
                        tags: ['developer_invitation', 'created'],
                    );

                    session()->put('developer_invitation_links.'.$record->getKey(), route('developer-invitations.register.show', ['token' => $plainToken]));

                    Notification::make()
                        ->title('Developer invitation created')
                        ->body('The invitation for '.$record->email.' is ready. Use Copy link in the invitation row to share it.')
                        ->success()
                        ->send();
                }),
        ];
    }
}
