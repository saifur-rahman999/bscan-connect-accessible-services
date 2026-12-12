<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('places', function (Blueprint $table) {
            $table->string('address_bn', 400)->nullable();
            $table->string('landmark_bn', 400)->nullable();
            $table->string('entrance_bn', 400)->nullable();
        });

        if (app()->environment('local', 'testing') && DB::table('organizations')->where('is_example', true)->exists()) {
            DB::transaction(function () {
                (require database_path('seed-example-locations.php'))(require database_path('further-neighbourhood-examples.php'));
                (require database_path('set-example-addresses.php'))();
            });
        }
    }

    public function down(): void
    {
        Schema::table('places', fn (Blueprint $table) => $table->dropColumn(['address_bn', 'landmark_bn', 'entrance_bn']));
    }
};
