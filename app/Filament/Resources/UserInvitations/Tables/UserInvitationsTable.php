<?php

namespace App\Filament\Resources\UserInvitations\Tables;

use App\Models\UserInvitation;
use App\Services\AuditLogger;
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
                Action::make('revoke')
                    ->label('Revoke')
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Revoke invitation')
                    ->modalDescription('The registration link will stop working immediately.')
                    ->visible(fn (UserInvitation $record): bool => $record->isPending())
                    ->action(function (UserInvitation $record): void {
                        $record->forceFill([
                            'revoked_at' => now(),
                            'revoked_by_user_id' => auth()->guard('web')->id(),
                        ])->save();

                        app(AuditLogger::class)->log(
                            event: 'Invitation Revoked',
                            description: 'A user invitation was revoked.',
                            subject: $record,
                            properties: ['invited_email' => $record->email],
                            logName: 'Access',
                            tags: ['invitation', 'revoked'],
                        );

                        Notification::make()->title('Invitation revoked')->success()->send();
                    }),
            ])
            ->bulkActions([]);
    }
}
