import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import HideDialog from './hide-dialog';
import RestrictDialog from './restrict-dialog';
import { BASE_URL, CATEGORY_OPTIONS, Empty, Pager, Pill, buttonClass, cardClass, formatDate, labelOf } from './shared';
import type { Paginated, ReportedComment, Target } from './types';

export default function ReportsTab({ reported }: { reported: Paginated<ReportedComment> }) {
    const [hiding, setHiding] = useState<ReportedComment | null>(null);
    const [target, setTarget] = useState<Target | null>(null);

    const dismiss = (id: number) => {
        router.patch(`${BASE_URL}/komentar/${id}`, { action: 'dismiss' }, { preserveScroll: true });
    };

    return (
        <div className={cardClass}>
            {reported.data.length === 0 ? (
                <Empty text="Tidak ada laporan yang menunggu." />
            ) : (
                <div className="space-y-3">
                    {reported.data.map((comment) => (
                        <div key={comment.id} className="rounded-xl border border-sidebar-border/70 p-4 dark:border-neutral-800">
                            <div className="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <p className="font-semibold">
                                        {comment.author.name}{' '}
                                        <span className="text-xs font-normal text-neutral-500">{comment.author.email}</span>
                                    </p>
                                    <p className="text-xs text-neutral-500">
                                        {formatDate(comment.created_at)} •{' '}
                                        <Link href={`/detailSpesies/${comment.observation_id}`} className="text-blue-600 hover:underline">
                                            Observasi #{comment.observation_id}
                                        </Link>
                                    </p>
                                </div>
                                <div className="flex gap-2">
                                    {comment.deleted && <Pill tone="neutral">Dihapus pemilik</Pill>}
                                    {comment.status === 'pending_review' && <Pill tone="amber">Ditahan</Pill>}
                                    <Pill tone="red">{comment.reports.length} laporan</Pill>
                                </div>
                            </div>

                            <p className="mt-3 whitespace-pre-line break-words text-sm">{comment.body}</p>

                            <ul className="mt-3 space-y-1 text-xs text-neutral-500">
                                {comment.reports.map((report) => (
                                    <li key={report.id}>
                                        <strong>{report.reporter_name}</strong>: {labelOf(CATEGORY_OPTIONS, report.reason)}
                                        {report.details && ` (${report.details})`}
                                    </li>
                                ))}
                            </ul>

                            <div className="mt-4 flex flex-wrap gap-2">
                                {comment.status !== 'hidden' && (
                                    <button type="button" className={buttonClass.red} onClick={() => setHiding(comment)}>
                                        Sembunyikan
                                    </button>
                                )}
                                <button type="button" className={buttonClass.plain} onClick={() => dismiss(comment.id)}>
                                    Abaikan laporan
                                </button>
                                <button
                                    type="button"
                                    className={buttonClass.plain}
                                    onClick={() => setTarget({ id: comment.author.id, name: comment.author.name })}
                                >
                                    Mute / Ban
                                </button>
                            </div>
                        </div>
                    ))}
                </div>
            )}
            <Pager page={reported} />

            {hiding && (
                <HideDialog
                    key={hiding.id}
                    comment={hiding}
                    category={hiding.reports[0]?.reason ?? 'kasar'}
                    onClose={() => setHiding(null)}
                />
            )}
            {target && <RestrictDialog key={target.id} user={target} onClose={() => setTarget(null)} />}
        </div>
    );
}
