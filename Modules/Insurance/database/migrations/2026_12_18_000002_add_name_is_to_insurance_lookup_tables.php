<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds an Icelandic name next to the English name on the insurance company and insurance type lookup lists.
 */
return new class extends Migration
{
    private const TABLES = ['insurance_companies', 'insurance_types'];

    public function up(): void
    {
        foreach (self::TABLES as $tableName) {
            if (Schema::hasColumn($tableName, 'name_is')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) {
                $table->string('name_is')->nullable()->after('name');
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $tableName) {
            if (! Schema::hasColumn($tableName, 'name_is')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) {
                $table->dropColumn('name_is');
            });
        }
    }
};
