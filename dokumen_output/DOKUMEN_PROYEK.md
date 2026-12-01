# DOKUMEN PROYEK: BIONUSANTARA
**Platform Citizen Science Biodiversitas Indonesia**  
**Basis Teknologi:** Laravel 12.0 + Inertia.js 2.0 + React 19.2 + TypeScript + Python AI Engine  

---

## 1. Identitas Proyek dan Anggota Kelompok

### 1.1 Identitas Umum Proyek
- **Nama Proyek:** BioNusantara (tercatat pada antarmuka publik `resources/js/pages/welcome.tsx:490-510`, controller `app/Http/Controllers/ExploreController.php:32`, dan seeder utama `database/seeders/BioNusantaraSeeder.php:13`; nama paket bawaan pada `composer.json:3` adalah `laravel/react-starter-kit`).
- **Deskripsi Singkat:** BioNusantara adalah aplikasi web berbasis *citizen science* yang memfasilitasi pendokumentasian, pemetaan spasial, dan identifikasi keanekaragaman hayati (flora dan fauna endemik Indonesia). Sistem memadukan partisipasi publik warga dengan inferensi kecerdasan buatan (*AI Engine*) serta verifikasi taksonomi berjenjang oleh kurator/pakar independen.
- **Mata Kuliah:** [PERLU DIISI MANUAL]
- **Dosen Pengampu:** [PERLU DIISI MANUAL]
- **Tahun Akademik / Semester:** [PERLU DIISI MANUAL]
- **Repository Git:** `https://github.com/farisajmi12/BioNusantara-appV2.git` (terbukti dari output `git remote -v`).

### 1.2 Anggota Kelompok
Daftar kontributor yang tercatat pada riwayat komit Git (`git shortlog -sn --all`) adalah sebagai berikut. Rincian data identitas mahasiswa (NIM) dan pembagian peran tim resmi tetap wajib diverifikasi dan dilengkapi secara manual:

| No | Nama Kontributor (Git Log) | Nama Lengkap Mahasiswa | NIM | Peran / Tanggung Jawab dalam Proyek |
|:--:|---|---|---|---|
| 1 | Muhammad Faris Ajmi | Muhammad Faris Ajmi | [PERLU DIISI MANUAL] | Full-stack Developer & AI Integrator (asumsi) |
| 2 | - | [PERLU DIISI MANUAL] | [PERLU DIISI MANUAL] | [PERLU DIISI MANUAL] |
| 3 | - | [PERLU DIISI MANUAL] | [PERLU DIISI MANUAL] | [PERLU DIISI MANUAL] |
| 4 | - | [PERLU DIISI MANUAL] | [PERLU DIISI MANUAL] | [PERLU DIISI MANUAL] |

---

## 2. Latar Belakang Masalah

Indonesia merupakan salah satu negara megabiodiversitas terbesar di dunia dengan tingkat endemisitas flora dan fauna yang sangat tinggi. Namun, upaya pendokumentasian dan pemantauan spesies di lapangan menghadapi tantangan besar karena keterbatasan jumlah tenaga ahli taksonomi serta luasnya wilayah geografis kepulauan Indonesia. Sebagian besar temuan satwa liar oleh masyarakat di alam terbuka hanya berakhir sebagai dokumentasi pribadi tanpa terdata secara ilmiah atau terpetakan dalam repositori keanekaragaman hayati nasional `(asumsi)`.

Di sisi lain, masyarakat umum (*citizen scientists*) yang memiliki minat terhadap konservasi alam kerap mengalami kendala dalam mengidentifikasi spesies temuan mereka secara akurat. Ketiadaan akses langsung ke pustaka referensi taksonomi baku dan tidak adanya platform yang menjembatani warga awam dengan peneliti/pakar menyebabkan banyak data lapangan tercecer, tidak terverifikasi, atau salah teridentifikasi `(asumsi)`.

BioNusantara dikembangkan untuk memecahkan kesenjangan tersebut. Melalui pendekatan *citizen science*, platform ini menyediakan media bagi masyarakat untuk mengunggah foto observasi lapangan beserta koordinat geografis (geotagging) secara terstruktur. Kehadiran modul kecerdasan buatan (*AI Engine*) memberikan bantuan awal berupa prediksi otomatis nama spesies, yang selanjutnya diuji secara ilmiah melalui antrean telaah oleh pakar biodiversitas sebelum data tersebut dipublikasikan secara terbuka untuk keperluan edukasi dan riset konservasi.

---

## 3. Tujuan Pengembangan Aplikasi

### 3.1 Tujuan Umum
Mengembangkan platform sistem informasi *citizen science* biodiversitas Indonesia berbasis web yang terintegrasi, andal, dan transparan guna mendukung pendokumentasian, kurasi ilmiah, dan keterbukaan data keanekaragaman hayati nusantara.

### 3.2 Tujuan Khusus
1. **Digitalisasi Observasi Lapangan:** Memfasilitasi pengguna dalam mencatat data observasi flora dan fauna lengkap dengan koordinat spasial (peta interaktif & ekstraksi EXIF GPS foto), tanggal temuan, habitat, dan status draf.
2. **Asistensi Klasifikasi Berbasis AI:** Mengintegrasikan layanan inferensi *Deep Learning* (*Python AI Engine*) untuk mendeteksi dan memprediksi nama spesies satwa/tumbuhan secara instan dari citra foto yang diunggah.
3. **Validasi Ilmiah Berjenjang:** Menyediakan subsistem kerja khusus bagi pakar biodiversitas (*Expert*) untuk menelaah, mengoreksi rujukan taksonomi ilmiah, serta menyetujui (*verify*) atau menolak (*reject*) temuan warga.
4. **Keterbukaan Informasi Publik:** Menyajikan katalog spesies terverifikasi dan visualisasi sebaran temuan berbasis peta geografis Leaflet yang dapat diakses bebas oleh masyarakat tanpa hambatan autentikasi.
5. **Akreditasi dan Kurasi Pakar:** Menyediakan mekanisme formal bagi akademisi atau praktisi untuk mengajukan permohonan peran pakar (*expert application*) dengan pengujian kredensial oleh administrator sistem.

---

## 4. Identifikasi Pengguna dan Role

### 4.1 Mekanisme Penentuan Role di Kode
Penentuan peran pengguna (*role-based access control*) diimplementasikan melalui arsitektur basis data relasional dan lapisan middleware:
1. **Tabel Basis Data:** Didefinisikan pada tabel `roles` (`database/migrations/0000_00_00_000000_create_roles_table.php:14-20`) dan dirujuk oleh tabel `users` melalui kolom *foreign key* `role_id` (`database/migrations/0001_01_01_000000_create_users_table.php:19`).
2. **Nilai Default:** Pengguna baru yang mendaftar mandiri otomatis memperoleh `role_id = 3` (`default(3)` pada migrasi `users`).
3. **Middleware Otorisasi:** Kelas middleware `App\Http\Middleware\RoleCheck` (`app/Http/Middleware/RoleCheck.php:10-42`) didaftarkan dengan alias `'role'` pada `bootstrap/app.php:27-29`. Middleware ini memetakan string role ke ID:
   - `'admin'` $\rightarrow$ ID 1
   - `'expert'` $\rightarrow$ ID 2
   - `'user'` $\rightarrow$ ID 3
4. **Pengecekan Kepemilikan Data (Data Ownership):** Dilakukan pada tingkat controller menggunakan method pembantu privat seperti `isOwner(Observation $observation)` pada `app/Http/Controllers/User/ObservationController.php:247-250` untuk memastikan user hanya dapat memanipulasi observasi miliknya sendiri.

### 4.2 Matriks Peran Pengguna

| Role | Deskripsi Peran | Hak Akses Utama | Bukti di Kode Basis |
|---|---|---|---|
| **Administrator** (`role_id: 1`) | Pengelola operasional dan tata kelola platform tingkat tertinggi. | Mengelola data pengguna (aktifkan/nonaktifkan akun, reset password, ubah role, hapus user); meninjau dan memverifikasi pengajuan pakar (unduh sertifikat/kredensial, setujui/tolak permohonan); melihat metrik laporan dan statistik agregat sistem; mengelola master spesies. | `database/seeders/BioNusantaraSeeder.php:26`<br>`app/Http/Middleware/RoleCheck.php:27`<br>`routes/web.php:55-68`<br>`resources/js/components/app-sidebar.tsx:50-56` |
| **Pakar Biodiversitas / Expert** (`role_id: 2`) | Kurator taksonomi independen berkualifikasi ilmiah. | Meninjau antrean observasi status `pending`; menetapkan taksonomi spesies resmi (`species_id`); menyetujui observasi menjadi `verified` atau menolak menjadi `rejected` beserta catatan telaah; mengakses riwayat verifikasi personal; meninjau daftar referensi validasi spesies. | `database/seeders/BioNusantaraSeeder.php:27`<br>`app/Http/Middleware/RoleCheck.php:28`<br>`routes/web.php:71-81`<br>`app/Services/Expert/VerificationService.php:13-88`<br>`resources/js/components/app-sidebar.tsx:59-66` |
| **Citizen Scientist / User** (`role_id: 3`) | Pengguna terdaftar dari kalangan masyarakat umum atau pegiat alam. | Membuat observasi baru dengan foto dan koordinat GPS; memperoleh prediksi otomatis dari AI Engine; menyimpan observasi sebagai draf atau mengirimkannya; mengedit dan menghapus draf/pending miliknya; melihat rekap kontribusi terverifikasi; mengajukan diri menjadi pakar (*expert application*). | `database/seeders/BioNusantaraSeeder.php:28`<br>`app/Http/Middleware/RoleCheck.php:29`<br>`routes/web.php:84-97`<br>`app/Http/Controllers/User/ObservationController.php:16-251`<br>`resources/js/components/app-sidebar.tsx:68-75` |
| **Tamu / Publik (Guest)** (Unauthenticated) | Pengunjung umum yang belum masuk ke dalam akun. | Mengakses landing page; menelusuri peta interaktif sebaran observasi; melihat galeri spesies dan kartu observasi terverifikasi; melihat detail data temuan; mengakses form pendaftaran dan pengajuan calon pakar; login via kredensial atau Google OAuth. | `routes/web.php:27-42`<br>`app/Http/Controllers/WelcomeController.php:12-50`<br>`app/Http/Controllers/ExploreController.php:10-73`<br>`resources/js/pages/welcome.tsx`<br>`resources/js/pages/Jelajah.tsx` |

