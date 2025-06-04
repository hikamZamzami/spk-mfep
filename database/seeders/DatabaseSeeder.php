<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run()
    {
        // Membuat user admin
        User::create([
            'name' => 'Admin',
            'email' => 'admin@spk.test',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);

        // Tambahkan jika kamu ingin membuat user biasa juga
        User::create([
            'name' => 'User',
            'email' => 'user@spk.test',
            'password' => Hash::make('password'),
            'role' => 'user',
        ]);
    }
}
