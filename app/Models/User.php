<?php

namespace App\Models;

use App\Models\Concerns\HasTotpAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements FilamentUser, HasAvatar, HasAppAuthentication, HasAppAuthenticationRecovery
{
    use HasFactory, Notifiable, HasTotpAuthentication;

    protected $fillable = ['name','email','password','is_active'];
    protected $hidden = ['password','remember_token','app_authentication_secret','app_authentication_recovery_codes'];

    protected static function booted(): void
    {
        static::deleted(function (self $user): void {
            try {
                app(\App\Services\NotificationRuleService::class)->trigger('user.deleted', [
                    'user_id' => (int) $user->getKey(),
                    'user_name' => (string) $user->name,
                    'user_email' => (string) $user->email,
                ]);
            } catch (\Throwable $exception) {
                report($exception);
            }
        });
    }

    public function userGroups(): BelongsToMany { return $this->belongsToMany(UserGroup::class, 'user_group_user')->withPivot(['starts_at', 'expires_at'])->withTimestamps(); }
    public function accessRequests(): HasMany { return $this->hasMany(AccessRequest::class); }
    public function getFilamentAvatarUrl(): ?string { return null; }
    public function canAccessPanel(Panel $panel): bool { return $panel->getId() === 'admin' && $this->is_active; }
    public static function getGloballySearchableAttributes(): array { return ['name','email']; }
    public static function getGlobalSearchResultDetails($record): array { return ['Email'=>$record->email]; }
    protected function casts(): array { return ['email_verified_at'=>'datetime','password'=>'hashed','is_active'=>'boolean','app_authentication_secret'=>'encrypted','app_authentication_recovery_codes'=>'encrypted:array']; }
}
