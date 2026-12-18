<?php

namespace App\Http\Controllers;

use App\Models\RitmeNotification;
use App\Services\ReminderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function __construct(
        private readonly ReminderService $reminderService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $notifications = $user->ritmeNotifications()
            ->latest('created_at')
            ->latest('id')
            ->paginate(12);

        $unreadCount = $user->ritmeNotifications()->whereNull('read_at')->count();

        return view('notifications.index', [
            'notifications' => $notifications,
            'unreadCount' => $unreadCount,
        ]);
    }

    public function refresh(Request $request): RedirectResponse
    {
        $created = $this->reminderService->generateForUser($request->user());

        $message = $created > 0
            ? "{$created} pengingat baru ditemukan."
            : 'Semua pengingat sudah up-to-date.';

        return back()->with('info', $message);
    }

    public function markRead(Request $request, RitmeNotification $notification): RedirectResponse
    {
        abort_unless($notification->user_id === $request->user()->id, 403);

        if ($notification->read_at === null) {
            $notification->update(['read_at' => now()]);
        }

        if ($notification->action_url) {
            return redirect()->to($notification->action_url);
        }

        return back()->with('success', 'Notifikasi ditandai sudah dibaca.');
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()->ritmeNotifications()
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }

    public function destroy(Request $request, RitmeNotification $notification): RedirectResponse
    {
        abort_unless($notification->user_id === $request->user()->id, 403);

        $notification->delete();

        return back()->with('success', 'Notifikasi berhasil dihapus.');
    }
}
