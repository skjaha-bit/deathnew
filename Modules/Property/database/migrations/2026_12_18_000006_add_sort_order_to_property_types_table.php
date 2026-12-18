<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Property types are shown in a business-defined order (real estate first,
 * then vehicles, then the rest), not alphabetically or by id, so admins set
 * the position explicitly. Rows without a value fall to the end, by id.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('property_types', 'sort_order')) {
            return;
        }

        Schema::table('property_types', function (Blueprint $table) {
            $table->unsignedInteger('sort_order')->nullable()->after('name_is');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('property_types', 'sort_order')) {
            return;
        }

        Schema::table('property_types', function (Blueprint $table) {
            $table->dropColumn('sort_order');
        });
    }
};
