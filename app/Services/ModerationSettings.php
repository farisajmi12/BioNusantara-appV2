<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/** Pengaturan hukuman otomatis (tabel moderation_settings, dengan nilai bawaan). */
class ModerationSettings
{
    public const DEFAULTS = [
        'auto_enabled'        => 1,
        'window_days'         => 30, // pelanggaran dihitung dalam rentang ini
        'mute_threshold'      => 3,  // pelanggaran ke-3: mute
        'mute_hours'          => 24,
        'ban_threshold'       => 5,  // pelanggaran ke-5: ban akun
        'ban_days'            => 7,  // lama ban pertama
        'repeat_ban_days'     => 30, // lama ban berikutnya
        'permanent_ban_after' => 3,  // ban ke-3 menjadi permanen (0 = tidak pernah)
        'report_threshold'    => 3,  // jumlah pelapor sebelum komentar ditahan (0 = mati)
    ];

    /** Kategori yang dihitung sebagai pelanggaran. Tautan dan nomor HP tidak ikut. */
    public const COUNTED_CATEGORIES = ['kasar', 'sara', 'judol'];

    /** @return array<string, int> */
    public function all(): array
    {
        $stored = DB::table('moderation_settings')->pluck('value', 'key');
        $result = [];

        foreach (self::DEFAULTS as $key => $default) {
            $result[$key] = (int) ($stored[$key] ?? $default);
        }

        return $result;
    }

    /** @param array<string, mixed> $values */
    public function save(array $values): void
    {
        foreach (array_intersect_key($values, self::DEFAULTS) as $key => $value) {
            DB::table('moderation_settings')->updateOrInsert(['key' => $key], ['value' => (string) (int) $value]);
        }
    }
}
