<?php

namespace Database\Seeders;

use App\Models\SchoolLocation;
use Illuminate\Database\Seeder;

class SchoolLocationSeeder extends Seeder
{
    public function run(): void
    {
        $locations = [
            [
                'name' => 'Gerbang Utama',
                'latitude' => -6.2088,
                'longitude' => 106.8456,
                'radius_meters' => 100,
                'address' => 'Jl. Merdeka No. 1, Jakarta Pusat',
                'is_active' => true,
                'is_default' => true,
            ],
            [
                'name' => 'Gerbang Belakang',
                'latitude' => -6.2100,
                'longitude' => 106.8440,
                'radius_meters' => 80,
                'address' => 'Jl. Sudirman No. 50, Jakarta Pusat',
                'is_active' => true,
                'is_default' => false,
            ],
            [
                'name' => 'Gerbang Samping',
                'latitude' => -6.2075,
                'longitude' => 106.8470,
                'radius_meters' => 60,
                'address' => 'Jl. Thamrin No. 100, Jakarta Pusat',
                'is_active' => true,
                'is_default' => false,
            ],
        ];

        foreach ($locations as $location) {
            SchoolLocation::create($location);
        }
    }
}
