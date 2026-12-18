<?php

namespace Database\Seeders;

use App\Models\GoalCategory;
use App\Models\User;
use Illuminate\Database\Seeder;

class GoalCategorySeeder extends Seeder
{
    /**
     * Seed default goal categories for all existing users.
     */
    public function run(): void
    {
        User::query()->each(function (User $user): void {
            GoalCategory::ensureDefaultsForUser($user);
        });
    }
}
