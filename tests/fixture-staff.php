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

if (($argv[1] ?? null) === 'account-workflow') {
    $organization = Illuminate\Support\Facades\DB::table('offerings')->where('id', 1)->value('organization_id');
    Illuminate\Support\Facades\DB::table('organizations')->where('id', $organization)->update(['is_example' => false]);
}
