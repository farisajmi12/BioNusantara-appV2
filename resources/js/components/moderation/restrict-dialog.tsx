import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { BASE_URL, Modal, buttonClass, fieldClass } from './shared';
import type { Target } from './types';

const PRESETS = [
    { label: '1 jam', value: 1, unit: 'hours' },
    { label: '1 hari', value: 1, unit: 'days' },
    { label: '3 hari', value: 3, unit: 'days' },
    { label: '7 hari', value: 7, unit: 'days' },
    { label: '30 hari', value: 30, unit: 'days' },
];

export default function RestrictDialog({ user, onClose }: { user: Target; onClose: () => void }) {
    const form = useForm({
        user_id: user.id,
        type: 'ban',
        permanent: false,
        duration_value: 7,
        duration_unit: 'days',
        reason: '',
        hide_comments: false,
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post(`${BASE_URL}/hukuman`, { preserveScroll: true, onSuccess: onClose });
    };

    const errors = Object.values(form.errors);

    return (
        <Modal title={`Hukum ${user.name}`} onClose={onClose}>
            <form onSubmit={submit} className="space-y-4 text-sm">
                <label className="block space-y-1">
                    <span className="font-semibold">Jenis</span>
                    <select className={fieldClass} value={form.data.type} onChange={(e) => form.setData('type', e.target.value)}>
                        <option value="mute">Mute (tidak bisa berkomentar)</option>
                        <option value="ban">Ban akun (tidak bisa login)</option>
                    </select>
                </label>

                <label className="flex items-center gap-2">
                    <input
                        type="checkbox"
                        checked={form.data.permanent}
                        onChange={(e) => form.setData('permanent', e.target.checked)}
                    />
                    Permanen
                </label>

                {!form.data.permanent && (
                    <div className="space-y-2">
                        <span className="font-semibold">Lama hukuman</span>
                        <div className="flex flex-wrap gap-2">
                            {PRESETS.map((preset) => (
                                <button
                                    key={preset.label}
                                    type="button"
                                    className={buttonClass.plain}
                                    onClick={() =>
                                        form.setData((data) => ({
                                            ...data,
                                            duration_value: preset.value,
                                            duration_unit: preset.unit,
                                        }))
                                    }
                                >
                                    {preset.label}
                                </button>
                            ))}
                        </div>
                        <div className="flex gap-2">
                            <input
                                type="number"
                                min={1}
                                max={3650}
                                required
                                aria-label="Angka lama hukuman"
                                className={fieldClass}
                                value={form.data.duration_value}
                                onChange={(e) => form.setData('duration_value', Number(e.target.value))}
                            />
                            <select
                                aria-label="Satuan waktu"
                                className={fieldClass}
                                value={form.data.duration_unit}
                                onChange={(e) => form.setData('duration_unit', e.target.value)}
                            >
                                <option value="hours">Jam</option>
                                <option value="days">Hari</option>
                            </select>
                        </div>
                    </div>
                )}

                <label className="block space-y-1">
                    <span className="font-semibold">Alasan (terlihat oleh user)</span>
                    <textarea
                        required
                        maxLength={500}
                        rows={3}
                        className={fieldClass}
                        value={form.data.reason}
                        onChange={(e) => form.setData('reason', e.target.value)}
                    />
                </label>

                <label className="flex items-center gap-2">
                    <input
                        type="checkbox"
                        checked={form.data.hide_comments}
                        onChange={(e) => form.setData('hide_comments', e.target.checked)}
                    />
                    Sembunyikan semua komentar user ini
                </label>

                {errors.length > 0 && <p className="text-red-600">{errors[0]}</p>}

                <div className="flex justify-end gap-2">
                    <button type="button" className={buttonClass.plain} onClick={onClose}>
                        Batal
                    </button>
                    <button type="submit" className={buttonClass.red} disabled={form.processing}>
                        Terapkan
                    </button>
                </div>
            </form>
        </Modal>
    );
}
