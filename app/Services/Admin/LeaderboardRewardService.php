<?php

namespace App\Services\Admin;

use App\Mail\LeaderboardRewardMail;
use App\Models\LeaderboardReward;
use App\Models\User;
use App\Services\User\LeaderboardRules;
use App\Services\User\LeaderboardService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Throwable;

class LeaderboardRewardService
{
    public function __construct(private LeaderboardService $leaderboard)
    {
    }

    /** Hadiah hanya untuk bulan yang sudah selesai. */
    public function isFinished(string $period): bool
    {
        return $period < $this->leaderboard->currentPeriod();
    }

    /**
     * Pemenang satu bulan. Kalau sudah dikunci diambil dari leaderboard_rewards,
     * kalau belum dari peringkat sekarang.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function winners(string $period): Collection
    {
        $frozen = LeaderboardReward::query()
            ->where('period', $period)
            ->with('user:id,name,email')
            ->orderBy('rank')
            ->get();

        if ($frozen->isNotEmpty()) {
            return $frozen->map(fn (LeaderboardReward $r) => [
                'rank'    => $r->rank,
                'user_id' => $r->user_id,
                'name'    => $r->user?->name ?? 'Pengguna',
                'email'   => $r->user?->email,
                'photos'  => $r->photos_count,
                'points'  => $r->points,
                'prize'   => $r->prize,
                'sent_at' => $r->sent_at?->toIso8601String(),
            ])->toBase();
        }

        $top    = $this->leaderboard->ranking($period)->take((int) config('leaderboard.winners'));
        $emails = User::query()->whereIn('id', $top->pluck('user_id'))->pluck('email', 'id');

        return $top->map(fn (array $row) => $row + [
            'email'   => $emails[$row['user_id']] ?? null,
            'prize'   => null,
            'sent_at' => null,
        ])->values();
    }

    /** Kirim email hadiah ke satu pemenang. */
    public function send(string $period, int $rank, string $prize, ?string $message, User $admin): void
    {
        if (! LeaderboardRules::isValidPeriod($period) || ! $this->isFinished($period)) {
            throw ValidationException::withMessages(['period' => 'Hadiah hanya bisa dikirim setelah bulannya selesai.']);
        }

        $this->leaderboard->sync(true);
        $this->freeze($period);

        $reward = LeaderboardReward::query()->where('period', $period)->where('rank', $rank)->with('user')->first();

        if (! $reward || ! $reward->user) {
            throw ValidationException::withMessages(['rank' => 'Tidak ada pemenang pada peringkat ini.']);
        }

        // Klaim dulu secara atomik supaya klik ganda tidak mengirim dua email
        $claimed = LeaderboardReward::query()
            ->whereKey($reward->id)
            ->whereNull('sent_at')
            ->update(['sent_at' => now(), 'sent_by' => $admin->id, 'prize' => $prize, 'message' => $message]);

        if ($claimed === 0) {
            throw ValidationException::withMessages(['rank' => 'Email untuk pemenang ini sudah pernah dikirim.']);
        }

        try {
            Mail::to($reward->user->email)->send(new LeaderboardRewardMail($reward->refresh()));
        } catch (Throwable $e) {
            report($e);
            LeaderboardReward::query()->whereKey($reward->id)->update(['sent_at' => null, 'sent_by' => null]);

            throw ValidationException::withMessages([
                'rank' => 'Email gagal dikirim. Periksa pengaturan MAIL di file .env, lalu coba lagi.',
            ]);
        }
    }

    /** Kunci daftar pemenang supaya tidak berubah setelah hadiah mulai dikirim. */
    private function freeze(string $period): void
    {
        if (LeaderboardReward::query()->where('period', $period)->exists()) {
            return;
        }

        $top = $this->leaderboard->ranking($period)->take((int) config('leaderboard.winners'));

        try {
            DB::transaction(function () use ($period, $top) {
                foreach ($top as $row) {
                    LeaderboardReward::create([
                        'period'       => $period,
                        'rank'         => $row['rank'],
                        'user_id'      => $row['user_id'],
                        'photos_count' => $row['photos'],
                        'points'       => $row['points'],
                    ]);
                }
            });
        } catch (UniqueConstraintViolationException) {
            // Sudah dikunci oleh request lain
        }
    }
}
