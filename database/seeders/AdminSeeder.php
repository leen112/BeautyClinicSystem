<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;

class AdminSeeder extends Seeder
{
    public function run()
    {
        User::create([
            'name' => 'leen',
            'password' => bcrypt('password123'),
            'role' => 'admin',
        ]);
    }
}
