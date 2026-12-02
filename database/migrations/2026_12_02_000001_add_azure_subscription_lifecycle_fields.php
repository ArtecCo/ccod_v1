<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('azure_subscriptions', function (Blueprint $table): void {
            $table->string('access_status', 24)->default('available')->index();
            $table->timestamp('pending_removal_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('azure_subscriptions', function (Blueprint $table): void {
            $table->dropIndex(['access_status']);
            $table->dropColumn(['access_status', 'pending_removal_at']);
        });
    }
};
