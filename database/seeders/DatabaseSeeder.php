<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::create([
            'username' => 'admin',
            'password' => 'admin123',
            'is_admin' => true,
            'role' => 'admin',
        ]);

        \App\Models\Tax::create([
            'name' => 'GST',
            'rate_percent' => 18.00,
            'is_active' => true,
        ]);
    }
}
