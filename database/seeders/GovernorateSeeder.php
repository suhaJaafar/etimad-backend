<?php

namespace Database\Seeders;

use App\Models\Governorate;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class GovernorateSeeder extends Seeder
{
    /**
     * The committed GeoNames snapshot the governorates come from.
     */
    public const SNAPSHOT = 'database/data/governorates.json';

    /**
     * Seed the governorates from the snapshot. Running it again updates them in place.
     */
    public function run(): void
    {
        $governorates = json_decode(File::get(base_path(self::SNAPSHOT)), true, flags: JSON_THROW_ON_ERROR);

        foreach ($governorates as $governorate) {
            Governorate::updateOrCreate(['geonames_id' => $governorate['geonames_id']], [...$governorate, 'aliases' => json_encode($governorate['aliases'] ?? [], JSON_UNESCAPED_UNICODE)]);
        }
    }
}
