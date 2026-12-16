<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // BGG's "lastmodified" for the collection entry: set when the game is added, and
        // again whenever the entry is edited. The closest thing BGG offers to a date added.
        Schema::table('collection_items', function (Blueprint $table) {
            $table->timestamp('bgg_modified_at')->nullable()->after('num_plays');
        });
    }

    public function down(): void
    {
        Schema::table('collection_items', function (Blueprint $table) {
            $table->dropColumn('bgg_modified_at');
        });
    }
};
