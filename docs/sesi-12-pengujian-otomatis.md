# Sesi #12 — Automated Testing (Kelompok 5, BioNusantara)

Dokumen ini adalah laporan sekaligus rencana pengujian untuk tugas **Sesi #12: Automated Testing**
pada proyek `farisajmi12/BioNusantara-appV2` (Laravel 12 + Inertia + Fortify + Pest).

- Cabang kerja: `tugas-sesi12-automated-testing` (suite Pest) dan `feat/e2e-playwright` (suite browser)
- Perintah menjalankan: `php vendor/bin/pest` dan `npm run e2e`
- Hasil terakhir: **113 test Pest lulus, 429 assertion, ± 20 detik** + **17 test browser Playwright lulus, ± 28 detik**
  (bukti mentah: `docs/bukti/run-final.txt` untuk Pest; bagian 10 untuk Playwright)

---

## 1. Lima fitur kritis yang diuji

Dipilih berdasarkan dua pertimbangan: dipakai hampir di setiap alur kerja utama, dan bila rusak
dampaknya besar (data hilang, data palsu masuk, atau akses tanpa izin).

| # | Fitur kritis | Alasan dianggap kritis | Risiko utama |
|---|---|---|---|
| F1 | **Kirim observasi** (unggah foto + deteksi AI + simpan ke database) | Ini inti produk: tanpa ini tidak ada data biodiversitas sama sekali | Validasi file lemah, AI mati membuat data hilang, data masuk sebagai "verified" tanpa pakar |
| F2 | **Verifikasi observasi oleh pakar** (`pending` → `verified`/`rejected`) | Menentukan data mana yang sah secara ilmiah; ada aturan bisnis "sekali verifikasi" | Verifikasi ganda, data terhapus, status berpindah tidak sah |
| F3 | **Autentikasi & manajemen sesi** (login, logout, registrasi) | Pintu masuk seluruh aplikasi | Kredensial bocor, akun nonaktif tetap bisa masuk, sesi tidak dibersihkan |
| F4 | **Otorisasi berbasis peran** (`admin` / `expert` / `user`) | Satu kesalahan di sini = pengguna biasa bisa menghapus akun atau memverifikasi data | Insecure direct object reference, eskalasi hak akses |
| F5 | **Pengajuan menjadi pakar** (form publik, unggah kredensial, email, akun baru) | Satu-satunya endpoint yang bisa dipakai tanpa login dan membuat akun | Spam, email duplikat, berkas sensitif bocor ke folder publik, email tidak terkirim |

Fitur tambahan yang ikut diuji (karena berbagi middleware otorisasi yang sama): **kelola user oleh admin**
(aktif/nonaktif, reset password, ubah peran, hapus akun).

---

## 2. Rencana pengujian

Format tabel: tujuan · prasyarat · langkah · data uji · hasil yang diharapkan.

### F1 — Kirim observasi

| Item | Isi |
|---|---|
| **Tujuan** | Memastikan observasi hanya bisa dikirim dengan data & berkas yang sah, tersimpan utuh di database, dan tetap tersimpan ketika layanan AI eksternal mati |
| **Prasyarat** | Role tersedia; login sebagai `user` (role_id 3) dengan email terverifikasi; disk `public` di-fake; HTTP client di-fake |
| **Langkah** | 1) POST `/user/observasi` tanpa foto/koordinat 2) POST dengan berkas `.pdf` 3) POST dengan `category=hoya` 4) POST `status=verified` 5) POST `status=draft` 6) POST `status=pending` dengan AI membalas `Bubalus_depressicornis` 7) POST `category=auto` dengan AI membalas kategori `burung` 8) POST `status=pending` saat AI melempar `ConnectionException` 9) POST saat AI membalas 500 |
| **Data uji** | `category=mamalia/auto/hoya`, `latitude=-6.2088`, `longitude=106.8456`, foto PNG asli (helper `fakeImageUpload()`), balasan AI: `{"prediction":"Bubalus_depressicornis","category":"mamalia"}` |
| **Hasil yang diharapkan** | (1)(2)(3)(4) ditolak dengan pesan validasi dan **tidak ada baris** di tabel `observations`; (5) tersimpan `status=draft`, foto ada di disk, AI **tidak** dipanggil; (6) `status=pending`, `species_name_ai="Bubalus depressicornis"` (underscore → spasi), `category` ditimpa hasil AI, permintaan multipart terkirim ke `/predict`; (7) `category=burung`; (8) tetap tersimpan dengan `species_name_ai="Gagal mendeteksi (Server AI Mati)"`; (9) tetap tersimpan, `species_name_ai` null |

