<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('db:check', function () {
    $connection = (string) config('database.default');
    $config = config("database.connections.{$connection}", []);

    $this->info("Memeriksa koneksi database [{$connection}]...");
    $this->line('Host     : '.($config['host'] ?? '-'));
    $this->line('Port     : '.($config['port'] ?? '-'));
    $this->line('Database : '.($config['database'] ?? '-'));

    try {
        DB::connection($connection)->getPdo();
        DB::connection($connection)->select('SELECT 1');
        $this->info('Koneksi PDO berhasil tersambung.');
    } catch (Throwable $e) {
        $this->error('Gagal terhubung ke database: '.$e->getMessage());
        $this->newLine();
        $this->warn('Checklist perbaikan di Hostinger:');
        $this->line('1. Pastikan backend/.env sudah diisi DB_DATABASE, DB_USERNAME, dan DB_PASSWORD dari hPanel.');
        $this->line('2. Jika DB_HOST=localhost gagal socket di CLI/LiteSpeed, coba ganti ke DB_HOST=127.0.0.1.');
        $this->line('3. Setelah mengubah .env, jalankan: php artisan config:clear && php artisan optimize');

        return 1;
    }

    $requiredTables = ['users', 'pacs', 'anggotas', 'kegiatans', 'pengaturans'];
    $missing = [];

    foreach ($requiredTables as $table) {
        if (Schema::connection($connection)->hasTable($table)) {
            $count = DB::connection($connection)->table($table)->count();
            $this->line("  [OK] tabel {$table} ({$count} baris)");
        } else {
            $missing[] = $table;
            $this->error("  [MISSING] tabel {$table} belum ada");
        }
    }

    if ($missing !== []) {
        $this->newLine();
        $this->warn('Database tersambung, tetapi tabel belum termigrasi. Jalankan:');
        $this->line('  php artisan migrate --force --seed');

        return 1;
    }

    $this->newLine();
    $this->info('Database siap digunakan.');

    return 0;
})->purpose('Verifikasi koneksi database dan kesiapan tabel utama aplikasi');
