import { Link, usePage } from '@inertiajs/react';
import { Flag, Loader2, MessageCircle, Send, Trash2 } from 'lucide-react';
import { useCallback, useEffect, useState } from 'react';
import type { FormEvent } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

interface CommentItem {
    id: number;
    body: string;
    status: 'visible' | 'pending_review';
    created_at: string | null;
    author: { id: number; name: string };
    is_mine: boolean;
    reported_by_me: boolean;
}

interface Meta {
    current_page: number;
    last_page: number;
    total: number;
}

interface CommentsResponse {
    data: CommentItem[];
    pending_mine: CommentItem[];
    restriction: string | null;
    meta: Meta;
}

interface ApiResponse {
    comment?: CommentItem;
    message?: string;
    banned?: boolean;
    errors?: Record<string, string[]>;
}

const MAX_LENGTH = 1000;

const REPORT_REASONS = [
    { value: 'kasar', label: 'Kata kasar atau hinaan' },
    { value: 'sara', label: 'SARA' },
    { value: 'judol', label: 'Judi online' },
    { value: 'spam', label: 'Spam atau tautan' },
    { value: 'kontak', label: 'Menyebar info kontak' },
    { value: 'lainnya', label: 'Lainnya' },
];

// Laravel menyimpan token CSRF di cookie XSRF-TOKEN. Permintaan fetch harus
// mengirimnya kembali lewat header X-XSRF-TOKEN, kalau tidak dijawab 419.
function getXsrfToken(): string {
    const prefix = 'XSRF-TOKEN=';
    const cookie = document.cookie.split('; ').find((row) => row.startsWith(prefix));
    return cookie ? decodeURIComponent(cookie.slice(prefix.length)) : '';
}

function jsonHeaders(): Record<string, string> {
    return {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        'X-XSRF-TOKEN': getXsrfToken(),
    };
}

// Pesan untuk status error yang umum
function errorMessage(status: number, json: ApiResponse | null, fallback: string): string {
    if (status === 422) return Object.values(json?.errors ?? {})[0]?.[0] ?? fallback;
    if (status === 429) return 'Terlalu banyak permintaan dalam waktu singkat. Tunggu sebentar lalu coba lagi.';
    if (status === 401 || status === 419) return 'Sesi Anda sudah berakhir. Muat ulang halaman lalu masuk kembali.';
    if (status === 403) return json?.message ?? 'Anda tidak diizinkan melakukan tindakan ini.';
    if (status === 404) return 'Komentar tersebut sudah tidak tersedia.';
    return fallback;
}

// Akun baru saja diban: muat ulang supaya server mengeluarkan user ke halaman login
function handleBanned(json: ApiResponse | null): boolean {
    if (!json?.banned) return false;
    window.alert(json.message ?? 'Akun Anda diblokir.');
    window.location.reload();
    return true;
}

