<?php

namespace Tests\Feature;

use App\Models\Anggota;
use App\Models\Kegiatan;
use App\Models\PAC;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseHealthAndSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_health_returns_ok_when_database_and_schema_are_ready(): void
    {
        $this->getJson('/api/health')
            ->assertStatus(200)
            ->assertExactJson([
                'status' => 'ok',
                'database' => 'connected',
                'schema_ready' => true,
            ]);
    }

    public function test_api_health_returns_503_when_required_table_is_missing(): void
    {
        Schema::drop('pengaturans');

        $this->getJson('/api/health')
            ->assertStatus(503)
            ->assertJson([
                'status' => 'degraded',
                'database' => 'connected',
                'schema_ready' => false,
                'missing_tables' => ['pengaturans'],
            ]);
    }

    public function test_api_health_returns_503_when_database_connection_fails(): void
    {
        DB::shouldReceive('connection')->once()->andThrow(new \RuntimeException('Connection refused'));

        $this->getJson('/api/health')
            ->assertStatus(503)
            ->assertExactJson([
                'status' => 'degraded',
                'database' => 'disconnected',
                'schema_ready' => false,
            ]);
    }

    public function test_db_check_command_succeeds_when_database_is_ready(): void
    {
        $this->artisan('db:check')
            ->expectsOutputToContain('Koneksi PDO berhasil tersambung.')
            ->expectsOutputToContain('Database siap digunakan.')
            ->assertExitCode(0);
    }

    public function test_database_seeder_is_idempotent_when_executed_multiple_times(): void
    {
        $this->seed(DatabaseSeeder::class);

        $firstCounts = [
            'users' => User::count(),
            'pacs' => PAC::count(),
            'anggotas' => Anggota::count(),
            'kegiatans' => Kegiatan::count(),
        ];

        $this->assertGreaterThan(0, $firstCounts['users']);
        $this->assertGreaterThan(0, $firstCounts['pacs']);
        $this->assertGreaterThan(0, $firstCounts['anggotas']);
        $this->assertGreaterThan(0, $firstCounts['kegiatans']);

        // Jalankan ulang seeder untuk memastikan tidak crash duplicate key maupun duplikasi data
        $this->seed(DatabaseSeeder::class);

        $this->assertSame($firstCounts['users'], User::count());
        $this->assertSame($firstCounts['pacs'], PAC::count());
        $this->assertSame($firstCounts['anggotas'], Anggota::count());
        $this->assertSame($firstCounts['kegiatans'], Kegiatan::count());
    }
}
