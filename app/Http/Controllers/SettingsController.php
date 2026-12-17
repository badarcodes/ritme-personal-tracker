<?php

namespace App\Http\Controllers;

use App\Http\Requests\Settings\UpdatePasswordRequest;
use App\Http\Requests\Settings\UpdateProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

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
        ]);
    }

    public function updateProfile(UpdateProfileRequest $request): RedirectResponse
    {
        $request->user()->update([
            'name' => $request->string('name')->toString(),
            'email' => $request->string('email')->lower()->toString(),
            'bio' => $request->input('bio'),
            'timezone' => $request->string('timezone')->toString(),
            'email_notifications' => $request->boolean('email_notifications'),
            'weekly_summary' => $request->boolean('weekly_summary'),
        ]);

        return redirect()
            ->route('settings.index')
            ->with('success', 'Profil dan pengaturan dasar berhasil diperbarui.');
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
}
