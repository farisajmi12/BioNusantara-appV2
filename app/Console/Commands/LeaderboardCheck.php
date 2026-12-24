<?php

namespace App\Console\Commands;

use App\Models\Observation;
use App\Services\User\LeaderboardRules;
use App\Services\User\LeaderboardService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class LeaderboardCheck extends Command
{
    protected $signature = 'leaderboard:check {--sync : Jalankan juga pencatatan poin dan tampilkan peringkat}';

    protected $description = 'Cek apakah config/leaderboard.php cocok dengan database';

    public function handle(LeaderboardService $leaderboard): int
    {
        $ok    = true;
        $check = function (bool $pass, string $label) use (&$ok) {
            $this->line(($pass ? '<info>OK   </info> ' : '<error>GAGAL</error> ') . $label);
            $ok = $ok && $pass;
        };

        $observation = new Observation();
        $table       = $observation->getTable();

        foreach (['point_rules', 'point_transactions', 'user_point_summaries', 'leaderboard_rewards'] as $name) {
            $check(Schema::hasTable($name), "tabel {$name}");
        }
        foreach (['user_column', 'status_column'] as $key) {
            $column = config("leaderboard.{$key}");
            $check(Schema::hasColumn($table, $column), "kolom {$table}.{$column}");
        }
        $check(Schema::hasColumn('users', 'role_id'), 'kolom users.role_id');

        $photos = config('leaderboard.photos_relation');
        $check(method_exists($observation, $photos), "relasi Observation::{$photos}()");

        $dateColumn = config('leaderboard.date_column');
        $this->line('Tanggal persetujuan dari kolom: ' . (Schema::hasColumn($table, $dateColumn) ? $dateColumn : 'updated_at'));

        if (! $ok) {
            $this->error('Perbaiki config/leaderboard.php (atau jalankan migrate), lalu ulangi.');

            return self::FAILURE;
        }

        $status = config('leaderboard.status_column');

        $this->newLine();
        $this->info('Nilai status yang ada di database:');
        $this->table(
            ['status', 'jumlah'],
            Observation::query()->selectRaw("{$status} as s, COUNT(*) as n")->groupBy($status)->get()
                ->map(fn ($row) => [$row->getAttributes()['s'], $row->getAttributes()['n']])->all()
        );
        $this->line('Yang dianggap disetujui: ' . config('leaderboard.approved_value'));

        $categories = [];
        Observation::query()
            ->where($status, config('leaderboard.approved_value'))
            ->chunkById(200, function ($chunk) use (&$categories, $leaderboard) {
                foreach ($chunk as $item) {
                    $name              = $leaderboard->categoryOf($item) ?? '(tidak diketahui)';
                    $categories[$name] = ($categories[$name] ?? 0) + 1;
                }
            });

        $this->newLine();
        $this->info('Kategori observasi yang disetujui:');
        $this->table(['kategori', 'jumlah', 'dihitung?'], array_map(
            fn ($name, $count) => [
                $name,
                $count,
                LeaderboardRules::countsAsAnimal(
                    $name === '(tidak diketahui)' ? null : (string) $name,
                    config('leaderboard.excluded_categories'),
                    config('leaderboard.include_unknown_category')
                ) ? 'ya' : 'tidak',
            ],
            array_keys($categories),
            $categories
        ));

        $this->line('Pengirim email (MAIL_MAILER): ' . config('mail.default')
            . (config('mail.default') === 'log' ? ' -> email hanya ditulis ke log, tidak terkirim!' : ''));

        if ($this->option('sync')) {
            $leaderboard->sync(true);
            $this->newLine();
            $this->info('Peringkat bulan ' . $leaderboard->currentPeriod() . ':');
            $this->table(
                ['rank', 'user_id', 'nama', 'foto', 'poin'],
                $leaderboard->ranking($leaderboard->currentPeriod())->take(10)->map(fn ($row) => array_values($row))->all()
            );
        }

        return self::SUCCESS;
    }
}
