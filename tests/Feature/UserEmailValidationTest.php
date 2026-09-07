<?php

namespace Tests\Feature;

use App\Livewire\Auth\Register;
use App\Livewire\Users\Create;
use App\Livewire\Users\Edit;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class UserEmailValidationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrador');

        return $admin;
    }

    public function test_creating_a_user_rejects_email_without_a_valid_domain(): void
    {
        Livewire::actingAs($this->admin())
            ->test(Create::class)
            ->set('name', 'Michael Jackson')
            ->set('email', 'mj@teste')
            ->set('password', 'password123')
            ->call('save')
            ->assertHasErrors(['email']);

        $this->assertDatabaseMissing('users', ['email' => 'mj@teste']);
    }

    public function test_creating_a_user_accepts_a_valid_email(): void
    {
        Livewire::actingAs($this->admin())
            ->test(Create::class)
            ->set('name', 'Michael Jackson')
            ->set('email', 'mj@example.com')
            ->set('password', 'password123')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('users', ['email' => 'mj@example.com']);
    }

    public function test_editing_a_user_rejects_email_without_a_valid_domain(): void
    {
        $user = User::factory()->create(['email' => 'valid@example.com']);

        Livewire::actingAs($this->admin())
            ->test(Edit::class, ['user' => $user])
            ->set('email', 'mj@teste')
            ->call('save')
            ->assertHasErrors(['email']);

        $this->assertDatabaseHas('users', ['id' => $user->id, 'email' => 'valid@example.com']);
    }

    public function test_registering_rejects_email_without_a_valid_domain(): void
    {
        Livewire::test(Register::class)
            ->set('name', 'Michael Jackson')
            ->set('email', 'mj@teste')
            ->set('password', 'password123')
            ->set('password_confirmation', 'password123')
            ->call('register')
            ->assertHasErrors(['email']);

        $this->assertDatabaseMissing('users', ['email' => 'mj@teste']);
    }
}
