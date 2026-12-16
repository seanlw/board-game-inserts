<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A BGG username someone looked up, and the state of its collection sync.
        Schema::create('bgg_users', function (Blueprint $table) {
            $table->id();
            $table->string('username');
            $table->string('username_key')->unique(); // lowercased, for lookups
            $table->string('status', 32)->default('queued'); // queued | syncing | ready | failed
            $table->text('error')->nullable();
            $table->timestamp('sync_requested_at')->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->timestamp('last_viewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('collection_items', function (Blueprint $table) {
            $table->foreignId('bgg_user_id')->constrained('bgg_users')->cascadeOnDelete();
            $table->unsignedBigInteger('bgg_id');
            $table->boolean('own')->default(false);
            $table->boolean('prev_owned')->default(false);
            $table->boolean('want_to_play')->default(false);
            $table->boolean('want_to_buy')->default(false);
            $table->boolean('wishlist')->default(false);
            $table->boolean('preordered')->default(false);
            $table->boolean('for_trade')->default(false);
            $table->decimal('user_rating', 4, 2)->nullable();
            $table->unsignedInteger('num_plays')->default(0);
            $table->timestamps();

            $table->primary(['bgg_user_id', 'bgg_id']);
            $table->index('bgg_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('collection_items');
        Schema::dropIfExists('bgg_users');
    }
};
