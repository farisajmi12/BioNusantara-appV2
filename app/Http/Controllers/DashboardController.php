<?php

namespace App\Http\Controllers;

use App\Models\Observation;
use App\Models\Species;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $role = $user->role_id;

        // 1. DASHBOARD ADMIN (Role 1)
        if ($role === 1) {
            // Hitung statistik user berdasarkan role_id
            $userStats = [
                'total' => User::count(),
                'admin' => User::where('role_id', 1)->count(),
                'expert' => User::where('role_id', 2)->count(),
                'common_user' => User::where('role_id', 3)->count(),
            ];

            // Hitung statistik observasi
            $observationStats = [
                'verified' => Observation::where('status', 'verified')->count(),
                'pending' => Observation::where('status', 'pending')->count(),
                'rejected' => Observation::where('status', 'rejected')->count(),
            ];

            // Ambil pertumbuhan user 6 bulan terakhir (Simple Query)
            // DIUBAH: startOfMonth() dulu, baru subMonths(), supaya pada tanggal 29-31
            // tidak ada bulan yang dobel/hilang (lihat catatan di monthlyVerifications()).
            $monthlyGrowth = collect(range(5, 0))->map(function ($i) {
                $date = now()->startOfMonth()->subMonths($i);
                return [
                    'month' => $date->format('M'),
                    'total' => User::whereMonth('created_at', $date->month)
                                   ->whereYear('created_at', $date->year)
                                   ->count()
                ];
            })->values();

            return Inertia::render('admin/dashboard', [
                'stats' => [
                    'total_users' => $userStats['total'],
                    'total_observations' => Observation::count(),
                    'total_species' => Species::count(),
                    'pending_verifications' => $observationStats['pending'],
                ],
                'userStats' => $userStats,
                'observationStats' => $observationStats,
                'monthlyGrowth' => $monthlyGrowth,
                'recent_users' => User::latest()->take(5)->get(),
            ]);
        }

        // 2. DASHBOARD EXPERT (Role 2)
        if ($role === 2) {
            // DIUBAH: distribusi per KATEGORI spesies (mamalia, burung, reptil, amfibi).
            // Sebelumnya: Species::withCount('observations') memakai $s->name, padahal tabel
            // species tidak punya kolom `name` (adanya scientific_name & common_name), jadi
            // label kosong, dan semua spesies ikut tampil walau 0 observasi.
            // Hanya observasi berstatus 'verified' yang dihitung, sesuai label "Verifikasi".
            $distribution = Observation::query()
                ->join('species', 'observations.species_id', '=', 'species.id')
                ->where('observations.status', 'verified')
                ->select('species.category', DB::raw('COUNT(*) as total'))
                ->groupBy('species.category')
                ->orderByDesc('total')
                ->get()
                ->map(fn ($row) => [
                    'category' => $row->category,
                    'total' => (int) $row->total,
                ])
                ->values();

            return Inertia::render('expert/dashboard', [
                'tasks' => [
                    'pending_count' => Observation::where('status', 'pending')->count(),
                    'verified_count' => Observation::where('status', 'verified')->count(),
                ],
                'statistics' => [
                    'total' => Observation::count(),
                    'verified' => Observation::where('status', 'verified')->count(),
                    'rejected' => Observation::where('status', 'rejected')->count(),
                    'today' => Observation::whereDate('created_at', today())->count(),
                ],
                'distribution' => $distribution,
                // BARU: sebelumnya prop ini tidak pernah dikirim, jadi grafik bulanan
                // di halaman pakar tidak punya data asli.
                'monthlyTrend' => $this->monthlyVerifications(),
                'recent_pending' => Observation::with(['user', 'photos'])
                    ->where('status', 'pending')
                    ->latest()
                    ->take(10)
                    ->get(),
            ]);
        }

        // 3. DASHBOARD USER
        if ($role === 3) {
            $myObservations = Observation::where('user_id', $user->id);

            $userStats = [
                'my_total_uploads' => (clone $myObservations)->count(),
                'my_verified' => (clone $myObservations)->where('status', 'verified')->count(),
                'my_rejected' => (clone $myObservations)->where('status', 'rejected')->count(),
                'my_pending' => (clone $myObservations)->where('status', 'pending')->count(),
            ];

            // DIUBAH: startOfMonth() dulu, baru subMonths() (alasan sama seperti di admin).
            $monthlyUploads = collect(range(5, 0))->map(function ($i) use ($user) {
                $date = now()->startOfMonth()->subMonths($i);
                return [
                    'month' => $date->format('M'),
                    'total' => Observation::where('user_id', $user->id)
                        ->whereMonth('created_at', $date->month)
                        ->whereYear('created_at', $date->year)
                        ->count(),
                ];
            })->values();

            $categoryBreakdown = Observation::query()
                ->join('species', 'observations.species_id', '=', 'species.id')
                ->where('observations.user_id', $user->id)
                ->select('species.category', DB::raw('COUNT(*) as total'))
                ->groupBy('species.category')
                ->orderByDesc('total')
                ->get();

            return Inertia::render('user/dashboard', [
                'user_stats' => $userStats,
                'monthly_uploads' => $monthlyUploads,
                'category_breakdown' => $categoryBreakdown,
                'my_recent_uploads' => Observation::with('species')
                    ->where('user_id', $user->id)
                    ->latest()
                    ->take(5)
                    ->get(),
            ]);
        }

        abort(403, 'Role tidak dikenali.');
    }

    /**
     * Jumlah verifikasi per bulan, 6 bulan terakhir (semua pakar, bukan per pakar).
     *
     * Dihitung dari tabel `verifications` (kolom created_at). Kalau tabel itu tidak punya
     * created_at, dipakai pendekatan cadangan: observasi berstatus verified/rejected
     * dihitung menurut updated_at. Pengecekan kolom ini supaya halaman tidak error 500.
     *
     * Bulan dihitung dari startOfMonth(). Carbon secara default membiarkan tanggal "meluap"
     * (mis. 31 Oktober dikurangi 1 bulan = 31 September = 1 Oktober), sehingga memanggil
     * now()->subMonths($i) langsung pada tanggal 29-31 bisa menghasilkan bulan dobel
     * dan bulan lain hilang.
     */
    private function monthlyVerifications(): Collection
    {
        $useVerificationsTable = Schema::hasColumn('verifications', 'created_at');
        $column = $useVerificationsTable ? 'created_at' : 'updated_at';

        return collect(range(5, 0))->map(function ($i) use ($useVerificationsTable, $column) {
            $date = now()->startOfMonth()->subMonths($i);

            $query = $useVerificationsTable
                ? DB::table('verifications')
                : Observation::query()->whereIn('status', ['verified', 'rejected']);

            return [
                'month' => $date->format('M'),
                'total' => $query
                    ->whereMonth($column, $date->month)
                    ->whereYear($column, $date->year)
                    ->count(),
            ];
        })->values();
    }
}