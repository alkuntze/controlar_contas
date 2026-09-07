<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Category;
use App\Models\Person;
use App\Models\RecurringBill;
use App\Models\TitheSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_database_seeder_loads_initial_data_from_the_spreadsheet(): void
    {
        $this->seed();

        $this->assertSame(3, Person::count());
        $this->assertSame(15, Account::count());
        $this->assertSame(18, Category::count());
        $this->assertSame(24, RecurringBill::count());
        $this->assertSame(1, TitheSetting::count());
        $this->assertSame(1, User::count());
        $this->assertSame(2, Role::count());

        $admin = User::first();
        $this->assertTrue($admin->hasRole('Administrador'));
    }

    public function test_seeders_are_idempotent_when_run_twice(): void
    {
        $this->seed();
        $this->seed();

        $this->assertSame(3, Person::count());
        $this->assertSame(15, Account::count());
        $this->assertSame(18, Category::count());
        $this->assertSame(24, RecurringBill::count());
        $this->assertSame(1, User::count());
    }
}
