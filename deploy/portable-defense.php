<?php

use Illuminate\Contracts\Console\Kernel;
use Symfony\Component\Process\Process;

require dirname(__DIR__).'/vendor/autoload.php';

$root = dirname(__DIR__);
chdir($root);
$data = $root.'/storage/app/portable-defense';
if (!is_dir($data) && !mkdir($data, 0700, true) && !is_dir($data)) {
    fwrite(STDERR, "Unable to create the local defense data folder.\n");
    exit(1);
}

$lock = fopen($data.'/running.lock', 'c');
if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
    fwrite(STDERR, "B-SCAN Connect is already running from this folder. Open http://127.0.0.1:8000.\n");
    exit(1);
}

try {
    $keyFile = $data.'/app-key';
    if (!is_file($keyFile)) {
        $key = 'base64:'.base64_encode(random_bytes(32));
        if (file_put_contents($keyFile.'.new', $key.PHP_EOL, LOCK_EX) === false
            || !rename($keyFile.'.new', $keyFile)) {
            throw new RuntimeException('Could not save the local application key.');
        }
    }
    $db = $data.'/defense.sqlite';
    if (!is_file($db) && !touch($db)) {
        throw new RuntimeException('Could not create the defense database.');
    }
    $settings = [
        'APP_ENV' => 'local',
        'APP_DEBUG' => 'false',
        'APP_KEY' => trim(file_get_contents($keyFile)),
        'APP_URL' => 'http://127.0.0.1:8000',
        'BSCAN_DEFENSE_MODE' => 'true',
        'DB_CONNECTION' => 'sqlite',
        'DB_URL' => '',
        'DB_DATABASE' => realpath($db),
        'SESSION_DRIVER' => 'file',
        'SESSION_SECURE_COOKIE' => 'false',
        'CACHE_STORE' => 'file',
    ];
    foreach ($settings as $name => $value) {
        putenv($name.'='.$value);
        $_ENV[$name] = $_SERVER[$name] = $value;
    }

    $app = require $root.'/bootstrap/app.php';
    $kernel = $app->make(Kernel::class);
    foreach (['migrate' => ['--force' => true], 'defense:prepare' => []] as $command => $arguments) {
        $status = $kernel->call($command, $arguments);
        echo $kernel->output();
        if ($status !== 0) {
            throw new RuntimeException('Defense initialization failed.');
        }
    }
    $password = trim(file_get_contents($data.'/reviewer-password'));

    $router = $root.'/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php';
    $php = [PHP_BINARY];
    if ($ini = php_ini_loaded_file()) {
        $php = [...$php, '-c', $ini, '-d', 'extension_dir='.ini_get('extension_dir')];
    }
    $server = new Process([...$php, '-S', '127.0.0.1:8000', $router], $root.'/public', $settings);
    $server->setTimeout(null);
    $server->start();
    $ready = $server->waitUntil(fn ($type, $output) => str_contains($output, 'Development Server'));
    if (!$ready) {
        throw new RuntimeException(trim($server->getErrorOutput()) ?: 'The local server could not start.');
    }

    echo "\nB-SCAN Connect is ready.\n";
    echo "Website: http://127.0.0.1:8000\n";
    echo "Staff:   http://127.0.0.1:8000/staff\n";
    echo "Email:   reviewer@example.test\n";
    echo "Password: $password\n\n";
    echo "Keep this window open while using the website. Press Ctrl+C to stop.\n";
    exit($server->wait());
} catch (Throwable $failure) {
    fwrite(STDERR, $failure->getMessage().PHP_EOL);
    exit(1);
}
