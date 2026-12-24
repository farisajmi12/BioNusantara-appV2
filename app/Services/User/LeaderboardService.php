<?php

namespace App\Services\User;

use App\Models\Observation;
use App\Models\PointRule;
use App\Models\PointTransaction;
use App\Models\User;
use App\Models\UserPointSummary;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Peringkat bulanan berdasarkan foto hewan yang disetujui pakar.
 *
 * Tidak mengubah alur verifikasi pakar: sync() membaca tabel observations lalu
 * mencocokkan buku poin (point_transactions). "Reset bulanan" terjadi sendiri karena
 * peringkat hanya menghitung poin yang tanggal persetujuannya ada di bulan tersebut.
 */
class LeaderboardService
{
    private const THROTTLE_KEY = 'leaderboard:synced';

    /** Jalankan sync paling sering sekali per menit, kecuali $force. */
    public function sync(bool $force = false): void
    {
        if (! $force && Cache::has(self::THROTTLE_KEY)) {
            return;
        }

        $this->reconcile();

        // Ditandai setelah berhasil, supaya error tidak tersembunyi selama semenit
        Cache::put(self::THROTTLE_KEY, true, 60);
    }

    public function currentPeriod(): string
    {
        return LeaderboardRules::currentPeriod(config('leaderboard.timezone'));
    }

    /**
     * Semua peserta pada satu bulan, sudah diurutkan.
     * Urutan: foto terbanyak, lalu yang lebih dulu mencapai jumlah itu.
     *
     * @return Collection<int, array{rank: int, user_id: int, name: string, photos: int, points: int}>
     */
    public function ranking(string $period): Collection
    {
        [$start, $end] = LeaderboardRules::bounds($period, config('leaderboard.timezone'), config('app.timezone'));

        $query = DB::table('point_transactions as t')
            ->join('users as u', 'u.id', '=', 't.user_id')
            ->leftJoin('user_point_summaries as s', 's.user_id', '=', 't.user_id')
            ->where('t.action_key', config('leaderboard.action_key'))
            ->where('t.points', '>', 0)
            ->where('t.created_at', '>=', $start)
            ->where('t.created_at', '<', $end)
            ->where('u.role_id', config('leaderboard.participant_role_id'))
            ->where(fn ($q) => $q->whereNull('s.leaderboard_visible')->orWhere('s.leaderboard_visible', true));

        // Kalau fitur moderasi terpasang, akun yang sedang diban tidak ikut peringkat
        if (Schema::hasTable('user_comment_restrictions')) {
            $query->whereNotExists(fn ($q) => $q->select(DB::raw(1))
                ->from('user_comment_restrictions as r')
                ->whereColumn('r.user_id', 't.user_id')
                ->where('r.type', 'ban')
                ->whereNull('r.lifted_at')
                ->where(fn ($w) => $w->whereNull('r.ends_at')->orWhere('r.ends_at', '>', now())));
        }

        return $query
            ->groupBy('t.user_id', 'u.name')
            ->select('t.user_id', 'u.name')
            ->selectRaw('COUNT(*) as photos, SUM(t.points) as points, MAX(t.created_at) as reached_at')
            ->orderByDesc('photos')
            ->orderBy('reached_at')
            ->orderBy('t.user_id')
            ->get()
            ->values()
            ->map(fn ($row, int $index) => [
                'rank'    => $index + 1,
                'user_id' => (int) $row->user_id,
                'name'    => $row->name,
                'photos'  => (int) $row->photos,
                'points'  => (int) $row->points,
            ]);
    }

    /**
     * Data siap tampil: daftar teratas dan posisi user yang sedang melihat.
     * Email tidak pernah ikut dikirim.
     *
     * @return array<string, mixed>
     */
    public function board(string $period, ?User $viewer, ?int $limit = null): array
    {
        $this->sync();

        $ranking = $this->ranking($period);
        $current = $this->currentPeriod();
        $me      = null;

        if ($viewer && (int) $viewer->role_id === (int) config('leaderboard.participant_role_id')) {
            $mine    = $ranking->firstWhere('user_id', $viewer->id);
            $summary = UserPointSummary::find($viewer->id);

            $me = [
                'rank'    => $mine['rank'] ?? null,
                'photos'  => $mine['photos'] ?? 0,
                'points'  => $mine['points'] ?? 0,
                'visible' => $summary?->leaderboard_visible ?? true,
                'total_points' => $summary?->total_points ?? 0,
            ];
        }

        return [
            'period'         => $period,
            'period_label'   => LeaderboardRules::label($period),
            'is_current'     => $period === $current,
            'periods'        => $this->periods(),
            'entries'        => $ranking->take($limit ?? (int) config('leaderboard.top_limit'))
                ->map(fn (array $row) => $row + ['is_me' => $viewer?->id === $row['user_id']])
                ->values()
                ->all(),
            'participants'   => $ranking->count(),
            'me'             => $me,
        ];
    }

