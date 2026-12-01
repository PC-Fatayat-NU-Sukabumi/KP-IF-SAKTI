<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class SharedHostingRoutingTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_spa_routes_return_html_response(): void
    {
        foreach ([
            '/',
            '/tentang',
            '/tentang/struktur-organisasi',
            '/struktur-organisasi',
            '/pengajuan-data-pac',
            '/kegiatan',
            '/halaman-tidak-terdaftar',
        ] as $uri) {
            $response = $this->get($uri);

            $response->assertStatus(200);
            $this->assertStringContainsString(
                'text/html',
                (string) $response->headers->get('Content-Type'),
                "Route {$uri} harus mengembalikan text/html."
            );
        }
    }

    public function test_api_and_storage_unknown_routes_return_404(): void
    {
        $this->get('/api/tidak-ada')->assertStatus(404);
        $this->get('/storage/tidak-ada-file.jpg')->assertStatus(404);
    }

    public function test_storage_fallback_serves_public_file_and_blocks_traversal(): void
    {
        $dir = storage_path('app/public/test-fallback');
        File::ensureDirectoryExists($dir);
        $filePath = $dir.DIRECTORY_SEPARATOR.'sample.txt';
        File::put($filePath, 'ok-shared-hosting');

        try {
            $response = $this->get('/storage/test-fallback/sample.txt');
            $response->assertStatus(200);
            $this->assertSame('ok-shared-hosting', $response->getFile()->getContent());

            $this->get('/storage/../.gitignore')->assertStatus(404);
            $this->get('/storage/../../.env')->assertStatus(404);
        } finally {
            File::deleteDirectory($dir);
        }
    }

    public function test_csrf_token_endpoint_returns_token(): void
    {
        $this->get('/csrf-token')
            ->assertStatus(200)
            ->assertJsonStructure(['token']);
    }

    public function test_authenticated_admin_is_redirected_from_home_to_dashboard(): void
    {
        $admin = User::factory()->create([
            'role' => 'super_admin',
            'two_factor_enabled' => false,
        ]);

        $this->actingAs($admin)
            ->withSession(['two_factor_verified' => true])
            ->get('/')
            ->assertRedirect('/dashboard');
    }
}