---

## 5. Kebutuhan Fungsional dan Nonfungsional

### 5.1 Kebutuhan Fungsional (Functional Requirements)

| ID | Deskripsi Kebutuhan Fungsional | Role Terkait | Bukti di Kode / Sumber | Status |
|---|---|---|---|:---:|
| **KF-01** | Pengunjung dapat melihat halaman beranda dengan data statistik total observasi, spesies, satwa unggulan, dan kontributor aktif. | Publik / Tamu | `routes/web.php:37`, `WelcomeController::index`, `resources/js/pages/welcome.tsx` | **Selesai** |
| **KF-02** | Pengunjung dapat menjelajahi peta sebaran observasi satwa dan galeri kartu spesies terverifikasi secara interaktif. | Publik / Tamu | `routes/web.php:39`, `ExploreController::index`, `resources/js/pages/Jelajah.tsx` | **Selesai** |
| **KF-03** | Pengunjung dapat melihat detail observasi individual beserta foto, tanggal, penemu, dan titik peta koordinat. | Publik / Tamu | `routes/web.php:40`, `ExploreController::show`, `resources/js/pages/detailSpesies.tsx` | **Selesai** |
| **KF-04** | Pengguna dapat mendaftarkan akun baru dengan nama, email, dan kata sandi yang divalidasi. | Publik / Tamu | `config/fortify.php:147`, `CreateNewUser.php:20-32`, `resources/js/pages/auth/register.tsx` | **Selesai** |
| **KF-05** | Pengguna dapat masuk (*login*) dan keluar (*logout*) menggunakan kredensial email dan password. | Publik / Terdaftar | `app/Providers/FortifyServiceProvider.php:50`, `resources/js/pages/auth/login.tsx` | **Selesai** |
| **KF-06** | Pengguna dapat masuk secara instan menggunakan integrasi akun Google (*Single Sign-On*). | Publik / Tamu | `routes/web.php:33-34`, `SocialAuthController.php:16-67` | **Selesai** |
| **KF-07** | Pengguna wajib melakukan verifikasi alamat email sebelum dapat mengakses seluruh area privat platform. | Semua Pengguna | `app/Models/User.php:13`, `routes/web.php:50` (middleware `verified`), `auth/verify-email.tsx` | **Selesai** |
| **KF-08** | Pengguna dapat mengajukan pemulihan dan reset kata sandi melalui tautan token email. | Publik / Terdaftar | `FortifyServiceProvider.php:56-63`, `ResetUserPassword.php`, `auth/forgot-password.tsx` | **Selesai** |
| **KF-09** | Pengguna dapat mengaktifkan dan mengonfigurasi autentikasi dua faktor (*2FA OTP / QR Code*). | Semua Pengguna | `routes/settings.php:26-27`, `TwoFactorAuthenticationController.php:28-36`, `settings/two-factor.tsx` | **Selesai** |
| **KF-10** | Pengguna dapat melihat dashboard personal sesuai peran masing-masing (Admin, Expert, User). | Admin, Expert, User | `routes/web.php:52`, `DashboardController::index`, `admin/dashboard.tsx`, `expert/dashboard.tsx`, `user/dashboard.tsx` | **Selesai** |
| **KF-11** | Citizen Scientist dapat membuat observasi baru dengan mengunggah foto, menentukan koordinat (peta/EXIF), memilih kategori satwa, dan mengisi catatan. | Citizen Scientist | `routes/web.php:88,90`, `ObservationController::create,store`, `user/observasi/buat.tsx` | **Selesai** |
| **KF-12** | Sistem otomatis memanggil layanan AI Engine eksternal saat observasi dikirim guna memprediksi spesies. | Sistem / Citizen Scientist | `ObservationController.php:79-107` (HTTP POST ke `http://127.0.0.1:5000/predict`) | **Selesai** |
| **KF-13** | Citizen Scientist dapat menyimpan draf observasi tanpa memicu inferensi AI untuk diselesaikan nanti. | Citizen Scientist | `ObservationController.php:78,108-112`, `ObservationService.php:17-42` | **Selesai** |
| **KF-14** | Citizen Scientist dapat melihat riwayat observasi status draf, pending, dan rejected. | Citizen Scientist | `routes/web.php:87`, `ObservationController::history`, `user/observasi/riwayat.tsx` | **Selesai** |
| **KF-15** | Citizen Scientist dapat melihat daftar observasi miliknya yang telah disetujui (kontribusi terverifikasi). | Citizen Scientist | `routes/web.php:86`, `ObservationController::contributions`, `user/kontribusi.tsx` | **Selesai** |
| **KF-16** | Citizen Scientist dapat mengedit dan memperbarui observasi miliknya selama berstatus draf atau pending. | Citizen Scientist | `routes/web.php:94-95`, `ObservationController::edit,update`, `user/observasi/edit.tsx` | **Selesai** |
| **KF-17** | Citizen Scientist dapat menghapus observasi miliknya beserta file foto fisik terkait. | Citizen Scientist | `routes/web.php:96`, `ObservationController::destroy`, `ObservationService::delete` | **Selesai** |
| **KF-18** | Pengguna atau tamu dapat mengajukan permohonan menjadi pakar dengan mengunggah sertifikat/kredensial PDF. | Tamu / Citizen Scientist | `routes/web.php:27-30`, `ExpertApplicationController.php:22-132`, `expert-application/create.tsx` | **Selesai** |
| **KF-19** | Pakar dapat melihat antrean observasi berstatus pending yang membutuhkan penelaahan ilmiah. | Pakar Biodiversitas | `routes/web.php:73`, `Expert/VerificationController::index`, `expert/verifikasi/index.tsx` | **Selesai** |
| **KF-20** | Pakar dapat menetapkan taksonomi spesies dan menyetujui (verified) atau menolak (rejected) observasi. | Pakar Biodiversitas | `routes/web.php:74`, `Expert/VerificationController::store`, `VerificationService::processVerification` | **Selesai** |
| **KF-21** | Pakar dapat meninjau riwayat observasi yang telah ditelaah beserta catatan verifikasinya. | Pakar Biodiversitas | `routes/web.php:75`, `HistoryController::index`, `HistoryService.php:12-22`, `expert/riwayat/index.tsx` | **Selesai** |
| **KF-22** | Pakar dapat melihat daftar katalog spesies rujukan taksonomi baku. | Pakar Biodiversitas | `routes/web.php:76`, `ValidationController::index`, `expert/validasi/index.tsx` | **Selesai** |
| **KF-23** | Pakar dapat melihat ringkasan statistik kinerja evaluasi dan distribusi taksonomi. | Pakar Biodiversitas | `routes/web.php:78` (closure inline), `StatisticsController.php` (ada controller tapi bypass), folder fisik typo `expert/stastistik/` | **Sebagian** |
| **KF-24** | Administrator dapat mengelola akun pengguna: pencarian, filter, aktif/nonaktif akun, ubah role, reset password, dan hapus user. | Administrator | `routes/web.php:56-60`, `Admin/UserController.php:22-87`, `Admin/UserService.php`, `admin/users/index.tsx` | **Selesai** |
| **KF-25** | Administrator dapat melihat daftar master taksonomi spesies. | Administrator | `routes/web.php:61`, `Admin/SpeciesController::index`, `admin/spesies/index.tsx` | **Selesai** |
| **KF-26** | Administrator dapat menambah dan menghapus data master taksonomi spesies. | Administrator | `Admin/SpeciesController.php:30-48` (method store & destroy ada di controller, namun tidak terdaftar rutenya di `routes/web.php`) | **Sebagian** |
| **KF-27** | Administrator dapat meninjau berkas kredensial calon pakar dan menyetujui (promosi role ke pakar) atau menolak pengajuan. | Administrator | `routes/web.php:62-64`, `Admin/VerificationController.php:16-50`, `Admin/VerificationService.php`, `admin/verifikasi/index.tsx` | **Selesai** |
| **KF-28** | Administrator dapat melihat laporan statistik agregat pertumbuhan pengguna dan data observasi. | Administrator | `routes/web.php:67`, `Admin/ReportController::index`, `Admin/ReportService.php`, `admin/reports/index.tsx` | **Selesai** |
| **KF-29** | Pengguna dapat mengirim komentar pada observasi yang telah diverifikasi pakar (termasuk balasan satu tingkat). | Citizen Scientist, Pakar, Admin | Berkas migrasi draf `database/migrations/2026_11_05_000001_create_comments_table.php` ada; Model, Controller, Route, dan UI belum ada di kode utama. | **Belum**<br>*(informasi pemilik proyek)* |
| **KF-30** | Pemilik komentar dapat mengedit dan menghapus komentarnya sendiri secara aman. | Citizen Scientist, Pakar | Belum ada Model, Controller, Route, atau UI di kode utama. | **Belum**<br>*(informasi pemilik proyek)* |
| **KF-31** | Pengguna lain dapat melaporkan komentar yang tidak pantas ke sistem peninjauan. | Citizen Scientist, Pakar | Berkas migrasi draf `database/migrations/2026_11_05_000002_create_comment_reports_table.php` ada; Model, Controller, Route, dan UI belum ada. | **Belum**<br>*(informasi pemilik proyek)* |
| **KF-32** | Sistem secara otomatis memoderasi teks komentar dari tautan luar, judi online, kata kasar, kontak, dan spam. | Sistem | Berkas migrasi draf `database/migrations/2026_11_05_000003_create_moderation_terms_table.php` & `...000004_create_moderation_events_table.php` ada; Service pipeline moderasi belum dibuat. | **Belum**<br>*(informasi pemilik proyek)* |
| **KF-33** | Sistem atau admin dapat membatasi interaksi pengguna (mute/ban) akibat pelanggaran berulang. | Sistem / Administrator | Berkas migrasi draf `database/migrations/2026_11_05_000005_create_user_comment_restrictions_table.php` ada; Logika controller belum ada. | **Belum**<br>*(informasi pemilik proyek)* |
| **KF-34** | Administrator dapat meninjau antrean komentar berstatus pending review dan mengelola kamus istilah terlarang. | Administrator | Belum ada Controller, Route, atau UI di kode utama. | **Belum**<br>*(informasi pemilik proyek)* |
| **KF-35** | Sistem mencatat transaksi poin idempoten (+10 saat observasi verified, -10 saat verifikasi dibatalkan). | Sistem | Berkas migrasi draf `database/migrations/2026_11_05_000006_create_point_rules_table.php` & `...000007_create_point_transactions_table.php` ada; Event listener belum terpasang di `VerificationService`. | **Belum**<br>*(informasi pemilik proyek)* |
| **KF-36** | Pengguna dan publik dapat melihat halaman papan peringkat (Leaderboard) periode semua waktu dan bulanan. | Semua Pengguna / Publik | Berkas migrasi draf `database/migrations/2026_11_05_000008_create_user_point_summaries_table.php` ada; Controller, Route, dan UI Leaderboard belum ada. | **Belum**<br>*(informasi pemilik proyek)* |
| **KF-37** | Pengguna dapat mengatur privasi visibilitas profilnya di papan peringkat. | Citizen Scientist | Belum ada Controller, Route, atau UI di kode utama. | **Belum**<br>*(informasi pemilik proyek)* |
| **KF-38** | Administrator memiliki panel khusus untuk memantau ringkasan poin dan reputasi pengguna. | Administrator | Belum ada Controller, Route, atau UI di kode utama. | **Belum**<br>*(informasi pemilik proyek)* |

