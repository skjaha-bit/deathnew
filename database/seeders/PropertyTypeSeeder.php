<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Property\Models\PropertyType;

class PropertyTypeSeeder extends Seeder
{
    /** English name => Icelandic name, in display order. */
    private const TYPES = [
        'Apartment' => 'Íbúð',
        'Commercial Property' => 'Atvinnuhúsnæði',
        'Garage/Storage' => 'Bílskúr/Geymsla',
        'House' => 'Hús',
        'Land' => 'Lóð',
        'Summer House' => 'Sumarhús',
        'Car' => 'Bíll',
        'Motorcycle' => 'Mótorhjól',
        'Boat' => 'Bátur',
        'Caravan/RV' => 'Húsbíll/Tjaldvagn',
        'Other Vehicle' => 'Annað ökutæki',
        'Business/Company Share' => 'Hlutabréf í fyrirtæki',
        'Partnership Stake' => 'Hlutabréf í sameignarfélagi',
        'Other' => 'Annað',
    ];

    public function run(): void
    {
        $position = 1;

        foreach (self::TYPES as $name => $nameIs) {
            PropertyType::query()->updateOrCreate(
                ['name' => $name],
                ['name_is' => $nameIs, 'sort_order' => $position++, 'is_active' => true],
            );
        }
    }
}
