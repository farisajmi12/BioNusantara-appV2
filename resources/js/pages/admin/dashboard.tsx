import { Head } from '@inertiajs/react';
import {
    Activity,
    BarChart3,
    CheckCircle,
    Clock,
    Leaf,
    ShieldCheck,
    TrendingUp,
    Users,
} from 'lucide-react';
import type { ReactNode } from 'react';
import MonthlyBarChart from '@/components/monthly-bar-chart';
import DashboardLayout from '@/layouts/dashboard-layout';
import type { BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Admin Dashboard', href: '/dashboard' }];

// Sesuai tabel roles: 1 = admin, 2 = expert, 3 = user
const ROLE_LABELS: Record<number, string> = {
    1: 'Administrator',
    2: 'Pakar',
    3: 'User',
};

interface AdminDashboardProps {
    // Data Gabungan
    stats: {
        total_users: number;
        total_observations: number;
        total_species: number;
        pending_verifications: number;
    };
    userStats: {
        total: number;
        admin: number;
        expert: number;
        common_user: number;
    };
    observationStats: {
        verified: number;
        pending: number;
    };
    // Registrasi user per bulan (6 bulan terakhir)
    monthlyGrowth: Array<{ month: string; total: number }>;
    recent_users: Array<{
        id: number;
        name: string;
        email: string;
        role_id: number;
        created_at: string;
    }>;
}

export default function AdminDashboard({
    stats,
    userStats,
    observationStats,
    monthlyGrowth,
    recent_users,
}: AdminDashboardProps) {
    const recentUsers = recent_users ?? [];

    return (
        <DashboardLayout breadcrumbs={breadcrumbs}>
            <Head title="Admin Dashboard" />

            <div className="flex flex-col gap-8 p-6">
                {/* Header Section */}
                <div className="flex flex-col gap-1">
                    <h2 className="flex items-center gap-2 text-2xl font-bold">
                        <ShieldCheck className="h-6 w-6 text-indigo-600" />
                        Dashboard Admin
                    </h2>
                    <p className="text-sm text-neutral-500">
                        Ringkasan data pengguna, biodiversitas, dan ekosistem BioNusantara.
                    </p>
                </div>

                {/* SECTION 1: Metrik Utama (Besar) */}
                <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div className="group relative overflow-hidden rounded-3xl border border-indigo-500/30 bg-indigo-50/5 p-6 shadow-sm transition-all hover:shadow-md dark:bg-indigo-900/10">
                        <div className="flex items-center gap-4">
                            <div className="rounded-xl bg-indigo-100 dark:bg-indigo-800/30 w-12 h-12 flex items-center justify-center">
                                <Users className="text-indigo-600" />
                            </div>
                            <div>
                                <p className="text-xs font-bold uppercase tracking-wider text-indigo-600/80">Total Pengguna</p>
                                <h3 className="text-4xl font-black tracking-tighter">{stats.total_users}</h3>
                            </div>
                        </div>
                    </div>

                    <div className="group relative overflow-hidden rounded-3xl border border-emerald-500/30 bg-emerald-50/5 p-6 shadow-sm transition-all hover:shadow-md dark:bg-emerald-900/10">
                        <div className="flex items-center gap-4">
                            <div className="rounded-xl bg-emerald-100 dark:bg-emerald-800/30 w-12 h-12 flex items-center justify-center">
                                <Leaf className="text-emerald-600" />
                            </div>
                            <div>
                                <p className="text-xs font-bold uppercase tracking-wider text-emerald-600/80">Total Spesies</p>
                                <h3 className="text-4xl font-black tracking-tighter">{stats.total_species}</h3>
                            </div>
                        </div>
                    </div>
                </div>

                {/* SECTION 2: Grid Statistik Operasional (Kecil) */}
                <div className="grid grid-cols-2 gap-4 md:grid-cols-4">
                    <StatCard
                        icon={<Activity className="text-blue-500" />}
                        label="Observasi Masuk"
                        value={stats.total_observations}
                        description="Database pusat"
                    />
                    <StatCard
                        icon={<CheckCircle className="text-green-500" />}
                        label="Terverifikasi"
                        value={observationStats?.verified}
                        description="Data valid"
                    />
                    <StatCard
                        icon={<Clock className="text-amber-500" />}
                        label="Menunggu Review"
                        value={observationStats?.pending}
                        description="Antrean pakar"
                    />
                    <StatCard
                        icon={<TrendingUp className="text-purple-500" />}
                        label="Pertumbuhan"
                        value={monthlyGrowth[monthlyGrowth.length - 1]?.total || 0}
                        description="User bulan ini"
                    />
                </div>

                {/* SECTION 3: Visualisasi Data (tata letak sama seperti dashboard user & pakar) */}
                <div className="grid gap-6 md:grid-cols-2">
                    {/* Distribusi Role */}
                    <div className="rounded-3xl border border-sidebar-border bg-white p-8 shadow-sm dark:bg-neutral-900">
                        <div className="mb-6 flex items-center gap-2">
                            <BarChart3 className="h-5 w-5 text-indigo-600" />
                            <h3 className="font-bold">Distribusi Role Pengguna</h3>
                        </div>
                        <div className="space-y-5">
                            <ProgressBar label="Administrator" value={userStats.admin} max={userStats.total} color="bg-red-500" />
                            <ProgressBar label="Pakar / Ahli" value={userStats.expert} max={userStats.total} color="bg-blue-500" />
                            <ProgressBar label="User Umum" value={userStats.common_user} max={userStats.total} color="bg-green-500" />
                        </div>
                    </div>

                    {/* Grafik Pertumbuhan */}
                    <div className="rounded-3xl border border-sidebar-border bg-white p-8 shadow-sm dark:bg-neutral-900">
                        <div className="mb-6 flex items-center gap-2">
                            <TrendingUp className="h-5 w-5 text-indigo-600" />
                            <h3 className="font-bold">Pertumbuhan Registrasi</h3>
                        </div>
                        <MonthlyBarChart data={monthlyGrowth} unit="registrasi" />
                    </div>
                </div>

                {/* SECTION 4: Pengguna Terbaru */}
                <div className="rounded-3xl border border-sidebar-border/70 bg-neutral-50/60 p-8 dark:border-sidebar-border dark:bg-neutral-800/20">
                    <div className="mb-6 flex items-center justify-between">
                        <h4 className="flex items-center gap-2 font-bold">
                            <Users className="h-5 w-5 text-sky-600" />
                            Pengguna Terbaru
                        </h4>
                    </div>

                    <div className="space-y-3">
                        {recentUsers.length > 0 ? (
                            recentUsers.map((user) => (
                                <div
                                    key={user.id}
                                    className="flex items-center justify-between rounded-xl border border-sidebar-border/70 bg-white p-4 dark:bg-neutral-900"
                                >
                                    <div>
                                        <p className="font-semibold">{user.name}</p>
                                        <p className="text-xs text-neutral-500">
                                            {user.email} • {new Date(user.created_at).toLocaleDateString('id-ID')}
                                        </p>
                                    </div>
                                    <span className="rounded-full bg-neutral-100 px-3 py-1 text-xs font-bold text-neutral-700 uppercase dark:bg-neutral-800 dark:text-neutral-200">
                                        {ROLE_LABELS[user.role_id] ?? 'User'}
                                    </span>
                                </div>
                            ))
                        ) : (
                            <p className="text-sm text-neutral-500 italic">Belum ada pengguna.</p>
                        )}
                    </div>
                </div>
            </div>
        </DashboardLayout>
    );
}

// Sub-komponen tetap konsisten dengan Dashboard Pakar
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

function ProgressBar({
    label,
    value,
    max,
    color,
}: {
    label: string;
    value: number;
    max: number;
    color: string;
}) {
    const percentage = Math.round((value / (max || 1)) * 100);
    return (
        <div className="space-y-2">
            <div className="flex items-center justify-between text-sm">
                <span className="font-medium text-neutral-600 uppercase dark:text-neutral-300">{label}</span>
                <span className="font-bold">
                    {value} ({percentage}%)
                </span>
            </div>
            <div className="h-2 w-full overflow-hidden rounded-full bg-neutral-100 dark:bg-neutral-800">
                <div
                    className={`h-full rounded-full transition-all duration-1000 ${color}`}
                    style={{ width: `${percentage}%` }}
                />
            </div>
        </div>
    );
}