---

### 5.2 Kebutuhan Nonfungsional (Non-Functional Requirements)

| ID | Parameter Kebutuhan | Deskripsi Bukti Teknis di Kode Basis |
|---|---|---|
| **KNF-01** | **Keamanan: Hashing Kata Sandi** | Seluruh kata sandi dienkripsi menggunakan algoritma Bcrypt (12 rounds) melalui mekanisme bawaan Laravel Fortify dan cast `'password' => 'hashed'` pada model `User` (`app/Models/User.php:65`, `config/database.php:16`). |
| **KNF-02** | **Keamanan: Proteksi CSRF** | Proteksi serangan *Cross-Site Request Forgery* diterapkan secara otomatis pada seluruh request mutasi (POST, PUT, PATCH, DELETE) melalui token sesi peramban dan middleware web Laravel (`bootstrap/app.php:20-25`). |
| **KNF-03** | **Keamanan: Pembatasan Laju (Rate Limiting)** | Endpoint kritis dilindungi pembatas laju: form pengajuan pakar dibatasi 5 request/menit (`routes/web.php:29`), pembaruan password dibatasi 6 request/menit (`routes/settings.php:21`), dan login/2FA dibatasi 5 request/menit (`app/Providers/FortifyServiceProvider.php:81-89`). |
| **KNF-04** | **Keamanan: Enkripsi dan Flag Cookie Sesi** | Seluruh cookie sesi dienkripsi secara default (kecuali `appearance` dan `sidebar_state` pada `bootstrap/app.php:18`) dan diset dengan flag `HttpOnly = true` (`config/session.php:147`) serta `SameSite = 'lax'` (`config/session.php:171`). |
| **KNF-05** | **Keamanan: Mitigasi Injeksi SQL & Mass Assignment** | Kueri dibangun dengan parameter binding Eloquent ORM. Kolom yang dapat dimutasi dikontrol secara eksplisit melalui atribut `$fillable` pada setiap model (`app/Models/*.php`). |
| **KNF-06** | **Kinerja: Eager Loading (Pencegahan N+1 Query)** | Pengambilan entitas berelasi mengoptimalkan pemanggilan relasi foto, spesies, dan penemu menggunakan method `with(['photos', 'species', 'user'])` pada controller (`ExploreController.php:27,54`, `ObservationController.php:22,40,52`). |
| **KNF-07** | **Kinerja: Paginasi Data** | Modul manajemen pengguna oleh admin mengimplementasikan paginasi 10 baris per halaman untuk menjaga kecepatan muat memori server (`app/Services/Admin/UserService.php:22`, `UserController.php:55`). |
| **KNF-08** | **Integritas: Transaksi Basis Data Atomik** | Penulisan data kritis (observasi beserta file foto, mutasi status verifikasi) diikat dalam transaksi database `DB::transaction()` (`ObservationService.php:19-41`, `VerificationService.php:17-59`) guna mencegah inkonsistensi data parsial. |
| **KNF-09** | **Keandalan: Penanganan Kegagalan Layanan (Fail-Soft)** | Pemanggilan AI Engine eksternal dilengkapi mekanisme penanganan kegagalan (*graceful degradation*): jika server AI mati/timeout, proses simpan observasi tetap berjalan sukses dan sistem menandai hasil deteksi dengan status informatif (`ObservationController.php:104-107`). |
| **KNF-10** | **Usability & Aksesibilitas Spasial** | Antarmuka peta interaktif didukung pustaka Leaflet dan React-Leaflet yang responsif, dilengkapi otomasi pembacaan koordinat GPS dari metadata EXIF file foto menggunakan `exifr` (`resources/js/pages/user/observasi/buat.tsx:98-124`). |

---

## 6. Use Case Diagram

### 6.1 Diagram Use Case (Mermaid)

```mermaid
flowchart LR
    %% Aktor-Aktor Sistem
    subgraph Aktor["Daftar Aktor"]
        Guest["Pengunjung (Guest)"]
        User["Citizen Scientist (User)"]
        Expert["Pakar Biodiversitas (Expert)"]
        Admin["Administrator"]
        AISys["Layanan AI Engine"]
    end

    %% Subsistem Aplikasi
    subgraph System["Sistem BioNusantara"]
        %% Modul Publik & Eksplorasi
        UC01["Melihat Peta & Galeri Satwa"]
        UC02["Melihat Detail Observasi"]
        UC03["Mendaftar Akun / Login Google"]
        UC04["Mengajukan Jadi Pakar"]

        %% Modul Citizen Scientist
        UC05["Membuat Observasi Baru"]
        UC06["Menyimpan Draf Observasi"]
        UC07["Mengelola Riwayat & Draf"]
        UC08["Melihat Rekap Kontribusi"]
        UC09["Mengaktifkan 2FA & Edit Profil"]

        %% Modul AI
        UC10["Inferensi Prediksi Spesies AI"]

        %% Modul Pakar
        UC11["Menelaah Antrean Verifikasi"]
        UC12["Menetapkan Taksonomi & Keputusan"]
        UC13["Melihat Riwayat Validasi Ilmiah"]
        UC14["Melihat Rujukan Spesies"]

        %% Modul Admin
        UC15["Mengelola Pengguna (Role/Status)"]
        UC16["Memverifikasi Kredensial Pakar"]
        UC17["Melihat Laporan Agregat Platform"]
        UC18["Mengelola Master Data Spesies"]

        %% Modul Belum Selesai (Fitur Rencana)
        UC19["Mengirim & Membalas Komentar (belum selesai)"]
        UC20["Melaporkan Komentar Pelanggaran (belum selesai)"]
        UC21["Melihat Papan Peringkat / Leaderboard (belum selesai)"]
        UC22["Meninjau Moderasi & Istilah Terlarang (belum selesai)"]
    end

    %% Relasi Aktor ke Use Case
    Guest --> UC01
    Guest --> UC02
    Guest --> UC03
    Guest --> UC04

    User --> UC05
    User --> UC06
    User --> UC07
    User --> UC08
    User --> UC09
    User --> UC04
    User --> UC19
    User --> UC20
    User --> UC21

    Expert --> UC11
    Expert --> UC12
    Expert --> UC13
    Expert --> UC14
    Expert --> UC19
    Expert --> UC21

    Admin --> UC15
    Admin --> UC16
    Admin --> UC17
    Admin --> UC18
    Admin --> UC22

    %% Relasi Include / Extend
    UC05 -.->|<<include>>| UC10
    UC10 -.-> AISys
    UC12 -.->|<<include>>| UC11
```

### 6.2 Deskripsi Use Case