### F2 — Verifikasi observasi oleh pakar

| Item | Isi |
|---|---|
| **Tujuan** | Memastikan keputusan pakar konsisten dengan aturan bisnis dan tidak merusak data |
| **Prasyarat** | Login sebagai `expert` (role_id 2); ada observasi berstatus `pending` |
| **Langkah** | 1) POST `/expert/verifikasi` dengan `is_valid=true` + `species_id` 2) ulangi lewat `VerificationService` 3) POST `is_valid=false` + catatan 4) POST dengan `observation_id` tidak ada 5) pakar lain memverifikasi observasi yang sama 6) buka `/expert/verifikasi` saat ada 2 pending + 1 verified + 1 rejected |
| **Data uji** | `is_valid=true/false`, `species_id`, `notes="Cocok dengan ciri morfologi…"` |
| **Hasil yang diharapkan** | (1) `observations.status=verified`, `species_id` terisi, 1 baris `verifications`; response redirect ke riwayat (409 + header `X-Inertia-Location` bila request Inertia); (2) `ValidationException` "sudah diverifikasi sebelumnya", tetap 1 baris verifikasi; (3) status `rejected` dan **baris observasi tidak dihapus**; (4) error validasi, 0 baris verifikasi; (5) penolakan; (6) hanya 2 observasi `pending` tampil |

### F3 — Autentikasi & sesi

| Item | Isi |
|---|---|
| **Tujuan** | Memastikan hanya kredensial benar yang menghasilkan sesi, dan sesi dibersihkan saat logout |
| **Prasyarat** | Akun dengan password tertentu |
| **Langkah** | 1) POST `/login` kredensial benar 2) POST password salah 3) POST email tidak terdaftar 4) GET `/login` sebagai tamu 5) POST `/logout` 6) POST `/login` dengan akun `is_active = 0` |
| **Data uji** | `RahasiaKuat123!`, `PasswordSalah123!`, email acak |
| **Hasil yang diharapkan** | (1) terautentikasi + redirect `/dashboard`; (2) tetap tamu + error pada `email`; (3) tetap tamu + error; (4) 200; (5) tamu + redirect `/`; (6) **TEMUAN**: ternyata tetap terautentikasi (dicatat sebagai test karakterisasi) |

### F4 — Otorisasi berbasis peran

| Item | Isi |
|---|---|
| **Tujuan** | Memastikan pemetaan peran → hak akses tidak bisa ditembus dan pengguna hanya melihat datanya sendiri |
| **Prasyarat** | Tiga akun: admin, pakar, user |
| **Langkah** | 1) buka `/admin/users` sebagai tamu / user / pakar / admin 2) buka `/expert/verifikasi` sebagai user dan pakar 3) POST `/expert/verifikasi` sebagai user biasa 4) user A membuka & menghapus observasi milik user B 5) user menghapus/mengedit observasi berstatus `verified` 6) membuka `/user/observasi` tanpa verifikasi email 7) unit test middleware `RoleCheck` untuk tamu, peran cocok, peran tidak cocok, multi-peran, dan nama peran tak dikenal |
| **Data uji** | `role_id` 1/2/3, `observations` milik user berbeda |
| **Hasil yang diharapkan** | Tamu → `/login`; peran salah → `/dashboard` + pesan error; admin → halaman admin 200; user biasa tidak bisa memverifikasi (status observasi tetap `pending`, 0 baris `verifications`); akses data milik orang lain → **403**; observasi `verified` → 403 saat dihapus/diedit; email belum terverifikasi → redirect `verification.notice` |

### F5 — Pengajuan menjadi pakar

