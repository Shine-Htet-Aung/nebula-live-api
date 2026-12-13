<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('matches', function (Blueprint $table) {
            $table->id();

            $table->foreignId('competition_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('home_club_id')
                ->constrained('clubs')
                ->restrictOnDelete();

            $table->foreignId('away_club_id')
                ->constrained('clubs')
                ->restrictOnDelete();

            $table->dateTime('kickoff_at');

            $table->string('status', 30)->default('scheduled');

            $table->unsignedSmallInteger('home_score')->nullable();
            $table->unsignedSmallInteger('away_score')->nullable();

            $table->string('venue')->nullable();

            $table->timestamps();

            $table->index(['status', 'kickoff_at']);
            $table->index(['competition_id', 'kickoff_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('matches');
    }
};