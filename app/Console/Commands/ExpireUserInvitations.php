<?php

namespace App\Console\Commands;

use App\Models\UserInvitation;
use App\Services\AuditLogger;
use Illuminate\Console\Command;

class ExpireUserInvitations extends Command
{
    protected $signature = 'invitations:expire';

    protected $description = 'Mark expired user invitations and write audit events.';

    public function handle(AuditLogger $auditLogger): int
    {
        UserInvitation::query()
            ->whereNull('redeemed_at')
            ->whereNull('revoked_at')
            ->whereNull('expired_at')
            ->where('expires_at', '<=', now())
            ->orderBy('id')
            ->chunkById(100, function ($invitations) use ($auditLogger): void {
                foreach ($invitations as $invitation) {
                    $updated = UserInvitation::query()
                        ->whereKey($invitation->getKey())
                        ->whereNull('redeemed_at')
                        ->whereNull('revoked_at')
                        ->whereNull('expired_at')
                        ->where('expires_at', '<=', now())
                        ->update(['expired_at' => now(), 'updated_at' => now()]);

                    if ($updated === 1) {
                        $invitation->refresh();

                        $auditLogger->log(
                            event: 'Invitation Expired',
                            description: 'A user invitation expired without being redeemed.',
                            subject: $invitation,
                            properties: ['invited_email' => $invitation->email],
                            logName: 'Access',
                            tags: ['invitation', 'expired'],
                        );
                    }
                }
            });

        $this->info('Expired invitations processed.');

        return self::SUCCESS;
    }
}
