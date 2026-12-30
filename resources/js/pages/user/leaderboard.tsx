import { Head } from '@inertiajs/react';
import LeaderboardBoard from '@/components/leaderboard/board';
import type { Board } from '@/components/leaderboard/types';
import DashboardLayout from '@/layouts/dashboard-layout';
import type { BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Leaderboard', href: '/user/leaderboard' }];

export default function UserLeaderboard({ board }: { board: Board }) {
    return (
        <DashboardLayout breadcrumbs={breadcrumbs}>
            <Head title="Leaderboard" />
            <div className="p-4">
                <LeaderboardBoard board={board} url="/user/leaderboard" />
            </div>
        </DashboardLayout>
    );
}