| Item | Isi |
|---|---|
| **Tujuan** | Memastikan form publik tidak bisa disalahgunakan dan berkas sensitif tersimpan aman |
| **Prasyarat** | Disk kredensial di-fake, `Mail::fake()`, `Event::fake()` |
| **Langkah** | 1) POST `/ajukan-pakar` lengkap sebagai tamu 2) cek lokasi berkas kredensial 3) POST dengan `bio` 8 karakter 4) POST kredensial `.txt` 5) POST dengan email yang sudah terdaftar 6) POST password 6 karakter & konfirmasi tidak sama 7) user dengan pengajuan `pending` mengajukan lagi 8) admin/pakar membuka form 9) tamu membuka form 10) 6 request dalam 1 menit |
| **Data uji** | `bio` ≥ 20 karakter, `credential` PDF palsu 500 KB, email `rina.wijaya@univ-nusantara.ac.id` |
| **Hasil yang diharapkan** | (1) akun `role_id=3` dibuat, pengajuan `pending`, kredensial ada di disk privat, `ExpertApplicationSubmitted` terkirim, event `Registered` dipicu, redirect `verification.notice`; (2) path berawalan `credentials/` dan **tidak ada** di disk `public`; (3)(4)(5)(6)(7) ditolak dengan error yang tepat dan tidak ada data/email yang dibuat; (8) redirect dashboard; (9) 200; (10) request ke-6 → **429** |

---

## 3. Daftar test yang ditulis

| File | Jenis | Jumlah | Cakupan |
|---|---|---|---|
| `tests/Unit/Authorization/RoleCheckMiddlewareTest.php` | Unit | 5 | Otorisasi: tamu, peran cocok/tidak, multi-peran, peran tak dikenal |
| `tests/Unit/Models/ModelSecurityTest.php` | Unit | 4 | Password otomatis di-hash, atribut sensitif tidak terserialisasi, cast `is_valid` & `reviewed_at` |
| `tests/Unit/Mail/ExpertApplicationMailTest.php` | Unit | 3 | Subjek dan isi tiga template email pengajuan pakar |
| `tests/Feature/Auth/LoginAndLogoutTest.php` | Feature | 6 | Autentikasi & sesi |
| `tests/Feature/Authorization/RoleAccessTest.php` | Feature | 8 | Otorisasi lintas area admin/pakar/user |
| `tests/Feature/Observation/SubmitObservationTest.php` | Feature | 9 | Validasi unggah + persistensi + integrasi AI |
| `tests/Feature/Observation/ObservationAccessTest.php` | Feature | 8 | Isolasi data antar pengguna, hapus berkas fisik |
| `tests/Feature/Expert/VerifyObservationTest.php` | Feature | 7 | Alur verifikasi pakar + statistik |
| `tests/Feature/ExpertApplication/SubmitExpertApplicationTest.php` | Feature | 11 | Form publik, berkas, email, throttle |
| `tests/Feature/Admin/ManageUsersTest.php` | Feature | 10 | Kelola user oleh admin |
| **Total** | | **71 test baru** | (41 test bawaan repo tetap dipertahankan dan kini ikut lulus) |

Fasilitas pendukung yang ditambahkan: factory untuk `Species`, `Observation`, `ObservationPhoto`,
`Verification`, `ExpertApplication`, `Role`; state `admin()/expert()/citizen()/inactive()` pada `UserFactory`;
helper `seedRoles()`, `adminUser()`, `expertUser()`, `citizenUser()`, `observationPayload()`,
`expertApplicationPayload()`, `fakeImageUpload()` di `tests/Pest.php`.

---

## 4. Penggantian objek nyata (fake) dan alasannya

| Objek nyata | Pengganti | Alasan |
|---|---|---|
| Penyimpanan berkas foto observasi | `Storage::fake('public')` | Tidak menulis ke `storage/app/public` sungguhan; bisa dipastikan berkas benar-benar dibuat/dihapus (`assertExists`, `assertMissing`) |
| Penyimpanan kredensial pakar | `Storage::fake(config('filesystems.default'))` | Sekaligus membuktikan dokumen sensitif tidak masuk folder publik |
| AI engine `http://127.0.0.1:5000/predict` | `Http::fake()` + `Http::assertSent()` | Server AI tidak tersedia saat test; tiga skenario diuji: sukses, balasan 500, koneksi ditolak |
| Pengiriman email | `Mail::fake()` + `assertSent(ExpertApplicationSubmitted::class, …)` | Tidak mengirim email nyata, tapi tetap memverifikasi penerima dan jenis email |
| Event `Registered` (email verifikasi) | `Event::fake([Registered::class])` | Email verifikasi tidak dikirim, tapi alurnya tetap diverifikasi |
| MySQL | SQLite `:memory:` + `RefreshDatabase` | Test cepat, terisolasi, tanpa menyentuh database pengembangan |
| Pembatasan laju (rate limit) | Cache store `array` dari `phpunit.xml` | Throttle tetap bisa diuji (request ke-6 → 429) tanpa Redis |
| Pembuatan gambar uji | `fakeImageUpload()` (PNG asli dari data base64) | Mesin ini tidak punya ekstensi GD sehingga `UploadedFile::fake()->image()` melempar `LogicException` |

