<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    private const TABLES = [
        'articles',
        'artists',
        'artworks',
        'departments',
        'digital_publication_articles',
        'digital_publications',
        'educator_resources',
        'exhibitions',
        'galleries',
        'highlights',
        'press_releases',
        'printed_publications',
        'landing_pages',
        'events',
        'generic_pages',
        'videos',
        'digital_explorers',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->text('meta_json_ld')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropColumn('meta_json_ld');
            });
        }
    }
};
