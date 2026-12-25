<?php

namespace App\Services;

use App\Models\Comment;
use App\Models\CommentReport;
use App\Models\ModerationEvent;
use App\Models\User;
use App\Models\UserRestriction;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Mute dan ban: manual oleh admin maupun otomatis karena pelanggaran berulang. */
class RestrictionService
{
    private const ADMIN_ROLE_ID = 1;
    private const DISPLAY_TIMEZONE = 'Asia/Jakarta';

    public function __construct(private ModerationSettings $settings)
    {
    }

    /** Hukuman yang sedang berlaku. Ban didahulukan daripada mute. */
    public function activeFor(User $user, ?string $type = null): ?UserRestriction
    {
        $active = UserRestriction::query()
            ->active()
            ->where('user_id', $user->id)
            ->when($type !== null, fn ($q) => $q->where('type', $type))
            ->get();

        // Permanen (null) dianggap paling lama
        $longest = fn ($items) => $items->sortByDesc(fn (UserRestriction $r) => $r->ends_at?->getTimestamp() ?? PHP_INT_MAX)->first();

        return $longest($active->where('type', UserRestriction::TYPE_BAN)) ?? $longest($active);
    }

    public function isProtected(User $user): bool
    {
        return (int) $user->role_id === self::ADMIN_ROLE_ID;
    }

    public function describe(UserRestriction $restriction): string
    {
        $what = $restriction->type === UserRestriction::TYPE_BAN
            ? 'Akun Anda diblokir'
            : 'Anda tidak dapat berkomentar';

        $until = $restriction->ends_at === null
            ? 'secara permanen'
            : 'sampai ' . $restriction->ends_at->copy()->timezone(self::DISPLAY_TIMEZONE)->format('d-m-Y H:i') . ' WIB';

        return "{$what} {$until}. Alasan: {$restriction->reason}";
    }

    /**
     * Jatuhkan hukuman. Hukuman aktif berjenis sama digantikan (dipakai juga untuk mengubah lamanya).
     *
     * @param  CarbonInterface|null  $endsAt  null = permanen
     * @param  User|null             $actor   null = otomatis oleh sistem
     */
    public function impose(User $user, string $type, ?CarbonInterface $endsAt, string $reason, ?User $actor, bool $hideComments = false): UserRestriction
    {
        if ($this->isProtected($user)) {
            throw ValidationException::withMessages(['user_id' => 'Akun admin tidak dapat dihukum.']);
        }

        return DB::transaction(function () use ($user, $type, $endsAt, $reason, $actor, $hideComments) {
            UserRestriction::query()
                ->active()
                ->where('user_id', $user->id)
                ->where('type', $type)
                ->update(['lifted_at' => now(), 'lifted_by' => $actor?->id]);

            $restriction = UserRestriction::create([
                'user_id'    => $user->id,
                'type'       => $type,
                'reason'     => $reason,
                'starts_at'  => now(),
                'ends_at'    => $endsAt,
                'created_by' => $actor?->id,
            ]);

            if ($hideComments) {
                $this->hideAllComments($user, $reason, $actor);
            }

            return $restriction;
        });
    }

    public function lift(UserRestriction $restriction, User $actor): void
    {
        $restriction->update(['lifted_at' => now(), 'lifted_by' => $actor->id]);
    }

