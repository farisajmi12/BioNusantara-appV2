<?php

namespace Database\Seeders;

use App\Models\ModerationTerm;
use App\Services\ModerationService;
use Illuminate\Database\Seeder;

/**
 * Daftar awal kata terlarang. Jalankan sekali:
 *   php artisan db:seed --class=ModerationTermSeeder
 *
 * Aman dijalankan ulang: aturan yang sudah ada TIDAK ditimpa, jadi perubahan admin
 * (mis. menonaktifkan sebuah aturan) tetap terjaga.
 *
 * SENGAJA TIDAK DIMASUKKAN (karena ini platform satwa dan tumbuhan):
 *   "gacor" (burung gacor = burung yang rajin berkicau), "bandar" (pelabuhan),
 *   "anjing", "babi", "monyet", "kampret", "bangsat" (nama hewan sungguhan).
 * Kata seperti ini akan memblokir komentar yang sah. Kalau tetap mau dipakai,
 * pilih action "flag" (ditinjau admin), bukan "block".
 */
class ModerationTermSeeder extends Seeder
{
    /** @return array<int, array{0: string, 1: string, 2: string, 3: string, 4: string|null}> */
    public static function terms(): array
    {
        // [term, match_type, category, action, notes]
        return [
            // --- Judi online ---
            ['judi online',      'phrase',  'judol', 'block', null],
            ['judi bola',        'phrase',  'judol', 'block', null],
            ['situs judi',       'phrase',  'judol', 'block', null],
            ['agen judi',        'phrase',  'judol', 'block', null],
            ['bandar judi',      'phrase',  'judol', 'block', null],
            ['bandar togel',     'phrase',  'judol', 'block', null],
            ['slot gacor',       'phrase',  'judol', 'block', 'Hanya frasa ini, kata "gacor" sendirian dibiarkan (istilah burung kicau).'],
            ['situs slot',       'phrase',  'judol', 'block', null],
            ['slot online',      'phrase',  'judol', 'block', null],
            ['rtp slot',         'phrase',  'judol', 'block', null],
            ['casino online',    'phrase',  'judol', 'block', null],
            ['poker online',     'phrase',  'judol', 'block', null],
            ['deposit pulsa',    'phrase',  'judol', 'block', null],
            ['link alternatif',  'phrase',  'judol', 'block', null],
            ['slot88',           'keyword', 'judol', 'block', null],
            ['togel',            'keyword', 'judol', 'block', null],
            ['maxwin',           'keyword', 'judol', 'block', null],

            // --- Tautan dan spam ---
            ['(?:https?://|www\.)\S+', 'regex', 'spam', 'block',
                'Semua tautan (http://, https://, www.). Nonaktifkan aturan ini kalau tautan boleh.'],
            ['\b[a-z0-9-]+\.(?:com|net|org|info|xyz|top|club|site|online|bet|vip|win|live|link|shop|store)\b', 'regex', 'spam', 'flag',
                'Alamat tanpa http:// (contoh: situs.xyz). Ditahan untuk ditinjau karena bisa salah tangkap.'],
            ['wa.me',            'domain',  'spam',  'block', null],
            ['t.me',             'domain',  'spam',  'block', null],
            ['bit.ly',           'domain',  'spam',  'block', null],
            ['linktr.ee',        'domain',  'spam',  'block', null],
            ['tinyurl.com',      'domain',  'spam',  'block', null],

            // --- Informasi kontak ---
            ['(?<!\d)(?:\+?62[\s.-]?|0)8\d{1,3}[\s.-]?\d{3,4}[\s.-]?\d{3,5}(?!\d)', 'regex', 'kontak', 'flag',
                'Nomor HP Indonesia. Ditahan untuk ditinjau.'],

            // --- Kata kasar ---
            ['kontol',           'keyword', 'kasar', 'block', null],
            ['memek',            'keyword', 'kasar', 'block', null],
            ['ngentot',          'keyword', 'kasar', 'block', null],
            ['jancok',           'keyword', 'kasar', 'block', null],
            ['jancuk',           'keyword', 'kasar', 'block', null],
            ['bajingan',         'keyword', 'kasar', 'block', null],
            ['lonte',            'keyword', 'kasar', 'block', null],
            ['goblok',           'keyword', 'kasar', 'flag',  'Hinaan ringan: ditahan, bukan diblokir.'],
            ['tolol',            'keyword', 'kasar', 'flag',  'Hinaan ringan: ditahan, bukan diblokir.'],
        ];
    }

    public function run(): void
    {
        foreach (self::terms() as [$term, $type, $category, $action, $notes]) {
            ModerationTerm::firstOrCreate(
                ['term' => $term, 'match_type' => $type],
                [
                    'category'  => $category,
                    'action'    => $action,
                    'is_active' => true,
                    'notes'     => $notes,
                ]
            );
        }

        ModerationService::flushCache();
    }
}