| Aktor | Use Case | Deskripsi Singkat | Rute / Controller Terkait |
|---|---|---|---|
| **Publik / Tamu** | Melihat Peta & Galeri Satwa | Mengakses peta spasial dan galeri observasi terverifikasi. | `GET /jelajah` (`ExploreController::index`) |
| **Publik / Tamu** | Melihat Detail Observasi | Membuka detail data temuan satwa, foto, dan titik lokasi peta. | `GET /detailSpesies/{id}` (`ExploreController::show`) |
| **Publik / Tamu** | Mendaftar / Login Akun | Melakukan registrasi mandiri, login email, atau SSO Google. | `POST /register`, `POST /login`, `GET /auth/google` |
| **Tamu / User** | Mengajukan Jadi Pakar | Mengisi biodata dan mengunggah dokumen kredensial PDF. | `POST /ajukan-pakar` (`ExpertApplicationController::store`) |
| **Citizen Scientist** | Membuat Observasi Baru | Mengunggah foto, menentukan koordinat, dan mengirim temuan. | `POST /user/observasi` (`ObservationController::store`) |
| **Sistem AI** | Inferensi Prediksi Spesies AI | Memproses citra foto dan mengembalikan dugaan nama ilmiah. | Microservice eksternal `:5000/predict` |
| **Citizen Scientist** | Menyimpan Draf Observasi | Menyimpan temuan ke database tanpa memicu panggilan AI. | `POST /user/observasi` (payload `status: draft`) |
| **Citizen Scientist** | Mengelola Riwayat & Draf | Meninjau riwayat observasi, mengedit draf/pending, atau menghapus. | `GET /user/observasi/riwayat`, `PUT/DELETE /user/observasi/{id}` |
| **Citizen Scientist** | Melihat Rekap Kontribusi | Memantau daftar temuan yang telah lolos verifikasi pakar. | `GET /user/kontribusi` (`ObservationController::contributions`) |
| **Pakar** | Menelaah Antrean Verifikasi | Membuka daftar temuan status pending beserta foto & tebakan AI. | `GET /expert/verifikasi` (`Expert\VerificationController::index`) |
| **Pakar** | Menetapkan Keputusan Verifikasi | Memilih taksonomi resmi dan menyetujui atau menolak temuan. | `POST /expert/verifikasi` (`Expert\VerificationService::processVerification`) |
| **Pakar** | Melihat Riwayat Telaah | Memeriksa riwayat verifikasi yang pernah dikerjakan pakar. | `GET /expert/riwayat` (`HistoryController::index`) |
| **Pakar** | Melihat Rujukan Spesies | Mengakses katalog taksonomi rujukan keanekaragaman hayati. | `GET /expert/validasi` (`ValidationController::index`) |
| **Administrator** | Mengelola Akun Pengguna | Mengubah peran, toggle aktif akun, reset password, dan hapus user. | `GET /admin/users`, `PATCH /admin/users/{user}/role`, dll. |
| **Administrator** | Memverifikasi Kredensial Pakar | Mengunduh berkas sertifikat dan menerima/menolak pelamar pakar. | `GET /admin/verifikasi-ahli`, `PATCH /admin/verifikasi-ahli/{app}` |
| **Administrator** | Melihat Laporan Agregat | Memantau statistik pertumbuhan dan sebaran data platform. | `GET /admin/laporan` (`ReportController::index`) |
| **Administrator** | Mengelola Master Spesies | Melihat dan mengelola katalog master spesies platform. | `GET /admin/spesies` (`SpeciesController::index`) |
| **Semua User** | Interaksi Komentar *(belum selesai)* | Berkomentar pada observasi verified dan membalas komentar. | Rencana rute belum ada (informasi pemilik proyek) |
| **Semua User** | Papan Peringkat *(belum selesai)* | Melihat peringkat kontribusi terverifikasi bulanan/all-time. | Rencana rute belum ada (informasi pemilik proyek) |

---

## 7. ERD dan Struktur Tabel Database

### 7.1 Entity Relationship Diagram (Mermaid)
Berikut adalah relasi antar-entitas yang **benar-benar ada** pada berkas migrasi aktif dan model Eloquent di kode basis utama:

```mermaid
erDiagram
    roles ||--o{ users : "has_many"
    users ||--o{ observations : "submits"
    species ||--o{ observations : "identifies"
    observations ||--o{ observation_photos : "contains"
    observations ||--o{ verifications : "reviewed_by"
    users ||--o{ verifications : "expert_reviews"
    users ||--o{ expert_applications : "applies"
    users ||--o{ sessions : "owns"

    roles {
        bigint id PK
        string name
        string display_name
        timestamp created_at
        timestamp updated_at
    }

    users {
        bigint id PK
        string name
        string email UK
        boolean is_active
        bigint role_id FK
        string google_id
        string auth_provider
        timestamp email_verified_at
        timestamp expert_verified_at
        string password
        text two_factor_secret
        text two_factor_recovery_codes
        timestamp two_factor_confirmed_at
        string remember_token
        timestamp created_at
        timestamp updated_at
    }

    species {
        bigint id PK
        string scientific_name UK
        string common_name
        string category
        text description
        string photo_url
        timestamp created_at
        timestamp updated_at
    }

    observations {
        bigint id PK
        bigint user_id FK
        bigint species_id FK
        string category
        string species_name_ai
        decimal latitude
        decimal longitude
        decimal ai_confidence
        string status
        text notes
        datetime observation_date
        bigint verified_by FK
        timestamp verified_at
        timestamp created_at
        timestamp updated_at
    }

    observation_photos {
        bigint id PK
        bigint observation_id FK
        string file_path
        boolean is_primary
        timestamp created_at
        timestamp updated_at
    }

    verifications {
        bigint id PK
        bigint observation_id FK
        bigint expert_id FK
        boolean is_valid
        text notes
        timestamp created_at
        timestamp updated_at
    }

    expert_applications {
        bigint id PK
        bigint user_id FK
        string full_name
        string email
        string institution
        string credential_path
        text bio
        string status
        text rejection_reason
        timestamp reviewed_at
        timestamp created_at
        timestamp updated_at
    }

    sessions {
        string id PK
        bigint user_id FK
        string ip_address
        text user_agent
        longtext payload
        int last_activity
    }
```

---

### 7.2 Struktur Tabel Basis Data

#### 1. Tabel: `roles`
*Sumber Migrasi: `database/migrations/0000_00_00_000000_create_roles_table.php`*

| Nama Kolom | Tipe Data | Panjang / Format | Null | Default | Key | Keterangan |
|---|---|---|:---:|---|:---:|---|
| `id` | BIGINT UNSIGNED | 20 | Tidak | Auto Increment | **PK** | Identifikator unik peran (1: admin, 2: expert, 3: user). |
| `name` | VARCHAR | 255 | Tidak | - | - | Nama teknis peran (`admin`, `expert`, `user`). |
| `display_name` | VARCHAR | 255 | Tidak | - | - | Nama tampilan peran untuk antarmuka pengguna. |
| `created_at` | TIMESTAMP | - | Ya | NULL | - | Waktu pembuatan baris peran. |
| `updated_at` | TIMESTAMP | - | Ya | NULL | - | Waktu modifikasi baris peran. |

#### 2. Tabel: `users`
*Sumber Migrasi: `0001_01_01_000000_create_users_table.php`, `2025_08_14_170933`, `2026_04_01_015447`, `2026_06_05_152050`*

| Nama Kolom | Tipe Data | Panjang / Format | Null | Default | Key | Keterangan |
|---|---|---|:---:|---|:---:|---|
| `id` | BIGINT UNSIGNED | 20 | Tidak | Auto Increment | **PK** | Identifikator unik pengguna. |
| `name` | VARCHAR | 255 | Tidak | - | - | Nama lengkap pengguna. |
| `email` | VARCHAR | 255 | Tidak | - | **UK** | Alamat email resmi pengguna (unik). |
| `is_active` | BOOLEAN / TINYINT | 1 | Tidak | 1 (true) | - | Status aktif akun (dapat ditoggle oleh admin). |
| `role_id` | BIGINT UNSIGNED | 20 | Tidak | 3 | **FK** | Referensi ke tabel `roles.id` (default: 3 / Citizen Scientist). |
| `google_id` | VARCHAR | 255 | Ya | NULL | - | ID unik subjek OAuth Google dari Socialite. |
| `auth_provider` | VARCHAR | 255 | Tidak | `'email'` | - | Penyedia autentikasi (`email` atau `google`). |
| `email_verified_at` | TIMESTAMP | - | Ya | NULL | - | Waktu verifikasi email via tautan aktivasi. |
| `expert_verified_at`| TIMESTAMP | - | Ya | NULL | - | Waktu saat pengguna dipromosikan menjadi pakar. |
| `password` | VARCHAR | 255 | Tidak | - | - | Hash kata sandi pengguna (Bcrypt). |
| `two_factor_secret` | TEXT | - | Ya | NULL | - | Kunci rahasia 2FA terenkripsi untuk TOTP. |
| `two_factor_recovery_codes` | TEXT | - | Ya | NULL | - | Kumpulan kode pemulihan darurat 2FA. |
| `two_factor_confirmed_at` | TIMESTAMP | - | Ya | NULL | - | Waktu konfirmasi aktivasi 2FA pengguna. |
| `remember_token` | VARCHAR | 100 | Ya | NULL | - | Token sesi "ingat saya" pada peramban. |
| `created_at` | TIMESTAMP | - | Ya | NULL | - | Waktu pendaftaran akun. |
| `updated_at` | TIMESTAMP | - | Ya | NULL | - | Waktu pembaruan profil akun. |

#### 3. Tabel: `species`
*Sumber Migrasi: `2026_02_27_064532_create_species_table.php`, `2026_04_10_122602`, `2026_06_13_140245`*

| Nama Kolom | Tipe Data | Panjang / Format | Null | Default | Key | Keterangan |
|---|---|---|:---:|---|:---:|---|
| `id` | BIGINT UNSIGNED | 20 | Tidak | Auto Increment | **PK** | Identifikator unik data spesies. |
| `scientific_name` | VARCHAR | 255 | Tidak | - | **UK** | Nama ilmiah taksonomi latin (unik). |
| `common_name` | VARCHAR | 255 | Ya | NULL | - | Nama lokal / nama umum spesies (bahasa Indonesia). |
| `category` | VARCHAR | 255 | Tidak | - | - | Golongan taksonomi (`mamalia`, `burung`, `reptil`, dll.). |
| `description` | TEXT | - | Ya | NULL | - | Deskripsi morfologi dan informasi habitat satwa. |
| `photo_url` | VARCHAR | 255 | Ya | NULL | - | Path berkas foto representasi spesies rujukan. |
| `created_at` | TIMESTAMP | - | Ya | NULL | - | Waktu pencatatan data spesies. |
| `updated_at` | TIMESTAMP | - | Ya | NULL | - | Waktu pembaruan data spesies. |

#### 4. Tabel: `observations`
*Sumber Migrasi: `2026_02_27_065201_create_observations_table.php`, `2026_04_16_074841`, `2026_04_17_153759`, `2026_04_20_031743`, `2026_04_22_033945`*

