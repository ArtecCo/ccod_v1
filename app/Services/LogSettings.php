<?php

namespace App\Services;

use App\Models\LogSetting;

class LogSettings
{
    public const LOGIN = 'login';
    public const LOGOUT = 'logout';
    public const FAILED_AUTHENTICATION = 'failed_authentication';
    public const PAGE_REQUESTS = 'page_requests';
    public const APPLICATION_REQUESTS = 'application_requests';
    public const CREATED = 'created';
    public const UPDATED = 'updated';
    public const DELETED = 'deleted';
    public const RESTORED = 'restored';
    public const FORCE_DELETED = 'force_deleted';
    public const NOTIFICATIONS = 'notifications';
    public const UPDATES_AVAILABLE = 'updates_available';
    public const UPDATE_SUCCEEDED = 'update_succeeded';
    public const UPDATE_FAILED = 'update_failed';
    public const PACKAGES_UPDATED = 'packages_updated';
    public const PACKAGES_UPDATE_FAILED = 'packages_update_failed';
    public const MAINTENANCE_MODE = 'maintenance_mode';
    public const INVITATIONS = 'invitations';

    public const GROUPS = [
        'Authentication' => [
            self::LOGIN => 'Login',
            self::LOGOUT => 'Logout',
            self::FAILED_AUTHENTICATION => 'Failed authentication',
        ],
        'Requests' => [
            self::PAGE_REQUESTS => 'Page requests (GET)',
            self::APPLICATION_REQUESTS => 'Application requests (non-GET)',
        ],
        'Model Actions' => [
            self::CREATED => 'Create',
            self::UPDATED => 'Update',
            self::DELETED => 'Delete',
            self::RESTORED => 'Restore',
            self::FORCE_DELETED => 'Force delete',
        ],
        'Notifications' => [
            self::NOTIFICATIONS => 'Client portal notifications',
        ],
        'Invitations' => [
            self::INVITATIONS => 'User invitations',
        ],
        'Maintenance' => [
            self::UPDATES_AVAILABLE => 'Updates available',
            self::UPDATE_SUCCEEDED => 'Application update succeeded',
            self::UPDATE_FAILED => 'Application update failed',
            self::PACKAGES_UPDATED => 'Packages updated',
            self::PACKAGES_UPDATE_FAILED => 'Package update failed',
            self::MAINTENANCE_MODE => 'Maintenance mode enabled/disabled',
        ],
    ];

    public const KEYS = [
        self::LOGIN,
        self::LOGOUT,
        self::FAILED_AUTHENTICATION,
        self::PAGE_REQUESTS,
        self::APPLICATION_REQUESTS,
        self::CREATED,
        self::UPDATED,
        self::DELETED,
        self::RESTORED,
        self::FORCE_DELETED,
        self::NOTIFICATIONS,
        self::UPDATES_AVAILABLE,
        self::UPDATE_SUCCEEDED,
        self::UPDATE_FAILED,
        self::PACKAGES_UPDATED,
        self::PACKAGES_UPDATE_FAILED,
        self::MAINTENANCE_MODE,
        self::INVITATIONS,
    ];

    public function enabled(string $key): bool
    {
        return (bool) (LogSetting::query()->where('key', $key)->value('enabled') ?? true);
    }

    public function all(): array
    {
        $stored = LogSetting::query()->pluck('enabled', 'key')->all();

        return collect(self::KEYS)
            ->mapWithKeys(fn (string $key): array => [$key => (bool) ($stored[$key] ?? true)])
            ->all();
    }

    public function save(array $settings): void
    {
        foreach (self::KEYS as $key) {
            LogSetting::query()->updateOrCreate(
                ['key' => $key],
                ['enabled' => (bool) ($settings[$key] ?? false)],
            );
        }
    }
}