    /**
     * Dipanggil setiap ada pelanggaran baru.
     *
     * @return array{count: int, restriction: UserRestriction|null, settings: array<string, int>}
     */
    public function escalate(User $user): array
    {
        $settings = $this->settings->all();
        $none     = ['count' => 0, 'restriction' => null, 'settings' => $settings];

        if (! $settings['auto_enabled'] || $this->isProtected($user)) {
            return $none;
        }

        return DB::transaction(function () use ($user, $settings, $none) {
            // Kunci baris user supaya dua komentar bersamaan tidak membuat hukuman ganda
            User::query()->whereKey($user->id)->lockForUpdate()->first();

            if ($this->activeFor($user, UserRestriction::TYPE_BAN)) {
                return $none;
            }

            // Hitungan dimulai ulang setelah ban terakhir
            $since   = now()->subDays($settings['window_days']);
            $lastBan = UserRestriction::query()
                ->where('user_id', $user->id)
                ->where('type', UserRestriction::TYPE_BAN)
                ->orderByDesc('created_at')
                ->first();

            if ($lastBan && $lastBan->created_at->gt($since)) {
                $since = $lastBan->created_at;
            }

            $count = $this->countViolations($user, $since);

            $alreadyMuted = UserRestriction::query()
                ->where('user_id', $user->id)
                ->where('type', UserRestriction::TYPE_MUTE)
                ->where('created_at', '>', $since)
                ->exists();

            // Ban yang dicabut admin tidak dihitung sebagai riwayat
            $previousBans = UserRestriction::query()
                ->where('user_id', $user->id)
                ->where('type', UserRestriction::TYPE_BAN)
                ->whereNull('lifted_at')
                ->count();

            $decision = self::decide($count, $alreadyMuted, $previousBans, $settings);

            if ($decision === null) {
                return ['count' => $count, 'restriction' => null, 'settings' => $settings];
            }

            $endsAt = $decision['hours'] === null ? null : now()->addHours($decision['hours']);

            $restriction = $this->impose(
                $user,
                $decision['type'],
                $endsAt,
                "Otomatis: {$count} pelanggaran dalam {$settings['window_days']} hari.",
                null
            );

            return ['count' => $count, 'restriction' => $restriction, 'settings' => $settings];
        });
    }

    /**
     * Aturan eskalasi (fungsi murni, tanpa database).
     *
     * @param  array<string, int>  $s
     * @return array{type: string, hours: int|null}|null  hours null = permanen
     */
    public static function decide(int $count, bool $alreadyMuted, int $previousBans, array $s): ?array
    {
        if ($count >= $s['ban_threshold']) {
            $level = $previousBans + 1;

            if ($s['permanent_ban_after'] > 0 && $level >= $s['permanent_ban_after']) {
                return ['type' => 'ban', 'hours' => null];
            }

            return ['type' => 'ban', 'hours' => 24 * ($level === 1 ? $s['ban_days'] : $s['repeat_ban_days'])];
        }

        if ($count >= $s['mute_threshold'] && ! $alreadyMuted) {
            return ['type' => 'mute', 'hours' => $s['mute_hours']];
        }

        return null;
    }

    private function countViolations(User $user, CarbonInterface $since): int
    {
        $events = ModerationEvent::query()
            ->where('user_id', $user->id)
            ->whereIn('decision', ['block', 'flag'])
            ->where('created_at', '>', $since)
            ->orderBy('created_at')
            ->get();

        $count    = 0;
        $comments = []; // komentar yang sudah dihitung
        $last     = []; // teks yang diblokir => waktu terakhir dihitung

        foreach ($events as $event) {
            $categories = array_column($event->matched_terms ?? [], 'category');
            if (array_intersect($categories, ModerationSettings::COUNTED_CATEGORIES) === []) {
                continue;
            }

            if ($event->comment_id !== null) {
                // Satu komentar tersimpan = maksimal satu pelanggaran
                if (isset($comments[$event->comment_id])) {
                    continue;
                }
                $comments[$event->comment_id] = true;
            } else {
                // Komentar diblokir: kirim ulang teks yang persis sama dalam 60 detik dihitung sekali
                $time = $event->created_at->getTimestamp();
                if (isset($last[$event->content_excerpt]) && $time - $last[$event->content_excerpt] < 60) {
                    continue;
                }
                $last[$event->content_excerpt] = $time;
            }

            $count++;
        }

        return $count;
    }

    private function hideAllComments(User $user, string $reason, ?User $actor): void
    {
        $ids = Comment::query()
            ->where('user_id', $user->id)
            ->where('status', '!=', Comment::STATUS_HIDDEN)
            ->pluck('id');

        Comment::query()->whereIn('id', $ids)->update([
            'status'        => Comment::STATUS_HIDDEN,
            'hidden_by'     => $actor?->id,
            'hidden_reason' => mb_substr($reason, 0, 255),
        ]);

        CommentReport::query()
            ->whereIn('comment_id', $ids)
            ->where('status', CommentReport::STATUS_OPEN)
            ->update(['status' => CommentReport::STATUS_RESOLVED, 'reviewed_by' => $actor?->id, 'reviewed_at' => now()]);
    }
}
