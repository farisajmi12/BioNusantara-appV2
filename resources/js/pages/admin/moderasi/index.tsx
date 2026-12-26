import { Head, router, usePage } from '@inertiajs/react';
import { AlertCircle, CheckCircle, Search, ShieldAlert } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import CommentsTab from '@/components/moderation/comments-tab';
import LogTab from '@/components/moderation/log-tab';
import ReportsTab from '@/components/moderation/reports-tab';
import RestrictionsTab from '@/components/moderation/restrictions-tab';
import SettingsTab from '@/components/moderation/settings-tab';
import { BASE_URL, cardClass } from '@/components/moderation/shared';
import TermsTab from '@/components/moderation/terms-tab';
import type {
    AdminComment,
    Author,
    CommentStatus,
    EventRow,
    Paginated,
    ReportedComment,
    Restriction,
    Settings,
    Tab,
    Term,
} from '@/components/moderation/types';
import DashboardLayout from '@/layouts/dashboard-layout';
import type { BreadcrumbItem } from '@/types';

interface Props {
    tab: Tab;
    filters: { status: string; search: string };
    counts: { pending_review: number; hidden: number; terms_active: number; reported: number; restricted: number };
    comments: Paginated<AdminComment> | null;
    reported: Paginated<ReportedComment> | null;
    restrictions: Paginated<Restriction> | null;
    foundUsers: Author[];
    terms: Paginated<Term> | null;
    events: Paginated<EventRow> | null;
    settings: Settings;
}

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Moderasi Komentar', href: BASE_URL }];

export default function Index(props: Props) {
    const { tab, filters, counts, comments, reported, restrictions, foundUsers, terms, events, settings } = props;
    const { flash } = usePage<{ flash?: { success?: string; error?: string } }>().props;
    const [search, setSearch] = useState(filters.search ?? '');

    const goTo = (params: { tab: Tab; status?: string; search?: string }) => {
        router.get(BASE_URL, params, { preserveState: true, replace: true });
    };

    const handleSearch = (e: FormEvent) => {
        e.preventDefault();
        goTo({ tab, status: filters.status, search });
    };

    const changeTab = (next: Tab) => {
        setSearch('');
        goTo({ tab: next });
    };

    const tabs: { key: Tab; label: string; badge?: number }[] = [
        { key: 'komentar', label: 'Komentar', badge: counts.pending_review },
        { key: 'laporan', label: 'Laporan', badge: counts.reported },
        { key: 'hukuman', label: 'Mute & Ban', badge: counts.restricted },
        { key: 'kata', label: 'Kata Terlarang', badge: counts.terms_active },
        { key: 'log', label: 'Log Moderasi' },
        { key: 'pengaturan', label: 'Pengaturan' },
    ];

    const statusTabs: { key: CommentStatus; label: string; count?: number }[] = [
        { key: 'pending_review', label: 'Perlu ditinjau', count: counts.pending_review },
        { key: 'visible', label: 'Tampil' },
        { key: 'hidden', label: 'Disembunyikan', count: counts.hidden },
    ];

    const searchBox = (placeholder: string) => (
        <form onSubmit={handleSearch} className="relative w-full md:w-72">
            <Search className="absolute left-3 top-2.5 h-4 w-4 text-neutral-400" />
            <input
                type="search"
                aria-label={placeholder}
                value={search}
                onChange={(e) => setSearch(e.target.value)}
                placeholder={placeholder}
                className="w-full rounded-md border border-sidebar-border py-2 pl-10 pr-4 text-sm outline-none focus:ring-1 focus:ring-neutral-400 dark:border-neutral-700 dark:bg-neutral-800"
            />
        </form>
    );

    return (
        <DashboardLayout breadcrumbs={breadcrumbs}>
            <Head title="Moderasi Komentar" />

            <div className="space-y-6 p-4">
                <div>
                    <h2 className="flex items-center gap-2 text-2xl font-bold tracking-tight text-neutral-900 dark:text-white">
                        <ShieldAlert className="h-6 w-6 text-indigo-600" /> Moderasi Komentar
                    </h2>
                    <p className="text-sm text-neutral-500">
                        Tinjau komentar dan laporan, atur mute atau ban, dan kelola kata terlarang.
                    </p>
                </div>

                {flash?.success && (
                    <div className="flex items-start gap-2 rounded-lg border border-green-200 bg-green-50 p-3 text-sm text-green-800">
                        <CheckCircle className="mt-0.5 h-4 w-4 shrink-0" />
                        {flash.success}
                    </div>
                )}
                {flash?.error && (
                    <div className="flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800">
                        <AlertCircle className="mt-0.5 h-4 w-4 shrink-0" />
                        {flash.error}
                    </div>
                )}

                <div className="flex flex-wrap gap-2">
                    {tabs.map((item) => (
                        <button
                            key={item.key}
                            type="button"
                            onClick={() => changeTab(item.key)}
                            className={`rounded-lg border px-4 py-2 text-sm font-semibold transition-colors ${
                                tab === item.key
                                    ? 'border-neutral-900 bg-neutral-900 text-white dark:border-neutral-100 dark:bg-neutral-100 dark:text-neutral-900'
                                    : 'border-neutral-200 bg-white text-neutral-600 hover:bg-neutral-50 dark:border-neutral-700 dark:bg-neutral-900'
                            }`}
                        >
                            {item.label}
                            {item.badge ? ` (${item.badge})` : ''}
                        </button>
                    ))}
                </div>

                {tab === 'komentar' && comments && (
                    <div className="space-y-4">
                        <div className={`${cardClass} flex flex-col gap-3 md:flex-row md:items-center md:justify-between`}>
                            <div className="flex flex-wrap gap-2">
                                {statusTabs.map((item) => (
                                    <button
                                        key={item.key}
                                        type="button"
                                        onClick={() => goTo({ tab, status: item.key, search })}
                                        className={`rounded-lg border px-3 py-1.5 text-xs font-semibold ${
                                            filters.status === item.key
                                                ? 'border-indigo-600 bg-indigo-600 text-white'
                                                : 'border-neutral-200 bg-white text-neutral-600 hover:bg-neutral-50 dark:border-neutral-700 dark:bg-neutral-900'
                                        }`}
                                    >
                                        {item.label}
                                        {item.count ? ` (${item.count})` : ''}
                                    </button>
                                ))}
                            </div>
                            {searchBox('Cari isi komentar...')}
                        </div>
                        <CommentsTab comments={comments} />
                    </div>
                )}

                {tab === 'laporan' && reported && <ReportsTab reported={reported} />}

                {tab === 'hukuman' && restrictions && (
                    <div className="space-y-4">
                        {searchBox('Cari user (nama atau email)...')}
                        <RestrictionsTab restrictions={restrictions} foundUsers={foundUsers} />
                    </div>
                )}

                {tab === 'kata' && terms && (
                    <TermsTab terms={terms} search={search} onSearchChange={setSearch} onSearch={handleSearch} />
                )}

                {tab === 'log' && events && <LogTab events={events} />}

                {tab === 'pengaturan' && <SettingsTab settings={settings} />}
            </div>
        </DashboardLayout>
    );
}
