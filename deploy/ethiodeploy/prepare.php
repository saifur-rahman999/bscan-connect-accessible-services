<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$driver = DB::getDriverName();
if (!$app->isProduction() || !in_array($driver, ['mysql', 'pgsql'], true) || !config('app.key')
    || !str_starts_with(config('app.url'), 'https://')
    || strlen((string) config('staging.tester_password')) < 16) {
    fwrite(STDERR, "Set up HTTPS, a persistent SQL add-on, the app key, and a tester password before deploying.\n");
    exit(1);
}

try {
    $connection = DB::connection();
    $lock = 'bscan_staging_'.sha1($connection->getDatabaseName());
    if ($driver === 'pgsql') {
        $connection->statement("SET lock_timeout TO '15s'");
    }
    [$acquireLock, $releaseLock] = $driver === 'pgsql'
        ? ['SELECT 1 AS acquired FROM pg_advisory_lock(hashtext(?))',
            'SELECT pg_advisory_unlock(hashtext(?))']
        : ['SELECT GET_LOCK(?, 20) AS acquired', 'SELECT RELEASE_LOCK(?)'];
    $acquired = $connection->selectOne($acquireLock, [$lock]);
    if ((int) $acquired->acquired !== 1) {
        throw new RuntimeException('Could not lock the staging database for deployment.');
    }

    try {
        if ($driver === 'pgsql') {
            $connection->statement('RESET lock_timeout');
        }
        if (Artisan::call('migrate', ['--force' => true]) !== 0) {
            throw new RuntimeException('Staging database migrations failed.');
        }

        if (!$connection->table('organizations')->exists()) {
            (require database_path('demo.php'))();
        }
    } finally {
        $connection->selectOne($releaseLock, [$lock]);
    }
} catch (Throwable $exception) {
    report($exception);
    exit(1);
}
