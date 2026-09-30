<?php

namespace Database\Seeders;

use App\Models\ClassModel;
use App\Models\User;
use Illuminate\Database\Seeder;

class ClassSeeder extends Seeder
{
    public function run(): void
    {
        $admins = User::where('role', 'admin')->get();

        $classes = [
            [
                'name' => 'X IPA 1',
                'grade' => 'X',
                'major' => 'IPA',
                'academic_year' => '2024/2025',
                'homeroom_teacher_id' => $admins->get(1)?->id,
                'capacity' => 36,
                'is_active' => true,
            ],
            [
                'name' => 'X IPA 2',
                'grade' => 'X',
                'major' => 'IPA',
                'academic_year' => '2024/2025',
                'homeroom_teacher_id' => $admins->get(2)?->id,
                'capacity' => 36,
                'is_active' => true,
            ],
            [
                'name' => 'XI IPS 1',
                'grade' => 'XI',
                'major' => 'IPS',
                'academic_year' => '2024/2025',
                'homeroom_teacher_id' => $admins->get(1)?->id,
                'capacity' => 34,
                'is_active' => true,
            ],
            [
                'name' => 'XII IPA 1',
                'grade' => 'XII',
                'major' => 'IPA',
                'academic_year' => '2024/2025',
                'homeroom_teacher_id' => $admins->get(2)?->id,
                'capacity' => 32,
                'is_active' => true,
            ],
        ];

        foreach ($classes as $class) {
            ClassModel::create($class);
        }
    }
}
