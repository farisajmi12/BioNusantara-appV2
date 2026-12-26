# Moderasi komentar BioNusantara: laporan, mute, dan ban

Salin semua folder (`app`, `database`, `resources`, `routes`) ke proyek Anda dan timpa file lama.
Backup atau commit dulu. Setelah itu lakukan DUA edit manual di bawah, karena kedua file ini tidak Anda kirim.

## 1. WAJIB: daftarkan pemeriksa ban di `bootstrap/app.php`

Tanpa langkah ini, user yang diban TIDAK akan dikeluarkan.
Tambahkan satu baris ke daftar `web(append: [...])` yang sudah ada:

```php
$middleware->web(append: [
    // ...baris yang sudah ada, jangan dihapus...
    \App\Http\Middleware\EnsureAccountNotBanned::class,
]);
```

## 2. Pesan sukses/gagal di `app/Http/Middleware/HandleInertiaRequests.php`

Kalau `flash` belum ada di `share()`, tambahkan di dalam array yang dikembalikan:

```php
'flash' => [
    'success' => fn () => $request->session()->get('success'),
    'error'   => fn () => $request->session()->get('error'),
],
```

## 3. Jalankan

```bash
php artisan migrate
php artisan db:seed --class=ModerationTermSeeder
php artisan optimize:clear
npm run dev
```

Kalau tabel `comments` sudah pernah dibuat dari migration versi lama (ada `parent_id`), kode ini tetap jalan.
Kolom lama itu hanya tidak dipakai.

Hapus `CommentService.php` versi lama: isinya salinan model `ModerationTerm`. File di paket ini penggantinya.

## Cara kerja

| Kejadian | Hasil (bawaan, bisa diubah di tab Pengaturan) |
|---|---|
| Komentar kena aturan "blokir" | Ditolak, dicatat, user diberi peringatan |
| Komentar kena aturan "tahan" | Menunggu admin; kalau disetujui, pelanggarannya dihapus |
| Pelanggaran ke-3 dalam 30 hari | Mute 24 jam |
| Pelanggaran ke-5 | Ban akun 7 hari |
| Ban berikutnya | 30 hari, ban ke-3 permanen |
| Komentar lolos filter | User menekan "Laporkan"; 3 pelapor = komentar ditahan |
| Admin menyembunyikan komentar | Bisa dihitung pelanggaran dan katanya ditambahkan ke filter |

- Hanya kategori **kata kasar, SARA, judi online** yang dihitung. Tautan dan nomor HP tidak.
- **Mute** = tidak bisa berkomentar. **Ban** = akun dikeluarkan dan tidak bisa dipakai login.
- Admin bisa mute/ban manual (jam, hari, atau permanen), mengubah lamanya, dan mencabutnya.
- Akun admin tidak bisa dihukum.
- Waktu pada pesan hukuman ditampilkan dalam WIB (`DISPLAY_TIMEZONE` di `RestrictionService`).
- Daftar awal tidak berisi kata SARA. Tambahkan sendiri di tab Kata Terlarang.

## Tes manual (pakai 1 akun admin dan 4 akun user)

1. Kirim komentar biasa: langsung tampil.
2. Kirim kata kasar 3 kali (beda kalimat): yang ketiga memunculkan mute.
3. Cabut mute di tab Mute & Ban, kirim 2 kali lagi: akun diban dan diarahkan ke login dengan pesan.
4. Coba login lagi dengan akun itu (biasa dan Google): langsung dikeluarkan.
5. Cabut ban: akun bisa login lagi.
6. Ban manual 1 jam dari tab Mute & Ban (cari nama user).
7. Laporkan satu komentar dari 3 akun: komentar masuk "Perlu ditinjau".
8. Sembunyikan dari tab Laporan sambil mengisi "kata yang lolos": kata itu lalu ikut diblokir.
9. Setujui komentar yang ditahan: tercatat "Dimaafkan" di Log.

## Berkas

- Baru: `CommentReport`, `UserRestriction`, `ModerationSettings`, `RestrictionService`, `RestrictionController`,
  `EnsureAccountNotBanned`, `resources/js/components/moderation/*`
- Migration: `000002` dan `000005` diambil dari kode Anda; `000007` baru (menyimpan pengaturan).
  `000006_point_rules` tidak dipakai.
- Ditulis ulang atau diperbaiki: `CommentService`, `ModerationService`, `CommentController`, `ModerationController`,
  `comment-section.tsx`, halaman moderasi, `routes/web.php`, model-model moderasi
- Isinya sama dengan kode Anda: `app-sidebar.tsx`, `detailSpesies.tsx`, seeder, migration `000001`, `000003`, `000004`
