<?php
require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (!$app->environment('testing')) {
    throw new RuntimeException('Use an isolated APP_ENV=testing database for fixtures.');
}
foreach (['editor', 'reviewer'] as $role) {
    App\Models\User::create([
        'email' => $role.'@example.test', 'name' => ucfirst($role).' fixture',
        'role' => $role, 'password' => 'local-test-only-passphrase',
    ]);
}
