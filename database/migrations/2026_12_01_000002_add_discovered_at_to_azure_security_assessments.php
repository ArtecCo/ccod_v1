<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('azure_security_assessments', function (Blueprint $table): void {
            $table->dateTime('discovered_at')->nullable()->after('status_changed_at');
            $table->index(['state', 'discovered_at'], 'sec_assessment_state_discovered_idx');
        });

        // Existing rows cannot reveal their original first-discovered timestamp.
        // Prefer Azure's first evaluation date; otherwise use the last known sync
        // as an explicitly approximate historical fallback.
        DB::table('azure_security_assessments')->update([
            'discovered_at' => DB::raw('COALESCE(first_evaluated_at, synced_at)'),
        ]);
    }

    public function down(): void
    {
        Schema::table('azure_security_assessments', function (Blueprint $table): void {
            $table->dropIndex('sec_assessment_state_discovered_idx');
            $table->dropColumn('discovered_at');
        });
    }
};
