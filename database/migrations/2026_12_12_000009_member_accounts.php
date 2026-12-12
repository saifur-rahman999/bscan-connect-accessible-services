<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('email')->unique();
            $table->string('password');
            $table->timestamp('email_verified_at')->nullable();
            $table->text('preferred_area')->nullable();
            $table->text('access_features')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });
        Schema::create('member_password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('member_saved_services', function (Blueprint $table) {
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->integer('offering_id');
            $table->foreign('offering_id')->references('id')->on('offerings');
            $table->timestamp('created_at');
            $table->primary(['member_id', 'offering_id']);
        });
        Schema::create('community_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->integer('offering_id');
            $table->foreign('offering_id')->references('id')->on('offerings');
            $table->unsignedTinyInteger('rating');
            $table->text('body');
            $table->enum('status', ['pending', 'published', 'declined'])->default('pending');
            $table->uuid('revision');
            $table->timestamps();
            $table->unique(['member_id', 'offering_id']);
            $table->index(['offering_id', 'status']);
        });
        Schema::table('corrections', function (Blueprint $table) {
            $table->foreignId('member_id')->nullable()->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('corrections', fn (Blueprint $table) => $table->dropConstrainedForeignId('member_id'));
        foreach (['community_reviews', 'member_saved_services', 'member_password_reset_tokens', 'members'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
