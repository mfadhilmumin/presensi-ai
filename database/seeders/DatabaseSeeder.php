<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            StudentParentSeeder::class,
            ClassSeeder::class,
            StudentSeeder::class,
            SchoolLocationSeeder::class,
            AttendanceSessionSeeder::class,
            DemoSeeder::class,
        ]);
    }
}
