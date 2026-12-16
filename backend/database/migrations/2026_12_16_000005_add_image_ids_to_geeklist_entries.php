<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // BGG gallery images a post embeds with [imageid=N]: usually photos of the insert.
        // The XML API gives only the ids; turning them into image URLs is a separate step.
        Schema::table('geeklist_entries', function (Blueprint $table) {
            $table->jsonb('image_ids')->default('[]')->after('image_urls');
        });
    }

    public function down(): void
    {
        Schema::table('geeklist_entries', function (Blueprint $table) {
            $table->dropColumn('image_ids');
        });
    }
};
