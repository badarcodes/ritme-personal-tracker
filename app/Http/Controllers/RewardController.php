<?php

namespace App\Http\Controllers;

use App\Http\Requests\Rewards\StoreRewardRequest;
use App\Http\Requests\Rewards\UpdateRewardRequest;
use App\Models\PointTransaction;
use App\Models\Reward;
use App\Services\RewardPointService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class RewardController extends Controller
{
    public function __construct(
        private readonly RewardPointService $rewardPointService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $balance = $user->pointsBalance();
        $totalEarned = (int) $user->pointTransactions()
            ->where('type', PointTransaction::TYPE_EARN)
            ->sum('points');
        $totalRedeemed = abs((int) $user->pointTransactions()
            ->where('type', PointTransaction::TYPE_REDEEM)
            ->sum('points'));

        $rewards = $user->rewards()
            ->withCount('transactions')
            ->orderByDesc('is_active')
            ->orderBy('points_cost')
            ->get();

        $transactions = $user->pointTransactions()
            ->with('reward')
            ->latest('created_at')
            ->latest('id')
            ->paginate(10);

        return view('rewards.index', [
            'balance' => $balance,
            'totalEarned' => $totalEarned,
            'totalRedeemed' => $totalRedeemed,
            'rewards' => $rewards,
            'transactions' => $transactions,
            'pointRules' => [
                'task' => RewardPointService::POINTS_TASK_COMPLETED,
                'habit' => RewardPointService::POINTS_HABIT_COMPLETED,
                'goal' => RewardPointService::POINTS_GOAL_COMPLETED,
            ],
        ]);
    }

    public function store(StoreRewardRequest $request): RedirectResponse
    {
        $request->user()->rewards()->create([
            'title' => $request->string('title')->trim()->toString(),
            'description' => $request->input('description') ?: null,
            'points_cost' => (int) $request->input('points_cost'),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('rewards.index')
            ->with('success', 'Hadiah pribadi baru berhasil ditambahkan.');
    }

    public function update(UpdateRewardRequest $request, Reward $reward): RedirectResponse
    {
        $reward->update([
            'title' => $request->string('title')->trim()->toString(),
            'description' => $request->input('description') ?: null,
            'points_cost' => (int) $request->input('points_cost'),
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('rewards.index')
            ->with('success', 'Hadiah pribadi berhasil diperbarui.');
    }

    public function redeem(Request $request, Reward $reward): RedirectResponse
    {
        abort_unless($reward->user_id === $request->user()->id, 403);

        try {
            $this->rewardPointService->redeem($request->user(), $reward);
        } catch (InvalidArgumentException $e) {
            return redirect()
                ->route('rewards.index')
                ->with('warning', $e->getMessage());
        }

        return redirect()
            ->route('rewards.index')
            ->with('success', "Selamat! Hadiah '{$reward->title}' berhasil ditukarkan.");
    }

    public function destroy(Request $request, Reward $reward): RedirectResponse
    {
        abort_unless($reward->user_id === $request->user()->id, 403);

        $reward->delete();

        return redirect()
            ->route('rewards.index')
            ->with('success', 'Hadiah berhasil dihapus.');
    }
}
