<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('habits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 140);
            $table->text('description')->nullable();
            $table->string('category', 60)->default('Kesehatan');
            $table->string('icon', 40)->default('flame');
            $table->string('color', 20)->default('blue');
            $table->string('frequency_type', 30)->default('daily');
            $table->unsignedTinyInteger('frequency_target')->default(1);
            $table->json('schedule_days')->nullable();
            $table->time('schedule_time')->nullable();
            $table->date('start_date');
            $table->unsignedSmallInteger('duration_minutes')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->index(['user_id', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('habits');
    }
};
