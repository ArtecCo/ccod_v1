<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['users', 'developers'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->text('app_authentication_secret')->nullable();
                $table->longText('app_authentication_recovery_codes')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['users', 'developers'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropColumn(['app_authentication_secret', 'app_authentication_recovery_codes']);
            });
        }
    }
};
