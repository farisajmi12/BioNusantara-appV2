import { Link } from '@inertiajs/react';
import { AlertCircle } from 'lucide-react';
import { useEffect, useRef } from 'react';
import type { ReactNode } from 'react';
import type { Paginated } from './types';

export const BASE_URL = '/admin/moderasi';

export const CATEGORY_OPTIONS = [
    { value: 'judol', label: 'Judi online' },
    { value: 'kasar', label: 'Kata kasar' },
    { value: 'sara', label: 'SARA' },
    { value: 'spam', label: 'Spam / tautan' },
    { value: 'kontak', label: 'Info kontak' },
    { value: 'lainnya', label: 'Lainnya' },
];

export const labelOf = (options: { value: string; label: string }[], value: string) =>
    options.find((option) => option.value === value)?.label ?? value;

export const formatDate = (iso: string | null) =>
    iso
        ? new Date(iso).toLocaleString('id-ID', {
              day: 'numeric',
              month: 'short',
              year: 'numeric',
              hour: '2-digit',
              minute: '2-digit',
          })
        : '-';

export const cardClass =
    'rounded-xl border border-sidebar-border bg-white p-4 dark:border-neutral-800 dark:bg-neutral-900';

export const fieldClass =
    'w-full rounded-md border border-sidebar-border bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-800';

export const buttonClass = {
    green: 'rounded-md bg-green-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-green-700 disabled:opacity-50',
    red: 'rounded-md bg-red-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-red-700 disabled:opacity-50',
    plain: 'rounded-md border border-sidebar-border px-3 py-1.5 text-xs font-bold hover:bg-neutral-50 disabled:opacity-50 dark:hover:bg-neutral-800',
};

export function Pill({ tone, children }: { tone: 'green' | 'amber' | 'red' | 'neutral'; children: ReactNode }) {
    const tones = {
        green: 'border-green-200 bg-green-50 text-green-700',
        amber: 'border-amber-200 bg-amber-50 text-amber-700',
        red: 'border-red-200 bg-red-50 text-red-700',
        neutral: 'border-neutral-200 bg-neutral-50 text-neutral-600',
    };
    return (
        <span className={`inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-bold uppercase ${tones[tone]}`}>
            {children}
        </span>
    );
}

export function Pager<T>({ page }: { page: Paginated<T> }) {
    if (page.last_page <= 1) return null;
    const link = 'rounded-md border px-3 py-1.5 hover:bg-neutral-50 dark:hover:bg-neutral-800';

    return (
        <div className="mt-4 flex items-center justify-between text-sm">
            {page.prev_page_url ? (
                <Link href={page.prev_page_url} preserveScroll className={link}>
                    Sebelumnya
                </Link>
            ) : (
                <span />
            )}
            <span className="text-neutral-500">
                Halaman {page.current_page} dari {page.last_page}
            </span>
            {page.next_page_url ? (
                <Link href={page.next_page_url} preserveScroll className={link}>
                    Berikutnya
                </Link>
            ) : (
                <span />
            )}
        </div>
    );
}

export function Empty({ text }: { text: string }) {
    return (
        <div className="flex flex-col items-center justify-center py-16 text-neutral-400">
            <AlertCircle className="mb-2 h-10 w-10 opacity-20" />
            <p className="text-sm italic">{text}</p>
        </div>
    );
}

// Dialog bawaan browser: fokus dan tombol Esc sudah ditangani
export function Modal({ title, onClose, children }: { title: string; onClose: () => void; children: ReactNode }) {
    const ref = useRef<HTMLDialogElement>(null);

    useEffect(() => {
        const dialog = ref.current;
        if (dialog && !dialog.open) dialog.showModal();
    }, []);

    return (
        <dialog
            ref={ref}
            onCancel={(e) => {
                e.preventDefault();
                onClose();
            }}
            className="m-auto w-[min(32rem,calc(100vw-2rem))] rounded-xl border bg-white p-5 text-neutral-900 shadow-xl backdrop:bg-black/50 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-100"
        >
            <h3 className="mb-4 text-lg font-bold">{title}</h3>
            {children}
        </dialog>
    );
}