| Nama Kolom | Tipe Data | Panjang / Format | Null | Default | Key | Keterangan |
|---|---|---|:---:|---|:---:|---|
| `id` | BIGINT UNSIGNED | 20 | Tidak | Auto Increment | **PK** | Identifikator unik data observasi. |
| `user_id` | BIGINT UNSIGNED | 20 | Tidak | - | **FK** | Referensi ke `users.id` (pembuat temuan, cascade delete). |
| `species_id` | BIGINT UNSIGNED | 20 | Ya | NULL | **FK** | Referensi ke `species.id` (diisi saat diverifikasi pakar). |
| `category` | VARCHAR | 255 | Ya | NULL | - | Kategori observasi (`auto`, `mamalia`, `burung`, dll.). |
| `species_name_ai` | VARCHAR | 255 | Ya | NULL | - | Dugaan nama ilmiah hasil inferensi AI Engine. |
| `latitude` | DECIMAL | (10, 8) | Tidak | - | - | Titik lintang koordinat geografis penemuan. |
| `longitude` | DECIMAL | (11, 8) | Tidak | - | - | Titik bujur koordinat geografis penemuan. |
| `ai_confidence` | DECIMAL | (5, 2) | Ya | NULL | - | Persentase tingkat keyakinan model AI (opsional). |
| `status` | ENUM / VARCHAR | 255 | Tidak | `'pending'` | - | Status observasi: `pending`, `verified`, `rejected`, `draft`. |
| `notes` | TEXT | - | Ya | NULL | - | Catatan kondisi lapangan oleh pengamat. |
| `observation_date` | DATETIME | - | Ya | NULL | - | Waktu nyata saat satwa/tumbuhan ditemukan di alam. |
| `verified_by` | BIGINT UNSIGNED | 20 | Ya | NULL | **FK** | Referensi ke `users.id` pakar yang memvalidasi. |
| `verified_at` | TIMESTAMP | - | Ya | NULL | - | Waktu saat observasi disetujui/ditolak. |
| `created_at` | TIMESTAMP | - | Ya | NULL | - | Waktu record observasi diunggah ke sistem. |
| `updated_at` | TIMESTAMP | - | Ya | NULL | - | Waktu pembaruan record observasi. |

#### 5. Tabel: `observation_photos`
*Sumber Migrasi: `2026_02_27_065240_create_observation_photos_table.php`*

| Nama Kolom | Tipe Data | Panjang / Format | Null | Default | Key | Keterangan |
|---|---|---|:---:|---|:---:|---|
| `id` | BIGINT UNSIGNED | 20 | Tidak | Auto Increment | **PK** | Identifikator unik berkas foto observasi. |
| `observation_id` | BIGINT UNSIGNED | 20 | Tidak | - | **FK** | Referensi ke `observations.id` (cascade delete). |
| `file_path` | VARCHAR | 255 | Tidak | - | - | Path berkas citra di penyimpanan publik (`observations/*`). |
| `is_primary` | BOOLEAN / TINYINT | 1 | Tidak | 0 (false) | - | Penanda foto sampul utama jika observasi memiliki multi-foto. |
| `created_at` | TIMESTAMP | - | Ya | NULL | - | Waktu berkas foto diunggah. |
| `updated_at` | TIMESTAMP | - | Ya | NULL | - | Waktu pembaruan data foto. |

#### 6. Tabel: `verifications`
*Sumber Migrasi: `2026_02_27_065401_create_verifications_table.php`*

| Nama Kolom | Tipe Data | Panjang / Format | Null | Default | Key | Keterangan |
|---|---|---|:---:|---|:---:|---|
| `id` | BIGINT UNSIGNED | 20 | Tidak | Auto Increment | **PK** | Identifikator unik keputusan verifikasi. |
| `observation_id` | BIGINT UNSIGNED | 20 | Tidak | - | **FK** | Referensi ke `observations.id` (cascade delete). |
| `expert_id` | BIGINT UNSIGNED | 20 | Tidak | - | **FK** | Referensi ke `users.id` pakar penelaah. |
| `is_valid` | BOOLEAN / TINYINT | 1 | Tidak | - | - | Hasil telaah: `1` (disetujui) atau `0` (ditolak). |
| `notes` | TEXT | - | Ya | NULL | - | Catatan koreksi ilmiah atau alasan penolakan temuan. |
| `created_at` | TIMESTAMP | - | Ya | NULL | - | Waktu verifikasi dieksekusi oleh pakar. |
| `updated_at` | TIMESTAMP | - | Ya | NULL | - | Waktu modifikasi telaah verifikasi. |

#### 7. Tabel: `expert_applications`
*Sumber Migrasi: `2026_10_16_101145_add_expert_application_fields_to_verifications_table.php:10-24`*

| Nama Kolom | Tipe Data | Panjang / Format | Null | Default | Key | Keterangan |
|---|---|---|:---:|---|:---:|---|
| `id` | BIGINT UNSIGNED | 20 | Tidak | Auto Increment | **PK** | Identifikator unik formulir pengajuan pakar. |
| `user_id` | BIGINT UNSIGNED | 20 | Tidak | - | **FK** | Referensi ke `users.id` pemohon (cascade delete). |
| `full_name` | VARCHAR | 255 | Tidak | - | - | Nama lengkap beserta gelar akademik pemohon. |
| `email` | VARCHAR | 255 | Tidak | - | - | Alamat email korespondensi pemohon. |
| `institution` | VARCHAR | 255 | Tidak | - | - | Afiliasi lembaga penelitian, kampus, atau LSM pemohon. |
| `credential_path`| VARCHAR | 255 | Tidak | - | - | Path berkas sertifikat/CV PDF di penyimpanan privat. |
| `bio` | TEXT | - | Tidak | - | - | Pernyataan kepakaran dan portofolio riset pemohon. |
| `status` | ENUM / VARCHAR | 255 | Tidak | `'pending'` | - | Status kurasi: `pending`, `approved`, `rejected`. |
| `rejection_reason`| TEXT | - | Ya | NULL | - | Catatan penjelasan penolakan dari administrator. |
| `reviewed_at` | TIMESTAMP | - | Ya | NULL | - | Waktu saat permohonan diproses oleh administrator. |
| `created_at` | TIMESTAMP | - | Ya | NULL | - | Waktu pengajuan dikirimkan oleh pemohon. |
| `updated_at` | TIMESTAMP | - | Ya | NULL | - | Waktu pembaruan status pengajuan. |

#### 8. Tabel: `sessions`
*Sumber Migrasi: `0001_01_01_000000_create_users_table.php:33-40`*

| Nama Kolom | Tipe Data | Panjang / Format | Null | Default | Key | Keterangan |
|---|---|---|:---:|---|:---:|---|
| `id` | VARCHAR | 255 | Tidak | - | **PK** | ID unik string sesi peramban pengguna. |
| `user_id` | BIGINT UNSIGNED | 20 | Ya | NULL | **FK** | Referensi ke `users.id` (diindeks untuk tracking login). |
| `ip_address` | VARCHAR | 45 | Ya | NULL | - | Alamat IP jaringan pengguna. |
| `user_agent` | TEXT | - | Ya | NULL | - | Informasi identitas peramban dan sistem operasi. |
| `payload` | LONGTEXT | - | Tidak | - | - | Data terenkripsi status sesi pengguna. |
| `last_activity` | INT | 11 | Tidak | - | - | Timestamp epoch Unix aktivitas terakhir (diindeks). |

---

### 7.3 Skema Tabel Rencana (Komentar Galeri & Leaderboard)
> [!NOTE]
> Berkas DDL migrasi untuk tabel-tabel di bawah ini telah disiapkan pada folder migrasi (`database/migrations/2026_11_05_*.php`), namun **belum diimplementasikan ke dalam model Eloquent, controller, maupun antarmuka aplikasi**. Sesuai aturan, tabel-tabel ini dikategorikan sebagai **Rencana (Belum Selesai)** dan dipisahkan dari ERD utama:

1. `comments`: Direncanakan menyimpan komentar observasi, parent self-referencing FK (`parent_id`) untuk balasan 1 tingkat, visibilitas status, moderation flags JSON, dan softDeletes (`2026_11_05_000001_create_comments_table.php`).
2. `comment_reports`: Direncanakan mencatat pelaporan komentar oleh pengguna dengan batasan unik pelapor ganda (`2026_11_05_000002_create_comment_reports_table.php`).
3. `moderation_terms`: Direncanakan memuat kamus istilah terlarang (keyword, regex, domain) judol/spam (`2026_11_05_000003_create_moderation_terms_table.php`).
4. `moderation_events`: Direncanakan mencatat log audit moderasi otomatis (keputusan ALLOW/FLAG/BLOCK) (`2026_11_05_000004_create_moderation_events_table.php`).
5. `user_comment_restrictions`: Direncanakan menyimpan sanksi pembatasan interaksi pengguna (mute/ban) (`2026_11_05_000005_create_user_comment_restrictions_table.php`).
6. `point_rules`: Direncanakan menyimpan konfigurasi dinamis besaran poin kontribusi (`2026_11_05_000006_create_point_rules_table.php`).
7. `point_transactions`: Direncanakan menjadi buku besar (*ledger*) mutasi poin idempoten (`2026_11_05_000007_create_point_transactions_table.php`).
8. `user_point_summaries`: Direncanakan menjadi tabel agregat ringkasan poin dan visibilitas leaderboard (`2026_11_05_000008_create_user_point_summaries_table.php`).

---

### 7.4 Ringkasan Relasi Eloquent Antar-Model

