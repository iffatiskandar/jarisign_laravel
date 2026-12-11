<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@jarisign.test'],
            [
                'name' => 'JariSign Admin',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'is_enabled' => true,
                'email_verified_at' => now(),
            ]
        );
    }
}
