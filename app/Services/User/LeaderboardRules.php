<?php

namespace App\Services\User;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

/** Aturan leaderboard tanpa database, supaya mudah diuji. */
class LeaderboardRules
{
    private const MONTHS = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    public static function isValidPeriod(string $period): bool
    {
        return preg_match('/^\d{4}-(0[1-9]|1[0-2])\z/', $period) === 1;
    }

    public static function currentPeriod(string $timezone, ?DateTimeImmutable $now = null): string
    {
        return ($now ?? new DateTimeImmutable())->setTimezone(new DateTimeZone($timezone))->format('Y-m');
    }

    /**
     * Awal (termasuk) dan akhir (tidak termasuk) sebuah bulan, dikonversi ke zona waktu aplikasi.
     *
     * @return array{0: DateTimeImmutable, 1: DateTimeImmutable}
     */
    public static function bounds(string $period, string $timezone, string $appTimezone): array
    {
        if (! self::isValidPeriod($period)) {
            throw new InvalidArgumentException("Periode tidak valid: {$period}");
        }

        $start = new DateTimeImmutable("{$period}-01 00:00:00", new DateTimeZone($timezone));
        $end   = $start->modify('+1 month');
        $app   = new DateTimeZone($appTimezone);

        return [$start->setTimezone($app), $end->setTimezone($app)];
    }

    public static function label(string $period): string
    {
        [$year, $month] = explode('-', $period);

        return self::MONTHS[(int) $month] . ' ' . $year;
    }

    /** @param array<int, string> $excluded */
    public static function countsAsAnimal(?string $category, array $excluded, bool $includeUnknown): bool
    {
        $category = mb_strtolower(trim((string) $category));

        if ($category === '') {
            return $includeUnknown;
        }

        return ! in_array($category, array_map('mb_strtolower', $excluded), true);
    }

    /**
     * Bandingkan isi buku poin dengan kondisi observasi sekarang.
     *
     * @param  array<int, string>  $existing  kunci yang sudah tercatat
     * @param  array<int, string>  $valid     kunci yang seharusnya ada
     * @return array{add: array<int, string>, remove: array<int, string>}
     */
    public static function diff(array $existing, array $valid): array
    {
        return [
            'add'    => array_values(array_diff($valid, $existing)),
            'remove' => array_values(array_diff($existing, $valid)),
        ];
    }
}
