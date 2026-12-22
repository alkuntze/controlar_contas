<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FooterVersionTest extends TestCase
{
    use RefreshDatabase;

    public function test_version_comes_from_the_version_file(): void
    {
        $this->assertSame(trim(file_get_contents(base_path('VERSION'))), config('app.version'));
        $this->assertMatchesRegularExpression('/^\d+\.\d+\.\d+$/', config('app.version'));
    }

    public function test_footer_shows_copyright_and_system_version(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('Administrador');

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('ALLKByte Digital Solution')
            ->assertSee('Todos os direitos reservados.')
            ->assertSee('Versão '.config('app.version'));
    }
}
