<?php

namespace App\Filament\Resources\DeveloperInvitations\Tables;

use App\Models\Developer;
use App\Models\DeveloperInvitation;
use App\Services\AuditLogger;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DeveloperInvitationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('email')->label('Invited email')->searchable()->copyable(),
                TextColumn::make('created_by_name')->label('Created by')->placeholder('Former Developer'),
                TextColumn::make('created_at')->label('Created')->dateTime('Y-m-d H:i')->sortable(),
                TextColumn::make('expires_at')->label('Expires')->dateTime('Y-m-d H:i')->sortable(),
                TextColumn::make('status')->label('Status')->state(fn (DeveloperInvitation $record): string => $record->statusLabel())->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Accepted' => 'success',
                        'Pending' => 'info',
                        'Revoked' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('redeemedBy.name')->label('Registered Developer')->placeholder('—'),
            ])
            ->actions([
                Action::make('copy_link')
                    ->label('Copy link')
                    ->icon('heroicon-o-clipboard')
                    ->color('gray')
                    ->visible(fn (DeveloperInvitation $record): bool => $record->isPending()
                        && session()->has('developer_invitation_links.'.$record->getKey()))
                    ->extraAttributes(fn (DeveloperInvitation $record): array => [
                        'data-copy-text' => session()->get('developer_invitation_links.'.$record->getKey()),
                    ])
                    ->alpineClickHandler("(async () => { const value = \$el.dataset.copyText; if (!value) return; try { if (navigator.clipboard && window.isSecureContext) { await navigator.clipboard.writeText(value); } else { const field = document.createElement('textarea'); field.value = value; field.setAttribute('readonly', ''); field.style.position = 'fixed'; field.style.opacity = '0'; document.body.appendChild(field); field.select(); const copied = document.execCommand('copy'); field.remove(); if (!copied) throw new Error('Copy failed'); } \$el.innerText = 'Copied'; setTimeout(() => { \$el.innerText = 'Copy link'; }, 1800); } catch (error) { window.prompt('Copy this invitation link:', value); } })()"),
                Action::make('revoke')
                    ->label('Revoke')
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Revoke Developer invitation')
                    ->modalDescription('The registration link will stop working immediately.')
                    ->visible(fn (DeveloperInvitation $record): bool => $record->isPending())
                    ->action(function (DeveloperInvitation $record): void {
                        /** @var Developer $actor */
                        $actor = auth()->guard('developers')->user();
                        $record->forceFill([
                            'revoked_at' => now(),
                            'revoked_by_developer_id' => $actor->getAuthIdentifier(),
                        ])->save();

                        app(AuditLogger::class)->log(
                            event: 'Developer Invitation Revoked',
                            description: 'A Developer invitation was revoked.',
                            subject: $record,
                            properties: ['invited_email' => $record->email],
                            logName: 'Access',
                            tags: ['developer_invitation', 'revoked'],
                        );

                        session()->forget('developer_invitation_links.'.$record->getKey());
                        Notification::make()->title('Developer invitation revoked')->success()->send();
                    }),
            ])
            ->bulkActions([]);
    }
}
