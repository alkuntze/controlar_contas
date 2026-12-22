<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
        $this->actingAs($this->admin())
            ->post(route('users.store'), ['name' => 'Michael Jackson', 'email' => 'mj@teste', 'password' => 'password123'])
            ->assertSessionHasErrors(['email']);

        $this->assertDatabaseMissing('users', ['email' => 'mj@teste']);
    }

    public function test_creating_a_user_accepts_a_valid_email(): void
    {
        $this->actingAs($this->admin())
            ->post(route('users.store'), ['name' => 'Michael Jackson', 'email' => 'mj@example.com', 'password' => 'password123'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['email' => 'mj@example.com']);
    }

    public function test_editing_a_user_rejects_email_without_a_valid_domain(): void
    {
        $user = User::factory()->create(['email' => 'valid@example.com']);

        $this->actingAs($this->admin())
            ->put(route('users.update', $user), ['name' => $user->name, 'email' => 'mj@teste'])
            ->assertSessionHasErrors(['email']);

        $this->assertDatabaseHas('users', ['id' => $user->id, 'email' => 'valid@example.com']);
    }

    public function test_registering_rejects_email_without_a_valid_domain(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Michael Jackson',
            'email' => 'mj@teste',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors(['email']);

        $this->assertDatabaseMissing('users', ['email' => 'mj@teste']);
    }
}
