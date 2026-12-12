<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        if (app()->environment('local', 'testing')) {
            DB::transaction(require database_path('set-example-lifts.php'));
        }
    }

    public function down(): void
    {
        // This data backfill does not change the schema. Preserve recorded findings.
    }
};