| Model | Nama Method Relasi | Tipe Relasi Eloquent | Model Target | Keterangan Relasi Bisnis |
|---|---|---|---|---|
| `User` | `role()` | `belongsTo` | `Role` | Menghubungkan setiap pengguna ke satu tingkatan peran resmi (`role_id`). |
| `User` | `expertApplications()` | `hasMany` | `ExpertApplication` | Satu pengguna dapat memiliki riwayat pengajuan permohonan peran pakar. |
| `Role` | `users()` | `hasMany` | `User` | Satu peran (admin/expert/user) dapat dimiliki oleh banyak akun pengguna. |
| `Species` | `observations()` | `hasMany` | `Observation` | Satu taksonomi spesies dapat dirujuk oleh banyak temuan observasi warga. |
| `Observation` | `user()` | `belongsTo` | `User` | Setiap data observasi dimiliki oleh satu pengguna (*citizen scientist*). |
| `Observation` | `species()` | `belongsTo` | `Species` | Observasi merujuk ke satu spesies resmi setelah divalidasi pakar. |
| `Observation` | `photos()` | `hasMany` | `ObservationPhoto` | Satu observasi dapat memiliki satu atau lebih foto bukti temuan lapangan. |
| `Observation` | `verification()` | `hasOne` | `Verification` | Satu observasi memiliki satu rekam putusan validasi dari pakar penelaah. |
| `ObservationPhoto`| `observation()` | `belongsTo` | `Observation` | Menghubungkan berkas foto fisik ke rekaman induk observasinya. |
| `Verification` | `observation()` | `belongsTo` | `Observation` | Mengaitkan keputusan telaah ilmiah ke rekaman observasi target. |
| `Verification` | `expert()` | `belongsTo` | `User` (`expert_id`) | Mengaitkan keputusan verifikasi ke akun pakar yang bertanggung jawab. |
| `ExpertApplication`| `user()` | `belongsTo` | `User` | Menghubungkan formulir pengajuan calon pakar ke akun pengguna pemohon. |

---

## 8. Arsitektur Aplikasi

### 8.1 Pola Arsitektur dan Komponen Stack
Aplikasi dibangun di atas pola **Monolithic Modern Single-Page Application (SPA)** menggunakan **Inertia.js** sebagai jembatan protokol antara backend Laravel dan antarmuka React:

- **Pola Arsitektur:** MVC yang diperluas dengan **Service Layer** guna mengisolasi manipulasi data kompleks dan transaksi basis data dari Controller.
- **Backend Framework:** Laravel 12.0 berjalan pada runtime PHP ^8.2 (`composer.json:12,15`).
- **Autentikasi:** Laravel Fortify ^1.30 (otentikasi headless dengan email verification & 2FA) dipadukan dengan Laravel Socialite untuk Google OAuth (`composer.json:14,16`).
- **Frontend Engine:** React 19.2 + TypeScript + Vite 7.0 (`package.json:51,62,69,70`).
- **Styling & Peta:** Tailwind CSS v4 + Radix UI + Leaflet 1.9 + React-Leaflet 5.0 (`package.json:60,64,67`).
- **Layanan Inferensi AI:** Microservice Python (Flask/FastAPI) yang mengekspos endpoint inferensi citra satwa di port 5000 (`http://127.0.0.1:5000/predict`).

### 8.2 Diagram Arsitektur Alur Request-Response (Mermaid)

```mermaid
sequenceDiagram
    autonumber
    actor Client as Peramban Klien (React SPA)
    participant Route as HTTP Routing (routes/web.php)
    participant MW as Pipeline Middleware (Auth, Verified, RoleCheck)
    participant Ctrl as Lapisan Controller (HTTP Handler)
    participant Svc as Lapisan Service (Business Logic)
    participant AI as Python AI Engine (:5000)
    participant Model as Eloquent ORM (Models)
    participant DB as Basis Data (SQLite / MySQL)
    participant Inertia as Inertia Response Engine

    Client->>Route: HTTP Request (GET/POST/PUT/DELETE)
    Route->>MW: Evaluasi Header & Sesi Pengguna
    alt Autentikasi / Otorisasi Gagal
        MW-->>Client: 302 Redirect (/login atau /dashboard with error)
    else Otorisasi Lolos
        MW->>Ctrl: Teruskan ke Controller Target
        opt Membutuhkan Inferensi Citra AI
            Ctrl->>AI: POST /predict (Multipart Image)
            AI-->>Ctrl: Respons Prediksi Taksonomi Satwa
        end
        opt Membutuhkan Logika Transaksional Kompleks
            Ctrl->>Svc: Eksekusi Operasi Bisnis
            Svc->>Model: Panggil Query / Relasi
            Model->>DB: Eksekusi SQL Query
            DB-->>Model: Hasil Data Mentah
            Model-->>Svc: Objek Model Eloquent
            Svc-->>Ctrl: Objek Hasil Transaksi
        end
        Ctrl->>Inertia: Render Komponen React + Props JSON
        Inertia-->>Client: Payload Inertia Response (Virtual DOM Update)
    end
```

### 8.3 Struktur Folder Penting dan Fungsinya
```text
BioNusantara-app/
├── app/
│   ├── Actions/Fortify/       # Logika aksi registrasi user dan reset kata sandi
│   ├── Concerns/              # Trait validasi terpusat (Password, Profile)
│   ├── Http/
│   │   ├── Controllers/       # Pengendali request (Admin, Expert, User, Auth, Settings)
│   │   ├── Middleware/        # Filter request: RoleCheck, HandleInertiaRequests, Appearance
│   │   └── Requests/          # Objek validasi form request (TwoFactorAuthenticationRequest)
│   ├── Mail/                  # Kelas Mailable untuk notifikasi email pakar
│   ├── Models/                # Entitas data model Eloquent ORM
│   ├── Providers/             # Penyedia layanan sistem (FortifyServiceProvider, AppServiceProvider)
│   └── Services/              # Logika bisnis transaksional (Observation, Verification, User, Species)
├── bootstrap/app.php          # Konfigurasi perutean, alias middleware, dan exception handler
├── config/                    # Seluruh konfigurasi framework (auth, database, fortify, session, dll.)
├── database/
│   ├── migrations/            # Berkas DDL skema tabel basis data
│   └── seeders/               # Data master awal peran, pengguna uji, dan taksonomi spesies
├── resources/
│   ├── js/
│   │   ├── components/        # Komponen UI modular (sidebar, navbar, map, modal, chart)
│   │   ├── layouts/           # Template layout induk (AppLayout, AuthLayout, SettingsLayout)
│   │   ├── pages/             # Tampilan halaman React (Admin, Expert, User, Auth, Settings, Jelajah)
│   │   └── types/             # Deklarasi tipe TypeScript antarmuka data
│   └── views/app.blade.php    # Halaman pembungkus HTML root untuk mounting Inertia React
├── routes/
│   ├── web.php                # Definisi rute aplikasi web utama
│   └── settings.php           # Definisi rute pengaturan profil, sandi, dan 2FA
└── storage/app/public/        # Media penyimpanan lokal berkas foto observasi dan sertifikat pakar
```

### 8.4 Alur Autentikasi dan Otorisasi
1. **Autentikasi Standar (Fortify):** Menggunakan otentikasi berbasis session cookie stateful. Permintaan login divalidasi oleh Fortify dan dibatasi rate limit 5x/menit.
2. **Autentikasi Google SSO (Socialite):** Alur OAuth 2.0 mengalihkan pengguna ke Google consent screen (`/auth/google`) dan menangani pertukaran token pada callback (`/auth/google/callback`). Jika email belum terdaftar, akun baru dibuat otomatis dan diverifikasi instan (`markEmailAsVerified()`).
3. **Penegakan Email Terverifikasi:** Middleware `verified` aktif pada rute privat; akun yang belum terverifikasi dialihkan ke layar `auth/verify-email.tsx`.
4. **Otorisasi Berbasis Role:** Middleware `role:admin`, `role:expert`, atau `role:user` memeriksa kecocokan `Auth::user()->role_id` terhadap pemetaan peran. Jika peran tidak sesuai, sistem mengembalikan redirect ke `/dashboard` disertai pesan *flash alert* penolakan akses.
5. **Otorisasi Kepemilikan Sumber Daya:** Controller memeriksa apakah `observation->user_id === Auth::id()` sebelum mengizinkan aksi ubah atau hapus temuan.

---

## 9. Daftar Fitur yang Sudah dan Belum Selesai

### 9.1 Kriteria Penentuan Status
- **Selesai:** Rute (*route*), pengendali (*controller/service*), antarmuka (*view/React*), dan logika bisnis basis data telah terbukti ada, lengkap, dan terhubung secara utuh di dalam kode.
- **Sebagian:** Terdapat sebagian komponen di kode (misalnya method controller ada tetapi rutenya belum didaftarkan, folder halaman salah ketik sehingga error di runtime, atau view tanpa integrasi data).
- **Belum:** Tidak ditemukan implementasi nyata pada kode aplikasi utama (controller, route, dan view tidak ada), atau status ditetapkan berdasarkan informasi pemilik proyek.

### 9.2 Tabel Inventarisasi Fitur Lengkap

