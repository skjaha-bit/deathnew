<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the currency picked next to "Estimated credit" on a pension entry, and
 * the subject/message the user edits before sending a pension fund inquiry.
 * subject and message are TEXT because they are stored with the `encrypted` cast.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pension_entries', function (Blueprint $table) {
            $table->string('currency', 3)->default('ISK')->after('estimated_credit');
        });

        Schema::table('pension_fund_inquiries', function (Blueprint $table) {
            $table->text('subject')->nullable()->after('category');
            $table->text('message')->nullable()->after('subject');
        });
    }

    public function down(): void
    {
        Schema::table('pension_fund_inquiries', function (Blueprint $table) {
            $table->dropColumn(['subject', 'message']);
        });

        Schema::table('pension_entries', function (Blueprint $table) {
            $table->dropColumn('currency');
        });
    }
};
