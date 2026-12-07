<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(['username' => 'admin'], [
            'name' => 'Staff Inventaris',
            'email' => 'staff@pais.ac.id',
            'no_telepon' => '081234567890',
            'peran' => 'admin',
            'password' => 'admin123',
        ]);
    }
}