| No | Modul / Fitur | Role Terkait | Status | Bukti Nyata di Kode Basis | Catatan & Titik Integrasi |
|:--:|---|---|:---:|---|---|
| 1 | **Beranda & Statistik Agregat** | Publik / Tamu | **Selesai** | `routes/web.php:37`<br>`WelcomeController::index`<br>`resources/js/pages/welcome.tsx` | Menampilkan ringkasan total observasi, spesies, dan satwa unggulan berfoto. |
| 2 | **Peta Sebaran & Galeri Spesies Publik** | Publik / Tamu | **Selesai** | `routes/web.php:39`<br>`ExploreController::index`<br>`resources/js/pages/Jelajah.tsx` | Peta Leaflet dan galeri kartu satwa terhubung dinamis ke database observasi verified. |
| 3 | **Halaman Detail Observasi Publik** | Publik / Tamu | **Selesai** | `routes/web.php:40`<br>`ExploreController::show`<br>`resources/js/pages/detailSpesies.tsx` | Memuat foto, lokasi peta, dan pengamat. (Catatan teknis: rute belum memfilter status verified). |
| 4 | **Pengajuan Calon Pakar (Form & Store)** | Tamu / User | **Selesai** | `routes/web.php:27-30`<br>`ExpertApplicationController.php:22-132`<br>`expert-application/create.tsx` | Mengunggah dokumen kredensial PDF (maks 5MB) dan menyimpan ke tabel `expert_applications`. |
| 5 | **Autentikasi: Registrasi Akun Mandiri** | Publik / Tamu | **Selesai** | `config/fortify.php:147`<br>`CreateNewUser.php:20-32`<br>`resources/js/pages/auth/register.tsx` | Membuat user baru dengan role bawaan 3 (Citizen Scientist) dan hash kata sandi Bcrypt. |
| 6 | **Autentikasi: Login Kredensial Email** | Publik / Terdaftar | **Selesai** | `app/Providers/FortifyServiceProvider.php:50`<br>`resources/js/pages/auth/login.tsx` | Dilindungi rate limiter 5 percobaan/menit per kombinasi IP/email. |
| 7 | **Autentikasi: Login Google SSO** | Publik / Tamu | **Selesai** | `routes/web.php:33-34`<br>`SocialAuthController.php:16-67` | Integrasi Socialite driver Google; verifikasi email otomatis untuk akun Google. |
| 8 | **Autentikasi: Verifikasi Alamat Email** | User Login | **Selesai** | `app/Models/User.php:13`<br>`routes/web.php:50`<br>`auth/verify-email.tsx` | Mengunci seluruh rute privat sebelum email diverifikasi pengguna. |
| 9 | **Autentikasi: Lupa & Reset Kata Sandi** | Publik / Terdaftar | **Selesai** | `FortifyServiceProvider.php:56-63`<br>`ResetUserPassword.php`<br>`auth/forgot-password.tsx` | Mengirim tautan token reset sandi ke email pengguna. |
| 10 | **Pengaturan Akun & 2FA (Two-Factor)** | Semua User Login | **Selesai** | `routes/settings.php:26-27`<br>`TwoFactorAuthenticationController.php`<br>`settings/two-factor.tsx` | Mengaktifkan perlindungan OTP berbasis TOTP/QR Code via Fortify. |
| 11 | **Dashboard Terpersonalisasi Multi-Role** | Admin, Expert, User | **Selesai** | `routes/web.php:52`<br>`DashboardController::index`<br>`admin/dashboard.tsx`, `expert/dashboard.tsx`, `user/dashboard.tsx` | Menampilkan metrik terisolasi per peran (admin, pakar, citizen scientist). |
| 12 | **Pencatatan Observasi Baru Lapangan** | Citizen Scientist | **Selesai** | `routes/web.php:88,90`<br>`ObservationController::create,store`<br>`user/observasi/buat.tsx` | Unggah foto satwa, geotagging koordinat peta Leaflet, ekstraksi EXIF GPS otomatis. |
| 13 | **Asistensi Klasifikasi AI Engine** | Sistem / User | **Selesai** | `ObservationController.php:79-107`<br>`ObservationService.php:17-42` | Memanggil inferensi microservice AI `:5000/predict` saat observasi dikirimkan. |
| 14 | **Penyimpanan Draf Observasi** | Citizen Scientist | **Selesai** | `ObservationController.php:78,108-112`<br>`user/observasi/buat.tsx` | Menyimpan temuan dalam status draf tanpa memicu pemanggilan server AI. |
| 15 | **Riwayat Observasi Pengguna** | Citizen Scientist | **Selesai** | `routes/web.php:87`<br>`ObservationController::history`<br>`user/observasi/riwayat.tsx` | Memfilter dan menampilkan observasi berstatus draf, pending, dan rejected milik user. |
| 16 | **Daftar Kontribusi Terverifikasi User** | Citizen Scientist | **Selesai** | `routes/web.php:86`<br>`ObservationController::contributions`<br>`user/kontribusi.tsx` | Menampilkan daftar temuan observasi pengguna yang telah disahkan pakar. |
| 17 | **Pembaruan Observasi (Edit & Update)** | Citizen Scientist | **Selesai** | `routes/web.php:94-95`<br>`ObservationController::edit,update`<br>`user/observasi/edit.tsx` | Pengguna dapat mengoreksi foto, koordinat, dan data observasi selama status draf/pending. |
| 18 | **Penghapusan Observasi Pengguna** | Citizen Scientist | **Selesai** | `routes/web.php:96`<br>`ObservationController::destroy`<br>`ObservationService::delete` | Menghapus record observasi beserta berkas foto fisik dari disk penyimpanan. |
| 19 | **Antrean Telaah Verifikasi Pakar** | Pakar Biodiversitas | **Selesai** | `routes/web.php:73`<br>`Expert/VerificationController::index`<br>`expert/verifikasi/index.tsx` | Menampilkan antrean observasi pending yang membutuhkan pemeriksaan pakar. |
| 20 | **Eksekusi Validasi Taksonomi Pakar** | Pakar Biodiversitas | **Selesai** | `routes/web.php:74`<br>`Expert/VerificationController::store`<br>`VerificationService::processVerification` | Pakar menetapkan spesies dan menyetujui (`verified`) atau menolak (`rejected`) temuan. |
| 21 | **Riwayat Telaah Ilmiah Pakar** | Pakar Biodiversitas | **Selesai** | `routes/web.php:75`<br>`HistoryController::index`<br>`expert/riwayat/index.tsx` | Rekapitulasi historis observasi yang telah ditelaah oleh pakar terkait. |
| 22 | **Katalog Referensi Taksonomi Pakar** | Pakar Biodiversitas | **Selesai** | `routes/web.php:76`<br>`ValidationController::index`<br>`expert/validasi/index.tsx` | Daftar referensi spesies terstandarisasi untuk panduan identifikasi ilmiah. |
| 23 | **Manajemen Akun Pengguna oleh Admin** | Administrator | **Selesai** | `routes/web.php:56-60`<br>`Admin/UserController.php:22-87`<br>`admin/users/index.tsx` | Pencarian, filter role, toggle status aktif, reset password darurat, dan hapus user. |
| 24 | **Kurasi & Persetujuan Kredensial Pakar** | Administrator | **Selesai** | `routes/web.php:62-64`<br>`Admin/VerificationController.php`<br>`admin/verifikasi/index.tsx` | Mengunduh sertifikat PDF pelamar; persetujuan otomatis mempromosikan role user ke pakar. |
| 25 | **Laporan Metrik Eksekutif Admin** | Administrator | **Selesai** | `routes/web.php:67`<br>`Admin/ReportController::index`<br>`admin/reports/index.tsx` | Visualisasi statistik pengguna, spesies, dan sebaran observasi bulanan. |
| 26 | **Daftar Master Spesies oleh Admin** | Administrator | **Selesai** | `routes/web.php:61`<br>`Admin/SpeciesController::index`<br>`admin/spesies/index.tsx` | Menampilkan seluruh katalog spesies yang terdaftar di basis data master. |
| 27 | **Tambah dan Hapus Master Spesies** | Administrator | **Sebagian** | `Admin/SpeciesController.php:30-48`<br>(Method `store` & `destroy` ada di controller) | Rute HTTP POST & DELETE tidak didaftarkan pada `routes/web.php`, sehingga fitur tambah/hapus spesies tidak dapat diakses dari web. |
| 28 | **Statistik Kinerja Personal Pakar** | Pakar Biodiversitas | **Sebagian** | `routes/web.php:78` (closure inline)<br>`resources/js/pages/expert/stastistik/index.tsx` | Controller `StatisticsController.php` siap di backend namun di-bypass oleh closure rute; folder tampilan di disk mengalami salah ketik (*typo*) `stastistik`. |
| 29 | **Daftar Seluruh Observasi Pengguna** | Citizen Scientist | **Sebagian** | `routes/web.php:92` (`observations.index`)<br>`ObservationController::index:18` | Memanggil `Inertia::render('user/observasi')`, namun berkas komponen React tersebut tidak ada di disk (muncul error component not found). |
| 30 | **Detail Observasi Internal Pengguna** | Citizen Scientist | **Sebagian** | `routes/web.php:93` (`observations.show`)<br>`ObservationController::show:130` | Memanggil `Inertia::render('User/Observation/Show')`, namun berkas komponen tersebut tidak ditemukan di disk. |
| 31 | **Komentar pada Observasi Terverifikasi** | Citizen Scientist, Pakar, Admin | **Belum** | `database/migrations/2026_11_05_000001_create_comments_table.php` (migrasi draf ada di disk) | Tidak ditemukan di kode utama; status berdasarkan informasi pemilik proyek. Titik integrasi: `Observation::where('status', 'verified')`. |
| 32 | **Edit dan Hapus Komentar oleh Pemilik** | Citizen Scientist, Pakar | **Belum** | Tidak ditemukan di kode; status berdasarkan informasi pemilik proyek. | Memerlukan trait softDeletes dan otorisasi kepemilikan komentar (rencana). |
| 33 | **Pelaporan Komentar oleh Pengguna Lain** | Citizen Scientist, Pakar | **Belum** | `database/migrations/2026_11_05_000002_create_comment_reports_table.php` (migrasi draf ada di disk) | Tidak ditemukan di kode utama; status berdasarkan informasi pemilik proyek. |
| 34 | **Moderasi Otomatis (Filter Judol & Link)** | Sistem | **Belum** | `database/migrations/2026_11_05_000003_create_moderation_terms_table.php` & `...000004` (migrasi draf ada) | Tidak ditemukan di kode utama; status berdasarkan informasi pemilik proyek. Memerlukan service normalisasi leetspeak dan allowlist domain. |
| 35 | **Pembatasan Pengguna (Mute / Ban)** | Sistem / Admin | **Belum** | `database/migrations/2026_11_05_000005_create_user_comment_restrictions_table.php` (migrasi draf ada) | Tidak ditemukan di kode utama; status berdasarkan informasi pemilik proyek. |
| 36 | **Panel Admin Moderasi & Daftar Istilah** | Administrator | **Belum** | Tidak ditemukan di kode; status berdasarkan informasi pemilik proyek. | Memerlukan UI admin untuk meninjau komentar pending review dan CRUD kata terlarang. |
| 37 | **Poin Kontribusi & Pembalikan Verifikasi** | Sistem | **Belum** | `database/migrations/2026_11_05_000006_create_point_rules_table.php` & `...000007` (migrasi draf ada) | Tidak ditemukan di kode utama; status berdasarkan informasi pemilik proyek. Titik integrasi: event di `VerificationService::processVerification` & `updateVerification`. |
| 38 | **Halaman Papan Peringkat (Leaderboard)** | Semua User / Publik | **Belum** | `database/migrations/2026_11_05_000008_create_user_point_summaries_table.php` (migrasi draf ada) | Tidak ditemukan di kode utama; status berdasarkan informasi pemilik proyek. Memerlukan kueri agregasi poin dan tampilan podium top 3. |
| 39 | **Pengaturan Tampil / Sembunyi Leaderboard** | Citizen Scientist | **Belum** | Tidak ditemukan di kode; status berdasarkan informasi pemilik proyek. | Flag `leaderboard_visible` pada tabel ringkasan poin (rencana). |
| 40 | **Panel Admin Leaderboard & Audit Poin** | Administrator | **Belum** | Tidak ditemukan di kode; status berdasarkan informasi pemilik proyek. | Antarmuka administrasi mutasi poin pengguna (rencana). |

