<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::query()->firstOrCreate(
            ['email' => 'admin@ritme.app'],
            [
                'name' => 'Admin RITME',
                'password' => 'password123',
                'bio' => 'Fokus membangun konsistensi rencana, target, dan evaluasi diri.',
                'timezone' => 'Asia/Jakarta',
                'email_notifications' => true,
                'weekly_summary' => true,
                'email_verified_at' => now(),
            ],
        );
    }
}
