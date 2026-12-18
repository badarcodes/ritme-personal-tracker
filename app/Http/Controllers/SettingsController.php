<?php

namespace App\Http\Controllers;

use App\Http\Requests\Settings\UpdatePasswordRequest;
use App\Http\Requests\Settings\UpdateProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SettingsController extends Controller
{
    public function index(Request $request): View
    {
        return view('settings.index', [
            'user' => $request->user(),
            'timezones' => [
                'Asia/Jakarta' => 'WIB — Asia/Jakarta (UTC+7)',
                'Asia/Makassar' => 'WITA — Asia/Makassar (UTC+8)',
                'Asia/Jayapura' => 'WIT — Asia/Jayapura (UTC+9)',
                'UTC' => 'UTC — Coordinated Universal Time',
            ],
            'themes' => [
                'light' => 'Putih Bersih (Default RITME)',
                'slate' => 'Abu-abu Lembut (Soft Slate)',
                'navy' => 'Aksen Navy Profesional',
            ],
        ]);
    }

    public function updateProfile(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $avatarPath = $user->avatar_path;

        if ($request->boolean('remove_avatar') && $avatarPath) {
            Storage::disk('local')->delete($avatarPath);
            $avatarPath = null;
        }

        if ($request->hasFile('avatar')) {
            if ($avatarPath) {
                Storage::disk('local')->delete($avatarPath);
            }
            $avatarPath = $request->file('avatar')->store('avatars/'.$user->id, 'local');
        }

        $user->update([
            'name' => $request->string('name')->toString(),
            'email' => $request->string('email')->lower()->toString(),
            'bio' => $request->input('bio'),
            'avatar_path' => $avatarPath,
            'timezone' => $request->string('timezone')->toString(),
            'theme_preference' => $request->input('theme_preference') ?: ($user->theme_preference ?? 'light'),
            'email_notifications' => $request->boolean('email_notifications'),
            'weekly_summary' => $request->boolean('weekly_summary'),
            'in_app_reminders' => $request->has('in_app_reminders')
                ? $request->boolean('in_app_reminders')
                : (bool) ($user->in_app_reminders ?? true),
        ]);

        return redirect()
            ->route('settings.index')
            ->with('success', 'Profil dan pengaturan berhasil diperbarui.');
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $request->user()->update([
            'password' => $request->string('password')->toString(),
        ]);

        return redirect()
            ->route('settings.index')
            ->with('success', 'Kata sandi Anda berhasil diperbarui.');
    }

    public function avatar(Request $request): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user->avatar_path && Storage::disk('local')->exists($user->avatar_path), 404);

        return Storage::disk('local')->response($user->avatar_path);
    }
}
