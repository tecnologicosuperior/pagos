<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Schema::disableForeignKeyConstraints();
        // Role::truncate();
        // User::truncate();
        // Schema::enableForeignKeyConstraints();

        $this->call([RoleSeeder::class]);

        // User::factory(10)->create();

        User::create([
            'nombre' => 'Diego Alejandro Palacio Valencia',
            'email' => 'diegopalacio@' . Str::after(config('mail.from.address'), '@'),
            'documento' => '1214746059',
            'password' => '1214746059',
            'sexo' => 'Masculino',
            'foto' => '/images/na.png',
            'role_id' => 2,
            'roles_permitidos' => [1, 2, 3],
        ]);
    }
}