<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (!$app->isProduction() || DB::getDriverName() !== 'mysql' || !config('app.key')
    || !str_starts_with(config('app.url'), 'https://')
    || strlen((string) config('staging.tester_password')) < 16) {
    fwrite(STDERR, "Set up production HTTPS, the MySQL add-on, the app key, and a tester password before deploying.\n");
    exit(1);
}

try {
    $connection = DB::connection();
    $lock = 'bscan_staging_'.sha1($connection->getDatabaseName());
    $acquired = $connection->selectOne('SELECT GET_LOCK(?, 20) AS acquired', [$lock]);
    if ((int) $acquired->acquired !== 1) {
        throw new RuntimeException('Could not lock the staging database for deployment.');
    }

    try {
        if (Artisan::call('migrate', ['--force' => true]) !== 0) {
            throw new RuntimeException('Staging database migrations failed.');
        }

        if (!$connection->table('organizations')->exists()) {
            (require database_path('demo.php'))();
        }
    } finally {
        $connection->selectOne('SELECT RELEASE_LOCK(?)', [$lock]);
    }
} catch (Throwable $exception) {
    report($exception);
    exit(1);
}
