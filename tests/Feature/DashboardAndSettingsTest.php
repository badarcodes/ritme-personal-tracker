<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DashboardAndSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_protected_routes(): void
    {
        $protectedRoutes = [
            route('dashboard'),
            route('settings.index'),
            route('goals.index'),
            route('tasks.index'),
            route('habits.index'),
            route('journal.index'),
            route('analytics.index'),
        ];

        foreach ($protectedRoutes as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_authenticated_user_can_view_dashboard_and_navigation_placeholders(): void
    {
        $user = User::factory()->create(['name' => 'Rina Pratama']);

        $response = $this->actingAs($user)->get(route('dashboard'));
        $response->assertStatus(200);
        $response->assertSee('Halo, Rina Pratama');
        $response->assertSee('My Goals');
        $response->assertSee('Daily Tasks');
        $response->assertSee('Habit Tracker');
        $response->assertSee('Daily Journal');
        $response->assertSee('Analytics');
        $response->assertSee('Settings');

        foreach (['goals.index', 'tasks.index', 'habits.index', 'journal.index', 'analytics.index'] as $routeName) {
            $this->actingAs($user)->get(route($routeName))->assertStatus(200);
        }
    }

    public function test_authenticated_user_can_update_profile_and_basic_settings(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->put(route('settings.profile.update'), [
            'name' => 'Nama Baru RITME',
            'email' => 'baru@ritme.app',
            'bio' => 'Membangun kebiasaan positif setiap hari.',
            'timezone' => 'Asia/Makassar',
            'email_notifications' => '1',
            'weekly_summary' => '0',
        ]);

        $response->assertRedirect(route('settings.index'));
        $response->assertSessionHas('success');

        $user->refresh();
        $this->assertSame('Nama Baru RITME', $user->name);
        $this->assertSame('baru@ritme.app', $user->email);
        $this->assertSame('Membangun kebiasaan positif setiap hari.', $user->bio);
        $this->assertSame('Asia/Makassar', $user->timezone);
        $this->assertTrue($user->email_notifications);
        $this->assertFalse($user->weekly_summary);
    }

    public function test_authenticated_user_can_update_password(): void
    {
        $user = User::factory()->create([
            'password' => 'oldpassword123',
        ]);

        $response = $this->actingAs($user)->put(route('settings.password.update'), [
            'current_password' => 'oldpassword123',
            'password' => 'newpassword456',
            'password_confirmation' => 'newpassword456',
        ]);

        $response->assertRedirect(route('settings.index'));
        $response->assertSessionHas('success');

        $user->refresh();
        $this->assertTrue(Hash::check('newpassword456', $user->password));
    }
}
