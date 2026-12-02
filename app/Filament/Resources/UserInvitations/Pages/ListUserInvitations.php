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
                ->successNotification(null)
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
                    $escapedUrl = e($url);

                    Notification::make()
                        ->title('Invitation created')
                        ->body(new HtmlString(
                            '<div class="space-y-3">'.
                                '<p>Share this one-time registration link with <strong>'.e($record->email).'</strong>. It expires in 24 hours.</p>'.
                                '<div class="flex flex-col gap-2 sm:flex-row">'.
                                    '<input id="invitation-link-'.e((string) $record->getKey()).'" readonly value="'.$escapedUrl.'" onclick="this.select()" class="min-w-0 flex-1 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-950 shadow-sm dark:border-white/10 dark:bg-gray-900 dark:text-white" />'.
                                    '<button type="button" onclick="const input=this.parentElement.querySelector(\'input\'); input.select(); if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(input.value).then(() => { this.textContent = \'Copied!\'; }).catch(() => { document.execCommand(\'copy\'); this.textContent = \'Copied!\'; }); } else { document.execCommand(\'copy\'); this.textContent = \'Copied!\'; }" class="inline-flex items-center justify-center rounded-lg bg-primary-600 px-4 py-2 text-sm font-semibold text-white hover:bg-primary-500">Copy link</button>'.
                                '</div>'.
                            '</div>'
                        ))
                        ->persistent()
                        ->success()
                        ->send();
                }),
        ];
    }
}
