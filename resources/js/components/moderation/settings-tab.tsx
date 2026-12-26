import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { BASE_URL, buttonClass, cardClass, fieldClass } from './shared';
import type { Settings } from './types';

type NumberKey = Exclude<keyof Settings, 'auto_enabled'>;

const FIELDS: { key: NumberKey; label: string; min: number }[] = [
    { key: 'window_days', label: 'Pelanggaran dihitung dalam (hari)', min: 1 },
    { key: 'mute_threshold', label: 'Mute pada pelanggaran ke-', min: 1 },
    { key: 'mute_hours', label: 'Lama mute (jam)', min: 1 },
    { key: 'ban_threshold', label: 'Ban akun pada pelanggaran ke-', min: 2 },
    { key: 'ban_days', label: 'Lama ban pertama (hari)', min: 1 },
    { key: 'repeat_ban_days', label: 'Lama ban berikutnya (hari)', min: 1 },
    { key: 'permanent_ban_after', label: 'Permanen pada ban ke- (0 = tidak pernah)', min: 0 },
    { key: 'report_threshold', label: 'Tahan komentar setelah dilaporkan oleh (orang, 0 = mati)', min: 0 },
];

export default function SettingsTab({ settings }: { settings: Settings }) {
    const form = useForm({ ...settings, auto_enabled: settings.auto_enabled === 1 });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.put(`${BASE_URL}/pengaturan`, { preserveScroll: true });
    };

    return (
        <form onSubmit={submit} className={`${cardClass} space-y-4 text-sm`}>
            <label className="flex items-center gap-2 font-semibold">
                <input
                    type="checkbox"
                    checked={form.data.auto_enabled}
                    onChange={(e) => form.setData('auto_enabled', e.target.checked)}
                />
                Aktifkan mute dan ban otomatis
            </label>

            <div className="grid gap-3 md:grid-cols-2">
                {FIELDS.map((field) => (
                    <label key={field.key} className="block space-y-1">
                        <span className="text-xs font-semibold text-neutral-500">{field.label}</span>
                        <input
                            type="number"
                            min={field.min}
                            required
                            className={fieldClass}
                            value={form.data[field.key]}
                            onChange={(e) => form.setData(field.key, Number(e.target.value))}
                        />
                        {form.errors[field.key] && <span className="block text-red-600">{form.errors[field.key]}</span>}
                    </label>
                ))}
            </div>

            <button type="submit" className={buttonClass.green} disabled={form.processing}>
                Simpan pengaturan
            </button>
        </form>
    );
}
