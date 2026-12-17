<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Akun untuk login dari aplikasi data-barang-react
        User::updateOrCreate(
            ['email' => 'admin@example.com'],
            ['name' => 'Admin', 'role' => User::ROLE_ADMIN, 'password' => 'password']
        );

        User::updateOrCreate(
            ['email' => 'staf@example.com'],
            ['name' => 'Staf Gudang', 'role' => User::ROLE_STAF, 'password' => 'password']
        );

        $this->call([
            KategoriSeeder::class,
            BarangSeeder::class,
            TransaksiSeeder::class,
        ]);
    }
}
