<?php

namespace App\Http\Controllers;

use App\Services\User\LeaderboardRules;
use App\Services\User\LeaderboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class LeaderboardController extends Controller
{
    public function __construct(private LeaderboardService $leaderboard)
    {
    }

    /** Halaman publik. */
    public function index(Request $request)
    {
        return Inertia::render('leaderboard/index', [
            'board' => $this->leaderboard->board($this->period($request), $request->user()),
        ]);
    }

    /** Halaman di dalam dashboard user. */
    public function userIndex(Request $request)
    {
        return Inertia::render('user/leaderboard', [
            'board' => $this->leaderboard->board($this->period($request), $request->user()),
        ]);
    }

    /** JSON ringkas untuk widget di halaman depan dan dashboard. */
    public function summary(Request $request): JsonResponse
    {
        $board = $this->leaderboard->board(
            $this->leaderboard->currentPeriod(),
            $request->user(),
            (int) config('leaderboard.winners')
        );

        return response()->json($board)->header('Cache-Control', 'private, no-store');
    }

    /** User memilih tampil atau tidak di peringkat. */
    public function visibility(Request $request)
    {
        $validated = $request->validate(['visible' => ['required', 'boolean']]);

        $this->leaderboard->setVisibility($request->user(), (bool) $validated['visible']);

        return back();
    }

    private function period(Request $request): string
    {
        $period = $request->query('period');

        return is_string($period) && LeaderboardRules::isValidPeriod($period)
            ? $period
            : $this->leaderboard->currentPeriod();
    }
}
