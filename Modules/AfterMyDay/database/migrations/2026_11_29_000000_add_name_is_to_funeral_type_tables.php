<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds an Icelandic name next to the English name on the funeral lookup
 * lists (ceremony, arrangement and funeral service types).
 */
return new class extends Migration
{
    private const TABLES = ['ceremony_types', 'arrangement_types', 'funeral_service_types'];

    public function up(): void
    {
        foreach (self::TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->string('name_is')->nullable()->after('name');
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropColumn('name_is');
            });
        }
    }
};
