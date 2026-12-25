<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\CommentReport;
use App\Models\Observation;
use App\Models\User;
use App\Services\CommentService;
use App\Services\RestrictionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CommentController extends Controller
{
    private const PER_PAGE = 10;

    /** Daftar komentar (JSON). Boleh dibaca siapa saja, termasuk yang belum login. */
    public function index(Request $request, Observation $observation, RestrictionService $restrictions): JsonResponse
    {
        $this->ensurePublic($observation);

        $viewer = $request->user();

        $paginator = Comment::query()
            ->where('observation_id', $observation->id)
            ->where('status', Comment::STATUS_VISIBLE)
            ->with('user:id,name')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE);

        $pendingMine = $viewer
            ? Comment::query()
                ->where('observation_id', $observation->id)
                ->where('user_id', $viewer->id)
                ->where('status', Comment::STATUS_PENDING)
                ->with('user:id,name')
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->get()
            : collect();

        $reportedIds = $viewer
            ? CommentReport::query()
                ->where('reporter_id', $viewer->id)
                ->whereIn('comment_id', $paginator->getCollection()->pluck('id'))
                ->pluck('comment_id')
                ->all()
            : [];

        $restriction = $viewer ? $restrictions->activeFor($viewer) : null;

        return response()->json([
            'data'         => $paginator->getCollection()->map(fn (Comment $c) => $this->transform($c, $viewer, $reportedIds))->values(),
            'pending_mine' => $pendingMine->map(fn (Comment $c) => $this->transform($c, $viewer))->values(),
            'restriction'  => $restriction ? $restrictions->describe($restriction) : null,
            'meta'         => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'total'        => $paginator->total(),
            ],
        ]);
    }

    /** Kirim komentar. Wajib login (middleware auth + verified di routes). */
    public function store(Request $request, Observation $observation, CommentService $service): JsonResponse
    {
        $this->ensurePublic($observation);

        $validated = $request->validate([
            'body' => [
                'required', 'string', 'min:2', 'max:1000',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if (! mb_check_encoding((string) $value, 'UTF-8')) {
                        $fail('Komentar mengandung karakter yang tidak valid.');
                    }
                },
            ],
        ], [
            'body.required' => 'Komentar tidak boleh kosong.',
            'body.min'      => 'Komentar minimal 2 karakter.',
            'body.max'      => 'Komentar maksimal 1000 karakter.',
        ]);

        // Jika diblokir filter, service melempar ValidationException -> respons 422
        $result = $service->post($observation, $request->user(), $validated['body']);

        if ($result['banned']) {
            return response()->json(['banned' => true, 'message' => $result['notice']], 403);
        }

        $payload = $this->transform($result['comment'], $request->user());

        if ($result['pending']) {
            return response()->json([
                'comment' => $payload,
                'message' => trim('Komentar Anda terkirim dan akan tampil setelah ditinjau admin. ' . $result['notice']),
            ], 202);
        }

        return response()->json(['comment' => $payload], 201);
    }

    /** Laporkan komentar orang lain. */
    public function report(Request $request, Comment $comment, CommentService $service): JsonResponse
    {
        abort_unless($comment->status === Comment::STATUS_VISIBLE, 404);
        $this->ensurePublic($comment->observation()->firstOrFail());

        $validated = $request->validate([
            'reason'  => ['required', Rule::in(CommentReport::REASONS)],
            'details' => ['nullable', 'string', 'max:500'],
        ]);

        $service->report($comment, $request->user(), $validated['reason'], $validated['details'] ?? null);

        return response()->json(['ok' => true, 'message' => 'Terima kasih. Laporan Anda akan ditinjau admin.'], 201);
    }

    /** Pemilik menghapus komentarnya sendiri (soft delete). */
    public function destroy(Request $request, Comment $comment): JsonResponse
    {
        abort_unless($comment->user_id === $request->user()->id, 403);

        $comment->delete();

        return response()->json(['ok' => true]);
    }

    /** Samakan dengan aturan di ExploreController::show(). */
    private function ensurePublic(Observation $observation): void
    {
        abort_unless($observation->status === 'verified', 404);
    }

    /**
     * @param  array<int, int>  $reportedIds
     * @return array<string, mixed>
     */
    private function transform(Comment $comment, ?User $viewer, array $reportedIds = []): array
    {
        return [
            'id'             => $comment->id,
            'body'           => $comment->body,
            'status'         => $comment->status,
            'created_at'     => $comment->created_at?->toIso8601String(),
            'author'         => [
                'id'   => $comment->user_id,
                'name' => $comment->user?->name ?? 'Pengguna',
            ],
            'is_mine'        => $viewer !== null && $viewer->id === $comment->user_id,
            'reported_by_me' => in_array($comment->id, $reportedIds, true),
        ];
    }
}
