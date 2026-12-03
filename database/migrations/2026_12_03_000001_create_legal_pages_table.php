<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('legal_pages', function (Blueprint $table): void {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->longText('content')->nullable();
            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('developers')
                ->nullOnDelete();
            $table->timestamps();
        });

        $now = now();

        DB::table('legal_pages')->insert([
            ['slug' => 'licenses', 'title' => 'Licenses', 'content' => '', 'created_at' => $now, 'updated_at' => $now],
            ['slug' => 'privacy-policy', 'title' => 'Privacy Policy', 'content' => '', 'created_at' => $now, 'updated_at' => $now],
            ['slug' => 'terms-and-conditions', 'title' => 'Terms & Conditions', 'content' => '', 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('legal_pages');
    }
};
