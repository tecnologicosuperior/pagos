<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Crea el único rol del software: Administrador (id 2).
     */
    public function run(): void
    {
        Role::create([
            'id' => 2,
            'role' => 'Administrador',
            'icon' => 'mdi:shield-account',
        ]);
    }
}