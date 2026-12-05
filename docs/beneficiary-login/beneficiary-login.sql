-- =====================================================================
-- Beneficiary login: database changes (MySQL)
--
-- RECOMMENDED: run `php artisan migrate` instead of this file. The
-- migrations do exactly this AND fill phone_hash for existing rows
-- (that needs APP_KEY, so it cannot be done in plain SQL).
--
-- If you run this SQL by hand, also run step 5 afterwards.
-- =====================================================================

-- 1. relatives: link to beneficiary account, searchable phone, kennitala index
ALTER TABLE `relatives`
    ADD COLUMN `beneficiary_user_id` BIGINT UNSIGNED NULL AFTER `user_id`,
    ADD COLUMN `phone_hash` VARCHAR(64) NULL AFTER `phone`,
    ADD INDEX `relatives_phone_hash_index` (`phone_hash`),
    ADD INDEX `relatives_kennitala_index` (`kennitala`),
    ADD CONSTRAINT `relatives_beneficiary_user_id_foreign`
        FOREIGN KEY (`beneficiary_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

-- 2. relative_phones: searchable phone
ALTER TABLE `relative_phones`
    ADD COLUMN `phone_hash` VARCHAR(64) NULL AFTER `phone_number`,
    ADD INDEX `relative_phones_phone_hash_index` (`phone_hash`);

-- 3. beneficiary_sessions: which parent account each beneficiary token is for
CREATE TABLE `beneficiary_sessions` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `oauth_access_token_id` VARCHAR(100) NOT NULL,
    `beneficiary_user_id` BIGINT UNSIGNED NOT NULL,
    `parent_user_id` BIGINT UNSIGNED NOT NULL,
    `relative_id` BIGINT UNSIGNED NULL,
    `kennitala` TEXT NOT NULL,                -- encrypted by the app
    `phone_hash` VARCHAR(64) NULL,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `beneficiary_sessions_oauth_access_token_id_unique` (`oauth_access_token_id`),
    KEY `beneficiary_sessions_beneficiary_user_id_parent_user_id_index` (`beneficiary_user_id`, `parent_user_id`),
    CONSTRAINT `beneficiary_sessions_beneficiary_user_id_foreign` FOREIGN KEY (`beneficiary_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `beneficiary_sessions_parent_user_id_foreign` FOREIGN KEY (`parent_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `beneficiary_sessions_relative_id_foreign` FOREIGN KEY (`relative_id`) REFERENCES `relatives` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Spatie role for beneficiary users
INSERT INTO `roles` (`name`, `guard_name`, `created_at`, `updated_at`)
SELECT 'beneficiary', 'web', NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `roles` WHERE `name` = 'beneficiary' AND `guard_name` = 'web');

-- Tell Laravel these migrations are done, so `php artisan migrate` won't run them again.
INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_05_000001_add_beneficiary_fields_to_relatives_tables', COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`;
INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_05_000002_create_beneficiary_sessions_table', MAX(`batch`) FROM `migrations`;

-- 5. Fill phone_hash for relatives saved before today (run on the server, in the project folder):
--
--   php artisan tinker --execute="foreach (Modules\Relatives\Models\Relative::whereNotNull('phone')->get() as \$r) { \$r->phone_hash = Modules\Relatives\Support\PhoneFingerprint::hash(null, \$r->phone); \$r->saveQuietly(); } foreach (Modules\Relatives\Models\RelativePhone::all() as \$p) { \$p->phone_hash = Modules\Relatives\Support\PhoneFingerprint::hash(\$p->phone_code, \$p->phone_number); \$p->saveQuietly(); }"
--
--   php artisan permission:cache-reset
