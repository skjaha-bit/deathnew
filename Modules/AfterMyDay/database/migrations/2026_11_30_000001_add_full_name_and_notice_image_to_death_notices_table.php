<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Death notice form now carries every field shown on the preview image:
 *  - full_name           (the deceased's name printed on the notice)
 *  - notice_image_path   (the rendered preview image, for "Download image")
 *
 * Encrypted columns are widened to TEXT: Laravel's encrypted cast produces a
 * payload far longer than the plain value, so VARCHAR(255) overflows.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('death_notices', function (Blueprint $table) {
            $table->text('full_name')->nullable()->after('photo_path');
            $table->string('notice_image_path')->nullable()->after('layout');

            $table->text('introduction')->nullable()->change();
            $table->text('job_title')->nullable()->change();
            $table->text('home_address')->nullable()->change();
        });

        Schema::table('death_notice_relatives', function (Blueprint $table) {
            $table->text('name')->change();
        });
    }

    public function down(): void
    {
        Schema::table('death_notice_relatives', function (Blueprint $table) {
            $table->string('name')->change();
        });

        Schema::table('death_notices', function (Blueprint $table) {
            $table->dropColumn(['full_name', 'notice_image_path']);

            $table->string('introduction')->nullable()->change();
            $table->string('job_title')->nullable()->change();
            $table->string('home_address')->nullable()->change();
        });
    }
};
