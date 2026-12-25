<?php

namespace App\Http\Middleware;

use App\Models\UserRestriction;
use App\Services\RestrictionService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Keluarkan user yang sedang diban. Berlaku untuk login biasa, Google, dan "ingat saya". */
class EnsureAccountNotBanned
{
    public function __construct(private RestrictionService $restrictions)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        $ban = $this->restrictions->activeFor($user, UserRestriction::TYPE_BAN);

        if (! $ban) {
            return $next($request);
        }

        $message = $this->restrictions->describe($ban);

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // fetch() dari kolom komentar mengharapkan JSON; kunjungan Inertia mengharapkan redirect
        if ($request->expectsJson() && ! $request->header('X-Inertia')) {
            return response()->json(['message' => $message, 'banned' => true], 403);
        }

        // 303 supaya PUT/PATCH/DELETE tidak diulang ke halaman login
        return redirect()->route('login', [], $request->isMethod('GET') ? 302 : 303)
            ->withErrors(['email' => $message]);
    }
}
