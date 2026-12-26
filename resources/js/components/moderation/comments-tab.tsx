import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import HideDialog from './hide-dialog';
import RestrictDialog from './restrict-dialog';
import { BASE_URL, Empty, Pager, Pill, buttonClass, cardClass, formatDate } from './shared';
import type { AdminComment, Paginated, Target } from './types';

export default function CommentsTab({ comments }: { comments: Paginated<AdminComment> }) {
    const [busyId, setBusyId] = useState<number | null>(null);
    const [hiding, setHiding] = useState<AdminComment | null>(null);
    const [target, setTarget] = useState<Target | null>(null);

    const update = (id: number, action: 'approve' | 'restore') => {
        setBusyId(id);
        router.patch(`${BASE_URL}/komentar/${id}`, { action }, { preserveScroll: true, onFinish: () => setBusyId(null) });
    };

    return (
        <div className={cardClass}>
            {comments.data.length === 0 ? (
                <Empty text="Tidak ada komentar pada filter ini." />
            ) : (
                <div className="space-y-3">
                    {comments.data.map((comment) => (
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
                                {comment.status === 'visible' && <Pill tone="green">Tampil</Pill>}
                                {comment.status === 'pending_review' && <Pill tone="amber">Perlu ditinjau</Pill>}
                                {comment.status === 'hidden' && <Pill tone="red">Disembunyikan</Pill>}
                            </div>

                            <p className="mt-3 whitespace-pre-line break-words text-sm">{comment.body}</p>

                            {comment.moderation_flags.length > 0 && (
                                <div className="mt-3 flex flex-wrap items-center gap-2 text-xs">
                                    <span className="text-neutral-500">Terdeteksi:</span>
                                    {comment.moderation_flags.map((flag, index) => (
                                        <span key={`${flag.term}-${index}`} className="rounded bg-amber-50 px-2 py-0.5 font-mono text-amber-800">
                                            {flag.term}
                                        </span>
                                    ))}
                                </div>
                            )}

                            {comment.status === 'hidden' && comment.hidden_reason && (
                                <p className="mt-3 rounded-md bg-red-50 p-3 text-sm text-red-700">
                                    Alasan disembunyikan: {comment.hidden_reason}
                                </p>
                            )}

                            <div className="mt-4 flex flex-wrap gap-2">
                                {comment.status === 'pending_review' && (
                                    <button type="button" disabled={busyId === comment.id} onClick={() => update(comment.id, 'approve')} className={buttonClass.green}>
                                        Setujui
                                    </button>
                                )}
                                {comment.status !== 'hidden' && (
                                    <button type="button" onClick={() => setHiding(comment)} className={buttonClass.red}>
                                        Sembunyikan
                                    </button>
                                )}
                                {comment.status === 'hidden' && (
                                    <button type="button" disabled={busyId === comment.id} onClick={() => update(comment.id, 'restore')} className={buttonClass.plain}>
                                        Tampilkan kembali
                                    </button>
                                )}
                                <button
                                    type="button"
                                    onClick={() => setTarget({ id: comment.author.id, name: comment.author.name })}
                                    className={buttonClass.plain}
                                >
                                    Mute / Ban
                                </button>
                            </div>
                        </div>
                    ))}
                </div>
            )}
            <Pager page={comments} />

            {hiding && (
                <HideDialog
                    key={hiding.id}
                    comment={hiding}
                    category={hiding.moderation_flags.find((f) => f.category !== 'lainnya')?.category ?? 'kasar'}
                    onClose={() => setHiding(null)}
                />
            )}
            {target && <RestrictDialog key={target.id} user={target} onClose={() => setTarget(null)} />}
        </div>
    );
}
