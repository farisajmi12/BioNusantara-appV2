<?php

namespace App\Services;

use App\Models\Comment;
use App\Models\CommentReport;
use App\Models\ModerationEvent;
use App\Models\ModerationTerm;
use App\Models\Observation;
use App\Models\User;
use App\Models\UserRestriction;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CommentService
{
    private const CATEGORY_LABELS = [
        'judol'   => 'judi online',
        'kasar'   => 'kata kasar',
        'sara'    => 'SARA',
        'spam'    => 'tautan atau spam',
        'kontak'  => 'informasi kontak',
        'lainnya' => 'kata terlarang',
    ];

    /** Penanda komentar yang ditahan karena laporan pengguna (bukan karena filter). */
    private const REPORT_FLAG = [
        'id' => null, 'term' => 'laporan pengguna', 'match_type' => 'report',
        'category' => 'lainnya', 'action' => 'flag',
    ];

    public function __construct(
        private ModerationService $moderation,
        private RestrictionService $restrictions,
    ) {
    }

    /**
     * @return array{comment: Comment|null, pending: bool, banned: bool, notice: string|null}
     *
     * @throws ValidationException  jika sedang dihukum atau komentar diblokir filter
     */
    public function post(Observation $observation, User $user, string $body): array
    {
        $active = $this->restrictions->activeFor($user);
        if ($active) {
            throw ValidationException::withMessages(['body' => $this->restrictions->describe($active)]);
        }

        $body    = trim($body);
        $result  = $this->moderation->evaluate($body);
        $matches = $result['matches'];

        if ($result['decision'] === 'block') {
            // Dicatat sebelum melempar error supaya jejaknya tidak hilang
            $this->logEvent($user->id, $observation->id, null, 'block', $matches, $body);
            [$restriction, $notice] = $this->punish($user, $matches);

            $categories = array_unique(array_map(
                fn (array $m) => self::CATEGORY_LABELS[$m['category']] ?? 'kata terlarang',
                $matches
            ));
            $message = 'Komentar ditolak karena mengandung ' . implode(', ', $categories) . '.';

            if ($restriction?->type === UserRestriction::TYPE_BAN) {
                return ['comment' => null, 'pending' => false, 'banned' => true, 'notice' => "{$message} {$notice}"];
            }

            throw ValidationException::withMessages(['body' => trim("{$message} {$notice}")]);
        }

        $pending = $result['decision'] === 'flag';

        $comment = Comment::create([
            'observation_id'   => $observation->id,
            'user_id'          => $user->id,
            'body'             => $body,
            'status'           => $pending ? Comment::STATUS_PENDING : Comment::STATUS_VISIBLE,
            'moderation_flags' => $pending ? $matches : null,
        ]);

        $restriction = null;
        $notice      = null;

        if ($pending) {
            $this->logEvent($user->id, $observation->id, $comment->id, 'flag', $matches, $body);
            [$restriction, $notice] = $this->punish($user, $matches);
        }

        return [
            'comment' => $comment->load('user:id,name'),
            'pending' => $pending,
            'banned'  => $restriction?->type === UserRestriction::TYPE_BAN,
            'notice'  => $notice,
        ];
    }

    /** Laporan dari pengguna, untuk komentar yang lolos filter. */
    public function report(Comment $comment, User $reporter, string $reason, ?string $details): void
    {
        if ($comment->user_id === $reporter->id) {
            throw ValidationException::withMessages(['reason' => 'Anda tidak dapat melaporkan komentar sendiri.']);
        }

        DB::transaction(function () use ($comment, $reporter, $reason, $details) {
            $locked = Comment::query()->lockForUpdate()->findOrFail($comment->id);

            $report = CommentReport::firstOrCreate(
                ['comment_id' => $locked->id, 'reporter_id' => $reporter->id],
                ['reason' => $reason, 'details' => $details, 'status' => CommentReport::STATUS_OPEN]
            );

            if (! $report->wasRecentlyCreated) {
                throw ValidationException::withMessages(['reason' => 'Anda sudah pernah melaporkan komentar ini.']);
            }

            $threshold = app(ModerationSettings::class)->all()['report_threshold'];

            if ($threshold > 0
                && $locked->status === Comment::STATUS_VISIBLE
                && $locked->reports()->where('status', CommentReport::STATUS_OPEN)->count() >= $threshold) {
                $locked->update([
                    'status'           => Comment::STATUS_PENDING,
                    'moderation_flags' => [self::REPORT_FLAG],
                ]);
            }
        });
    }

    /** Setujui komentar yang ditahan. Dianggap salah tangkap, jadi pelanggarannya dihapus dari hitungan. */
    public function approve(Comment $comment, User $admin): void
    {
        DB::transaction(function () use ($comment, $admin) {
            $comment->update(['status' => Comment::STATUS_VISIBLE]);
            $this->forgiveEvents($comment);
            $this->closeReports($comment, CommentReport::STATUS_DISMISSED, $admin);
        });
    }

    /**
     * Sembunyikan komentar.
     *
     * @param  bool         $violation  hitung sebagai pelanggaran pemiliknya (bisa memicu mute/ban)
     * @param  string|null  $newTerm    kata yang lolos filter, ditambahkan ke daftar terlarang
     */
    public function hide(Comment $comment, User $admin, string $reason, bool $violation, string $category, ?string $newTerm): ?UserRestriction
    {
        $restriction = DB::transaction(function () use ($comment, $admin, $reason, $violation, $category, $newTerm) {
            $comment->update([
                'status'        => Comment::STATUS_HIDDEN,
                'hidden_by'     => $admin->id,
                'hidden_reason' => $reason,
            ]);
            $this->closeReports($comment, CommentReport::STATUS_RESOLVED, $admin);

            if ($newTerm !== null) {
                $this->learnTerm($newTerm, $category, $admin);
            }

            if (! $violation) {
                // Admin memutuskan ini bukan pelanggaran: hapus juga catatan dari filter
                $this->forgiveEvents($comment);

                return null;
            }

            if (! $comment->user) {
                return null;
            }

            $match = [
                'id' => null, 'term' => 'ditindak admin', 'match_type' => 'manual',
                'category' => $category, 'action' => 'block',
            ];

            $event = ModerationEvent::query()
                ->where('comment_id', $comment->id)
                ->whereIn('decision', ['block', 'flag'])
                ->first();

            if ($event) {
                // Sudah tercatat saat ditahan filter: jangan dihitung dua kali
                $event->update(['matched_terms' => array_merge($event->matched_terms ?? [], [$match])]);
            } else {
                $this->logEvent($comment->user_id, $comment->observation_id, $comment->id, 'block', [$match], $comment->body);
            }

            if (! in_array($category, ModerationSettings::COUNTED_CATEGORIES, true)) {
                return null;
            }

            return $this->restrictions->escalate($comment->user)['restriction'];
        });

        if ($newTerm !== null) {
            ModerationService::flushCache();
        }

        return $restriction;
    }

    public function restore(Comment $comment, User $admin): void
    {
        DB::transaction(function () use ($comment, $admin) {
            $comment->update([
                'status'        => Comment::STATUS_VISIBLE,
                'hidden_by'     => null,
                'hidden_reason' => null,
            ]);
            $this->forgiveEvents($comment);
            $this->closeReports($comment, CommentReport::STATUS_DISMISSED, $admin);
        });
    }

    /** Abaikan laporan. Komentar yang ditahan hanya karena laporan ditampilkan lagi. */
    public function dismissReports(Comment $comment, User $admin): void
    {
        DB::transaction(function () use ($comment, $admin) {
            $this->closeReports($comment, CommentReport::STATUS_DISMISSED, $admin);

            $heldByReports = in_array('report', array_column($comment->moderation_flags ?? [], 'match_type'), true);

            if ($comment->status === Comment::STATUS_PENDING && $heldByReports) {
                $comment->update(['status' => Comment::STATUS_VISIBLE, 'moderation_flags' => null]);
            }
        });
    }

    /** @return array{0: UserRestriction|null, 1: string|null} */
    private function punish(User $user, array $matches): array
    {
        $categories = array_column($matches, 'category');
        if (array_intersect($categories, ModerationSettings::COUNTED_CATEGORIES) === []) {
            return [null, null];
        }

        ['count' => $count, 'restriction' => $restriction, 'settings' => $settings] = $this->restrictions->escalate($user);

        if ($restriction) {
            return [$restriction, $this->restrictions->describe($restriction)];
        }

        if ($count === 0) {
            return [null, null];
        }

        return [null, "Peringatan: pelanggaran ke-{$count}. Akun diblokir pada pelanggaran ke-{$settings['ban_threshold']}."];
    }

    private function logEvent(int $userId, ?int $observationId, ?int $commentId, string $decision, array $matches, string $body): void
    {
        ModerationEvent::create([
            'user_id'         => $userId,
            'observation_id'  => $observationId,
            'comment_id'      => $commentId,
            'decision'        => $decision,
            'matched_terms'   => $matches,
            'content_excerpt' => mb_substr($body, 0, 255),
            'created_at'      => now(),
        ]);
    }

    private function forgiveEvents(Comment $comment): void
    {
        ModerationEvent::query()->where('comment_id', $comment->id)->update(['decision' => 'allow']);
    }

    private function closeReports(Comment $comment, string $status, User $admin): void
    {
        $comment->reports()
            ->where('status', CommentReport::STATUS_OPEN)
            ->update(['status' => $status, 'reviewed_by' => $admin->id, 'reviewed_at' => now()]);
    }

    private function learnTerm(string $term, string $category, User $admin): void
    {
        $clean = trim((string) preg_replace('/\s+/u', ' ', mb_strtolower($term)));
        if ($clean === '') {
            return;
        }

        $type = str_contains($clean, ' ') ? 'phrase' : 'keyword';

        ModerationTerm::updateOrCreate(
            ['term' => $clean, 'match_type' => $type],
            [
                'category'   => $category,
                'action'     => 'block',
                'is_active'  => true,
                'created_by' => $admin->id,
            ]
        );
    }
}
