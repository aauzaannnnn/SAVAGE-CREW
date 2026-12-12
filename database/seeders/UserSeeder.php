<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class UserSeeder extends Seeder
{
    /** Akun admin pertama, hanya untuk database kosong. Akun yang sudah ada tidak diubah. */
    public function run(): void
    {
        if (User::where('username', 'admin')->exists()) {
            return;
        }

        $password = config('auth.admin_password');

        if (blank($password)) {
            throw new RuntimeException('Isi ADMIN_PASSWORD di .env dulu untuk membuat akun admin pertama.');
        }

        User::create([
            'username' => 'admin',
            'name' => 'Staff Inventaris',
            'email' => 'staff@pais.ac.id',
            'no_telepon' => '081234567890',
            'peran' => 'admin',
            'password' => $password,
        ]);
    }
}
