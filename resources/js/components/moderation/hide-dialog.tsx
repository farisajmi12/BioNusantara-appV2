import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { BASE_URL, CATEGORY_OPTIONS, Modal, buttonClass, fieldClass } from './shared';

export default function HideDialog({
    comment,
    category,
    onClose,
}: {
    comment: { id: number; body: string };
    category: string;
    onClose: () => void;
}) {
    const form = useForm({
        action: 'hide',
        reason: '',
        violation: true,
        category,
        new_term: '',
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.patch(`${BASE_URL}/komentar/${comment.id}`, { preserveScroll: true, onSuccess: onClose });
    };

    const errors = Object.values(form.errors);

    return (
        <Modal title="Sembunyikan komentar" onClose={onClose}>
            <form onSubmit={submit} className="space-y-4 text-sm">
                <p className="max-h-28 overflow-y-auto whitespace-pre-line break-words rounded-md bg-neutral-100 p-3 dark:bg-neutral-800">
                    {comment.body}
                </p>

                <label className="block space-y-1">
                    <span className="font-semibold">Alasan</span>
                    <input
                        required
                        maxLength={255}
                        className={fieldClass}
                        value={form.data.reason}
                        onChange={(e) => form.setData('reason', e.target.value)}
                    />
                </label>

                <label className="block space-y-1">
                    <span className="font-semibold">Kategori</span>
                    <select
                        className={fieldClass}
                        value={form.data.category}
                        onChange={(e) => form.setData('category', e.target.value)}
                    >
                        {CATEGORY_OPTIONS.map((option) => (
                            <option key={option.value} value={option.value}>
                                {option.label}
                            </option>
                        ))}
                    </select>
                </label>

                <label className="flex items-start gap-2">
                    <input
                        type="checkbox"
                        className="mt-1"
                        checked={form.data.violation}
                        onChange={(e) => form.setData('violation', e.target.checked)}
                    />
                    <span>
                        Hitung sebagai pelanggaran. Hanya kategori kata kasar, SARA, dan judi online yang bisa memicu
                        mute atau ban otomatis.
                    </span>
                </label>

                <label className="block space-y-1">
                    <span className="font-semibold">Kata yang lolos filter (opsional)</span>
                    <input
                        maxLength={100}
                        className={fieldClass}
                        placeholder="Ditambahkan ke daftar kata terlarang (blokir)"
                        value={form.data.new_term}
                        onChange={(e) => form.setData('new_term', e.target.value)}
                    />
                </label>

                {errors.length > 0 && <p className="text-red-600">{errors[0]}</p>}

                <div className="flex justify-end gap-2">
                    <button type="button" className={buttonClass.plain} onClick={onClose}>
                        Batal
                    </button>
                    <button type="submit" className={buttonClass.red} disabled={form.processing}>
                        Sembunyikan
                    </button>
                </div>
            </form>
        </Modal>
    );
}
