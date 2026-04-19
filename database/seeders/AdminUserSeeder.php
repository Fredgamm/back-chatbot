<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@chatbot-ia.com'],
            [
                'name'     => 'Administrateur',
                'password' => bcrypt('admin1234'),
                'role'     => 'super_admin',
                'is_active'=> true,
            ]
        );
    }
}
