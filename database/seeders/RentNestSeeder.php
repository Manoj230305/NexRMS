<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class RentNestSeeder extends Seeder
{
    public function run(): void
    {
        // Single Owner / Admin Account
        User::updateOrCreate(
            ['email' => 'admin@rentnex.demo'],
            [
                'name' => 'Shivakumar T K',
                'mobile' => '9842392135',
                'role' => 'owner',
                'password' => Hash::make('rentnex123'),
            ]
        );
    }
}
