<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('matches', function (Blueprint $table) {
            $table->unsignedSmallInteger('elapsed_minute')->nullable()->after('away_score');
            $table->string('period', 30)->nullable()->after('elapsed_minute');
            $table->timestamp('provider_updated_at')->nullable()->after('period');
            $table->timestamp('last_synced_at')->nullable()->after('provider_updated_at');
        });
    }

    public function down(): void
    {
        Schema::table('matches', function (Blueprint $table) {
            $table->dropColumn(['elapsed_minute', 'period', 'provider_updated_at', 'last_synced_at']);
        });
    }
};
