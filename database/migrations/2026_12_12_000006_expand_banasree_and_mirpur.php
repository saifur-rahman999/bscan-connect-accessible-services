<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (app()->environment('local', 'testing')
            && DB::table('organizations')->where('is_example', true)->where('name', 'Mirpur Community Resource Centre')->exists()) {
            DB::transaction(function () {
                (require database_path('seed-example-locations.php'))(require database_path('neighbourhood-examples.php'));
            });
        }
    }

    public function down(): void
    {
        // Preserve edits to local example records.
    }
};
