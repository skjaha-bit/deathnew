<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\BlindIndex;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Modules\Auth\Http\Controllers\AuthController;

/**
 * Makes sure the test login account (kennitala AuthController::TEST_KENNITALA, which skips
 * electronic ID) exists and can be found.
 *
 * Login looks users up by kennitala_hash, which is keyed on APP_KEY. A row inserted by SQL,
 * copied from another environment or left from before APP_KEY changed has no or a stale
 * hash, and a soft-deleted row is skipped, so the shortcut silently falls through to a real
 * e-ID sign-in that Taktikal rejects. This seeder repairs such a row, or creates one.
 *
 * Run: php artisan db:seed --class=Database\\Seeders\\TestAccountSeeder
 */
class TestAccountSeeder extends Seeder
{
    public function run(): void
    {
        $kennitala = AuthController::TEST_KENNITALA;
        $user = $this->findTestUser($kennitala);

        if ($user) {
            if ($user->trashed()) {
                $user->restore();
            }

            // Re-store the kennitala in digits and recompute its hash with this server's APP_KEY.
            $user->forceFill([
                'kennitala' => $kennitala,
                'kennitala_hash' => BlindIndex::kennitala($kennitala),
                'status' => User::STATUS_ACTIVE,
            ])->save();

            $this->command?->info("Test account repaired (user id {$user->id}).");

            return;
        }

        $user = User::query()->create([
            'name' => 'Test Account',
            'email' => 'test-account@fyrirhyggja.test',
            'password' => Hash::make(Str::random(32)),
            'kennitala' => $kennitala,
            'status' => User::STATUS_ACTIVE,
        ]);

        $this->command?->info("Test account created (user id {$user->id}).");
    }

    private function findTestUser(string $kennitala): ?User
    {
        $byHash = User::withTrashed()->where('kennitala_hash', BlindIndex::kennitala($kennitala))->first();

        if ($byHash) {
            return $byHash;
        }

        // Missing or stale hash: compare the decrypted kennitala instead.
        foreach (User::withTrashed()->whereNotNull('kennitala')->cursor() as $user) {
            try {
                if (preg_replace('/\D/', '', (string) $user->kennitala) === $kennitala) {
                    return $user;
                }
            } catch (\Throwable) {
                // Encrypted with another APP_KEY; cannot be read here.
            }
        }

        return null;
    }
}
