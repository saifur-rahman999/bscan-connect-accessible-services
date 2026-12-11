<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (app()->environment('local', 'testing')
            && DB::table('organizations')->where('is_example', true)->where('name', 'Mirpur Community Resource Centre')->exists()) {
            DB::transaction(require database_path('additional-examples.php'));
        }
    }

    public function down(): void
    {
        // Preserve changes made to the local catalogue after the example records were added.
    }
};
