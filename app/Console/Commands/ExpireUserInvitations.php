<?php

namespace App\\Console\\Commands;

use App\\Models\\DeveloperInvitation;
use App\\Models\\UserInvitation;
use App\\Services\\AuditLogger;
use Illuminate\\Console\\Command;
use Illuminate\\Database\\Eloquent\\Model;

class ExpireUserInvitations extends Command
{
    protected $signature = 'invitations:expire';

    protected $description = 'Mark expired user and developer invitations and write audit events.';

    public function handle(AuditLogger $auditLogger): int
    {
        $this->expireInvitations(UserInvitation::class, $auditLogger, 'A user invitation expired without being redeemed.');
        $this->expireInvitations(DeveloperInvitation::class, $auditLogger, 'A developer invitation expired without being redeemed.');

        $this->info('Expired user and developer invitations processed.');

        return self::SUCCESS;
    }

    /**
     * @param class-string<Model> $model
     */
    private function expireInvitations(string $model, AuditLogger $auditLogger, string $description): void
    {
        $model::query()
            ->whereNull('redeemed_at')
            ->whereNull('revoked_at')
            ->whereNull('expired_at')
            ->where('expires_at', '<=', now())
            ->orderBy('id')
            ->chunkById(100, function ($invitations) use ($model, $auditLogger, $description): void {
                foreach ($invitations as $invitation) {
                    $updated = $model::query()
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
                            description: $description,
                            subject: $invitation,
                            properties: [
                                'invited_email' => $invitation->email,
                                'invitation_type' => $model === DeveloperInvitation::class ? 'developer' : 'user',
                            ],
                            logName: 'Access',
                            tags: ['invitation', 'expired'],
                        );
                    }
                }
            });
    }
}
