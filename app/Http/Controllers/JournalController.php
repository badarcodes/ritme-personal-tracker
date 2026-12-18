<?php

namespace App\Http\Controllers;

use App\Http\Requests\Journal\StoreJournalEntryRequest;
use App\Http\Requests\Journal\UpdateJournalEntryRequest;
use App\Models\JournalEntry;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class JournalController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $search = trim((string) $request->query('search', ''));
        $mood = (string) $request->query('mood', '');
        $date = (string) $request->query('date', '');

        $query = $user->journalEntries();

        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder->where('title', 'like', "%{$search}%")
                    ->orWhere('content', 'like', "%{$search}%")
                    ->orWhere('tags', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%")
                    ->orWhere('additional_notes', 'like', "%{$search}%");
            });
        }

        if ($mood !== '' && array_key_exists($mood, JournalEntry::MOODS)) {
            $query->where('mood', $mood);
        }

        if ($date !== '') {
            $query->whereDate('entry_date', $date);
        }

        $entries = $query
            ->orderByDesc('entry_date')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();

        $monthCount = $user->journalEntries()
            ->whereBetween('entry_date', [$monthStart, $monthEnd])
            ->count();

        $topMoodRow = $user->journalEntries()
            ->selectRaw('mood, COUNT(*) as total')
            ->groupBy('mood')
            ->orderByDesc('total')
            ->first();

        return view('journal.index', [
            'entries' => $entries,
            'moods' => JournalEntry::MOODS,
            'summary' => [
                'total' => $user->journalEntries()->count(),
                'month_count' => $monthCount,
                'top_mood' => $topMoodRow?->mood,
            ],
            'filters' => [
                'search' => $search,
                'mood' => $mood,
                'date' => $date,
            ],
        ]);
    }

    public function calendar(Request $request): View
    {
        $user = $request->user();

        $monthParam = (string) $request->query('month', now()->format('Y-m'));
        try {
            $currentMonth = Carbon::createFromFormat('Y-m', $monthParam)->startOfMonth();
        } catch (\Throwable) {
            $currentMonth = now()->startOfMonth();
        }

        $selectedParam = (string) $request->query('selected', '');
        try {
            $selectedDate = $selectedParam !== ''
                ? Carbon::parse($selectedParam)->startOfDay()
                : ($currentMonth->isSameMonth(now()) ? now()->startOfDay() : $currentMonth->copy());
        } catch (\Throwable) {
            $selectedDate = $currentMonth->copy();
        }

        $gridStart = $currentMonth->copy()->startOfWeek(Carbon::MONDAY);
        $gridEnd = $currentMonth->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);

        $monthEntries = $user->journalEntries()
            ->whereBetween('entry_date', [$gridStart->toDateString(), $gridEnd->toDateString()])
            ->latest('id')
            ->get();

        $entriesByDate = $monthEntries->groupBy(fn (JournalEntry $entry) => $entry->entry_date->toDateString());

        $calendarDays = [];
        $cursor = $gridStart->copy();
        while ($cursor->lte($gridEnd)) {
            $dateKey = $cursor->toDateString();
            $dayEntries = $entriesByDate->get($dateKey, collect());
            /** @var JournalEntry|null $latestOfDay */
            $latestOfDay = $dayEntries->first();

            $calendarDays[] = [
                'date' => $dateKey,
                'day' => $cursor->day,
                'in_month' => $cursor->month === $currentMonth->month,
                'is_today' => $cursor->isToday(),
                'is_selected' => $dateKey === $selectedDate->toDateString(),
                'count' => $dayEntries->count(),
                'emoji' => $latestOfDay?->moodEmoji(),
            ];

            $cursor->addDay();
        }

        $selectedEntries = $entriesByDate->get($selectedDate->toDateString(), collect());

        return view('journal.calendar', [
            'currentMonth' => $currentMonth,
            'prevMonth' => $currentMonth->copy()->subMonth()->format('Y-m'),
            'nextMonth' => $currentMonth->copy()->addMonth()->format('Y-m'),
            'selectedDate' => $selectedDate,
            'calendarDays' => $calendarDays,
            'selectedEntries' => $selectedEntries,
        ]);
    }

    public function create(Request $request): View
    {
        return view('journal.create', [
            'moods' => JournalEntry::MOODS,
            'categories' => JournalEntry::CATEGORIES,
            'reflectionQuestions' => JournalEntry::REFLECTION_QUESTIONS,
            'defaultDate' => (string) $request->query('date', now()->toDateString()),
        ]);
    }

    public function store(StoreJournalEntryRequest $request): RedirectResponse
    {
        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store(
                'journal-photos/'.$request->user()->id,
                'local'
            );
        }

        $entry = $request->user()->journalEntries()->create([
            'title' => $request->string('title')->trim()->toString(),
            'content' => $request->input('content'),
            'entry_date' => $request->input('entry_date'),
            'mood' => $request->string('mood')->toString(),
            'photo_path' => $photoPath,
            'category' => $request->input('category') ?: null,
            'tags' => $request->input('tags') ?: null,
            'reflection_achievements' => $request->input('reflection_achievements') ?: null,
            'reflection_unachieved' => $request->input('reflection_unachieved') ?: null,
            'reflection_challenges' => $request->input('reflection_challenges') ?: null,
            'reflection_gratitude' => $request->input('reflection_gratitude') ?: null,
            'reflection_tomorrow' => $request->input('reflection_tomorrow') ?: null,
            'additional_notes' => $request->input('additional_notes') ?: null,
        ]);

        return redirect()
            ->route('journal.show', $entry)
            ->with('success', 'Jurnal harian berhasil disimpan.');
    }

    public function show(Request $request, JournalEntry $journal): View
    {
        abort_unless($journal->user_id === $request->user()->id, 403);

        return view('journal.show', [
            'journal' => $journal,
        ]);
    }

    public function edit(Request $request, JournalEntry $journal): View
    {
        abort_unless($journal->user_id === $request->user()->id, 403);

        return view('journal.edit', [
            'journal' => $journal,
            'moods' => JournalEntry::MOODS,
            'categories' => JournalEntry::CATEGORIES,
            'reflectionQuestions' => JournalEntry::REFLECTION_QUESTIONS,
        ]);
    }

    public function update(UpdateJournalEntryRequest $request, JournalEntry $journal): RedirectResponse
    {
        $photoPath = $journal->photo_path;

        if ($request->boolean('remove_photo') && $photoPath) {
            Storage::disk('local')->delete($photoPath);
            $photoPath = null;
        }

        if ($request->hasFile('photo')) {
            if ($photoPath) {
                Storage::disk('local')->delete($photoPath);
            }
            $photoPath = $request->file('photo')->store(
                'journal-photos/'.$request->user()->id,
                'local'
            );
        }

        $journal->update([
            'title' => $request->string('title')->trim()->toString(),
            'content' => $request->input('content'),
            'entry_date' => $request->input('entry_date'),
            'mood' => $request->string('mood')->toString(),
            'photo_path' => $photoPath,
            'category' => $request->input('category') ?: null,
            'tags' => $request->input('tags') ?: null,
            'reflection_achievements' => $request->input('reflection_achievements') ?: null,
            'reflection_unachieved' => $request->input('reflection_unachieved') ?: null,
            'reflection_challenges' => $request->input('reflection_challenges') ?: null,
            'reflection_gratitude' => $request->input('reflection_gratitude') ?: null,
            'reflection_tomorrow' => $request->input('reflection_tomorrow') ?: null,
            'additional_notes' => $request->input('additional_notes') ?: null,
        ]);

        return redirect()
            ->route('journal.show', $journal)
            ->with('success', 'Jurnal harian berhasil diperbarui.');
    }

    public function destroy(Request $request, JournalEntry $journal): RedirectResponse
    {
        abort_unless($journal->user_id === $request->user()->id, 403);

        if ($journal->photo_path) {
            Storage::disk('local')->delete($journal->photo_path);
        }

        $journal->delete();

        return redirect()
            ->route('journal.index')
            ->with('success', 'Jurnal harian berhasil dihapus.');
    }

    /**
     * Serve private journal photo strictly to its owner.
     */
    public function photo(Request $request, JournalEntry $journal): StreamedResponse
    {
        abort_unless($journal->user_id === $request->user()->id, 403);
        abort_unless($journal->photo_path && Storage::disk('local')->exists($journal->photo_path), 404);

        return Storage::disk('local')->response($journal->photo_path);
    }
}
