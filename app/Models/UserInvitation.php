<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserInvitation extends Model
{
    protected $fillable = [
        'email', 'token_hash', 'created_by_user_id', 'created_by_developer_id',
        'created_by_name', 'created_by_email', 'expires_at', 'redeemed_at',
        'redeemed_by_user_id', 'revoked_at', 'revoked_by_user_id',
        'revoked_by_developer_id', 'expired_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'redeemed_at' => 'datetime',
            'revoked_at' => 'datetime',
            'expired_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function developerCreator(): BelongsTo
    {
        return $this->belongsTo(Developer::class, 'created_by_developer_id');
    }

    public function redeemedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'redeemed_by_user_id');
    }

    public function revokedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revoked_by_user_id');
    }

    public function revokedByDeveloper(): BelongsTo
    {
        return $this->belongsTo(Developer::class, 'revoked_by_developer_id');
    }

    public function isPending(): bool
    {
        return $this->redeemed_at === null
            && $this->revoked_at === null
            && $this->expired_at === null
            && $this->expires_at?->isFuture() === true;
    }

    public function statusLabel(): string
    {
        if ($this->redeemed_at !== null) return 'Accepted';
        if ($this->revoked_at !== null) return 'Revoked';
        if ($this->expired_at !== null || $this->expires_at?->isPast()) return 'Expired';

        return 'Pending';
    }
}
