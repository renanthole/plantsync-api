<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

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
            'password' => Hash::make('12345678'),
            'role' => UserRole::Admin,
            'reset_password' => true
        ]);

        User::create([
            'name'  => 'Fernanda Menezes de Siqueira Santana Alves',
            'email' => 'ferfisioterapia.alves@gmail.com',
            'password' => Hash::make('12345678'),
            'role' => UserRole::Admin,
            'reset_password' => true
        ]);

        User::create([
            'name'  => 'Emília Rodrigues de Faria e Ferreira',
            'email' => 'mifisio77@gmail.com',
            'password' => Hash::make('12345678'),
            'role' => UserRole::Admin,
            'reset_password' => true
        ]);

        $this->call(PhysiotherapyStaffSeeder::class);
    }
}
