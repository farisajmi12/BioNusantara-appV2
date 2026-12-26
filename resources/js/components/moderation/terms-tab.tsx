import { router, useForm } from '@inertiajs/react';
import { Search, Trash2 } from 'lucide-react';
import type { FormEvent } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { BASE_URL, CATEGORY_OPTIONS, Empty, Pager, fieldClass, labelOf } from './shared';
import type { Paginated, Term, TermAction } from './types';

const MATCH_TYPE_OPTIONS = [
    { value: 'keyword', label: 'Kata (utuh)' },
    { value: 'phrase', label: 'Frasa' },
    { value: 'domain', label: 'Domain' },
    { value: 'regex', label: 'Regex' },
];

const ACTION_OPTIONS: { value: TermAction; label: string }[] = [
    { value: 'block', label: 'Blokir (ditolak)' },
    { value: 'flag', label: 'Tahan (ditinjau admin)' },
];

export default function TermsTab({
    terms,
    search,
    onSearchChange,
    onSearch,
}: {
    terms: Paginated<Term>;
    search: string;
    onSearchChange: (value: string) => void;
    onSearch: (e: FormEvent) => void;
}) {
    const termForm = useForm({
        term: '',
        match_type: 'keyword',
        category: 'lainnya',
        action: 'block' as TermAction,
        notes: '',
    });

    const addTerm = (e: FormEvent) => {
        e.preventDefault();
        termForm.post(`${BASE_URL}/kata`, {
            preserveScroll: true,
            onSuccess: () => termForm.reset(),
        });
    };

    const patchTerm = (term: Term, data: { is_active?: boolean; action?: TermAction }) => {
        router.patch(`${BASE_URL}/kata/${term.id}`, data, { preserveScroll: true });
    };

    const deleteTerm = (term: Term) => {
        if (confirm(`Hapus aturan "${term.term}"?`)) {
            router.delete(`${BASE_URL}/kata/${term.id}`, { preserveScroll: true });
        }
    };

    return (
        <div className="space-y-4">
            <form
                onSubmit={addTerm}
                className="space-y-4 rounded-xl border border-sidebar-border bg-white p-4 dark:border-neutral-800 dark:bg-neutral-900"
            >
                <h3 className="font-bold">Tambah aturan baru</h3>

                <div className="grid gap-3 md:grid-cols-2">
                    <div className="space-y-1 md:col-span-2">
                        <label htmlFor="term" className="text-xs font-semibold text-neutral-500">
                            Kata, frasa, domain, atau pola
                        </label>
                        <Input
                            id="term"
                            value={termForm.data.term}
                            onChange={(e) => termForm.setData('term', e.target.value)}
                            placeholder="Contoh: slot gacor"
                        />
                        {termForm.errors.term && (
                            <p className="text-sm text-red-500">{termForm.errors.term}</p>
                        )}
                    </div>

                    <div className="space-y-1">
                        <label htmlFor="match_type" className="text-xs font-semibold text-neutral-500">
                            Jenis
                        </label>
                        <select
                            id="match_type"
                            className={fieldClass}
                            value={termForm.data.match_type}
                            onChange={(e) => termForm.setData('match_type', e.target.value)}
                        >
                            {MATCH_TYPE_OPTIONS.map((option) => (
                                <option key={option.value} value={option.value}>
                                    {option.label}
                                </option>
                            ))}
                        </select>
                    </div>

                    <div className="space-y-1">
                        <label htmlFor="category" className="text-xs font-semibold text-neutral-500">
                            Kategori
                        </label>
                        <select
                            id="category"
                            className={fieldClass}
                            value={termForm.data.category}
                            onChange={(e) => termForm.setData('category', e.target.value)}
                        >
                            {CATEGORY_OPTIONS.map((option) => (
                                <option key={option.value} value={option.value}>
                                    {option.label}
                                </option>
                            ))}
                        </select>
                    </div>

                    <div className="space-y-1">
                        <label htmlFor="action" className="text-xs font-semibold text-neutral-500">
                            Tindakan
                        </label>
                        <select
                            id="action"
                            className={fieldClass}
                            value={termForm.data.action}
                            onChange={(e) => termForm.setData('action', e.target.value as TermAction)}
                        >
                            {ACTION_OPTIONS.map((option) => (
                                <option key={option.value} value={option.value}>
                                    {option.label}
                                </option>
                            ))}
                        </select>
                    </div>

                    <div className="space-y-1">
                        <label htmlFor="notes" className="text-xs font-semibold text-neutral-500">
                            Catatan (opsional)
                        </label>
                        <Input
                            id="notes"
                            value={termForm.data.notes}
                            onChange={(e) => termForm.setData('notes', e.target.value)}
                        />
                    </div>
                </div>

                <div className="rounded-lg bg-neutral-50 p-3 text-xs leading-relaxed text-neutral-600 dark:bg-neutral-800/50 dark:text-neutral-300">
                    <p>
                        <strong>Blokir</strong>: komentar ditolak dan tidak disimpan. <strong>Tahan</strong>:
                        komentar disimpan tetapi tidak tampil sampai disetujui di tab Komentar.
                    </p>
                    <p className="mt-1">
                        <strong>Kata/Frasa</strong> hanya cocok dengan kata utuh (&quot;togel&quot; tidak
                        menangkap &quot;togelan&quot;; tambahkan varian lain sebagai aturan terpisah atau
                        pakai Regex). Samaran seperti k0nt0l, kontooool, atau k o n t o l ikut terdeteksi.{' '}
                        <strong>Domain</strong> mengabaikan http:// dan www. <strong>Regex</strong> untuk
                        pola lanjutan, tanpa tanda ~.
                    </p>
                    <p className="mt-1">
                        Hati-hati dengan kata yang juga nama satwa atau tumbuhan (mis. anjing, babi, monyet,
                        gacor): sebaiknya pakai &quot;Tahan&quot;, bukan &quot;Blokir&quot;.
                    </p>
                </div>

                <Button type="submit" disabled={termForm.processing}>
                    Tambah aturan
                </Button>
            </form>

            <div className="rounded-xl border border-sidebar-border bg-white p-4 dark:border-neutral-800 dark:bg-neutral-900">
                <form onSubmit={onSearch} className="relative mb-4 w-full md:w-72">
                    <Search className="absolute left-3 top-2.5 h-4 w-4 text-neutral-400" />
                    <input
                        type="text"
                        value={search}
                        onChange={(e) => onSearchChange(e.target.value)}
                        placeholder="Cari kata..."
                        className="w-full rounded-md border border-sidebar-border py-2 pl-10 pr-4 text-sm outline-none focus:ring-1 focus:ring-neutral-400 dark:border-neutral-700 dark:bg-neutral-800"
                    />
                </form>

                {terms.data.length === 0 ? (
                    <Empty text="Belum ada aturan. Jalankan seeder atau tambahkan lewat form di atas." />
                ) : (
                    <div className="overflow-x-auto rounded-lg border border-sidebar-border dark:border-neutral-800">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b bg-neutral-50 text-[10px] font-black uppercase tracking-widest text-neutral-500 dark:border-neutral-800 dark:bg-neutral-800/50">
                                <tr>
                                    <th className="px-4 py-3">Aturan</th>
                                    <th className="px-4 py-3">Jenis</th>
                                    <th className="px-4 py-3">Kategori</th>
                                    <th className="px-4 py-3">Tindakan</th>
                                    <th className="px-4 py-3">Aktif</th>
                                    <th className="px-4 py-3 text-right">Hapus</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-neutral-100 dark:divide-neutral-800">
                                {terms.data.map((term) => (
                                    <tr key={term.id} className={term.is_active ? '' : 'opacity-50'}>
                                        <td className="max-w-xs px-4 py-3">
                                            <p className="break-all font-mono text-xs">{term.term}</p>
                                            {term.notes && (
                                                <p className="mt-1 text-xs text-neutral-500">{term.notes}</p>
                                            )}
                                        </td>
                                        <td className="px-4 py-3 text-xs">
                                            {labelOf(MATCH_TYPE_OPTIONS, term.match_type)}
                                        </td>
                                        <td className="px-4 py-3 text-xs">
                                            {labelOf(CATEGORY_OPTIONS, term.category)}
                                        </td>
                                        <td className="px-4 py-3">
                                            <select
                                                aria-label={`Tindakan untuk ${term.term}`}
                                                className={fieldClass}
                                                value={term.action}
                                                onChange={(e) =>
                                                    patchTerm(term, { action: e.target.value as TermAction })
                                                }
                                            >
                                                {ACTION_OPTIONS.map((option) => (
                                                    <option key={option.value} value={option.value}>
                                                        {option.label}
                                                    </option>
                                                ))}
                                            </select>
                                        </td>
                                        <td className="px-4 py-3">
                                            <input
                                                type="checkbox"
                                                aria-label={`Aktifkan ${term.term}`}
                                                checked={term.is_active}
                                                onChange={() => patchTerm(term, { is_active: !term.is_active })}
                                                className="h-4 w-4"
                                            />
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <button
                                                type="button"
                                                aria-label={`Hapus ${term.term}`}
                                                onClick={() => deleteTerm(term)}
                                                className="rounded-md p-1.5 text-red-600 hover:bg-red-50"
                                            >
                                                <Trash2 className="h-4 w-4" />
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
                <Pager page={terms} />
            </div>
        </div>
    );
}
