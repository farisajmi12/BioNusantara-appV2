import { Link, usePage } from '@inertiajs/react';
import { ArrowRight, Trophy } from 'lucide-react';
import { useEffect, useState } from 'react';
import { RankBadge } from './board';
import type { Board } from './types';

/** Ringkasan 3 besar dan posisi sendiri. Bisa dipasang di halaman mana saja. */
export default function LeaderboardWidget({ href = '/leaderboard' }: { href?: string }) {
    const { auth } = usePage<{ auth?: { user?: { id: number } | null } }>().props;
    const [board, setBoard] = useState<Board | null>(null);
    const [failed, setFailed] = useState(false);

    useEffect(() => {
        let active = true;

        fetch('/leaderboard/ringkasan', { headers: { Accept: 'application/json' } })
            .then((response) => {
                if (!response.ok) throw new Error('gagal');
                return response.json() as Promise<Board>;
            })
            .then((json) => active && setBoard(json))
            .catch(() => active && setFailed(true));

        return () => {
            active = false;
        };
    }, []);

    return (
        <div className="rounded-[2rem] border border-amber-200 bg-white p-6 shadow-sm md:p-8 dark:border-amber-900/50 dark:bg-neutral-900">
            <div className="mb-5 flex items-center gap-3">
                <div className="flex h-12 w-12 items-center justify-center rounded-2xl bg-amber-100 text-amber-600">
                    <Trophy className="h-6 w-6" />
                </div>
                <div>
                    <h2 className="text-xl font-black text-neutral-900 dark:text-white">Leaderboard</h2>
                    <p className="text-sm text-neutral-500">{board?.period_label ?? 'Bulan ini'}</p>
                </div>
            </div>

            {failed ? (
                <p className="text-sm text-neutral-500">Leaderboard belum bisa dimuat.</p>
            ) : !board ? (
                <p className="text-sm text-neutral-500">Memuat...</p>
            ) : (
                <>
                    {board.entries.length === 0 ? (
                        <p className="text-sm text-neutral-500">Belum ada peserta bulan ini. Jadilah yang pertama.</p>
                    ) : (
                        <ol className="space-y-3">
                            {board.entries.map((entry) => (
                                <li key={entry.user_id} className="flex items-center gap-3">
                                    <RankBadge rank={entry.rank} />
                                    <span className="min-w-0 flex-1 truncate font-semibold text-neutral-900 dark:text-white">
                                        {entry.name}
                                    </span>
                                    <span className="text-sm text-neutral-500">{entry.photos} foto</span>
                                </li>
                            ))}
                        </ol>
                    )}

                    {board.me ? (
                        <p className="mt-5 rounded-xl bg-emerald-50 p-3 text-sm font-semibold text-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-200">
                            {board.me.rank
                                ? `Posisi Anda: #${board.me.rank} dari ${board.participants} peserta (${board.me.photos} foto).`
                                : board.me.visible
                                  ? 'Anda belum masuk peringkat bulan ini.'
                                  : 'Nama Anda sedang disembunyikan dari peringkat.'}
                        </p>
                    ) : !auth?.user ? (
                        <p className="mt-5 text-sm text-neutral-500">
                            <Link href="/login" className="font-semibold text-emerald-600 hover:underline">
                                Masuk
                            </Link>{' '}
                            untuk melihat posisi Anda.
                        </p>
                    ) : null}
                </>
            )}

            <Link href={href} className="mt-5 inline-flex items-center gap-2 text-sm font-bold text-emerald-600 hover:text-emerald-700">
                Lihat peringkat lengkap <ArrowRight className="h-4 w-4" />
            </Link>
        </div>
    );
}