    /** Bulan berjalan dan 11 bulan sebelumnya. @return array<int, array{value: string, label: string}> */
    public function periods(): array
    {
        $month = new DateTimeImmutable(
            $this->currentPeriod() . '-01',
            new DateTimeZone(config('leaderboard.timezone'))
        );

        return array_map(function (int $back) use ($month) {
            $value = $month->modify("-{$back} month")->format('Y-m');

            return ['value' => $value, 'label' => LeaderboardRules::label($value)];
        }, range(0, 11));
    }

    public function setVisibility(User $user, bool $visible): void
    {
        UserPointSummary::updateOrCreate(['user_id' => $user->id], ['leaderboard_visible' => $visible]);
    }

    /** Kategori sebuah observasi, dari kolomnya sendiri atau dari relasi spesies. */
    public function categoryOf(Model $observation): ?string
    {
        $sources  = [$observation];
        $relation = config('leaderboard.species_relation');

        if (method_exists($observation, $relation)) {
            $species = $observation->getRelationValue($relation);
            if ($species instanceof Model) {
                $sources[] = $species;
            }
        }

        foreach ($sources as $source) {
            foreach (['category', 'kategori'] as $key) {
                // Bisa berupa kolom, accessor, atau relasi (mis. tabel categories)
                $exists = array_key_exists($key, $source->getAttributes())
                    || method_exists($source, $key)
                    || $source->hasGetMutator($key);

                if (! $exists) {
                    continue;
                }

                $value = $source->getAttribute($key);

                if ($value instanceof Model) {
                    $value = $value->getAttributes()['name'] ?? null;
                } elseif ($value instanceof \BackedEnum) {
                    $value = $value->value;
                }

                if (is_string($value) && trim($value) !== '') {
                    return $value;
                }
            }
        }

        return null;
    }

    private function rule(): PointRule
    {
        return PointRule::firstOrCreate(
            ['action_key' => config('leaderboard.action_key')],
            [
                'label'     => 'Foto hewan disetujui pakar',
                'points'    => config('leaderboard.default_points'),
                'is_active' => true,
            ]
        );
    }

