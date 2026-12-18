<?php

namespace App\Http\Controllers;

use App\Http\Requests\Analytics\SaveMonthlyReviewRequest;
use App\Models\JournalEntry;
use App\Services\AnalyticsService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    public function __construct(
        private readonly AnalyticsService $analyticsService,
    ) {}

    public function index(Request $request): View
    {
        $periodParam = (string) $request->query('period', 'monthly');
        $startParam = $request->query('start_date');
        $endParam = $request->query('end_date');

        $resolved = $this->analyticsService->resolvePeriod(
            $periodParam,
            is_string($startParam) ? $startParam : null,
            is_string($endParam) ? $endParam : null,
        );

        $data = $this->analyticsService->buildDashboardAnalytics(
            $request->user(),
            $resolved['start'],
            $resolved['end'],
        );

        return view('analytics.index', [
            'period' => $resolved,
            'metrics' => $data['metrics'],
            'lifeScore' => $data['life_score'],
            'charts' => $data['charts'],
        ]);
    }

    public function daily(Request $request): View
    {
        $dateParam = (string) $request->query('date', now()->toDateString());
        try {
            $selectedDate = Carbon::parse($dateParam)->startOfDay();
        } catch (\Throwable) {
            $selectedDate = now()->startOfDay();
        }

        $evaluation = $this->analyticsService->buildDailyEvaluation($request->user(), $selectedDate);

        return view('analytics.daily', [
            'evaluation' => $evaluation,
            'prevDate' => $selectedDate->copy()->subDay()->toDateString(),
            'nextDate' => $selectedDate->copy()->addDay()->toDateString(),
        ]);
    }

    public function monthly(Request $request): View
    {
        $monthParam = (string) $request->query('month', now()->format('Y-m'));
        try {
            $selectedMonth = Carbon::createFromFormat('Y-m', $monthParam)->startOfMonth();
        } catch (\Throwable) {
            $selectedMonth = now()->startOfMonth();
        }

        $report = $this->analyticsService->buildMonthlyReview($request->user(), $selectedMonth);

        return view('analytics.monthly', [
            'report' => $report,
            'moods' => JournalEntry::MOODS,
            'prevMonth' => $selectedMonth->copy()->subMonth()->format('Y-m'),
            'nextMonth' => $selectedMonth->copy()->addMonth()->format('Y-m'),
        ]);
    }

    public function saveMonthly(SaveMonthlyReviewRequest $request): RedirectResponse
    {
        $monthKey = $request->string('review_month')->toString();

        $request->user()->monthlyReviews()->updateOrCreate(
            ['review_month' => $monthKey],
            [
                'best_achievement' => $request->input('best_achievement') ?: null,
                'next_month_improvements' => $request->input('next_month_improvements') ?: null,
                'summary_notes' => $request->input('summary_notes') ?: null,
            ],
        );

        return redirect()
            ->route('analytics.monthly', ['month' => $monthKey])
            ->with('success', 'Catatan evaluasi bulanan berhasil disimpan.');
    }

    public function exportMonthlyPdf(Request $request): Response
    {
        $monthParam = (string) $request->query('month', now()->format('Y-m'));
        try {
            $selectedMonth = Carbon::createFromFormat('Y-m', $monthParam)->startOfMonth();
        } catch (\Throwable) {
            $selectedMonth = now()->startOfMonth();
        }

        $user = $request->user();
        $report = $this->analyticsService->buildMonthlyReview($user, $selectedMonth);

        $pdf = Pdf::loadView('analytics.monthly-pdf', [
            'user' => $user,
            'report' => $report,
            'moods' => JournalEntry::MOODS,
        ])->setPaper('a4', 'portrait');

        $filename = 'RITME-Monthly-Review-'.$selectedMonth->format('Y-m').'.pdf';

        return $pdf->download($filename);
    }
}
