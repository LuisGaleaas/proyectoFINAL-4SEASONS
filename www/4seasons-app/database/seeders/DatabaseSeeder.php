<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@4seasons.com'],
            [
                'name' => 'Administrador Superior',
                'password' => bcrypt('admin123'),
                'role' => UserRole::ADMIN,
            ]
        );

        User::updateOrCreate(
            ['email' => 'contador@4seasons.com'],
            [
                'name' => 'Contador 4Seasons',
                'password' => bcrypt('contable123'),
                'role' => UserRole::CONTADOR,
            ]
        );

        User::updateOrCreate(
            ['email' => 'economista@4seasons.com'],
            [
                'name' => 'Analista Económico 4Seasons',
                'password' => bcrypt('economia123'),
                'role' => UserRole::ECONOMISTA,
            ]
        );

        //Descomenta estas líneas solo si ejecutas migrate:fresh
        
        $this->call([
            EmpresaSeeder::class,
            CuentaSeeder::class,
            PartidaSeeder::class,
            AlternativaInversionSeeder::class,
        ]);
    }
}