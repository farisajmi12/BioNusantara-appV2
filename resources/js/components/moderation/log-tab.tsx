import { useState } from 'react';
import RestrictDialog from './restrict-dialog';
import { Empty, Pager, Pill, buttonClass, cardClass, formatDate } from './shared';
import type { EventRow, Paginated, Target } from './types';

export default function LogTab({ events }: { events: Paginated<EventRow> }) {
    const [target, setTarget] = useState<Target | null>(null);

    return (
        <div className={cardClass}>
            <p className="mb-4 text-sm text-neutral-500">
                Komentar yang diblokir, ditahan, atau ditindak. Komentar yang diblokir tidak disimpan, jadi catatan ini
                satu-satunya jejaknya. Status &quot;Dimaafkan&quot; tidak dihitung sebagai pelanggaran.
            </p>

            {events.data.length === 0 ? (
                <Empty text="Belum ada catatan." />
            ) : (
                <div className="space-y-3">
                    {events.data.map((event) => (
                        <div key={event.id} className="rounded-xl border border-sidebar-border/70 p-4 dark:border-neutral-800">
                            <div className="flex flex-wrap items-center justify-between gap-3">
                                <p className="text-sm font-semibold">
                                    {event.user_name}{' '}
                                    <span className="text-xs font-normal text-neutral-500">
                                        • {formatDate(event.created_at)}
                                        {event.observation_id !== null && ` • Observasi #${event.observation_id}`}
                                    </span>
                                </p>
                                {event.decision === 'block' ? (
                                    <Pill tone="red">Diblokir</Pill>
                                ) : event.decision === 'flag' ? (
                                    <Pill tone="amber">Ditahan</Pill>
                                ) : (
                                    <Pill tone="neutral">Dimaafkan</Pill>
                                )}
                            </div>
                            <p className="mt-2 whitespace-pre-line break-words text-sm">{event.content_excerpt}</p>
                            <div className="mt-2 flex flex-wrap items-center gap-2 text-xs">
                                {event.matched_terms.map((match, index) => (
                                    <span key={`${match.term}-${index}`} className="rounded bg-neutral-100 px-2 py-0.5 font-mono dark:bg-neutral-800">
                                        {match.term}
                                    </span>
                                ))}
                                <button
                                    type="button"
                                    className={`${buttonClass.plain} ml-auto`}
                                    onClick={() => setTarget({ id: event.user_id, name: event.user_name })}
                                >
                                    Mute / Ban
                                </button>
                            </div>
                        </div>
                    ))}
                </div>
            )}
            <Pager page={events} />

            {target && <RestrictDialog key={target.id} user={target} onClose={() => setTarget(null)} />}
        </div>
    );
}
