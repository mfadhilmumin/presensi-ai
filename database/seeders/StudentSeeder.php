<?php

namespace Database\Seeders;

use App\Models\ClassModel;
use App\Models\Student;
use App\Models\StudentParent;
use App\Models\User;
use Illuminate\Database\Seeder;

class StudentSeeder extends Seeder
{
    public function run(): void
    {
        $studentUsers = User::where('role', 'student')->get();
        $classes = ClassModel::where('is_active', true)->get();
        $parents = StudentParent::all();

        $studentsData = [
            [
                'user_email' => 'ahmad.fadillah@student.sch.id',
                'class_name' => 'X IPA 1',
                'parent_email' => 'bapak.ahmad@gmail.com',
                'nis' => '2024001',
                'nisn' => '0012345678',
                'birth_date' => '2008-05-15',
                'gender' => 'male',
                'address' => 'Jl. Merdeka No. 10, Jakarta',
                'phone' => '081234567890',
                'enrollment_date' => '2024-07-15',
                'status' => 'active',
            ],
            [
                'user_email' => 'siti.nurhaliza@student.sch.id',
                'class_name' => 'X IPA 1',
                'parent_email' => 'ibu.siti@gmail.com',
                'nis' => '2024002',
                'nisn' => '0012345679',
                'birth_date' => '2008-08-22',
                'gender' => 'female',
                'address' => 'Jl. Sudirman No. 25, Jakarta',
                'phone' => '081234567891',
                'enrollment_date' => '2024-07-15',
                'status' => 'active',
            ],
            [
                'user_email' => 'muhammad.rizky@student.sch.id',
                'class_name' => 'X IPA 2',
                'parent_email' => 'bapak.rizky@gmail.com',
                'nis' => '2024003',
                'nisn' => '0012345680',
                'birth_date' => '2008-03-10',
                'gender' => 'male',
                'address' => 'Jl. Thamrin No. 5, Jakarta',
                'phone' => '081234567892',
                'enrollment_date' => '2024-07-15',
                'status' => 'active',
            ],
            [
                'user_email' => 'dewi.sartika@student.sch.id',
                'class_name' => 'X IPA 2',
                'parent_email' => 'ibu.dewi@gmail.com',
                'nis' => '2024004',
                'nisn' => '0012345681',
                'birth_date' => '2008-11-30',
                'gender' => 'female',
                'address' => 'Jl. Gatot Subroto No. 15, Jakarta',
                'phone' => '081234567893',
                'enrollment_date' => '2024-07-15',
                'status' => 'active',
            ],
            [
                'user_email' => 'rizki.pratama@student.sch.id',
                'class_name' => 'XI IPS 1',
                'parent_email' => 'bapak.pratama@gmail.com',
                'nis' => '2023001',
                'nisn' => '0012345682',
                'birth_date' => '2007-06-18',
                'gender' => 'male',
                'address' => 'Jl. Hayam Wuruk No. 8, Jakarta',
                'phone' => '081234567894',
                'enrollment_date' => '2023-07-15',
                'status' => 'active',
            ],
            [
                'user_email' => 'fitri.handayani@student.sch.id',
                'class_name' => 'XI IPS 1',
                'parent_email' => 'ibu.fitri@gmail.com',
                'nis' => '2023002',
                'nisn' => '0012345683',
                'birth_date' => '2007-09-25',
                'gender' => 'female',
                'address' => 'Jl. Kemang Raya No. 20, Jakarta',
                'phone' => '081234567895',
                'enrollment_date' => '2023-07-15',
                'status' => 'active',
            ],
            [
                'user_email' => 'andi.wijaya@student.sch.id',
                'class_name' => 'XII IPA 1',
                'parent_email' => 'bapak.andi@gmail.com',
                'nis' => '2022001',
                'nisn' => '0012345684',
                'birth_date' => '2006-01-12',
                'gender' => 'male',
                'address' => 'Jl. Cikini Raya No. 30, Jakarta',
                'phone' => '081234567896',
                'enrollment_date' => '2022-07-15',
                'status' => 'active',
            ],
            [
                'user_email' => 'maya.sari@student.sch.id',
                'class_name' => 'XII IPA 1',
                'parent_email' => 'ibu.maya@gmail.com',
                'nis' => '2022002',
                'nisn' => '0012345685',
                'birth_date' => '2006-04-08',
                'gender' => 'female',
                'address' => 'Jl. Menteng Raya No. 12, Jakarta',
                'phone' => '081234567897',
                'enrollment_date' => '2022-07-15',
                'status' => 'active',
            ],
            [
                'user_email' => 'doni.kurniawan@student.sch.id',
                'class_name' => 'XII IPA 1',
                'parent_email' => 'bapak.doni@gmail.com',
                'nis' => '2022003',
                'nisn' => '0012345686',
                'birth_date' => '2006-07-20',
                'gender' => 'male',
                'address' => 'Jl. Salemba Raya No. 18, Jakarta',
                'phone' => '081234567898',
                'enrollment_date' => '2022-07-15',
                'status' => 'active',
            ],
            [
                'user_email' => 'rina.marlina@student.sch.id',
                'class_name' => 'XII IPA 1',
                'parent_email' => 'ibu.rina@gmail.com',
                'nis' => '2022004',
                'nisn' => '0012345687',
                'birth_date' => '2006-10-03',
                'gender' => 'female',
                'address' => 'Jl. Pegangsaan Timur No. 22, Jakarta',
                'phone' => '081234567899',
                'enrollment_date' => '2022-07-15',
                'status' => 'active',
            ],
        ];

        foreach ($studentsData as $data) {
            $user = $studentUsers->where('email', $data['user_email'])->first();
            $class = $classes->where('name', $data['class_name'])->first();
            $parent = $parents->where('email', $data['parent_email'])->first();

            if ($user && $class && $parent) {
                Student::create([
                    'user_id' => $user->id,
                    'class_id' => $class->id,
                    'parent_id' => $parent->id,
                    'nis' => $data['nis'],
                    'nisn' => $data['nisn'],
                    'birth_date' => $data['birth_date'],
                    'gender' => $data['gender'],
                    'address' => $data['address'],
                    'phone' => $data['phone'],
                    'enrollment_date' => $data['enrollment_date'],
                    'status' => $data['status'],
                ]);
            }
        }
    }
}
