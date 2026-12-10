<?php
use App\Models\User;
use Illuminate\Support\Facades\Artisan;

Artisan::command('staff:add {email} {name} {role=admin}', function () {
    if (!in_array($this->argument('role'), ['admin', 'reviewer', 'editor'], true)
        || !filter_var($this->argument('email'), FILTER_VALIDATE_EMAIL)) {
        $this->error('Enter a valid email and one of admin, reviewer or editor.');
        return 1;
    }
    $password = $this->secret('Password (at least 12 characters)');
    if (strlen($password ?? '') < 12) {
        $this->error('Use a password containing at least 12 characters.');
        return 1;
    }
    User::create(['email' => $this->argument('email'), 'name' => $this->argument('name'), 'role' => $this->argument('role'), 'password' => $password]);
    $this->info('Staff account created.');
    return 0;
});

Artisan::command('demo:seed', function () {
    if (!app()->environment('local', 'testing')) {
        $this->error('Demo data is available in local and testing environments.');
        return 1;
    }
    (require database_path('demo.php'))();
    $this->info('Fictional catalogue created.');
    return 0;
});
