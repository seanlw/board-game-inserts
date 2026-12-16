<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Every BGG game the app knows about: from users' collections and from the GeekList.
        Schema::create('games', function (Blueprint $table) {
            $table->unsignedBigInteger('bgg_id')->primary();
            $table->string('name');
            $table->string('type', 32)->default('boardgame'); // boardgame | boardgameexpansion
            $table->unsignedSmallInteger('year_published')->nullable();
            $table->text('image_url')->nullable();
            $table->text('thumbnail_url')->nullable();
            $table->unsignedSmallInteger('min_players')->nullable();
            $table->unsignedSmallInteger('max_players')->nullable();
            $table->unsignedSmallInteger('playing_time')->nullable();
            $table->decimal('weight', 4, 2)->nullable();
            $table->decimal('rating', 4, 2)->nullable();
            $table->unsignedInteger('rank')->nullable();
            // For expansions: the BGG ids of the games they expand.
            $table->jsonb('base_game_ids')->nullable();
            $table->timestamp('details_synced_at')->nullable();
            $table->timestamps();

            $table->index('name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('games');
    }
};
