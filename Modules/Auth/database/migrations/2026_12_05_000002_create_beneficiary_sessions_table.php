<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * One row per beneficiary access token: which parent account the token acts
 * for, and the identity electronic ID verified at sign-in (re-checked against
 * relatives on every request, so removing access takes effect immediately).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('beneficiary_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('oauth_access_token_id', 100)->unique();
            $table->foreignId('beneficiary_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('parent_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('relative_id')->nullable()->constrained('relatives')->nullOnDelete();
            $table->text('kennitala');                       // encrypted, eID-verified
            $table->string('phone_hash', 64)->nullable();    // eID-verified phone, blind index
            $table->timestamps();

            $table->index(['beneficiary_user_id', 'parent_user_id']);
        });

        Role::findOrCreate('beneficiary', 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('beneficiary_sessions');
    }
};
