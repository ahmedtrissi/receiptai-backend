<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@receiptai.com'],
            [
                'name'           => 'Admin ReceiptAI',
                'password'       => Hash::make('Admin@2026!'),
                'role'           => 'admin',
                'email_verified_at' => now(),
            ]
        );

        $this->command->info('Admin user created: admin@receiptai.com / Admin@2026!');
    }
}