function formatDate(iso: string | null): string {
    if (!iso) return '';
    return new Date(iso).toLocaleString('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}

function ReportForm({ commentId, onDone }: { commentId: number; onDone: (reported: boolean) => void }) {
    const [reason, setReason] = useState('kasar');
    const [details, setDetails] = useState('');
    const [sending, setSending] = useState(false);
    const [error, setError] = useState<string | null>(null);

    const send = async (e: FormEvent) => {
        e.preventDefault();
        setSending(true);
        setError(null);

        try {
            const response = await fetch(`/komentar/${commentId}/lapor`, {
                method: 'POST',
                headers: jsonHeaders(),
                body: JSON.stringify({ reason, details: details.trim() || null }),
            });
            const json = (await response.json().catch(() => null)) as ApiResponse | null;

            if (handleBanned(json)) return;
            if (!response.ok) {
                setError(errorMessage(response.status, json, 'Laporan gagal dikirim.'));
                return;
            }
            onDone(true);
        } catch {
            setError('Koneksi bermasalah. Laporan belum terkirim.');
        } finally {
            setSending(false);
        }
    };

    return (
        <form onSubmit={send} className="mt-3 space-y-2 rounded-lg border p-3">
            <select
                aria-label="Alasan laporan"
                value={reason}
                onChange={(e) => setReason(e.target.value)}
                className="w-full rounded-md border bg-white px-3 py-2 text-sm"
            >
                {REPORT_REASONS.map((item) => (
                    <option key={item.value} value={item.value}>
                        {item.label}
                    </option>
                ))}
            </select>
            <input
                aria-label="Keterangan tambahan"
                value={details}
                maxLength={500}
                onChange={(e) => setDetails(e.target.value)}
                placeholder="Keterangan tambahan (opsional)"
                className="w-full rounded-md border bg-white px-3 py-2 text-sm"
            />
            {error && (
                <p role="alert" className="text-sm text-red-600">
                    {error}
                </p>
            )}
            <div className="flex justify-end gap-2">
                <Button type="button" variant="outline" size="sm" onClick={() => onDone(false)}>
                    Batal
                </Button>
                <Button type="submit" size="sm" disabled={sending} className="bg-red-600 text-white hover:bg-red-700">
                    Kirim laporan
                </Button>
            </div>
        </form>
    );
}

function CommentRow({
    comment,
    canReport,
    onDelete,
    onReported,
}: {
    comment: CommentItem;
    canReport: boolean;
    onDelete: (comment: CommentItem) => void;
    onReported: (id: number) => void;
}) {
    const [reporting, setReporting] = useState(false);
    const pending = comment.status === 'pending_review';
    const initial = comment.author.name.trim().charAt(0).toUpperCase() || '?';

    return (
        <div className="flex gap-3">
            <div
                className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#157f53]/10 text-sm font-bold text-[#157f53]"
                aria-hidden="true"
            >
                {initial}
            </div>
            <div className="min-w-0 flex-1">
                <div className="flex flex-wrap items-center gap-x-2 gap-y-1">
                    <span className="font-semibold text-slate-800">{comment.author.name}</span>
                    <span className="text-xs text-muted-foreground">{formatDate(comment.created_at)}</span>
                    {pending && (
                        <span className="rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-700">
                            Menunggu peninjauan admin
                        </span>
                    )}
                </div>
                <p className="mt-1 whitespace-pre-line break-words text-sm leading-relaxed text-slate-700">
                    {comment.body}
                </p>

                {comment.is_mine && (
                    <button
                        type="button"
                        onClick={() => onDelete(comment)}
                        className="mt-2 inline-flex items-center gap-1 text-xs font-medium text-red-600 hover:underline"
                    >
                        <Trash2 className="h-3.5 w-3.5" /> Hapus
                    </button>
                )}

                {canReport && !comment.is_mine && !pending && (
                    comment.reported_by_me ? (
                        <p className="mt-2 text-xs text-muted-foreground">Sudah Anda laporkan.</p>
                    ) : reporting ? (
                        <ReportForm
                            commentId={comment.id}
                            onDone={(reported) => {
                                setReporting(false);
                                if (reported) onReported(comment.id);
                            }}
                        />
                    ) : (
                        <button
                            type="button"
                            onClick={() => setReporting(true)}
                            className="mt-2 inline-flex items-center gap-1 text-xs font-medium text-muted-foreground hover:text-red-600"
                        >
                            <Flag className="h-3.5 w-3.5" /> Laporkan
                        </button>
                    )
                )}
            </div>
        </div>
    );
}

export default function CommentSection({ observationId }: { observationId: number }) {
    const { auth } = usePage<{ auth?: { user?: { id: number } | null } }>().props;
    const isLoggedIn = Boolean(auth?.user);

    const [comments, setComments] = useState<CommentItem[]>([]);
    const [pendingMine, setPendingMine] = useState<CommentItem[]>([]);
    const [restriction, setRestriction] = useState<string | null>(null);
    const [meta, setMeta] = useState<Meta>({ current_page: 1, last_page: 1, total: 0 });
    const [loading, setLoading] = useState(true);
    const [loadingMore, setLoadingMore] = useState(false);
    const [loadError, setLoadError] = useState<string | null>(null);

    const [body, setBody] = useState('');
    const [submitting, setSubmitting] = useState(false);
    const [formError, setFormError] = useState<string | null>(null);
    const [notice, setNotice] = useState<string | null>(null);

    const fetchPage = useCallback(
        async (page: number): Promise<CommentsResponse> => {
            const response = await fetch(`/detailSpesies/${observationId}/komentar?page=${page}`, {
                headers: { Accept: 'application/json' },
            });
            if (!response.ok) {
                const json = (await response.json().catch(() => null)) as ApiResponse | null;
                handleBanned(json);
                throw new Error('Gagal memuat komentar.');
            }
            return (await response.json()) as CommentsResponse;
        },
        [observationId],
    );

    useEffect(() => {
        let active = true;

        fetchPage(1)
            .then((json) => {
                if (!active) return;
                setComments(json.data);
                setPendingMine(json.pending_mine);
                setRestriction(json.restriction);
                setMeta(json.meta);
                setLoadError(null);
            })
            .catch(() => {
                if (active) setLoadError('Komentar gagal dimuat. Coba muat ulang halaman.');
            })
            .finally(() => {
                if (active) setLoading(false);
            });

        return () => {
            active = false;
        };
    }, [fetchPage]);

    // Ambil ulang status hukuman (mute bisa saja baru dijatuhkan)
    const refreshRestriction = () => {
        fetchPage(1)
            .then((json) => setRestriction(json.restriction))
            .catch(() => undefined);
    };

    const loadMore = async () => {
        if (loadingMore || meta.current_page >= meta.last_page) return;
        setLoadingMore(true);
        try {
            const json = await fetchPage(meta.current_page + 1);
            // Hindari duplikat kalau ada komentar baru masuk saat halaman berganti
            setComments((prev) => {
                const seen = new Set(prev.map((c) => c.id));
                return [...prev, ...json.data.filter((c) => !seen.has(c.id))];
            });
            setMeta(json.meta);
        } catch {
            setLoadError('Komentar tambahan gagal dimuat.');
        } finally {
            setLoadingMore(false);
        }
    };

    const submit = async (e: FormEvent) => {
        e.preventDefault();
        if (submitting) return;

        setSubmitting(true);
        setFormError(null);
        setNotice(null);

        try {
            const response = await fetch(`/detailSpesies/${observationId}/komentar`, {
                method: 'POST',
                headers: jsonHeaders(),
                body: JSON.stringify({ body }),
            });
            const json = (await response.json().catch(() => null)) as ApiResponse | null;

            if (handleBanned(json)) return;
            if (!response.ok || !json?.comment) {
                setFormError(errorMessage(response.status, json, 'Terjadi kesalahan. Silakan coba lagi.'));
                if (response.status === 422) refreshRestriction();
                return;
            }

            const created = json.comment;
            setBody('');

            if (created.status === 'pending_review') {
                setPendingMine((prev) => [created, ...prev]);
                setNotice(json.message ?? 'Komentar Anda akan tampil setelah ditinjau admin.');
                refreshRestriction();
            } else {
                setComments((prev) => [created, ...prev]);
                setMeta((prev) => ({ ...prev, total: prev.total + 1 }));
            }
        } catch {
            setFormError('Koneksi bermasalah. Periksa jaringan Anda lalu coba lagi.');
        } finally {
            setSubmitting(false);
        }
    };

    const remove = async (comment: CommentItem) => {
        if (!confirm('Hapus komentar ini?')) return;

        try {
            const response = await fetch(`/komentar/${comment.id}`, {
                method: 'DELETE',
                headers: jsonHeaders(),
            });
            if (!response.ok) {
                setFormError('Komentar gagal dihapus. Silakan coba lagi.');
                return;
            }

            if (comment.status === 'visible') {
                setComments((prev) => prev.filter((c) => c.id !== comment.id));
                setMeta((prev) => ({ ...prev, total: Math.max(0, prev.total - 1) }));
            } else {
                setPendingMine((prev) => prev.filter((c) => c.id !== comment.id));
            }
        } catch {
            setFormError('Koneksi bermasalah. Komentar belum terhapus.');
        }
    };

    const markReported = (id: number) => {
        setComments((prev) => prev.map((c) => (c.id === id ? { ...c, reported_by_me: true } : c)));
    };

    return (
        <Card className="border-border shadow-sm">
            <CardHeader className="border-b bg-muted/5 pb-4">
                <CardTitle className="flex items-center gap-2 text-lg">
                    <MessageCircle className="h-5 w-5 text-[#157f53]" />
                    Komentar{!loading && ` (${meta.total})`}
                </CardTitle>
            </CardHeader>

            <CardContent className="space-y-6 p-6">
                {isLoggedIn ? (
                    <form onSubmit={submit} className="space-y-3">
                        {restriction && (
                            <p role="status" className="rounded-md bg-red-50 p-3 text-sm text-red-700">
                                {restriction}
                            </p>
                        )}
                        <label htmlFor="comment-body" className="sr-only">
                            Tulis komentar
                        </label>
                        <textarea
                            id="comment-body"
                            rows={3}
                            maxLength={MAX_LENGTH}
                            placeholder="Tulis komentar Anda tentang observasi ini..."
                            value={body}
                            disabled={restriction !== null}
                            onChange={(e) => setBody(e.target.value)}
                            className="w-full rounded-md border bg-white px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-[#157f53] disabled:cursor-not-allowed disabled:opacity-50"
                        />
                        <div className="flex items-center justify-between gap-3">
                            <span className="text-xs text-muted-foreground">
                                {body.length}/{MAX_LENGTH}
                            </span>
                            <Button
                                type="submit"
                                disabled={submitting || restriction !== null || body.trim().length < 2}
                                className="gap-2 bg-[#157f53] text-white hover:bg-[#116643]"
                            >
                                {submitting ? (
                                    <Loader2 className="h-4 w-4 animate-spin" />
                                ) : (
                                    <Send className="h-4 w-4" />
                                )}
                                Kirim komentar
                            </Button>
                        </div>
                        {formError && (
                            <p role="alert" className="rounded-md bg-red-50 p-3 text-sm text-red-700">
                                {formError}
                            </p>
                        )}
                        {notice && (
                            <p role="status" className="rounded-md bg-amber-50 p-3 text-sm text-amber-800">
                                {notice}
                            </p>
                        )}
                    </form>
                ) : (
                    <div className="rounded-lg border border-dashed p-5 text-center">
                        <p className="text-sm text-muted-foreground">Masuk ke akun Anda untuk ikut berkomentar.</p>
                        <div className="mt-3 flex justify-center gap-2">
                            <Link href="/login">
                                <Button className="bg-[#157f53] text-white hover:bg-[#116643]">Masuk</Button>
                            </Link>
                            <Link href="/register">
                                <Button variant="outline">Daftar</Button>
                            </Link>
                        </div>
                    </div>
                )}

                {loading ? (
                    <div className="flex items-center justify-center gap-2 py-6 text-sm text-muted-foreground">
                        <Loader2 className="h-4 w-4 animate-spin" /> Memuat komentar...
                    </div>
                ) : loadError ? (
                    <p role="alert" className="rounded-md bg-red-50 p-3 text-sm text-red-700">
                        {loadError}
                    </p>
                ) : pendingMine.length === 0 && comments.length === 0 ? (
                    <p className="py-4 text-center text-sm italic text-muted-foreground">
                        Belum ada komentar. Jadilah yang pertama.
                    </p>
                ) : (
                    <div className="space-y-5">
                        {pendingMine.map((comment) => (
                            <CommentRow
                                key={`pending-${comment.id}`}
                                comment={comment}
                                canReport={false}
                                onDelete={remove}
                                onReported={markReported}
                            />
                        ))}
                        {comments.map((comment) => (
                            <CommentRow
                                key={comment.id}
                                comment={comment}
                                canReport={isLoggedIn}
                                onDelete={remove}
                                onReported={markReported}
                            />
                        ))}

                        {meta.current_page < meta.last_page && (
                            <div className="text-center">
                                <Button variant="outline" onClick={loadMore} disabled={loadingMore} className="gap-2">
                                    {loadingMore && <Loader2 className="h-4 w-4 animate-spin" />}
                                    Muat komentar lainnya
                                </Button>
                            </div>
                        )}
                    </div>
                )}
            </CardContent>
        </Card>
    );
}
