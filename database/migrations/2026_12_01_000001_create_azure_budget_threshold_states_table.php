<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('azure_budget_threshold_states', function (Blueprint $table): void {
            $table->id();
            $table->string('subscription_id', 36);
            $table->string('budget_name', 255);
            $table->date('period_start');
            $table->decimal('actual_cost', 20, 6)->default(0);
            $table->decimal('budget_amount', 20, 6)->default(0);
            $table->decimal('threshold_percent', 10, 2)->default(0);
            $table->string('currency', 3);
            $table->boolean('condition_matched')->default(false);
            $table->timestamps();

            $table->unique(
                ['subscription_id', 'budget_name', 'period_start'],
                'azure_budget_threshold_states_period_unique',
            );
            $table->foreign('subscription_id')
                ->references('subscription_id')
                ->on('azure_subscriptions')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('azure_budget_threshold_states');
    }
};
