import { router } from '@inertiajs/react';
import { Medal, Trophy } from 'lucide-react';
import type { Board } from './types';

const MEDAL_COLORS: Record<number, string> = {
    1: 'bg-amber-100 text-amber-700',
    2: 'bg-slate-200 text-slate-700',
    3: 'bg-orange-100 text-orange-700',
};

export function RankBadge({ rank }: { rank: number }) {
    return (
        <span
            className={`inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-sm font-black ${
                MEDAL_COLORS[rank] ?? 'bg-neutral-100 text-neutral-600 dark:bg-neutral-800 dark:text-neutral-300'
            }`}
        >
            {rank}
        </span>
    );
}

export default function LeaderboardBoard({ board, url }: { board: Board; url: string }) {
    const changePeriod = (period: string) => {
        router.get(url, { period }, { preserveScroll: true, preserveState: true });
    };

    const toggleVisibility = (visible: boolean) => {
        router.patch('/leaderboard/visibility', { visible }, { preserveScroll: true });
    };

    const cardClass = 'rounded-2xl border border-neutral-200 bg-white p-5 dark:border-neutral-800 dark:bg-neutral-900';

    return (
        <div className="space-y-5">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 className="flex items-center gap-2 text-2xl font-black text-neutral-900 dark:text-white">
                        <Trophy className="h-6 w-6 text-amber-500" /> Leaderboard {board.period_label}
                    </h1>
                    <p className="text-sm text-neutral-500">
                        Peringkat berdasarkan foto hewan yang disetujui pakar. Dimulai dari nol setiap tanggal 1 (WIB).
                    </p>
                </div>
                <select
                    aria-label="Pilih bulan"
                    value={board.period}
                    onChange={(e) => changePeriod(e.target.value)}
                    className="rounded-md border border-neutral-200 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-800"
                >
                    {board.periods.map((period) => (
                        <option key={period.value} value={period.value}>
                            {period.label}
                        </option>
                    ))}
                </select>
            </div>

            {board.me && (
                <div className={`${cardClass} flex flex-wrap items-center justify-between gap-4`}>
                    <div>
                        <p className="text-xs font-bold uppercase text-neutral-500">Posisi Anda</p>
                        <p className="text-3xl font-black text-emerald-700 dark:text-emerald-400">
                            {board.me.rank ? `#${board.me.rank}` : 'Belum masuk peringkat'}
                        </p>
                        <p className="text-sm text-neutral-500">
                            {board.me.photos} foto disetujui • {board.me.points} poin bulan ini • {board.me.total_points} poin
                            sepanjang waktu
                        </p>
                    </div>
                    <label className="flex items-center gap-2 text-sm">
                        <input
                            type="checkbox"
                            checked={board.me.visible}
                            onChange={(e) => toggleVisibility(e.target.checked)}
                        />
                        Tampilkan nama saya (kalau dimatikan, Anda tidak ikut peringkat dan hadiah)
                    </label>
                </div>
            )}

            <div className={cardClass}>
                {board.entries.length === 0 ? (
                    <div className="py-12 text-center text-neutral-400">
                        <Medal className="mx-auto mb-2 h-10 w-10 opacity-40" />
                        <p className="text-sm">Belum ada foto hewan yang disetujui pada bulan ini.</p>
                    </div>
                ) : (
                    <ol className="divide-y divide-neutral-100 dark:divide-neutral-800">
                        {board.entries.map((entry) => (
                            <li
                                key={entry.user_id}
                                className={`flex items-center gap-3 px-2 py-3 ${
                                    entry.is_me ? 'rounded-lg bg-emerald-50 dark:bg-emerald-950/40' : ''
                                }`}
                            >
                                <RankBadge rank={entry.rank} />
                                <span className="min-w-0 flex-1 truncate font-semibold text-neutral-900 dark:text-white">
                                    {entry.name}
                                    {entry.is_me && <span className="ml-2 text-xs text-emerald-600">(Anda)</span>}
                                </span>
                                <span className="text-right text-sm">
                                    <strong>{entry.photos}</strong> foto
                                    <span className="block text-xs text-neutral-500">{entry.points} poin</span>
                                </span>
                            </li>
                        ))}
                    </ol>
                )}
                {board.participants > board.entries.length && (
                    <p className="mt-3 text-center text-xs text-neutral-500">
                        Menampilkan {board.entries.length} dari {board.participants} peserta.
                    </p>
                )}
            </div>
        </div>
    );
}
