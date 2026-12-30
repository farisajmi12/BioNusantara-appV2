import { Head } from '@inertiajs/react';
import LeaderboardBoard from '@/components/leaderboard/board';
import type { Board } from '@/components/leaderboard/types';
import AppLayout from '@/layouts/app-layout';

export default function LeaderboardPage({ board }: { board: Board }) {
    return (
        <AppLayout>
            <Head title="Leaderboard" />
            <div className="container mx-auto max-w-3xl px-4 pt-24 pb-16">
                <LeaderboardBoard board={board} url="/leaderboard" />
            </div>
        </AppLayout>
    );
}
