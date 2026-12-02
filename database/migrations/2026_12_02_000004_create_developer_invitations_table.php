<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('developer_invitations', function (Blueprint $table): void {
            $table->id();
            $table->string('email', 255);
            $table->char('token_hash', 64)->unique();
            $table->foreignId('created_by_developer_id')->nullable()->constrained('developers')->nullOnDelete();
            $table->string('created_by_name')->nullable();
            $table->string('created_by_email')->nullable();
            $table->timestamp('expires_at')->index();
            $table->timestamp('redeemed_at')->nullable();
            $table->foreignId('redeemed_by_developer_id')->nullable()->constrained('developers')->nullOnDelete();
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('revoked_by_developer_id')->nullable()->constrained('developers')->nullOnDelete();
            $table->timestamp('expired_at')->nullable();
            $table->timestamps();
            $table->index(['email', 'redeemed_at', 'revoked_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('developer_invitations');
    }
};
