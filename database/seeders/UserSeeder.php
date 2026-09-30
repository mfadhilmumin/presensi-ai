<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Admin user
        User::create([
            'name' => 'Admin Sekolah',
            'email' => 'admin@sekolah.sch.id',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        // Additional admin users (serve as wali kelas via homeroom_teacher_id FK)
        User::create([
            'name' => 'Budi Santoso, S.Pd',
            'email' => 'budi.santoso@sekolah.sch.id',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        User::create([
            'name' => 'Siti Rahayu, S.Pd',
            'email' => 'siti.rahayu@sekolah.sch.id',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        // Student users (will be linked to Student records)
        $studentUsers = [
            ['name' => 'Ahmad Fadillah', 'email' => 'ahmad.fadillah@student.sch.id'],
            ['name' => 'Siti Nurhaliza', 'email' => 'siti.nurhaliza@student.sch.id'],
            ['name' => 'Muhammad Rizky', 'email' => 'muhammad.rizky@student.sch.id'],
            ['name' => 'Dewi Sartika', 'email' => 'dewi.sartika@student.sch.id'],
            ['name' => 'Rizki Pratama', 'email' => 'rizki.pratama@student.sch.id'],
            ['name' => 'Fitri Handayani', 'email' => 'fitri.handayani@student.sch.id'],
            ['name' => 'Andi Wijaya', 'email' => 'andi.wijaya@student.sch.id'],
            ['name' => 'Maya Sari', 'email' => 'maya.sari@student.sch.id'],
            ['name' => 'Doni Kurniawan', 'email' => 'doni.kurniawan@student.sch.id'],
            ['name' => 'Rina Marlina', 'email' => 'rina.marlina@student.sch.id'],
        ];

        foreach ($studentUsers as $user) {
            User::create([
                'name' => $user['name'],
                'email' => $user['email'],
                'password' => Hash::make('password123'),
                'role' => 'student',
                'email_verified_at' => now(),
            ]);
        }
    }
}
