<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_invitations', function (Blueprint $table): void {
            $table->foreignId('created_by_developer_id')->nullable()->after('created_by_user_id')->constrained('developers')->nullOnDelete();
            $table->foreignId('revoked_by_developer_id')->nullable()->after('revoked_by_user_id')->constrained('developers')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('user_invitations', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('created_by_developer_id');
            $table->dropConstrainedForeignId('revoked_by_developer_id');
        });
    }
};
