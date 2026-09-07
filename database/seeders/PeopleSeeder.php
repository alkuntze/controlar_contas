<?php

namespace Database\Seeders;

use App\Models\Person;
use Illuminate\Database\Seeder;

class PeopleSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Alessandro', 'Graci', 'Lívia'] as $name) {
            Person::firstOrCreate(['name' => $name], ['active' => true]);
        }
    }
}
