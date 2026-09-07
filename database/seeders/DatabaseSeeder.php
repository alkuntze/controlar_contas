<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(RolesAndPermissionsSeeder::class);

        $admin = User::firstOrCreate(
            ['email' => 'admin@controlarcontas.test'],
            ['name' => 'Administrador', 'password' => bcrypt('password')],
        );

        $admin->assignRole('Administrador');

        $this->call([
            PeopleSeeder::class,
            AccountsSeeder::class,
            CategoriesSeeder::class,
            RecurringBillsSeeder::class,
            TitheSettingsSeeder::class,
        ]);
    }
}
