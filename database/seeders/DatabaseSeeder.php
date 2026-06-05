<?php

namespace Database\Seeders;

use App\Enums\UserRole;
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
        // User::factory(10)->create();

        User::create([
            'name'  => 'Renan Rodrigues de Oliveira',
            'email' => 'renanzip2@gmail.com',
            'role' => UserRole::Admin,
            'reset_password' => true
        ]);
    }
}