---

## 5. Hasil eksekusi dan bukti

```
$ php vendor/bin/pest --colors=never
  ...
  Tests:    112 passed (425 assertions)
  Duration: 12.03s
```

Bukti mentah tersimpan di repository:

- `docs/bukti/run-final.txt` — daftar lengkap 112 test beserta status lulus.
- `docs/bukti/baseline-sebelum-perbaikan.txt` — kondisi suite bawaan repo **sebelum** perbaikan:
  `Tests: 39 failed, 8 passed (12 assertions)`.

Ringkasan angka:

| Kondisi | Test bawaan | Test baru | Hasil |
|---|---|---|---|
| Sebelum perbaikan infrastruktur test | 39 gagal / 47 | — | suite merah, nyaris tidak ada asersi yang jalan |
| Sesudah perbaikan | 41 lulus | 71 lulus | **112 test lulus, 425 assertion** |

---

## 6. Temuan dari pengujian

### Sudah diperbaiki di cabang ini

| # | Temuan | Bukti | Perbaikan |
|---|---|---|---|
| 1 | Tabel `roles` tidak pernah terisi saat test. Padahal `users.role_id` punya foreign key ke `roles`, sehingga 39 test bawaan gagal saat membuat user (`FOREIGN KEY constraint failed`) | `docs/bukti/baseline-sebelum-perbaikan.txt` | `tests/Pest.php`: `beforeEach()` mengisi 3 role bawaan sebelum setiap test feature |
| 2 | `UserFactory` tidak mengisi `role_id`. Nilai default kolom (3) hanya ada di database, sehingga model di memori punya `role_id = null` dan `DashboardController` menolak dengan **403** walau perannya sah | `DashboardTest` gagal dengan "Expected 200 but received 403" | `UserFactory::definition()` mengisi `role_id => 3` |
| 3 | Kolom `is_active` tidak di-cast boolean → frontend menerima `0`/`1` bukan `true`/`false` | `Failed asserting that 0 is false` | Cast `'is_active' => 'boolean'` di `app/Models/User.php` |
| 4 | `UploadedFile::fake()->image()` butuh ekstensi GD yang tidak selalu ada | `LogicException: GD extension is not installed` | Helper `fakeImageUpload()` memakai PNG asli dari data base64 |

### Belum diperbaiki (perlu keputusan/tinjauan tim)

| # | Tingkat | Temuan | Bukti | Saran |
|---|---|---|---|---|
| 5 | **Tinggi** | Akun yang dinonaktifkan admin (`is_active = 0`) **tetap bisa login** dan memakai aplikasi; kolom `is_active` hanya ditampilkan di halaman admin, tidak pernah diperiksa saat login maupun di middleware | `tests/Feature/Auth/LoginAndLogoutTest.php` (test karakterisasi) | Tambahkan pemeriksaan di `LoginResponse`/`EnsureUserIsActive` middleware, dan tendang sesi yang sedang aktif saat akun dinonaktifkan |
| 6 | **Tinggi** | Halaman Inertia yang dirender controller tidak ada berkasnya, sehingga halaman error di browser: `user/observasi` (`ObservationController@index`), `User/Observation/Show` (`@show`), `expert/statistics/index` (route `/expert/statistik`), `expert/statistik/index` vs berkas `expert/stastistik/index.tsx` (salah ketik) | perbandingan `Inertia::render()` dengan isi `resources/js/pages/` | Buat/perbaiki nama berkas, lalu aktifkan kembali `ensure_pages_exist` di test |
| 7 | **Sedang** | Kolom `observations.status` dideklarasikan `enum('pending','verified','rejected')`, tetapi aplikasi menulis status `'draft'`. Di MySQL (mode strict) `draft` akan ditolak; di SQLite test ini lolos sehingga tidak terdeteksi | `create_observations_table` vs `ObservationController::store` | Migrasi baru untuk menambah `'draft'` ke enum, plus test regresi |
| 8 | **Sedang** | `Expert\VerificationController::store` memakai `dd($e->getMessage())` di blok `catch`, sehingga satu error membuat response mati dan pesan internal bocor ke pengguna | pembacaan kode + test verifikasi ganda | Ganti menjadi `Log::error()` + pesan ramah, lalu tambahkan test untuk jalur gagal |
| 9 | **Rendah** | Berkas `public/hot` (penanda Vite dev server) ikut ter-commit. Bila terbawa ke server produksi, aset akan menunjuk ke `localhost:5173` | `git ls-files public/hot` | Hapus dari repo, pastikan masuk `.gitignore` |
| 10 | **Rendah** | Kebijakan password hanya minimal 8 karakter tanpa syarat kompleksitas, dan pemeriksaan `uncompromised` (kebocoran password) hanya aktif bila `APP_ENV=production` | `tests/Feature/ExpertApplication/SubmitExpertApplicationTest.php` | Naikkan kebijakan password di `Password::defaults()` |

