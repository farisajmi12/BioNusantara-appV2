import { router } from '@inertiajs/react';
import { useState } from 'react';
import RestrictDialog from './restrict-dialog';
import { BASE_URL, Empty, Pager, Pill, buttonClass, cardClass, formatDate } from './shared';
import type { Author, Paginated, Restriction, Target } from './types';

export default function RestrictionsTab({
    restrictions,
    foundUsers,
}: {
    restrictions: Paginated<Restriction>;
    foundUsers: Author[];
}) {
    const [target, setTarget] = useState<Target | null>(null);

    const lift = (item: Restriction) => {
        if (confirm(`Cabut ${item.type} untuk ${item.user.name}?`)) {
            router.delete(`${BASE_URL}/hukuman/${item.id}`, { preserveScroll: true });
        }
    };

    return (
        <div className="space-y-4">
            {foundUsers.length > 0 && (
                <div className={cardClass}>
                    <h3 className="mb-3 font-bold">Hasil pencarian user</h3>
                    <ul className="space-y-2">
                        {foundUsers.map((user) => (
                            <li key={user.id} className="flex flex-wrap items-center justify-between gap-2 text-sm">
                                <span>
                                    {user.name} <span className="text-neutral-500">{user.email}</span>
                                </span>
                                <button type="button" className={buttonClass.red} onClick={() => setTarget(user)}>
                                    Mute / Ban
                                </button>
                            </li>
                        ))}
                    </ul>
                </div>
            )}

            <div className={cardClass}>
                <h3 className="mb-3 font-bold">Riwayat hukuman</h3>
                {restrictions.data.length === 0 ? (
                    <Empty text="Belum ada hukuman." />
                ) : (
                    <div className="space-y-3">
                        {restrictions.data.map((item) => (
                            <div key={item.id} className="rounded-xl border border-sidebar-border/70 p-4 text-sm dark:border-neutral-800">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <p className="font-semibold">
                                        {item.user.name}{' '}
                                        <span className="text-xs font-normal text-neutral-500">{item.user.email}</span>
                                    </p>
                                    <div className="flex gap-2">
                                        <Pill tone={item.type === 'ban' ? 'red' : 'amber'}>{item.type}</Pill>
                                        <Pill tone={item.is_active ? 'green' : 'neutral'}>
                                            {item.is_active ? 'Aktif' : item.lifted ? 'Dicabut' : 'Selesai'}
                                        </Pill>
                                    </div>
                                </div>
                                <p className="mt-2 break-words">{item.reason}</p>
                                <p className="mt-1 text-xs text-neutral-500">
                                    Dibuat {formatDate(item.created_at)} oleh {item.created_by ?? 'sistem'} • Berakhir:{' '}
                                    {item.ends_at ? formatDate(item.ends_at) : 'permanen'}
                                    {item.lifted_by && ` • Dicabut/diganti oleh ${item.lifted_by}`}
                                </p>
                                {item.is_active && (
                                    <div className="mt-3 flex gap-2">
                                        <button type="button" className={buttonClass.plain} onClick={() => lift(item)}>
                                            Cabut
                                        </button>
                                        <button type="button" className={buttonClass.plain} onClick={() => setTarget(item.user)}>
                                            Ubah lamanya
                                        </button>
                                    </div>
                                )}
                            </div>
                        ))}
                    </div>
                )}
                <Pager page={restrictions} />
            </div>

            {target && <RestrictDialog key={target.id} user={target} onClose={() => setTarget(null)} />}
        </div>
    );
}
