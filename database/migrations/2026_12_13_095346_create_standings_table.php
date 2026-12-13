<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('standings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competition_id')->constrained()->cascadeOnDelete();
            $table->string('season', 50);
            $table->unsignedInteger('position');
            $table->string('team_name');
            $table->string('team_slug')->nullable();
            $table->string('team_logo_url')->nullable();
            $table->unsignedInteger('played')->default(0);
            $table->unsignedInteger('won')->default(0);
            $table->unsignedInteger('drawn')->default(0);
            $table->unsignedInteger('lost')->default(0);
            $table->unsignedInteger('goals_for')->default(0);
            $table->unsignedInteger('goals_against')->default(0);
            $table->integer('goal_difference')->default(0);
            $table->unsignedInteger('points')->default(0);
            $table->string('promotion_name')->nullable();
            $table->string('promotion_color')->nullable();
            $table->timestamps();

            $table->unique(
                ['competition_id', 'season', 'team_slug'],
                'standings_competition_season_team_unique'
            );

            $table->index(['competition_id', 'season', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('standings');
    }
};
