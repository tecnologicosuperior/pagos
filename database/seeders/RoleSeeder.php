<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Role::create([
            'id' => 1,
            'role' => 'Usuario',
            'icon' => 'mdi:account-circle',
        ]);

        Role::create([
            'id' => 2,
            'role' => 'Administrador',
            'icon' => 'mdi:shield-account',
        ]);

        Role::create([
            'id' => 3,
            'role' => 'Colaborador',
            'icon' => 'mdi:account-tie',
        ]);
    }
}