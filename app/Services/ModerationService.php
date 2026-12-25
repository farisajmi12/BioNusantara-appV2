<?php

namespace App\Services;

use App\Models\ModerationTerm;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Memeriksa teks terhadap daftar kata/pola terlarang (tabel moderation_terms).
 *
 * Hasil evaluasi:
 *   - block : ada aturan aktif ber-action "block"  -> komentar ditolak
 *   - flag  : hanya ada aturan ber-action "flag"   -> komentar ditahan untuk ditinjau admin
 *   - allow : tidak ada yang cocok                 -> komentar langsung tampil
 *
 * Tipe aturan:
 *   - keyword / phrase : kata atau frasa UTUH (tidak cocok di tengah kata lain).
 *                        Samaran ikut dicek: k0nt0l, kontooool, k o n t o l.
 *   - domain           : nama domain, mis. wa.me. Awalan http(s):// dan www. diabaikan.
 *   - regex            : pola regex bebas (tanpa tanda ~), dicek pada teks asli.
 */
class ModerationService
{
    public const CACHE_KEY = 'moderation:terms:active';

    /** Panggil setiap kali daftar kata diubah. */
    public static function flushCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @return array{decision: string, matches: array<int, array<string, mixed>>}
     */
    public function evaluate(string $text): array
    {
        return $this->evaluateAgainst($text, $this->activeTerms());
    }

    /**
     * @param  array<int, array<string, mixed>>  $terms
     * @return array{decision: string, matches: array<int, array<string, mixed>>}
     */
    public function evaluateAgainst(string $text, array $terms): array
    {
        $plain    = $this->normalize($text);
        $variants = $this->variants($plain);

        $matches = [];
        foreach ($terms as $term) {
            if ($this->termMatches($term, $plain, $variants)) {
                $matches[] = [
                    'id'         => $term['id'] ?? null,
                    'term'       => $term['term'],
                    'match_type' => $term['match_type'],
                    'category'   => $term['category'],
                    'action'     => $term['action'],
                ];
            }
        }

        $actions = array_column($matches, 'action');

        if (in_array('block', $actions, true)) {
            $decision = 'block';
        } elseif (in_array('flag', $actions, true)) {
            $decision = 'flag';
        } else {
            $decision = 'allow';
        }

        return ['decision' => $decision, 'matches' => $matches];
    }

    /** Ambil hanya nama domain dari input admin: "https://www.Contoh.com/abc" -> "contoh.com" */
    public static function normalizeDomain(string $input): string
    {
        $domain = mb_strtolower(trim($input));
        $domain = preg_replace('~^[a-z][a-z0-9+.-]*://~', '', $domain) ?? $domain;
        $domain = preg_replace('~^www\.~', '', $domain) ?? $domain;

        $parts = preg_split('~[/?#]~', $domain);
        if (is_array($parts)) {
            $domain = $parts[0];
        }

        return trim($domain);
    }

    // ------------------------------------------------------------------

    /** @return array<int, array<string, mixed>> */
    private function activeTerms(): array
    {
        return Cache::remember(self::CACHE_KEY, now()->addMinutes(30), function () {
            return ModerationTerm::query()
                ->where('is_active', true)
                ->get(['id', 'term', 'match_type', 'category', 'action'])
                ->toArray();
        });
    }

    /**
     * Versi-versi teks untuk menangkap kata yang disamarkan:
     * angka pengganti huruf (k0nt0l), huruf dipanjangkan (kontooool),
     * dan huruf yang dipisah-pisah (k.o.n.t.o.l / k o n t o l).
     *
     * @return array<int, string>
     */
    private function variants(string $plain): array
    {
        $variants = [$plain, $this->deLeet($plain)];

        foreach ($variants as $variant) {
            $variants[] = $this->joinSpacedLetters($variant);
        }

        foreach ($variants as $variant) {
            $variants[] = preg_replace('/(\p{L})\1+/u', '$1', $variant) ?? $variant;
        }

        return array_values(array_unique($variants));
    }

    /** Gabungkan minimal 3 huruf tunggal yang dipisah spasi/titik/strip: "t o g e l" -> "togel". */
    private function joinSpacedLetters(string $text): string
    {
        return preg_replace_callback(
            '/(?<![\p{L}\p{N}])(?:\p{L}[\s._*\-]+){2,}\p{L}(?![\p{L}\p{N}])/u',
            fn (array $m) => preg_replace('/[\s._*\-]+/u', '', $m[0]) ?? $m[0],
            $text
        ) ?? $text;
    }

    /**
     * @param  array<string, mixed>  $term
     * @param  array<int, string>    $variants
     */
    private function termMatches(array $term, string $plain, array $variants): bool
    {
        $needle = (string) $term['term'];

        switch ($term['match_type']) {
            case 'regex':
                return $this->safeMatch('~' . $needle . '~iu', $plain);

            case 'domain':
                $domain = self::normalizeDomain($needle);
                if ($domain === '') {
                    return false;
                }

                return $this->safeMatch(
                    '~(?<![\p{L}\p{N}-])' . preg_quote($domain, '~') . '(?![\p{L}\p{N}-])~iu',
                    $plain
                );

            default: // keyword dan phrase
                $normalized = $this->normalize($needle);
                if ($normalized === '') {
                    return false;
                }

                $words = preg_split('/\s+/u', $normalized, -1, PREG_SPLIT_NO_EMPTY);
                if (! is_array($words) || $words === []) {
                    return false;
                }

                $body    = implode('\s+', array_map(fn ($w) => preg_quote($w, '~'), $words));
                $pattern = '~(?<![\p{L}\p{N}])' . $body . '(?![\p{L}\p{N}])~iu';

                foreach ($variants as $variant) {
                    if ($this->safeMatch($pattern, $variant)) {
                        return true;
                    }
                }

                return false;
        }
    }

    /**
     * preg_match yang tidak pernah melempar error. Pola rusak atau teks yang gagal diproses
     * dianggap "tidak cocok" dan dicatat di log.
     */
    private function safeMatch(string $pattern, string $subject): bool
    {
        $result = @preg_match($pattern, $subject);

        if ($result === false) {
            Log::warning('Moderasi: pola gagal diproses (' . preg_last_error_msg() . '): ' . $pattern);
            return false;
        }

        return $result === 1;
    }

    /** Huruf kecil, bentuk Unicode disamakan (huruf fullwidth -> biasa), karakter tak terlihat dibuang. */
    private function normalize(string $text): string
    {
        if (class_exists(\Normalizer::class)) {
            $folded = \Normalizer::normalize($text, \Normalizer::FORM_KC);
            if (is_string($folded)) {
                $text = $folded;
            }
        }

        $text = preg_replace('/[\x{200B}-\x{200D}\x{2060}\x{FEFF}\x{00AD}]/u', '', $text) ?? $text;
        $text = mb_strtolower($text, 'UTF-8');
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        return trim($text);
    }

    /** Angka/simbol yang sering dipakai menyamarkan huruf: k0nt0l, j4ncok, b4j!ngan. */
    private function deLeet(string $text): string
    {
        // Tanda seru hanya dianggap huruf "i" kalau diikuti huruf (bukan tanda baca di akhir kata).
        $text = preg_replace('/!(?=\p{L})/u', 'i', $text) ?? $text;

        return strtr($text, [
            '0' => 'o', '1' => 'i', '3' => 'e', '4' => 'a',
            '5' => 's', '7' => 't', '@' => 'a', '$' => 's',
        ]);
    }
}