---

### 9.3 Rencana Penyelesaian Fitur yang Belum Selesai

Berdasarkan kesenjangan yang teridentifikasi, berikut adalah ringkasan pekerjaan teknis yang diperlukan untuk menuntaskan modul yang belum selesai:

#### A. Modul Komentar Galeri
1. **Pembuatan Eloquent Models:** Membuat model `Comment.php`, `CommentReport.php`, `ModerationTerm.php`, `ModerationEvent.php`, dan `UserCommentRestriction.php` yang merefleksikan skema migrasi draf yang telah tersedia.
2. **Pengembangan Pipeline Moderasi Teks:** Mengembangkan service `ContentModerationService.php` dengan alur: normalisasi karakter (hapus zero-width, petakan leetspeak), deteksi URL luar tidak resmi, pencocokan regex istilah judol/SARA, dan penentuan keputusan (`ALLOW`, `FLAG`, atau `BLOCK`) `(asumsi)`.
3. **Penyediaan API & Controller:** Mengembangkan `CommentController.php` dengan validasi bahwa observasi target wajib berstatus `verified` (`Observation::where('status', 'verified')->findOrFail($id)`).
4. **Integrasi Antarmuka Komponen:** Menambahkan seksi komentar berbalas (*threaded 1-level*) pada halaman `resources/js/pages/detailSpesies.tsx`.
5. **Panel Peninjauan Admin:** Membuat antarmuka admin untuk menyetujui komentar tertahan (`pending_review`) dan mengelola istilah terlarang di `app-sidebar.tsx`.

#### B. Modul Leaderboard & Gamifikasi
1. **Pembuatan Eloquent Models:** Membuat model `PointRule.php`, `PointTransaction.php`, dan `UserPointSummary.php`.
2. **Pengembangan Point Engine Service:** Mengembangkan `PointService.php` yang menjamin idempotensi transaksi melalui constraint kombinasi unik `(action_key, reference_type, reference_id)`.
3. **Integrasi Event pada Layanan Verifikasi:** Memasang event dispatcher pada `app/Services/Expert/VerificationService.php`:
   - Saat observasi disetujui (`status = 'verified'`): Berikan +10 poin kepada pengamat.
   - Saat status verifikasi direvisi/dibatalkan (`updateVerification` dari valid ke invalid): Berikan -10 poin sebagai pembalikan transaksi.
4. **Penyediaan Halaman & Rute Publik:** Mendaftarkan rute `GET /leaderboard`, mengembangkan `LeaderboardController.php`, dan membangun halaman antarmuka podium peringkat dengan tab filter (semua waktu dan bulanan).

---

### 9.4 Ringkasan Persentase Ketercapaian Fitur

Perhitungan persentase ketercapaian fungsional dihitung berdasarkan seluruh 40 baris rincian fitur pada tabel inventaris di atas:

$$\text{Total Fitur Terdaftar} = 40 \text{ fitur}$$
$$\text{Fitur Selesai (Fully Completed)} = 26 \text{ fitur}$$
$$\text{Fitur Sebagian (Partially Completed)} = 4 \text{ fitur}$$
$$\text{Fitur Belum Selesai (Unfinished / Planned)} = 10 \text{ fitur}$$

#### Perhitungan Persentase:
$$\text{Tingkat Selesai Penuh} = \frac{26}{40} \times 100\% = 65,00\%$$
$$\text{Tingkat Selesai + Parsial} = \frac{26 + (4 \times 0,5)}{40} \times 100\% = \frac{28}{40} \times 100\% = 70,00\%$$
$$\text{Tingkat Belum Selesai} = \frac{10}{40} \times 100\% = 25,00\%$$

---

### 9.5 Temuan Teknis (Technical Findings & Observations)

Catatan teknis berikut merupakan hasil pemeriksaan statis terhadap potensi risiko kualitas kode dan bug terpendam yang perlu diantisipasi oleh tim pengembang:

1. **Kebocoran Observasi Belum Terverifikasi pada Rute Detail Publik (`ExploreController::show`):**
   - *Lokasi:* `app/Http/Controllers/ExploreController.php:54`.
   - *Temuan:* Kueri detail observasi memanggil `Observation::with(['species', 'user', 'photos'])->findOrFail($id)` tanpa memeriksa klausul `where('status', 'verified')`.
   - *Dampak:* Pengunjung publik dapat melihat foto dan koordinat observasi yang masih berstatus `pending` atau `rejected` jika mengetahui ID observasinya. Komentar galeri nantinya tidak boleh sampai terbuka pada observasi yang belum terverifikasi.
2. **Kompabilitas SQL Dialect pada Agregasi Bulanan (`ReportService.php`):**
   - *Lokasi:* `app/Services/Admin/ReportService.php:29`.
   - *Temuan:* Menggunakan fungsi SQL mentah `DATE_FORMAT(created_at, '%M')` yang spesifik untuk database MySQL.
   - *Dampak:* Kueri ini akan mengalami error sintaks jika aplikasi dijalankan menggunakan driver default SQLite (`database.sqlite`) sebagaimana tertera di `.env.example`.
3. **Inkonsistensi Nilai ENUM Basis Data terhadap Status 'Draft':**
   - *Lokasi:* `database/migrations/2026_02_27_065201_create_observations_table.php:21` vs `app/Http/Controllers/User/ObservationController.php:70`.
   - *Temuan:* DDL migrasi awal menetapkan kolom status sebagai `enum('pending', 'verified', 'rejected')` tanpa menyertakan opsi `'draft'`. Sementara itu, controller mengizinkan penyimpanan `'status' => 'required|in:draft,pending'`.
   - *Dampak:* Pada MySQL dengan mode ketat (*strict mode*), penyimpanan observasi draf berpotensi memicu kegagalan SQL error *Data truncated for column status*.
4. **Rute Tanpa Komponen Tampilan (Broken Inertia Component Views):**
   - *Lokasi:* `ObservationController.php:21` (`user/observasi`) dan `ObservationController.php:133` (`User/Observation/Show`).
   - *Temuan:* Rute `GET /user/observasi` dan `GET /user/observasi/{id}` memanggil komponen Inertia yang fisiknya tidak ditemukan di folder `resources/js/pages/`.
   - *Dampak:* Peramban pengguna akan menampilkan layar putih / error Inertia *Cannot find module* saat mengakses kedua URL tersebut.
5. **Typo Penamaan Folder Halaman Statistik Pakar:**
   - *Lokasi:* `resources/js/pages/expert/stastistik/` vs `routes/web.php:78`.
   - *Temuan:* Folder fisik di disk bernama salah ketik `stastistik` (kelebihan huruf 'st'), rute memanggil `expert/statistics/index`, sedangkan controller memanggil `expert/statistik/index`.
6. **Berkas Migrasi Kosong:**
   - *Lokasi:* `database/migrations/2026_03_04_065941_add_columns_to_observation_photos_table.php`.
   - *Temuan:* Method `up()` dan `down()` berisi baris komentar kosong tanpa instruksi skema DDL.
7. **Ketidaksesuaian Nama Berkas Migrasi dengan Isi Tabel:**
   - *Lokasi:* `database/migrations/2026_10_16_101145_add_expert_application_fields_to_verifications_table.php`.
   - *Temuan:* Nama berkas menyatakan penambahan kolom ke tabel `verifications`, namun isi method `up()` sebenarnya membuat tabel baru `expert_applications`.

---

## 10. Link Repository GitHub

Informasi repositori resmi proyek diperoleh langsung melalui inspeksi remote Git lokal (`git remote -v`):
- **URL Fetch Repositori:** `https://github.com/farisajmi12/BioNusantara-appV2.git`
- **URL Push Repositori:** `https://github.com/farisajmi12/BioNusantara-appV2.git`
- **Branch Utama Aktif:** `main` (terbukti dari output `git branch`).

---

## Daftar Item yang Perlu Dilengkapi Manual

Sesuai aturan kejujuran data, seluruh informasi di bawah ini tidak dapat dipastikan secara definitif dari kode basis maupun riwayat komit Git, sehingga **wajib dikonfirmasi dan dilengkapi secara manual** oleh tim pemilik proyek:

1. **Bagian 1.1:** Nama Mata Kuliah resmi tempat proyek ini diajukan (`[PERLU DIISI MANUAL]`).
2. **Bagian 1.1:** Nama Dosen Pengampu mata kuliah (`[PERLU DIISI MANUAL]`).
3. **Bagian 1.1:** Tahun Akademik dan Semester aktif pelaksanaan proyek (`[PERLU DIISI MANUAL]`).
4. **Bagian 1.2:** Nomor Induk Mahasiswa (NIM) untuk kontributor utama *Muhammad Faris Ajmi* (`[PERLU DIISI MANUAL]`).
5. **Bagian 1.2:** Nama Lengkap, NIM, serta peran spesifik bagi seluruh anggota tim kelompok lainnya (`[PERLU DIISI MANUAL]`).
6. **Bagian 2 & 3:** Penyelarasan latar belakang spesifik dan justifikasi pemilihan studi kasus daerah/ekosistem tertentu (apabila ada latar belakang akademik/bisnis khusus di luar platform keanekaragaman hayati).

