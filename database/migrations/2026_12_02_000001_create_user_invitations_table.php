<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_invitations', function (Blueprint $table): void {
            $table->id();
            $table->string('email', 255);
            $table->char('token_hash', 64)->unique();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('created_by_name')->nullable();
            $table->string('created_by_email')->nullable();
            $table->timestamp('expires_at')->index();
            $table->timestamp('redeemed_at')->nullable();
            $table->foreignId('redeemed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('revoked_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('expired_at')->nullable();
            $table->timestamps();

            $table->index(['email', 'redeemed_at', 'revoked_at']);
        });

        DB::table('permissions')->updateOrInsert(
            ['slug' => 'users.invitations.create'],
            [
                'name' => 'Create invitations',
                'category' => 'Users',
                'is_active' => true,
                'updated_at' => now(),
                'created_at' => now(),
            ],
        );

        // Super Admin receives every managed permission by default.
        // Persist the invitation permission on the role as well, so it is
        // visible as enabled in the Roles & Permissions interface.
        $permissionId = DB::table('permissions')
            ->where('slug', 'users.invitations.create')
            ->value('id');

        DB::table('roles')
            ->where('slug', 'super_admin')
            ->pluck('id')
            ->each(function ($roleId) use ($permissionId): void {
                DB::table('permission_role')->insertOrIgnore([
                    'role_id' => $roleId,
                    'permission_id' => $permissionId,
                ]);
            });
    }

    public function down(): void
    {
        $permissionId = DB::table('permissions')->where('slug', 'users.invitations.create')->value('id');

        if ($permissionId !== null) {
            DB::table('permission_role')->where('permission_id', $permissionId)->delete();
            DB::table('permissions')->where('id', $permissionId)->delete();
        }

        Schema::dropIfExists('user_invitations');
    }
};
