<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One entry of the GeekList: a post about one game, usually one insert design.
        Schema::create('geeklist_entries', function (Blueprint $table) {
            $table->unsignedBigInteger('id')->primary(); // BGG's GeekList item id
            $table->unsignedBigInteger('bgg_id');
            $table->string('object_name');
            $table->string('username');
            $table->string('title');
            $table->string('designer')->nullable(); // when the title credits one
            $table->text('excerpt')->nullable();
            $table->text('body');
            $table->jsonb('image_urls');
            $table->unsignedInteger('thumbs')->default(0);
            $table->unsignedInteger('comment_count')->default(0);
            $table->timestamp('posted_at')->nullable();
            $table->timestamp('edited_at')->nullable();
            $table->timestamps();

            $table->index('bgg_id');
            $table->index('posted_at');
        });

        // A link to a printable file, found in an entry's text or in one of its comments.
        Schema::create('insert_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('geeklist_entry_id')->constrained('geeklist_entries')->cascadeOnDelete();
            $table->unsignedBigInteger('bgg_id');
            $table->text('url');
            $table->string('source', 32);
            $table->string('label')->nullable();
            $table->boolean('from_comment')->default(false);
            $table->string('comment_username')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->index('bgg_id');
            $table->index('source');
        });

        // Bookkeeping for scheduled syncs (e.g. when the GeekList was last read).
        Schema::create('sync_states', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->string('status', 32)->default('idle');
            $table->text('error')->nullable();
            $table->jsonb('meta')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_states');
        Schema::dropIfExists('insert_links');
        Schema::dropIfExists('geeklist_entries');
    }
};
