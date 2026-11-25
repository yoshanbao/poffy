<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quizzes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->uuid('guest_id')->index();
            $table->string('location_code', 9);
            $table->string('location_name');
            $table->string('mode');
            $table->string('status')->default('ready');
            $table->json('weather');
            $table->json('questions');
            $table->unsignedInteger('current_question')->default(0);
            $table->unsignedInteger('current_player')->default(0);
            $table->timestamp('turn_started_at', 6)->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('quiz_players', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('quiz_id')->constrained()->cascadeOnDelete();
            $table->string('name', 30);
            $table->unsignedInteger('position');
            $table->unsignedInteger('score')->default(0);
            $table->string('reward')->nullable();
            $table->timestamps();
            $table->unique(['quiz_id', 'position']);
        });

        Schema::create('answers', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('quiz_id')->constrained()->cascadeOnDelete();
            $table->foreignId('quiz_player_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('question_number');
            $table->unsignedInteger('choice')->nullable();
            $table->boolean('is_correct');
            $table->boolean('timed_out');
            $table->timestamps();
            $table->unique(['quiz_player_id', 'question_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('answers');
        Schema::dropIfExists('quiz_players');
        Schema::dropIfExists('quizzes');
    }
};
