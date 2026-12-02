<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserInvitation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserInvitationRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_invitation_registers_user_without_assigning_a_user_group(): void
    {
        $token = 'test-invitation-token';
        $invitation = UserInvitation::query()->create([
            'email' => 'new.employee@example.com',
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addHours(24),
        ]);

        $response = $this->post(route('invitations.register.store', ['token' => $token]), [
            'name' => 'New Employee',
            'password' => 'A-very-secure-password-123',
            'password_confirmation' => 'A-very-secure-password-123',
        ]);

        $response->assertOk()->assertViewIs('auth.invitation-complete');
        $user = User::query()->where('email', 'new.employee@example.com')->firstOrFail();

        $this->assertSame('New Employee', $user->name);
        $this->assertTrue(Hash::check('A-very-secure-password-123', $user->password));
        $this->assertTrue($user->is_active);
        $this->assertCount(0, $user->userGroups);
        $this->assertNotNull($invitation->fresh()->redeemed_at);
        $this->assertSame($user->getKey(), $invitation->fresh()->redeemed_by_user_id);
    }

    public function test_expired_invitation_cannot_register(): void
    {
        $token = 'expired-invitation-token';
        $invitation = UserInvitation::query()->create([
            'email' => 'expired.employee@example.com',
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->subSecond(),
        ]);

        $response = $this->post(route('invitations.register.store', ['token' => $token]), [
            'name' => 'Expired Employee',
            'password' => 'A-very-secure-password-123',
            'password_confirmation' => 'A-very-secure-password-123',
        ]);

        $response->assertOk()->assertViewIs('auth.invitation-unavailable');
        $this->assertDatabaseMissing('users', ['email' => 'expired.employee@example.com']);
        $this->assertNotNull($invitation->fresh()->expired_at);
    }

    public function test_invitation_cannot_be_redeemed_twice(): void
    {
        $token = 'single-use-invitation-token';
        UserInvitation::query()->create([
            'email' => 'once.employee@example.com',
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addHours(24),
        ]);

        $payload = [
            'name' => 'Once Employee',
            'password' => 'A-very-secure-password-123',
            'password_confirmation' => 'A-very-secure-password-123',
        ];

        $this->post(route('invitations.register.store', ['token' => $token]), $payload)
            ->assertOk()
            ->assertViewIs('auth.invitation-complete');

        $this->post(route('invitations.register.store', ['token' => $token]), $payload)
            ->assertOk()
            ->assertViewIs('auth.invitation-unavailable');

        $this->assertDatabaseCount('users', 1);
    }

    public function test_invitation_email_is_not_accepted_from_registration_input(): void
    {
        $token = 'fixed-email-invitation-token';
        UserInvitation::query()->create([
            'email' => 'intended.employee@example.com',
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addHours(24),
        ]);

        $this->post(route('invitations.register.store', ['token' => $token]), [
            'email' => 'attacker@example.com',
            'name' => 'Intended Employee',
            'password' => 'A-very-secure-password-123',
            'password_confirmation' => 'A-very-secure-password-123',
        ])->assertOk();

        $this->assertDatabaseHas('users', ['email' => 'intended.employee@example.com']);
        $this->assertDatabaseMissing('users', ['email' => 'attacker@example.com']);
    }
}
