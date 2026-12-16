<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // URLs of the BGG gallery photos an entry embeds ([imageid=N]), read from the
        // list's rendered pages: the XML API only gives their ids.
        Schema::table('geeklist_entries', function (Blueprint $table) {
            $table->jsonb('photo_urls')->default('[]')->after('image_ids');
        });
    }

    public function down(): void
    {
        Schema::table('geeklist_entries', function (Blueprint $table) {
            $table->dropColumn('photo_urls');
        });
    }
};
