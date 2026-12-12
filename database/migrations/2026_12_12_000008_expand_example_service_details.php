<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->text('activities')->nullable();
            $table->text('activities_bn')->nullable();
            $table->text('preparation')->nullable();
            $table->text('preparation_bn')->nullable();
        });

        if (app()->environment('local', 'testing')) {
            DB::transaction(require database_path('set-example-service-details.php'));
        }
    }

    public function down(): void
    {
        Schema::table('services', fn (Blueprint $table) => $table->dropColumn([
            'activities', 'activities_bn', 'preparation', 'preparation_bn',
        ]));
    }
};
