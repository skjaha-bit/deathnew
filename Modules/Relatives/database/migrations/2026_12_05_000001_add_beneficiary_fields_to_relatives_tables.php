<?php

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Relatives\Support\PhoneFingerprint;

/**
 * Beneficiary login finds a person's relative rows by kennitala or phone.
 * relatives.phone and relative_phones.* are encrypted (randomly salted), so
 * each gets a phone_hash blind index that can be matched with WHERE.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('relatives', function (Blueprint $table) {
            $table->foreignId('beneficiary_user_id')->nullable()->after('user_id')->constrained('users')->nullOnDelete();
            $table->string('phone_hash', 64)->nullable()->after('phone')->index();
            $table->index('kennitala');
        });

        Schema::table('relative_phones', function (Blueprint $table) {
            $table->string('phone_hash', 64)->nullable()->after('phone_number')->index();
        });

        $this->backfill();
    }

    public function down(): void
    {
        Schema::table('relative_phones', function (Blueprint $table) {
            $table->dropIndex(['phone_hash']);
            $table->dropColumn('phone_hash');
        });

        Schema::table('relatives', function (Blueprint $table) {
            $table->dropIndex(['kennitala']);
            $table->dropIndex(['phone_hash']);
            $table->dropColumn('phone_hash');
            $table->dropConstrainedForeignId('beneficiary_user_id');
        });
    }

    /** Fill phone_hash for rows saved before this column existed. */
    private function backfill(): void
    {
        DB::table('relatives')->whereNotNull('phone')->select(['id', 'phone'])->orderBy('id')
            ->chunkById(200, function ($rows) {
                foreach ($rows as $row) {
                    DB::table('relatives')->where('id', $row->id)->update([
                        'phone_hash' => PhoneFingerprint::hash(null, $this->decrypt($row->phone)),
                    ]);
                }
            });

        DB::table('relative_phones')->select(['id', 'phone_code', 'phone_number'])->orderBy('id')
            ->chunkById(200, function ($rows) {
                foreach ($rows as $row) {
                    DB::table('relative_phones')->where('id', $row->id)->update([
                        'phone_hash' => PhoneFingerprint::hash($this->decrypt($row->phone_code), $this->decrypt($row->phone_number)),
                    ]);
                }
            });
    }

    /** Values stored before encryption was switched on are still plain text. */
    private function decrypt(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return $value;
        }

        try {
            return Crypt::decryptString($value);
        } catch (DecryptException) {
            return $value;
        }
    }
};
