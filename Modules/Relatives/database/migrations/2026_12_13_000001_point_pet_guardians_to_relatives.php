<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A pet's designated / alternative guardian is now one of the owner's own relatives
 * instead of an entry from the shared guardians list. Existing values pointed at
 * guardians rows, which mean nothing as relative ids, so they are cleared.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pets', function (Blueprint $table) {
            $table->dropForeign(['designated_guardian_id']);
            $table->dropForeign(['alternative_guardian_id']);
        });

        DB::table('pets')->update([
            'designated_guardian_id' => null,
            'alternative_guardian_id' => null,
        ]);

        Schema::table('pets', function (Blueprint $table) {
            $table->foreign('designated_guardian_id')->references('id')->on('relatives')->nullOnDelete();
            $table->foreign('alternative_guardian_id')->references('id')->on('relatives')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pets', function (Blueprint $table) {
            $table->dropForeign(['designated_guardian_id']);
            $table->dropForeign(['alternative_guardian_id']);
        });

        DB::table('pets')->update([
            'designated_guardian_id' => null,
            'alternative_guardian_id' => null,
        ]);

        Schema::table('pets', function (Blueprint $table) {
            $table->foreign('designated_guardian_id')->references('id')->on('guardians')->nullOnDelete();
            $table->foreign('alternative_guardian_id')->references('id')->on('guardians')->nullOnDelete();
        });
    }
};
