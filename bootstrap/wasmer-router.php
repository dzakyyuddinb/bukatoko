<?php

// Polyfill mb_split jika build php.wasm tidak menyertakan oniguruma
if (! function_exists('mb_split')) {
    function mb_split(string $pattern, string $string, int $limit = -1): array|false
    {
        return preg_split('/'.str_replace('/', '\/', $pattern).'/u', $string, $limit);
    }
}

$basePath = dirname(__DIR__);
$publicPath = $basePath.'/public';
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/');

// 1. Layani file statis di public/ secara langsung (mis. /build/assets/...)
if ($uri !== '/' && is_file($publicPath.$uri)) {
    return false;
}

// 2. Pastikan folder storage selalu ada (termasuk saat Persistent Volume masih kosong)
$storageDirs = [
    $basePath.'/storage/app/public',
    $basePath.'/storage/framework/cache/data',
    $basePath.'/storage/framework/sessions',
    $basePath.'/storage/framework/testing',
    $basePath.'/storage/framework/views',
    $basePath.'/storage/logs',
];
foreach ($storageDirs as $dir) {
    if (! is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
}

$_SERVER['SCRIPT_FILENAME'] = $publicPath.'/index.php';
$_SERVER['SCRIPT_NAME'] = '/index.php';

// 3. Jalankan migrasi & seed awal otomatis sekali per versi migrasi di Wasmer Edge
$migFiles = glob($basePath.'/database/migrations/*.php') ?: [];
sort($migFiles);
$migHash = md5(implode('|', array_map('basename', $migFiles)));
$flagFile = $basePath.'/storage/.migrated_'.$migHash;

if (! is_file($flagFile) && (getenv('DB_HOST') || getenv('DB_DATABASE') || getenv('DB_NAME'))) {
    define('LARAVEL_START', microtime(true));
    require_once $basePath.'/vendor/autoload.php';
    $app = require $basePath.'/bootstrap/app.php';
    // Hindari pembacaan /app/composer.json yang tidak dipaketkan ke WASI
    Closure::bind(fn () => $this->namespace = 'App\\', $app, Illuminate\Foundation\Application::class)();
    $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
    $kernel->bootstrap();

    try {
        Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);

        if (Illuminate\Support\Facades\Schema::hasTable('categories') && App\Models\Category::count() === 0) {
            Illuminate\Support\Facades\Artisan::call('db:seed', ['--force' => true]);
        }

        @file_put_contents($flagFile, date('c'));
    } catch (Throwable $e) {
        error_log('Wasmer auto-migrate error: '.$e->getMessage());
    }

    // Tangani request pertama langsung dengan instance $app
    $app->handleRequest(Illuminate\Http\Request::capture());

    return;
}

// 4. Jalankan Laravel normal
require $publicPath.'/index.php';
