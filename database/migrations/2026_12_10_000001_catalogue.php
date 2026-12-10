<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        $schema = file_get_contents(database_path('schema.sql'));
        if (in_array(DB::getDriverName(), ['mariadb', 'mysql'], true)) {
            $schema = preg_replace('/(?<= id )INTEGER PRIMARY KEY/', 'INTEGER AUTO_INCREMENT PRIMARY KEY', $schema);
        }
        foreach (explode(';', $schema) as $statement) {
            if (trim($statement) !== '') {
                DB::statement($statement);
            }
        }
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS public_offerings');
        foreach (['approved_assessments', 'findings', 'assessments', 'offerings', 'services', 'places', 'organizations'] as $table) {
            DB::statement("DROP TABLE IF EXISTS $table");
        }
    }
};
