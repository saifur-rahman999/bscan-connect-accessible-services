<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('email')->unique();
            $table->string('password');
            $table->enum('role', ['editor', 'reviewer', 'admin']);
            $table->rememberToken();
            $table->timestamps();
        });
        Schema::create('corrections', function (Blueprint $table) {
            $table->id();
            $table->integer('offering_id');
            $table->foreign('offering_id')->references('id')->on('offerings');
            $table->text('report');
            $table->text('reply_contact')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });
        Schema::create('evidence', function (Blueprint $table) {
            $table->id();
            $table->string('fingerprint', 64)->unique();
            $table->integer('place_id')->nullable();
            $table->foreign('place_id')->references('id')->on('places');
            $table->longText('payload');
            $table->enum('publication', ['pending', 'allowed', 'declined']);
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
        Schema::create('assessment_sources', function (Blueprint $table) {
            $table->integer('assessment_id')->primary();
            $table->foreign('assessment_id')->references('id')->on('assessments');
            $table->foreignId('evidence_id')->constrained('evidence');
        });
        Schema::create('staff_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->string('action', 40);
            $table->string('record_type', 30);
            $table->integer('record_id');
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        foreach (['staff_events', 'assessment_sources', 'evidence', 'corrections', 'users'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
