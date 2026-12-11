<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@kembarjaya.com'],
            [
                'name' => 'Administrator',
                // Use bcrypt for password hashing
                'password' => bcrypt('password'),
                'role' => 'admin',
            ]
        );
    }
}
