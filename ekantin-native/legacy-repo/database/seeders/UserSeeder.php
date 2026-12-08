<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Admin
        User::create([
            'name' => 'Admin Kantin',
            'email' => 'admin@kantin.test',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);

        // Pengurus
        User::create([
            'name' => 'Pengurus Kantin',
            'email' => 'pengurus@kantin.test',
            'password' => Hash::make('password'),
            'role' => 'pengurus',
        ]);

        // Kasir
        User::create([
            'name' => 'Kasir 1',
            'email' => 'kasir@kantin.test',
            'password' => Hash::make('password'),
            'role' => 'kasir',
        ]);

        $this->command->info('3 users created: admin@kantin.test, pengurus@kantin.test, kasir@kantin.test');
        $this->command->info('Password untuk semua user: password');
    }
}
