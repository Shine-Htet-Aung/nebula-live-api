<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('match_incidents', function (Blueprint $table) {
            $table->id();

            $table->foreignId('match_id')
                ->constrained('matches')
                ->cascadeOnDelete();

            $table->string('provider', 50)->default('sportscore');
            $table->string('event_key', 64);

            $table->unsignedSmallInteger('minute')->nullable();
            $table->string('type', 100)->nullable();
            $table->string('type_id', 50)->nullable();
            $table->string('side', 20)->nullable();
            $table->string('player')->nullable();
            $table->boolean('is_goal')->default(false);

            $table->unsignedSmallInteger('home_score')->nullable();
            $table->unsignedSmallInteger('away_score')->nullable();

            $table->json('payload')->nullable();
            $table->timestamps();

            $table->unique(
                ['match_id', 'provider', 'event_key'],
                'match_incidents_identity_unique'
            );

            $table->index(['match_id', 'minute']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('match_incidents');
    }
};
