<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pension_funds', function (Blueprint $table) {
            $table->string('name_is')->nullable()->after('name');
            $table->dropColumn('category');
        });
    }

    public function down(): void
    {
        Schema::table('pension_funds', function (Blueprint $table) {
            $table->string('category')->default('both')->after('email');
            $table->dropColumn('name_is');
        });
    }
};
