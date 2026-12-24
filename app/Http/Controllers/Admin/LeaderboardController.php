<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\LeaderboardRewardService;
use App\Services\User\LeaderboardRules;
use App\Services\User\LeaderboardService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class LeaderboardController extends Controller
{
    public function index(Request $request, LeaderboardService $leaderboard, LeaderboardRewardService $rewards)
    {
        $period = $request->query('period');
        $period = is_string($period) && LeaderboardRules::isValidPeriod($period)
            ? $period
            : $leaderboard->currentPeriod();

        $board = $leaderboard->board($period, null); // sekaligus sync

        return Inertia::render('admin/leaderboard/index', [
            'board'      => $board,
            'winners'    => $rewards->winners($period)->values()->all(),
            'canSend'    => $rewards->isFinished($period),
            // Mailer "log"/"array" tidak benar-benar mengirim email
            'mailIsFake' => in_array(config('mail.default'), ['log', 'array'], true),
        ]);
    }

    public function sendReward(Request $request, LeaderboardRewardService $rewards)
    {
        $validated = $request->validate([
            'period'  => ['required', 'string', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'rank'    => ['required', 'integer', 'min:1', 'max:' . config('leaderboard.winners')],
            'prize'   => ['required', 'string', 'max:255'],
            'message' => ['nullable', 'string', 'max:2000'],
        ], [
            'prize.required' => 'Nama hadiah wajib diisi.',
        ]);

        $rewards->send(
            $validated['period'],
            (int) $validated['rank'],
            $validated['prize'],
            $validated['message'] ?? null,
            $request->user()
        );

        return back()->with('success', 'Email hadiah terkirim.');
    }
}
