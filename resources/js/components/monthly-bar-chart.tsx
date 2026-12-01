import { useEffect, useState } from 'react';

interface MonthlyBarChartProps {
    data: Array<{ month: string; total: number }>;
    /** Kata benda untuk tooltip dan label aksesibilitas, mis. "upload" */
    unit: string;
}

// Tinggi area batang dalam pixel. Sengaja pixel, bukan persen: tinggi persen
// hanya bekerja kalau elemen induknya punya tinggi pasti, dan itulah yang
// membuat batang di chart lama menciut jadi 0 (tidak terlihat).
const BAR_AREA_PX = 144;
const MIN_BAR_PX = 6; // bulan dengan data tetap terlihat walau kecil
const ZERO_BAR_PX = 3; // bulan tanpa data tetap menampilkan garis tipis

function barClasses(total: number, isLatest: boolean): string {
    if (total === 0) {
        return 'bg-neutral-200 dark:bg-neutral-700';
    }
    if (isLatest) {
        return 'bg-indigo-500 group-hover:bg-indigo-600';
    }
    return 'bg-indigo-300 group-hover:bg-indigo-500 dark:bg-indigo-500/50';
}

export default function MonthlyBarChart({ data, unit }: MonthlyBarChartProps) {
    // Batang tumbuh dari 0 ke tinggi akhirnya sesaat setelah halaman tampil
    const [ready, setReady] = useState(false);

    useEffect(() => {
        const frame = requestAnimationFrame(() => setReady(true));
        return () => cancelAnimationFrame(frame);
    }, []);

    if (!data || data.length === 0) {
        return (
            <p className="text-sm text-neutral-500 italic">Belum ada data.</p>
        );
    }

    const points = data.map((item) => ({
        month: item.month,
        total: Number(item.total) || 0,
    }));
    const max = Math.max(...points.map((point) => point.total));
    const sum = points.reduce((acc, point) => acc + point.total, 0);
    const lastIndex = points.length - 1;
    const summary = points
        .map((point) => `${point.month} ${point.total}`)
        .join(', ');

    return (
        <div>
            <div
                role="img"
                aria-label={`Grafik ${unit} per bulan: ${summary}`}
                className="flex h-52 items-end justify-between gap-2"
            >
                {points.map((point, index) => {
                    // point.total > 0 berarti max > 0, jadi tidak ada pembagian nol
                    const targetPx =
                        point.total === 0
                            ? ZERO_BAR_PX
                            : Math.max(
                                  MIN_BAR_PX,
                                  Math.round((point.total / max) * BAR_AREA_PX),
                              );

                    return (
                        <div
                            key={`${point.month}-${index}`}
                            title={`${point.month}: ${point.total} ${unit}`}
                            className="group flex flex-1 flex-col items-center justify-end gap-2"
                        >
                            <span
                                className={`text-[11px] font-bold ${
                                    point.total > 0
                                        ? 'text-neutral-700 dark:text-neutral-200'
                                        : 'text-neutral-300 dark:text-neutral-600'
                                }`}
                            >
                                {point.total}
                            </span>
                            <div
                                className={`w-full rounded-t-lg transition-[height] duration-700 ease-out motion-reduce:transition-none ${barClasses(
                                    point.total,
                                    index === lastIndex,
                                )}`}
                                style={{
                                    height: `${ready ? targetPx : 0}px`,
                                    transitionDelay: `${index * 70}ms`,
                                }}
                            />
                            <span className="text-[10px] font-bold tracking-wide text-neutral-400 uppercase">
                                {point.month}
                            </span>
                        </div>
                    );
                })}
            </div>

            {sum === 0 && (
                <p className="mt-4 text-xs text-neutral-500 italic">
                    Belum ada aktivitas dalam 6 bulan terakhir.
                </p>
            )}
        </div>
    );
}
