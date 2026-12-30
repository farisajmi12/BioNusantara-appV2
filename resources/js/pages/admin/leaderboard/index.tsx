import { Head, useForm, usePage } from '@inertiajs/react';
import { CheckCircle, Mail } from 'lucide-react';
import type { FormEvent } from 'react';
import LeaderboardBoard, { RankBadge } from '@/components/leaderboard/board';
import type { Board, Winner } from '@/components/leaderboard/types';
import DashboardLayout from '@/layouts/dashboard-layout';
import type { BreadcrumbItem } from '@/types';

const URL = '/admin/leaderboard';
const breadcrumbs: BreadcrumbItem[] = [{ title: 'Leaderboard', href: URL }];
const fieldClass =
    'w-full rounded-md border border-neutral-200 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-800';

function WinnerCard({ winner, period, canSend }: { winner: Winner; period: string; canSend: boolean }) {
    const form = useForm({ period, rank: winner.rank, prize: '', message: '' });
    const error = Object.values(form.errors)[0];

    const submit = (e: FormEvent) => {
        e.preventDefault();
        if (!confirm(`Kirim email hadiah ke ${winner.name} (${winner.email})?`)) return;
        form.post(`${URL}/hadiah`, { preserveScroll: true });
    };

    return (
        <div className="rounded-2xl border border-neutral-200 bg-white p-4 dark:border-neutral-800 dark:bg-neutral-900">
            <div className="flex items-center gap-3">
                <RankBadge rank={winner.rank} />
                <div className="min-w-0">
                    <p className="truncate font-bold">{winner.name}</p>
                    <p className="truncate text-xs text-neutral-500">{winner.email}</p>
                </div>
            </div>
            <p className="mt-2 text-sm text-neutral-500">
                {winner.photos} foto • {winner.points} poin
            </p>

            {winner.sent_at ? (
                <p className="mt-3 flex items-start gap-2 rounded-md bg-green-50 p-3 text-sm text-green-800">
                    <CheckCircle className="mt-0.5 h-4 w-4 shrink-0" />
                    <span>
                        Terkirim {new Date(winner.sent_at).toLocaleDateString('id-ID')}: {winner.prize}
                    </span>
                </p>
            ) : canSend ? (
                <form onSubmit={submit} className="mt-3 space-y-2">
                    <input
                        required
                        maxLength={255}
                        aria-label="Nama hadiah"
                        placeholder="Hadiah, mis. Voucher Rp100.000"
                        className={fieldClass}
                        value={form.data.prize}
                        onChange={(e) => form.setData('prize', e.target.value)}
                    />
                    <textarea
                        rows={3}
                        maxLength={2000}
                        aria-label="Pesan untuk pemenang"
                        placeholder="Pesan, mis. cara klaim hadiah atau kode voucher"
                        className={fieldClass}
                        value={form.data.message}
                        onChange={(e) => form.setData('message', e.target.value)}
                    />
                    {error && <p className="text-sm text-red-600">{error}</p>}
                    <button
                        type="submit"
                        disabled={form.processing}
                        className="inline-flex items-center gap-2 rounded-md bg-emerald-600 px-3 py-2 text-sm font-bold text-white hover:bg-emerald-700 disabled:opacity-50"
                    >
                        <Mail className="h-4 w-4" /> {form.processing ? 'Mengirim...' : 'Kirim email'}
                    </button>
                </form>
            ) : null}
        </div>
    );
}

interface Props {
    board: Board;
    winners: Winner[];
    canSend: boolean;
    mailIsFake: boolean;
}

export default function AdminLeaderboard({ board, winners, canSend, mailIsFake }: Props) {
    const { flash } = usePage<{ flash?: { success?: string } }>().props;

    return (
        <DashboardLayout breadcrumbs={breadcrumbs}>
            <Head title="Leaderboard" />
            <div className="space-y-6 p-4">
                {flash?.success && (
                    <p className="rounded-lg border border-green-200 bg-green-50 p-3 text-sm text-green-800">{flash.success}</p>
                )}

                <LeaderboardBoard board={board} url={URL} />

                <section className="space-y-3">
                    <h2 className="text-lg font-bold">Pemenang dan hadiah: {board.period_label}</h2>
                    {mailIsFake && (
                        <p className="rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">
                            Email belum benar-benar terkirim: MAIL_MAILER di .env masih &quot;log&quot; atau &quot;array&quot;.
                            Atur SMTP dulu sebelum menekan Kirim email.
                        </p>
                    )}
                    {!canSend && (
                        <p className="text-sm text-neutral-500">
                            Bulan ini masih berjalan. Untuk mengirim hadiah, pilih bulan yang sudah selesai di atas.
                        </p>
                    )}
                    {winners.length === 0 ? (
                        <p className="text-sm text-neutral-500">Belum ada pemenang.</p>
                    ) : (
                        <div className="grid gap-4 md:grid-cols-3">
                            {winners.map((winner) => (
                                <WinnerCard
                                    key={`${board.period}-${winner.rank}`}
                                    winner={winner}
                                    period={board.period}
                                    canSend={canSend && !mailIsFake}
                                />
                            ))}
                        </div>
                    )}
                </section>
            </div>
        </DashboardLayout>
    );
}
