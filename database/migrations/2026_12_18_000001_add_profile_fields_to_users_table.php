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
        Schema::table('users', function (Blueprint $table) {
            $table->string('bio', 255)->nullable()->after('email');
            $table->string('timezone', 64)->default('Asia/Jakarta')->after('bio');
            $table->boolean('email_notifications')->default(true)->after('timezone');
            $table->boolean('weekly_summary')->default(true)->after('email_notifications');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['bio', 'timezone', 'email_notifications', 'weekly_summary']);
        });
    }
};
