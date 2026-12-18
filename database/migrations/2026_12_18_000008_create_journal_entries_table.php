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
        Schema::create('journal_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 180);
            $table->text('content');
            $table->date('entry_date')->index();
            $table->string('mood', 30)->index();
            $table->string('photo_path', 255)->nullable();
            $table->string('category', 60)->nullable();
            $table->string('tags', 255)->nullable();
            $table->text('reflection_achievements')->nullable();
            $table->text('reflection_unachieved')->nullable();
            $table->text('reflection_challenges')->nullable();
            $table->text('reflection_gratitude')->nullable();
            $table->text('reflection_tomorrow')->nullable();
            $table->text('additional_notes')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'entry_date']);
            $table->index(['user_id', 'mood']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('journal_entries');
    }
};
