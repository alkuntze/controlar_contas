<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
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

        // O rodapé (resources/js/components/rodape.tsx) mostra a versão compartilhada com todas as telas.
        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('versao', config('app.version')));

        $rodape = file_get_contents(resource_path('js/components/rodape.tsx'));
        $this->assertStringContainsString('ALLKByte Digital Solution', $rodape);
        $this->assertStringContainsString('Todos os direitos reservados.', $rodape);
        $this->assertStringContainsString('Versão', $rodape);
    }
}
