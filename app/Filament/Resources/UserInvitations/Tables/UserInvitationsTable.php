<?php

namespace App\Filament\Resources\UserInvitations\Tables;

use App\Models\Developer;
use App\Models\User;
use App\Models\UserInvitation;
use App\Services\AuditLogger;
use Filament\Facades\Filament;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UserInvitationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('email')->label('Invited email')->searchable()->copyable(),
                TextColumn::make('created_by_name')->label('Created by')->placeholder('Former user'),
                TextColumn::make('created_at')->label('Created')->dateTime('Y-m-d H:i')->sortable(),
                TextColumn::make('expires_at')->label('Expires')->dateTime('Y-m-d H:i')->sortable(),
                TextColumn::make('status')->label('Status')->state(fn (UserInvitation $record): string => $record->statusLabel())->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Accepted' => 'success',
                        'Pending' => 'info',
                        'Revoked' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('redeemedBy.name')->label('Registered user')->placeholder('—'),
            ])
            ->actions([
                Action::make('copy_link')
                    ->label('Copy link')
                    ->icon('heroicon-o-clipboard')
                    ->color('gray')
                    ->visible(fn (UserInvitation $record): bool => $record->isPending()
                        && session()->has('user_invitation_links.'.$record->getKey()))
                    ->extraAttributes(fn (UserInvitation $record): array => [
                        'data-copy-text' => session()->get('user_invitation_links.'.$record->getKey()),
                    ])
                    ->alpineClickHandler("(async () => { const value = \$el.dataset.copyText; if (!value) return; try { if (navigator.clipboard && window.isSecureContext) { await navigator.clipboard.writeText(value); } else { const field = document.createElement('textarea'); field.value = value; field.setAttribute('readonly', ''); field.style.position = 'fixed'; field.style.opacity = '0'; document.body.appendChild(field); field.select(); const copied = document.execCommand('copy'); field.remove(); if (!copied) throw new Error('Copy failed'); } \$el.innerText = 'Copied'; setTimeout(() => { \$el.innerText = 'Copy link'; }, 1800); } catch (error) { window.prompt('Copy this invitation link:', value); } })()"),
                Action::make('revoke')
                    ->label('Revoke')
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Revoke invitation')
                    ->modalDescription('The registration link will stop working immediately.')
                    ->visible(fn (UserInvitation $record): bool => $record->isPending())
                    ->action(function (UserInvitation $record): void {
                        $guard = Filament::getCurrentPanel()?->getAuthGuard() ?? 'web';
                        $actor = auth()->guard($guard)->user();

                        $record->forceFill([
                            'revoked_at' => now(),
                            'revoked_by_user_id' => $actor instanceof User ? $actor->getAuthIdentifier() : null,
                            'revoked_by_developer_id' => $actor instanceof Developer ? $actor->getAuthIdentifier() : null,
                        ])->save();

                        app(AuditLogger::class)->log(
                            event: 'Invitation Revoked',
                            description: 'A user invitation was revoked.',
                            subject: $record,
                            properties: [
                                'invited_email' => $record->email,
                                'revoked_by_type' => $actor instanceof Developer ? 'developer' : 'user',
                            ],
                            logName: 'Access',
                            tags: ['invitation', 'revoked'],
                        );

                        session()->forget('user_invitation_links.'.$record->getKey());
                        Notification::make()->title('Invitation revoked')->success()->send();
                    }),
            ])
            ->bulkActions([]);
    }
}