    private function reconcile(): void
    {
        $rule      = $this->rule();
        $actionKey = $rule->action_key;
        $byPhoto   = config('leaderboard.count_by') === 'photo';
        $type      = $byPhoto ? 'observation_photo' : 'observation';

        $relations = $byPhoto ? [config('leaderboard.photos_relation')] : [];
        if (method_exists(Observation::class, config('leaderboard.species_relation'))) {
            $relations[] = config('leaderboard.species_relation');
        }

        // 1. Apa yang SUDAH tercatat
        $existing = [];
        $counted  = []; // observasi yang fotonya sudah pernah dicatat
        foreach (PointTransaction::query()->where('action_key', $actionKey)->get() as $trx) {
            $existing["{$trx->reference_type}:{$trx->reference_id}"] = $trx;
            if ($trx->reference_type === 'observation_photo' && $trx->note !== null) {
                $counted[$trx->note] = true;
            }
        }

        // 2. Apa saja yang SEHARUSNYA tercatat
        $valid        = []; // "tipe:id" => data
        $observations = []; // user_id => [observation_id => true]

        Observation::query()
            ->where(config('leaderboard.status_column'), config('leaderboard.approved_value'))
            ->with($relations)
            ->chunkById(200, function ($chunk) use (&$valid, &$observations, $existing, $counted, $byPhoto, $type) {
                foreach ($chunk as $observation) {
                    $userId = (int) $observation->getAttribute(config('leaderboard.user_column'));

                    if ($userId === 0 || ! LeaderboardRules::countsAsAnimal(
                        $this->categoryOf($observation),
                        config('leaderboard.excluded_categories'),
                        config('leaderboard.include_unknown_category')
                    )) {
                        continue;
                    }

                    $references = $byPhoto
                        ? $observation->getRelation(config('leaderboard.photos_relation'))->modelKeys()
                        : [$observation->getKey()];

                    $note = "observation:{$observation->getKey()}";

                    foreach ($references as $referenceId) {
                        // Foto yang ditambahkan SETELAH observasinya dicatat belum dinilai pakar
                        if ($byPhoto && isset($counted[$note]) && ! isset($existing["{$type}:{$referenceId}"])) {
                            continue;
                        }

                        $valid["{$type}:{$referenceId}"] = [
                            'user_id'        => $userId,
                            'reference_id'   => (int) $referenceId,
                            'reference_type' => $type,
                            'note'           => $note,
                            'approved_at'    => $this->approvedAt($observation),
                        ];
                        $observations[$userId][$observation->getKey()] = true;
                    }
                }
            });

        $diff = LeaderboardRules::diff(array_keys($existing), array_keys($valid));

        DB::transaction(function () use ($diff, $existing, $valid, $observations, $rule, $actionKey) {
            // 3. Hapus yang tidak berlaku lagi (observasi dihapus atau persetujuan dibatalkan),
            //    termasuk yang pemiliknya berubah
            $remove = array_map(fn (string $key) => $existing[$key]->id, $diff['remove']);
            $add    = $diff['add'];

            foreach ($existing as $key => $trx) {
                if (isset($valid[$key]) && (int) $trx->user_id !== $valid[$key]['user_id']) {
                    $remove[] = $trx->id;
                    $add[]    = $key;
                }
            }

            foreach (array_chunk($remove, 500) as $ids) {
                PointTransaction::query()->whereIn('id', $ids)->delete();
            }

            // 4. Catat yang baru, urut waktu supaya batas harian adil
            if ($rule->is_active) {
                usort($add, fn (string $a, string $b) => $valid[$a]['approved_at'] <=> $valid[$b]['approved_at']);

                foreach ($add as $key) {
                    $item = $valid[$key];

                    // insertOrIgnore: aman kalau dua request menjalankan sync bersamaan
                    DB::table('point_transactions')->insertOrIgnore([
                        'user_id'        => $item['user_id'],
                        'action_key'     => $actionKey,
                        'points'         => $this->pointsFor($rule, $item['user_id'], $item['approved_at']),
                        'reference_type' => $item['reference_type'],
                        'reference_id'   => $item['reference_id'],
                        'note'           => $item['note'],
                        'created_at'     => $item['approved_at']->format('Y-m-d H:i:s'),
                    ]);
                }
            }

            $this->refreshSummaries($observations);
        });
    }

    private function approvedAt(Model $observation): DateTimeInterface
    {
        $attributes = $observation->getAttributes();
        $column     = config('leaderboard.date_column');
        $value      = $attributes[$column] ?? $attributes['updated_at'] ?? $attributes['created_at'] ?? null;

        return new DateTimeImmutable($value ?? 'now', new DateTimeZone(config('app.timezone')));
    }

    /** 0 poin jika batas harian (daily_cap) sudah tercapai. */
    private function pointsFor(PointRule $rule, int $userId, DateTimeInterface $when): int
    {
        if ($rule->daily_cap === null) {
            return $rule->points;
        }

        $timezone = new DateTimeZone(config('leaderboard.timezone'));
        $day      = DateTimeImmutable::createFromInterface($when)->setTimezone($timezone)->setTime(0, 0);
        $app      = new DateTimeZone(config('app.timezone'));

        $count = PointTransaction::query()
            ->where('user_id', $userId)
            ->where('action_key', $rule->action_key)
            ->where('points', '>', 0)
            ->where('created_at', '>=', $day->setTimezone($app))
            ->where('created_at', '<', $day->modify('+1 day')->setTimezone($app))
            ->count();

        return $count >= $rule->daily_cap ? 0 : $rule->points;
    }

    /** @param array<int, array<int, bool>> $observations */
    private function refreshSummaries(array $observations): void
    {
        $totals = PointTransaction::query()
            ->where('action_key', config('leaderboard.action_key'))
            ->groupBy('user_id')
            ->selectRaw('user_id, SUM(points) as total, MAX(created_at) as last_at')
            ->get()
            ->keyBy('user_id');

        $userIds = collect(array_keys($observations))
            ->merge($totals->keys())
            ->merge(UserPointSummary::query()->pluck('user_id'))
            ->unique();

        foreach ($userIds as $userId) {
            // leaderboard_visible sengaja tidak disentuh
            UserPointSummary::updateOrCreate(['user_id' => $userId], [
                'total_points'                => (int) ($totals[$userId]->total ?? 0),
                'verified_observations_count' => count($observations[$userId] ?? []),
                'last_awarded_at'             => $totals[$userId]->last_at ?? null,
            ]);
        }
    }
}
