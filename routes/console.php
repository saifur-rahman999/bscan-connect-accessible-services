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

Artisan::command('defense:prepare', function () {
    $connection = Illuminate\Support\Facades\DB::connection();
    $dataDirectory = storage_path('app/portable-defense');
    $database = $connection->getDatabaseName();
    $portable = $connection->getDriverName() === 'sqlite' && is_string($database)
        && realpath($dataDirectory.'/defense.sqlite') !== false
        && realpath($database) === realpath($dataDirectory.'/defense.sqlite');
    $container = in_array($connection->getDriverName(), ['mysql', 'mariadb'], true) && $database === 'bscan_defense';
    if (!app()->environment('local') || !config('bscan.defense_mode') || (!$portable && !$container)) {
        $this->error('Defense initialization requires the dedicated local defense database.');
        return 1;
    }

    $passwordPath = ($portable ? $dataDirectory : '/defense').'/reviewer-password';
    $newPassword = !is_file($passwordPath);
    if ($newPassword) {
        $password = bin2hex(random_bytes(16));
        if (file_put_contents($passwordPath.'.new', $password.PHP_EOL, LOCK_EX) === false
            || !chmod($passwordPath.'.new', 0600) || !rename($passwordPath.'.new', $passwordPath)) {
            $this->error('The defense password could not be saved.');
            return 1;
        }
    } else {
        $password = trim(file_get_contents($passwordPath));
        if ($password === '') {
            $this->error('The defense password file is empty.');
            return 1;
        }
    }

    $staff = User::firstOrNew(['email' => 'reviewer@example.test']);
    if (!$staff->exists || $newPassword) {
        $staff->fill(['name' => 'B-SCAN defense reviewer', 'role' => 'reviewer', 'password' => $password])->save();
    }
    if (!Illuminate\Support\Facades\DB::table('organizations')->exists()) {
        (require database_path('demo.php'))();
    }
    $this->info('Fictional defense catalogue and reviewer ready.');
    return 0;
});
