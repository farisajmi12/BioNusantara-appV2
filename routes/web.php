<?php

use App\Http\Controllers\Admin\SpeciesController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VerificationController as AdminVerification;
use App\Http\Controllers\Admin\ModerationController;
use App\Http\Controllers\Admin\RestrictionController;
use App\Http\Controllers\Admin\LeaderboardController as AdminLeaderboard;
use App\Http\Controllers\LeaderboardController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Expert\VerificationController as ExpertVerification;
use App\Http\Controllers\Expert\ValidationController;
use App\Http\Controllers\User\ObservationController;
use App\Http\Controllers\Expert\HistoryController;
use App\Http\Controllers\Auth\SocialAuthController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\WelcomeController;
use App\Http\Controllers\ExploreController;
use App\Http\Controllers\User\ExpertApplicationController;


use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;

/*
|--------------------------------------------------------------------------
| PUBLIC ROUTES
|--------------------------------------------------------------------------
*/

Route::get('/ajukan-pakar', [ExpertApplicationController::class, 'create'])->name('expert-application.create');
Route::post('/ajukan-pakar', [ExpertApplicationController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('expert-application.store');

// TARUH DI SINI: Route untuk Login with Google
Route::get('/auth/google', [SocialAuthController::class, 'redirectToGoogle'])->name('google.login');
Route::get('/auth/google/callback', [SocialAuthController::class, 'handleGoogleCallback']);


Route::get('/', [WelcomeController::class, 'index'])->name('home');

Route::get('/jelajah', [ExploreController::class, 'index'])->name('explore');
Route::get('/detailSpesies/{id}', [ExploreController::class, 'show'])->name('species.detail');

// Komentar: daftar komentar boleh dibaca siapa saja (JSON, dipakai halaman detailSpesies)
Route::get('/detailSpesies/{observation}/komentar', [CommentController::class, 'index'])
    ->middleware('throttle:60,1,comments-read')
    ->name('comments.index');

Route::redirect('/peta', '/jelajah?tab=peta');

// Leaderboard: boleh dilihat siapa saja
Route::get('/leaderboard', [LeaderboardController::class, 'index'])
    ->middleware('throttle:60,1,leaderboard')
    ->name('leaderboard.index');
Route::get('/leaderboard/ringkasan', [LeaderboardController::class, 'summary'])
    ->middleware('throttle:60,1,leaderboard-summary')
    ->name('leaderboard.summary');


/*
|--------------------------------------------------------------------------
| PRIVATE ROUTES
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified'])->group(function () {

    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Komentar: kirim dan hapus komentar sendiri (semua role, wajib login)
    Route::post('/detailSpesies/{observation}/komentar', [CommentController::class, 'store'])
        ->middleware('throttle:10,1,comments-write')
        ->name('comments.store');
    Route::delete('/komentar/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');
    Route::post('/komentar/{comment}/lapor', [CommentController::class, 'report'])
        ->middleware('throttle:10,1,comments-report')
        ->name('comments.report');

    // Leaderboard: user memilih tampil atau disembunyikan
    Route::patch('/leaderboard/visibility', [LeaderboardController::class, 'visibility'])->name('leaderboard.visibility');

    // Admin Routes
    Route::middleware(['role:admin'])->prefix('admin')->name('admin.')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::patch('/users/{user}/toggle', [UserController::class, 'toggleStatus'])->name('users.toggle');
        Route::put('/users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
        Route::patch('/users/{user}/role', [UserController::class, 'updateRole'])->name('users.role');
        Route::get('/spesies', [SpeciesController::class, 'index'])->name('species.index');
        Route::get('/verifikasi-ahli', [AdminVerification::class, 'index'])->name('verification.index');
        Route::patch('/verifikasi-ahli/{application}', [AdminVerification::class, 'verify'])->name('verification.verify');
        Route::get('/verifikasi-ahli/{application}/kredensial', [AdminVerification::class, 'downloadCredential'])->name('verification.credential');

        // Moderasi komentar: kata terlarang, peninjauan komentar, log
        Route::get('/moderasi', [ModerationController::class, 'index'])->name('moderation.index');
        Route::patch('/moderasi/komentar/{comment}', [ModerationController::class, 'updateComment'])->name('moderation.comments.update');
        Route::post('/moderasi/kata', [ModerationController::class, 'storeTerm'])->name('moderation.terms.store');
        Route::patch('/moderasi/kata/{term}', [ModerationController::class, 'updateTerm'])->name('moderation.terms.update');
        Route::delete('/moderasi/kata/{term}', [ModerationController::class, 'destroyTerm'])->name('moderation.terms.destroy');

        // Hukuman (mute/ban) dan pengaturan otomatis
        Route::post('/moderasi/hukuman', [RestrictionController::class, 'store'])->name('moderation.restrictions.store');
        Route::delete('/moderasi/hukuman/{restriction}', [RestrictionController::class, 'destroy'])->name('moderation.restrictions.destroy');
        Route::put('/moderasi/pengaturan', [ModerationController::class, 'updateSettings'])->name('moderation.settings.update');

        // Leaderboard dan hadiah bulanan
        Route::get('/leaderboard', [AdminLeaderboard::class, 'index'])->name('leaderboard.index');
        Route::post('/leaderboard/hadiah', [AdminLeaderboard::class, 'sendReward'])
            ->middleware('throttle:20,1,leaderboard-reward')
            ->name('leaderboard.reward');

        // Catatan: Saya merapikan route /laporan yang ganda dari kodemu sebelumnya
        Route::get('/laporan', [ReportController::class, 'index'])->name('reports');
    });

    // Expert Routes
    Route::middleware(['role:expert'])->prefix('expert')->name('expert.')->group(function () {

        Route::get('/verifikasi', [ExpertVerification::class, 'index'])->name('verification.index');
        Route::post('/verifikasi', [ExpertVerification::class, 'store'])->name('verification.store');
        Route::get('/riwayat', [HistoryController::class, 'index'])->name('history.index');
        Route::get('/validasi', [ValidationController::class, 'index'])->name('validation.index');

        Route::get('/statistik', function () {
            return inertia('expert/statistics/index');
        })->name('statistics.index');
    });

    // User Routes
    Route::middleware(['role:user'])->prefix('user')->group(function () {

        Route::get('/leaderboard', [LeaderboardController::class, 'userIndex'])->name('user.leaderboard');
        Route::get('/kontribusi', [ObservationController::class, 'contributions'])->name('user.contributions');
        Route::get('/observasi/riwayat', [ObservationController::class, 'history'])->name('observations.history');
        Route::get('/observasi/buat', [ObservationController::class, 'create'])->name('observations.create');

        Route::post('/observasi', [ObservationController::class, 'store'])
            ->middleware('throttle:10,1,obs-store')
            ->name('observations.store');

        Route::get('/observasi', [ObservationController::class, 'index'])->name('observations.index');
        Route::get('/observasi/{observation}', [ObservationController::class, 'show'])->name('observations.show');
        Route::get('/observasi/{observation}/edit', [ObservationController::class, 'edit'])->name('observations.edit');
        Route::put('/observasi/{observation}', [ObservationController::class, 'update'])
            ->middleware('throttle:10,1,obs-update')
            ->name('observations.update');
        Route::delete('/observasi/{observation}', [ObservationController::class, 'destroy'])->name('observations.destroy');
    });
});

require __DIR__ . '/settings.php';