---

## 7. Keterbatasan pengujian

1. **Tidak ada laporan coverage.** Ekstensi `xdebug`/`pcov` tidak terpasang di mesin ini, jadi angka cakupan baris belum bisa dilaporkan. Workflow CI repo sudah memasang `coverage: xdebug` sehingga bisa diaktifkan lewat `php vendor/bin/pest --coverage`.
2. **Database test adalah SQLite in-memory, bukan MySQL.** Perbedaan perilaku (enum, `SET FOREIGN_KEY_CHECKS=0` di seeder, kolom `longText`) tidak terdeteksi — lihat temuan #7.
3. **Mesin pengembang tidak punya ekstensi GD** sehingga gambar uji dibuat manual dari data base64; ukuran/dimensi gambar tidak divariasikan.
4. **Frontend React/Inertia tidak diuji.** Belum ada Vitest/Playwright; seluruh pengujian berhenti di lapisan HTTP + props Inertia. Beberapa nama komponen Inertia bahkan belum diperiksa karena berkasnya belum ada (temuan #6).
5. **AI engine selalu di-fake.** Akurasi model dan kontrak nyata `/predict` (nama field, format respons, batas ukuran) tidak diverifikasi; hanya kontrak yang diasumsikan kode yang diuji.
6. **Integrasi eksternal lain belum diuji:** login Google (`Socialite`), two-factor challenge, reset password lewat email nyata.
7. **Test tidak memakai server web nyata.** Middleware global, CSRF, cookie terenkripsi, dan perilaku session driver produksi tidak diuji.
8. **Rate limiter diuji dengan cache `array`**, bukan Redis/database seperti di produksi.
9. **Data berkas (`Storage`) selalu di-fake**, sehingga izin folder, symlink `public/storage`, dan kuota disk tidak teruji.
10. **Skenario beban/paralel belum ada.** Dua pakar memverifikasi satu observasi secara bersamaan belum diuji (race condition).

---

## 8. Rencana peningkatan kualitas

| Prioritas | Perbaikan | Ukuran keberhasilan |
|---|---|---|
| P1 | Tutup celah `is_active` (middleware + pemutusan sesi) dan ubah test karakterisasi menjadi test penolakan | Akun nonaktif tidak bisa login; test merah bila celah kembali terbuka |
| P2 | Buat halaman Inertia yang hilang lalu aktifkan `inertia.testing.ensure_pages_exist = true` | `php artisan test` gagal bila ada komponen Inertia yang salah nama |
| P3 | Pindahkan database test ke MySQL 8 di CI (service container) + tambah migrasi status `draft` | Perilaku test identik dengan produksi |
| P4 | Perbaiki `dd()` di jalur `catch` menjadi log bersih + test jalur gagal | Tidak ada lagi response mati; jalur error tercakup test |
| P5 | Aktifkan laporan coverage di CI dengan ambang minimum 70% untuk `app/Services` dan `app/Http/Controllers` | Coverage terpantau setiap PR |
| P6 | Tambah test untuk 2FA, login Google (Socialite fake), reset password, dan laporan admin | Modul penting lain punya jaring pengaman |
| P7 | Tambah pengujian frontend (Vitest untuk komponen kritis, Playwright untuk alur unggah observasi) | Regresi tampilan/alur terdeteksi otomatis |
| P8 | Jalankan `vendor/bin/pint --test` dan `pest` otomatis pada setiap PR ke `main`, termasuk cabang `tugas-*` | Gaya kode dan test konsisten, tidak bergantung disiplin manual |
| P9 | Bersihkan higienitas repo: hapus `public/hot`, tambahkan berkas yang tidak perlu ke `.gitignore` | Tidak ada berkas artefak mesin yang ter-commit |
| P10 | Ganti data uji manual menjadi factory + seeder khusus test (`RoleSeeder`) sehingga semua test dapat dijalankan dari nol | Reproducible di mesin anggota lain |

---

## 9. Langkah reproduksi (untuk pemeriksaan dosen)

```bash
# 1. Ambil kode
git clone https://github.com/farisajmi12/BioNusantara-appV2.git
cd BioNusantara-appV2
git checkout tugas-sesi12-automated-testing

# 2. Siapkan dependensi
composer install
copy .env.example .env      # Windows: copy  |  Linux/macOS: cp
php artisan key:generate

# 3. Jalankan seluruh test otomatis
php vendor/bin/pest

# 4. Menjalankan hanya fitur tertentu, contoh otorisasi peran
php vendor/bin/pest tests/Feature/Authorization tests/Unit/Authorization

# 5. Menjalankan test yang mendokumentasikan temuan keamanan akun nonaktif
php vendor/bin/pest --filter="dinonaktifkan admin"
```

---

## 10. Tambahan: pengujian browser (E2E) dengan Playwright

Tugas ini juga menyebut Playwright, jadi ditambahkan lapisan pengujian **browser** pada cabang
`feat/e2e-playwright`. Suite ini terpisah dari Pest: Playwright membuka Chromium sungguhan,
mengisi formulir, dan memeriksa halaman yang benar-benar dilihat pengguna.

**Catatan istilah:** PHPUnit adalah mesin pengujian PHP yang sudah dipakai (Pest 3 berjalan di
atas PHPUnit 11, dikonfigurasi lewat `phpunit.xml`), sedangkan Playwright menguji lapisan browser.
Situs resmi keduanya: `phpunit.de` dan `playwright.dev` (`phpunit.com` sendiri hanya halaman parkir
domain, dan `playwright.com` mengalihkan ke `playwright.dev`).

| Berkas spec | Jumlah test | Cakupan |
|---|---|---|
| `e2e/tests/beranda.spec.ts` | 2 | Beranda publik, halaman jelajah (tab peta dan galeri) |
| `e2e/tests/autentikasi.spec.ts` | 4 | Form login, password salah, login user, login admin |
| `e2e/tests/otorisasi.spec.ts` | 6 | Tamu, user, pakar, admin pada `/admin/users` dan `/expert/verifikasi` |
| `e2e/tests/observasi.spec.ts` | 3 | Form observasi, pencegahan kirim tanpa lokasi, akses tamu |
| `e2e/tests/pengajuan-pakar.spec.ts` | 2 | Form pengajuan pakar dan validasi bio |
| **Total** | **17 test** | Chromium, 28 detik |

Cara menjalankan:

```bash
npm run e2e:prepare   # siapkan database SQLite khusus E2E + seeder E2ESeeder
npm run build         # bangun aset produksi (Playwright menguji aset nyata)
npm run e2e           # jalankan 17 test browser
npm run e2e:report    # buka laporan HTML
```

Peralatan E2E yang ditambahkan: `.env.e2e`, `database/seeders/E2ESeeder.php`,
`playwright.config.ts`, dan workflow CI `.github/workflows/browser-tests.yml`.

### Temuan baru dari lapisan browser

Menjalankan Playwright menuntut aset produksi, sehingga berkas `public/hot` (penanda Vite dev
server yang ternyata ter-commit) harus dihapus. Setelah dihapus, **tiga halaman rusak terbongkar**:

| Halaman | Penyebab | Status |
|---|---|---|
| `/user/observasi` (daftar observasi pengguna) | controller merender komponen `user/observasi` yang berkasnya tidak ada, sehingga Vite melempar `ViewException: Unable to locate file in Vite manifest` | **HTTP 500**, dikunci di `tests/Feature/Observation/MissingPageComponentTest.php` |
| `/user/observasi/{id}` (detail observasi) | komponen `User/Observation/Show` tidak ada | **HTTP 500** |
| `/expert/statistik` | komponen `expert/statistics/index` tidak ada | **HTTP 500** |

Sebelum `public/hot` dihapus, Vite berjalan dalam mode dev sehingga pencarian berkas di manifest
tidak dilakukan dan kerusakan ini tersembunyi dari pengujian HTTP.
