<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\CommentReport;
use App\Models\ModerationEvent;
use App\Models\ModerationTerm;
use App\Models\User;
use App\Models\UserRestriction;
use App\Services\CommentService;
use App\Services\ModerationService;
use App\Services\ModerationSettings;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class ModerationController extends Controller
{
    private const TABS = ['komentar', 'laporan', 'hukuman', 'kata', 'log', 'pengaturan'];

    public function index(Request $request, ModerationSettings $settings)
    {
        $tab = in_array($request->query('tab'), self::TABS, true) ? $request->query('tab') : 'komentar';

        $status = in_array(
            $request->query('status'),
            [Comment::STATUS_PENDING, Comment::STATUS_VISIBLE, Comment::STATUS_HIDDEN],
            true
        ) ? $request->query('status') : Comment::STATUS_PENDING;

        $search = trim((string) $request->query('search', ''));

        $comments = null;
        $terms    = null;
        $events   = null;
        $reported     = null;
        $restrictions = null;
        $foundUsers   = [];

        if ($tab === 'komentar') {
            $comments = Comment::query()
                ->with('user:id,name,email')
                ->where('status', $status)
                ->when($search !== '', fn ($q) => $q->where('body', 'like', "%{$search}%"))
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->paginate(15)
                ->withQueryString()
                ->through(fn (Comment $c) => [
                    'id'               => $c->id,
                    'body'             => $c->body,
                    'status'           => $c->status,
                    'moderation_flags' => $c->moderation_flags ?? [],
                    'hidden_reason'    => $c->hidden_reason,
                    'observation_id'   => $c->observation_id,
                    'created_at'       => $c->created_at?->toIso8601String(),
                    'author'           => [
                        'id'    => $c->user_id,
                        'name'  => $c->user?->name ?? 'Pengguna',
                        'email' => $c->user?->email,
                    ],
                ]);
        }

        if ($tab === 'kata') {
            $terms = ModerationTerm::query()
                ->when($search !== '', fn ($q) => $q->where('term', 'like', "%{$search}%"))
                ->orderByDesc('is_active')
                ->orderBy('category')
                ->orderBy('term')
                ->paginate(20)
                ->withQueryString()
                ->through(fn (ModerationTerm $t) => [
                    'id'         => $t->id,
                    'term'       => $t->term,
                    'match_type' => $t->match_type,
                    'category'   => $t->category,
                    'action'     => $t->action,
                    'is_active'  => $t->is_active,
                    'notes'      => $t->notes,
                ]);
        }

        if ($tab === 'log') {
            $events = ModerationEvent::query()
                ->with('user:id,name')
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->paginate(20)
                ->withQueryString()
                ->through(fn (ModerationEvent $e) => [
                    'id'              => $e->id,
                    'decision'        => $e->decision,
                    'matched_terms'   => $e->matched_terms ?? [],
                    'content_excerpt' => $e->content_excerpt,
                    'observation_id'  => $e->observation_id,
                    'created_at'      => $e->created_at?->toIso8601String(),
                    'user_id'         => $e->user_id,
                    'user_name'       => $e->user?->name ?? 'Pengguna',
                ]);
        }

        // Termasuk komentar yang sudah dihapus pemiliknya, supaya hapus-diri tidak menghilangkan bukti
        $withOpenReports = fn () => Comment::withTrashed()
            ->whereHas('reports', fn ($q) => $q->where('status', CommentReport::STATUS_OPEN));

        if ($tab === 'laporan') {
            $reported = $withOpenReports()
                ->with([
                    'user:id,name,email',
                    'reports' => fn ($q) => $q->where('status', CommentReport::STATUS_OPEN)->with('reporter:id,name'),
                ])
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->paginate(15)
                ->withQueryString()
                ->through(fn (Comment $c) => [
                    'id'             => $c->id,
                    'body'           => $c->body,
                    'status'         => $c->status,
                    'deleted'        => $c->trashed(),
                    'observation_id' => $c->observation_id,
                    'created_at'     => $c->created_at?->toIso8601String(),
                    'author'         => [
                        'id'    => $c->user_id,
                        'name'  => $c->user?->name ?? 'Pengguna',
                        'email' => $c->user?->email,
                    ],
                    'reports' => $c->reports->map(fn (CommentReport $r) => [
                        'id'            => $r->id,
                        'reason'        => $r->reason,
                        'details'       => $r->details,
                        'reporter_name' => $r->reporter?->name ?? 'Pengguna',
                    ])->values(),
                ]);
        }

        if ($tab === 'hukuman') {
            $restrictions = UserRestriction::query()
                ->with(['user:id,name,email', 'creator:id,name', 'lifter:id,name'])
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->paginate(20)
                ->withQueryString()
                ->through(fn (UserRestriction $r) => [
                    'id'         => $r->id,
                    'type'       => $r->type,
                    'reason'     => $r->reason,
                    'ends_at'    => $r->ends_at?->toIso8601String(),
                    'created_at' => $r->created_at?->toIso8601String(),
                    'is_active'  => $r->isActive(),
                    'lifted'     => $r->lifted_at !== null,
                    'created_by' => $r->creator?->name, // null = otomatis
                    'lifted_by'  => $r->lifter?->name,
                    'user'       => [
                        'id'    => $r->user_id,
                        'name'  => $r->user?->name ?? 'Pengguna',
                        'email' => $r->user?->email,
                    ],
                ]);

            if ($search !== '') {
                $foundUsers = User::query()
                    ->where('role_id', '!=', 1)
                    ->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))
                    ->orderBy('name')
                    ->limit(10)
                    ->get(['id', 'name', 'email'])
                    ->map(fn (User $u) => ['id' => $u->id, 'name' => $u->name, 'email' => $u->email])
                    ->all();
            }
        }

        return Inertia::render('admin/moderasi/index', [
            'tab'      => $tab,
            'filters'  => ['status' => $status, 'search' => $search],
            'counts'   => [
                'pending_review' => Comment::where('status', Comment::STATUS_PENDING)->count(),
                'hidden'         => Comment::where('status', Comment::STATUS_HIDDEN)->count(),
                'terms_active'   => ModerationTerm::where('is_active', true)->count(),
                'reported'       => $withOpenReports()->count(),
                'restricted'     => UserRestriction::query()->active()->count(),
            ],
            'comments' => $comments,
            'terms'    => $terms,
            'events'       => $events,
            'reported'     => $reported,
            'restrictions' => $restrictions,
            'foundUsers'   => $foundUsers,
            'settings'     => $settings->all(),
        ]);
    }

    /** Setujui, sembunyikan, tampilkan kembali, atau abaikan laporan sebuah komentar. */
    public function updateComment(Request $request, int $comment, CommentService $service)
    {
        // withTrashed: komentar yang dihapus pemiliknya tetap bisa ditindak dari tab Laporan
        $comment = Comment::withTrashed()->findOrFail($comment);

        $validated = $request->validate([
            'action'    => ['required', Rule::in(['approve', 'hide', 'restore', 'dismiss'])],
            'reason'    => ['required_if:action,hide', 'nullable', 'string', 'max:255'],
            'violation' => ['sometimes', 'boolean'],
            'category'  => ['sometimes', Rule::in(ModerationTerm::CATEGORIES)],
            'new_term'  => ['nullable', 'string', 'min:3', 'max:100'],
        ], [
            'reason.required_if' => 'Alasan menyembunyikan komentar wajib diisi.',
            'new_term.min'       => 'Kata baru minimal 3 karakter.',
        ]);

        $admin = $request->user();

        switch ($validated['action']) {
            case 'approve':
                if ($comment->status !== Comment::STATUS_PENDING) {
                    return back()->with('error', 'Komentar ini tidak sedang menunggu peninjauan.');
                }
                $service->approve($comment, $admin);

                return back()->with('success', 'Komentar disetujui dan sekarang tampil.');

            case 'hide':
                if ($comment->status === Comment::STATUS_HIDDEN) {
                    return back()->with('error', 'Komentar ini sudah disembunyikan.');
                }
                $restriction = $service->hide(
                    $comment,
                    $admin,
                    $validated['reason'],
                    $request->boolean('violation'),
                    $validated['category'] ?? 'lainnya',
                    $validated['new_term'] ?? null
                );

                $extra = match ($restriction?->type) {
                    'ban'   => ' Akun pemiliknya diban otomatis.',
                    'mute'  => ' Pemiliknya di-mute otomatis.',
                    default => '',
                };

                return back()->with('success', 'Komentar disembunyikan.' . $extra);

            case 'dismiss':
                $service->dismissReports($comment, $admin);

                return back()->with('success', 'Laporan diabaikan.');

            default: // restore
                if ($comment->status !== Comment::STATUS_HIDDEN) {
                    return back()->with('error', 'Komentar ini tidak sedang disembunyikan.');
                }
                $service->restore($comment, $admin);

                return back()->with('success', 'Komentar ditampilkan kembali.');
        }
    }

    public function updateSettings(Request $request, ModerationSettings $settings)
    {
        $validated = $request->validate([
            'auto_enabled'        => ['required', 'boolean'],
            'window_days'         => ['required', 'integer', 'min:1', 'max:365'],
            'mute_threshold'      => ['required', 'integer', 'min:1', 'max:100', 'lt:ban_threshold'],
            'mute_hours'          => ['required', 'integer', 'min:1', 'max:8760'],
            'ban_threshold'       => ['required', 'integer', 'min:2', 'max:100'],
            'ban_days'            => ['required', 'integer', 'min:1', 'max:3650'],
            'repeat_ban_days'     => ['required', 'integer', 'min:1', 'max:3650'],
            'permanent_ban_after' => ['required', 'integer', 'min:0', 'max:100'],
            'report_threshold'    => ['required', 'integer', 'min:0', 'max:100'],
        ], [
            'mute_threshold.lt' => 'Batas mute harus lebih kecil daripada batas ban.',
        ]);

        $settings->save($validated);

        return back()->with('success', 'Pengaturan disimpan.');
    }

    public function storeTerm(Request $request)
    {
        $validated = $request->validate([
            'term'       => ['required', 'string', 'max:255'],
            'match_type' => ['required', Rule::in(ModerationTerm::MATCH_TYPES)],
            'category'   => ['required', Rule::in(ModerationTerm::CATEGORIES)],
            'action'     => ['required', Rule::in(ModerationTerm::ACTIONS)],
            'notes'      => ['nullable', 'string', 'max:500'],
        ], [
            'term.required' => 'Kata atau pola wajib diisi.',
        ]);

        $term = $this->cleanTerm($validated['term'], $validated['match_type']);

        $exists = ModerationTerm::where('term', $term)
            ->where('match_type', $validated['match_type'])
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages(['term' => 'Kata atau pola ini sudah ada.']);
        }

        ModerationTerm::create([
            'term'       => $term,
            'match_type' => $validated['match_type'],
            'category'   => $validated['category'],
            'action'     => $validated['action'],
            'notes'      => $validated['notes'] ?? null,
            'is_active'  => true,
            'created_by' => $request->user()->id,
        ]);

        ModerationService::flushCache();

        return back()->with('success', 'Kata terlarang ditambahkan.');
    }

    /** Ubah status aktif atau action (block/flag). */
    public function updateTerm(Request $request, ModerationTerm $term)
    {
        $validated = $request->validate([
            'is_active' => ['sometimes', 'boolean'],
            'action'    => ['sometimes', Rule::in(ModerationTerm::ACTIONS)],
        ]);

        $term->update($validated);

        ModerationService::flushCache();

        return back()->with('success', 'Aturan diperbarui.');
    }

    public function destroyTerm(ModerationTerm $term)
    {
        $term->delete();

        ModerationService::flushCache();

        return back()->with('success', 'Aturan dihapus.');
    }

    /**
     * Rapikan input admin sesuai tipenya dan pastikan aman dipakai.
     *
     * @throws ValidationException
     */
    private function cleanTerm(string $input, string $matchType): string
    {
        $input = trim($input);

        if ($matchType === 'regex') {
            if (str_contains($input, '~')) {
                throw ValidationException::withMessages(['term' => 'Karakter ~ tidak boleh dipakai di pola regex.']);
            }
            if (@preg_match('~' . $input . '~iu', '') === false) {
                throw ValidationException::withMessages(['term' => 'Pola regex tidak valid.']);
            }
            return $input;
        }

        if ($matchType === 'domain') {
            $domain = ModerationService::normalizeDomain($input);
            if ($domain === '' || ! str_contains($domain, '.')) {
                throw ValidationException::withMessages(['term' => 'Masukkan nama domain yang valid, contoh: contoh.com']);
            }
            return $domain;
        }

        // keyword / phrase
        $clean = trim((string) preg_replace('/\s+/u', ' ', mb_strtolower($input)));

        if ($clean === '') {
            throw ValidationException::withMessages(['term' => 'Kata atau pola wajib diisi.']);
        }

        return $clean;
    }
}
