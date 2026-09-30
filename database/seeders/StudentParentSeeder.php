<?php

namespace Database\Seeders;

use App\Models\StudentParent;
use Illuminate\Database\Seeder;

class StudentParentSeeder extends Seeder
{
    public function run(): void
    {
        $parents = [
            [
                'name' => 'Bapak Ahmad Fadillah',
                'email' => 'bapak.ahmad@gmail.com',
                'phone' => '081234567890',
                'address' => 'Jl. Merdeka No. 10, Jakarta',
                'relationship' => 'father',
                'is_primary' => true,
            ],
            [
                'name' => 'Ibu Siti Nurhaliza',
                'email' => 'ibu.siti@gmail.com',
                'phone' => '081234567891',
                'address' => 'Jl. Sudirman No. 25, Jakarta',
                'relationship' => 'mother',
                'is_primary' => true,
            ],
            [
                'name' => 'Bapak Muhammad Rizky',
                'email' => 'bapak.rizky@gmail.com',
                'phone' => '081234567892',
                'address' => 'Jl. Thamrin No. 5, Jakarta',
                'relationship' => 'father',
                'is_primary' => true,
            ],
            [
                'name' => 'Ibu Dewi Sartika',
                'email' => 'ibu.dewi@gmail.com',
                'phone' => '081234567893',
                'address' => 'Jl. Gatot Subroto No. 15, Jakarta',
                'relationship' => 'mother',
                'is_primary' => true,
            ],
            [
                'name' => 'Bapak Rizki Pratama',
                'email' => 'bapak.pratama@gmail.com',
                'phone' => '081234567894',
                'address' => 'Jl. Hayam Wuruk No. 8, Jakarta',
                'relationship' => 'father',
                'is_primary' => true,
            ],
            [
                'name' => 'Ibu Fitri Handayani',
                'email' => 'ibu.fitri@gmail.com',
                'phone' => '081234567895',
                'address' => 'Jl. Kemang Raya No. 20, Jakarta',
                'relationship' => 'mother',
                'is_primary' => true,
            ],
            [
                'name' => 'Bapak Andi Wijaya',
                'email' => 'bapak.andi@gmail.com',
                'phone' => '081234567896',
                'address' => 'Jl. Cikini Raya No. 30, Jakarta',
                'relationship' => 'father',
                'is_primary' => true,
            ],
            [
                'name' => 'Ibu Maya Sari',
                'email' => 'ibu.maya@gmail.com',
                'phone' => '081234567897',
                'address' => 'Jl. Menteng Raya No. 12, Jakarta',
                'relationship' => 'mother',
                'is_primary' => true,
            ],
            [
                'name' => 'Bapak Doni Kurniawan',
                'email' => 'bapak.doni@gmail.com',
                'phone' => '081234567898',
                'address' => 'Jl. Salemba Raya No. 18, Jakarta',
                'relationship' => 'father',
                'is_primary' => true,
            ],
            [
                'name' => 'Ibu Rina Marlina',
                'email' => 'ibu.rina@gmail.com',
                'phone' => '081234567899',
                'address' => 'Jl. Pegangsaan Timur No. 22, Jakarta',
                'relationship' => 'mother',
                'is_primary' => true,
            ],
        ];

        foreach ($parents as $parent) {
            StudentParent::create($parent);
        }
    }
}
