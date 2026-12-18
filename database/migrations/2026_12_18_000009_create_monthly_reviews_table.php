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
        Schema::create('monthly_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('review_month', 7); // Format: YYYY-MM
            $table->text('best_achievement')->nullable();
            $table->text('next_month_improvements')->nullable();
            $table->text('summary_notes')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'review_month']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('monthly_reviews');
    }
};
