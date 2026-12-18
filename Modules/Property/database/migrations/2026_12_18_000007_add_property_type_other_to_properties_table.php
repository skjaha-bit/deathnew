<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Free-text property type the user types when they pick "Other".
 * TEXT because the value is stored encrypted, which outgrows VARCHAR(255).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('properties', 'property_type_other')) {
            return;
        }

        Schema::table('properties', function (Blueprint $table) {
            $table->text('property_type_other')->nullable()->after('property_type_id');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('properties', 'property_type_other')) {
            return;
        }

        Schema::table('properties', function (Blueprint $table) {
            $table->dropColumn('property_type_other');
        });
    }
};
