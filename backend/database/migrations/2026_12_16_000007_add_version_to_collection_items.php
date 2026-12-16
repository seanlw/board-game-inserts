<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The edition (BGG "version") the user picked for this copy: its name, publisher,
        // year, art and box size. Null when no edition is set on BGG.
        Schema::table('collection_items', function (Blueprint $table) {
            $table->jsonb('version')->nullable()->after('bgg_modified_at');
        });
    }

    public function down(): void
    {
        Schema::table('collection_items', function (Blueprint $table) {
            $table->dropColumn('version');
        });
    }
};
