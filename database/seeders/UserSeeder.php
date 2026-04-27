<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create admin user
        User::create([
            'username' => 'admin',
            'name' => 'Administrator',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);

        // Create karyawan user
        User::create([
            'username' => 'johndoe',
            'name' => 'John Doe',
            'password' => Hash::make('password123'),
            'role' => 'karyawan',
        ]);

        // Create another karyawan user for testing
        User::create([
            'username' => 'janedoe',
            'name' => 'Jane Doe',
            'password' => Hash::make('password123'),
            'role' => 'karyawan',
        ]);
    }
}
