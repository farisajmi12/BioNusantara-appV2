import { Head } from '@inertiajs/react';
import {
    Activity,
    BarChart,
    CheckSquare,
    Clock,
    Layers,
    TrendingUp,
    XSquare,
} from 'lucide-react';
import type { ReactNode } from 'react';
import MonthlyBarChart from '@/components/monthly-bar-chart';
import DashboardLayout from '@/layouts/dashboard-layout';
import type { BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Expert Dashboard', href: '/dashboard' }];

interface ExpertDashboardProps {
    // Data dari Dashboard original
    tasks: {
        pending_count: number;
        verified_count: number;
    };
    recent_pending: unknown[];
    // Data dari Statistik
    statistics: {
        total: number;
        verified: number;
        rejected: number;
        today: number;
    };
    // Observasi terverifikasi per kategori spesies
    distribution: Array<{ category: string | null; total: number }>;
    // Jumlah verifikasi per bulan (6 bulan terakhir)
    monthlyTrend: Array<{ month: string; total: number }>;
}

export default function ExpertDashboard({
    tasks,
    statistics,
    distribution,
    monthlyTrend,
}: ExpertDashboardProps) {
    const rows = distribution ?? [];
    // Persentase dihitung terhadap jumlah seluruh baris, jadi totalnya 100%
    const distributionTotal = rows.reduce(
        (sum, item) => sum + Number(item.total),
        0,
    );

    return (
        <DashboardLayout breadcrumbs={breadcrumbs}>
            <Head title="Expert Dashboard" />

            <div className="flex flex-col gap-8 p-6">
                {/* Header Section */}
                <div className="flex flex-col gap-1">
                    <h2 className="flex items-center gap-2 text-2xl font-bold">
                        <BarChart className="h-6 w-6 text-purple-600" />
                        Dashboard Pakar
                    </h2>
                    <p className="text-sm text-neutral-500">
                        Pantau antrean verifikasi dan ringkasan kontribusi ilmiah Anda.
                    </p>
                </div>

                {/* SECTION 1: Status Utama (YANG TIDAK BOLEH DIHAPUS) */}
                <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div className="group relative overflow-hidden rounded-3xl border border-yellow-500/50 bg-yellow-50/5 p-6 shadow-sm transition-all hover:shadow-md dark:bg-yellow-900/10">
                        <div className="flex items-center gap-4">
                            <div className="rounded-xl bg-yellow-100 dark:bg-yellow-800/30 w-12 h-12 flex items-center justify-center">
                                <Clock className="text-yellow-600" />
                            </div>
                            <div>
                                <p className="text-xs font-bold uppercase tracking-wider text-yellow-600/80">Menunggu Verifikasi</p>
                                <h3 className="text-4xl font-black">{tasks.pending_count}</h3>
                            </div>
                        </div>
                    </div>

                    <div className="group relative overflow-hidden rounded-3xl border border-green-500/50 bg-green-50/5 p-6 shadow-sm transition-all hover:shadow-md dark:bg-green-900/10">
                        <div className="flex items-center gap-4">
                            <div className="rounded-xl bg-green-100 dark:bg-green-800/30 w-12 h-12 flex items-center justify-center">
                                <CheckSquare className="text-green-600" />
                            </div>
                            <div>
                                <p className="text-xs font-bold uppercase tracking-wider text-green-600/80">Berhasil Diverifikasi</p>
                                <h3 className="text-4xl font-black">{tasks.verified_count}</h3>
                            </div>
                        </div>
                    </div>
                </div>

                {/* SECTION 2: Grid Statistik Tambahan */}
                <div className="grid grid-cols-2 gap-4 md:grid-cols-4">
                    <StatCard
                        icon={<Activity className="text-blue-500" />}
                        label="Total Review"
                        value={statistics?.total}
                        description="Semua keputusan"
                    />
                    <StatCard
                        icon={<CheckSquare className="text-green-500" />}
                        label="Disetujui"
                        value={statistics?.verified}
                        description="Data valid"
                    />
                    <StatCard
                        icon={<XSquare className="text-red-500" />}
                        label="Ditolak"
                        value={statistics?.rejected}
                        description="Data tidak sesuai"
                    />
                    <StatCard
                        icon={<TrendingUp className="text-amber-500" />}
                        label="Hari Ini"
                        value={statistics?.today}
                        description="Produktivitas harian"
                    />
                </div>

                {/* SECTION 3: Tren & Distribusi (tata letak sama seperti dashboard user) */}
                <div className="grid gap-6 md:grid-cols-2">
                    <div className="rounded-3xl border border-sidebar-border bg-white p-8 shadow-sm dark:bg-neutral-900">
                        <div className="mb-6 flex items-center gap-2">
                            <TrendingUp className="h-5 w-5 text-indigo-600" />
                            <h3 className="font-bold">Tren Verifikasi 6 Bulan</h3>
                        </div>
                        <MonthlyBarChart data={monthlyTrend} unit="verifikasi" />
                    </div>

                    <div className="rounded-3xl border border-sidebar-border bg-white p-8 shadow-sm dark:bg-neutral-900">
                        <div className="mb-6 flex items-center gap-2">
                            <Layers className="h-5 w-5 text-emerald-600" />
                            <h3 className="font-bold">Distribusi Kategori</h3>
                        </div>
                        <div className="space-y-5">
                            {rows.length > 0 ? (
                                rows.map((item) => {
                                    const percentage =
                                        distributionTotal > 0
                                            ? Math.round((Number(item.total) / distributionTotal) * 100)
                                            : 0;

                                    return (
                                        <div key={item.category ?? 'tanpa-kategori'} className="space-y-2">
                                            <div className="flex items-center justify-between text-sm">
                                                <span className="font-medium text-neutral-600 uppercase dark:text-neutral-300">
                                                    {item.category || 'Tanpa kategori'}
                                                </span>
                                                <span className="font-bold">
                                                    {item.total} ({percentage}%)
                                                </span>
                                            </div>
                                            <div className="h-2 w-full overflow-hidden rounded-full bg-neutral-100 dark:bg-neutral-800">
                                                <div
                                                    className="h-full rounded-full bg-emerald-500"
                                                    style={{ width: `${percentage}%` }}
                                                />
                                            </div>
                                        </div>
                                    );
                                })
                            ) : (
                                <p className="text-sm text-neutral-500 italic">
                                    Belum ada observasi terverifikasi.
                                </p>
                            )}
                        </div>
                    </div>
                </div>

                {/* SECTION 4: Informasi Tambahan */}
                <div className="relative rounded-3xl border border-sidebar-border/70 p-6 dark:border-sidebar-border bg-neutral-50/50 dark:bg-neutral-800/20">
                    <h4 className="font-semibold mb-2">Antrean Identifikasi Spesies</h4>
                    <p className="text-sm text-neutral-500">
                        Saat ini terdapat <span className="font-bold text-yellow-600">{tasks.pending_count} data</span> yang memerlukan perhatian Anda.
                        Silahkan cek menu <a href="/expert/verifikasi" className="font-semibold underline">Verifikasi</a> untuk memproses data.
                    </p>
                </div>
            </div>
        </DashboardLayout>
    );
}

// Komponen Reusable StatCard
function StatCard({
    icon,
    label,
    value,
    description,
}: {
    icon: ReactNode;
    label: string;
    value?: number;
    description: string;
}) {
    return (
        <div className="group relative overflow-hidden rounded-3xl border border-sidebar-border bg-white p-6 shadow-sm transition-all hover:shadow-md dark:bg-neutral-900">
            <div className="relative z-10 flex flex-col">
                <div className="mb-4 rounded-xl bg-neutral-50 dark:bg-neutral-800 w-10 h-10 flex items-center justify-center group-hover:scale-110 transition-transform">
                    {icon}
                </div>
                <p className="text-[10px] font-black tracking-widest text-neutral-500 uppercase">
                    {label}
                </p>
                <h3 className="mt-1 text-4xl font-black tracking-tighter leading-none">
                    {value || 0}
                </h3>
                <p className="mt-2 text-[11px] text-neutral-400 font-medium">
                    {description}
                </p>
            </div>
        </div>
    );
}
