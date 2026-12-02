<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\UserGroup;
use App\Services\MandatoryNotificationService;
use App\Services\NotificationRuleService;
use App\Models\User;
use App\Services\AuditLogger;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    private array $previousUserGroupIds = [];

    private bool $previousIsActive = false;

    protected function beforeSave(): void
    {
        $this->previousIsActive = (bool) $this->record->is_active;
        $this->previousUserGroupIds = $this->record->userGroups()
            ->pluck('user_groups.id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    protected function afterSave(): void
    {
        $user = $this->record;
        $currentGroupIds = $user->userGroups()
            ->pluck('user_groups.id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $removedGroupIds = array_values(array_diff($this->previousUserGroupIds, $currentGroupIds));
        $addedGroupIds = array_values(array_diff($currentGroupIds, $this->previousUserGroupIds));
        $ruleService = app(NotificationRuleService::class);
        $userContext = [
            'user_id' => (int) $user->getKey(),
            'user_name' => (string) $user->name,
            'user_email' => (string) $user->email,
        ];

        if ($this->previousIsActive !== (bool) $user->is_active) {
            $ruleService->trigger($user->is_active ? 'user.activated' : 'user.deactivated', $userContext + [
                'user_status' => $user->is_active ? 'ACTIVE' : 'INACTIVE',
            ]);
        }

        if ($removedGroupIds !== []) {
            foreach (UserGroup::query()->whereKey($removedGroupIds)->get() as $group) {
                $ruleService->trigger('user.group_removed', $userContext + [
                    'group_id' => (int) $group->getKey(),
                    'group_name' => (string) $group->name,
                ]);
            }
        }

        if ($addedGroupIds !== []) {
            $mandatoryService = app(MandatoryNotificationService::class);

            foreach (UserGroup::query()->whereKey($addedGroupIds)->get() as $group) {
                $mandatoryService->userAddedToGroup($group, [(int) $user->getKey()]);

            }
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->visible(fn (): bool => UserResource::canDelete($this->record)
                    && (int) auth()->guard('web')->id() !== (int) $this->record->getKey())
                ->requiresConfirmation()
                ->modalHeading('Delete user')
                ->modalDescription('This permanently deletes the user account and removes its group assignments. This action cannot be undone.')
                ->modalSubmitActionLabel('Delete user')
                ->successNotification(null)
                ->action(function (): void {
                    $record = $this->record;

                    if (! UserResource::canDelete($record)
                        || (int) auth()->guard('web')->id() === (int) $record->getKey()) {
                        abort(403);
                    }

                    $hasActiveSuperAdminRole = $record->is_active && $record->userGroups()
                        ->whereHas('role', fn ($query) => $query->where('slug', 'super_admin')->where('is_active', true))
                        ->where(fn ($query) => $query->whereNull('user_group_user.starts_at')
                            ->orWhere('user_group_user.starts_at', '<=', now()))
                        ->where(fn ($query) => $query->whereNull('user_group_user.expires_at')
                            ->orWhere('user_group_user.expires_at', '>', now()))
                        ->exists();

                    if ($hasActiveSuperAdminRole) {
                        $activeSuperAdminCount = User::query()
                            ->where('is_active', true)
                            ->whereHas('userGroups', function ($groups): void {
                                $groups->whereHas('role', fn ($query) => $query
                                    ->where('slug', 'super_admin')
                                    ->where('is_active', true))
                                    ->where(fn ($query) => $query->whereNull('user_group_user.starts_at')
                                        ->orWhere('user_group_user.starts_at', '<=', now()))
                                    ->where(fn ($query) => $query->whereNull('user_group_user.expires_at')
                                        ->orWhere('user_group_user.expires_at', '>', now()));
                            })
                            ->count();

                        if ($activeSuperAdminCount <= 1) {
                            Notification::make()
                                ->warning()
                                ->title('Cannot delete the last active Super Admin')
                                ->body('Assign another active user to the Super Admin role before deleting this account.')
                                ->send();

                            return;
                        }
                    }

                    $userId = (int) $record->getKey();
                    $userName = (string) $record->name;
                    $userEmail = (string) $record->email;

                    if (! $record->delete()) {
                        Notification::make()
                            ->danger()
                            ->title('User could not be deleted')
                            ->send();

                        return;
                    }

                    app(AuditLogger::class)->log(
                        event: 'Deleted',
                        description: 'Deleted user account',
                        subject: $record,
                        properties: [
                            'user_id' => $userId,
                            'user_name' => $userName,
                            'user_email' => $userEmail,
                        ],
                        tags: ['user', 'deleted'],
                    );

                    Notification::make()
                        ->success()
                        ->title('User deleted')
                        ->body($userName.' ('.$userEmail.') was permanently deleted.')
                        ->send();

                    $this->redirect(UserResource::getUrl('index'));
                }),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return UserResource::getUrl('index');
    }
}
