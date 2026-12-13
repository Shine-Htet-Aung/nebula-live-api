<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('provider_entities', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 50);
            $table->string('entity_type', 50);
            $table->unsignedBigInteger('entity_id');
            $table->string('external_id', 191);
            $table->string('external_slug')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->unique(['provider', 'entity_type', 'external_id'], 'provider_entities_identity_unique');
            $table->index(['entity_type', 'entity_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('provider_entities');
    }
};
