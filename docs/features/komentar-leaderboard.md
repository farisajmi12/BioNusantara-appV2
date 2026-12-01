# Dokumen Arsitektur & Konsep: Fitur Komentar Galeri dengan Moderasi Otomatis dan Leaderboard Poin

**Proyek:** BioNusantara (Laravel 12 + Inertia.js + React)  
**Status:** DRAFT ARSITEKTUR (Fondasi Skema & Rencana Implementasi)  
**Penulis:** Software Architect  
**Tanggal:** 5 November 2026  

---

## 1. Tujuan dan Ruang Lingkup

### 1.1 Tujuan
1. **Fitur Komentar Galeri Publik:** Menyediakan sarana interaksi ilmiah dan apresiasi komunitas pada observasi keanekaragaman hayati yang telah terverifikasi, dilengkapi dengan sistem moderasi konten otomatis multi-tahap untuk melindungi platform dari tautan judi online (*judol*), spam, kata kasar/SARA, dan nomor kontak ilegal.
2. **Fitur Gamifikasi & Leaderboard:** Memberikan insentif kontribusi pengguna melalui sistem poin berbasis buku besar (*ledger*) yang transparan dan idempoten, serta menampilkan papan peringkat (*leaderboard*) publik berdasarkan akumulasi kontribusi observasi terverifikasi.

### 1.2 Ruang Lingkup
- **Fondasi Basis Data:** Pembuatan 8 migrasi tabel baru yang terisolasi dan berelasi ke tabel lama melalui *foreign key* tanpa mengubah tabel lama.
- **Moderasi Otomatis:** Pipeline moderasi teks berlapis (normalisasi leetspeak/zerowidth, deteksi URL/domain, pencocokan istilah terlarang, heuristik spam, eskalasi pelanggar).
- **Audit & Penegakan Kebijakan:** Tabel pencatatan log moderasi dan pembatasan komentar pengguna (*mute* / *ban*).
- **Akuntansi Poin:** Ledger transaksi poin berkonfigurasi dinamis, pencegahan eksploitasi ganda (*idempotency*), pembalikan poin saat pembatalan verifikasi, dan tabel agregat kinerja pengguna.
- **Rencana Teknis Tim:** Spesifikasi model, controller, service, form request, routing, komponen React, dan pembagian backlog tugas tim pengembang.

---

## 2. Aturan Bisnis

> [!NOTE]
> Label **[Usulan - Perlu Konfirmasi Tim]** menandai aturan yang dirancang untuk menjaga kualitas data dan integritas platform, namun parameter dan batasannya dapat disesuaikan kembali berdasarkan kesepakatan tim pengembang dan pemilik produk.

### 2.1 Komentar Galeri
1. **Hak Akses Baca vs Tulis:**
   - Tamu (*guest* / belum login) hanya memiliki hak baca (*read-only*) terhadap komentar berstatus `visible`.
   - Hanya pengguna login (`auth`) yang dapat mengirim komentar atau membalas komentar.
2. **Keterikatan Entitas:** Komentar menempel pada observasi terverifikasi (`observations.id`), bukan pada master taksonomi (`species.id`).
3. **Syarat Status Observasi [Usulan - Perlu Konfirmasi Tim]:**
   - Komentar hanya dapat dibuat pada observasi dengan `status = 'verified'`.
   - Observasi dengan status `pending` atau `rejected` tidak menerima komentar baru.
4. **Struktur Balasan (Threading):**
   - Mendukung balasan satu tingkat (*1-level reply* / `parent_id`). Balasan dari sebuah balasan akan tetap menginduk ke komentar level teratas (*flattened to root parent*).
5. **Hak Edit & Hapus Pemilik:**
   - Pemilik komentar dapat mengedit teks komentarnya. Setiap pengeditan mencatat `edited_at` dan wajib melalui pipeline moderasi ulang.
   - Pemilik komentar dapat menghapus komentarnya (*soft delete*).
6. **Hak Moderasi Admin:**
   - Admin dapat menyembunyikan komentar (`status = 'hidden'`) disertai alasan `hidden_reason`, atau menghapusnya.
7. **Pelaporan Komentar (Reporting):**
   - Pengguna lain dapat melaporkan komentar mencurigakan/tidak pantas. Satu pengguna hanya dapat melaporkan satu komentar tertentu satu kali (dibatasi *unique constraint* `(comment_id, reporter_id)`).
8. **Status Siklus Hidup Komentar:**
   - `visible`: Komentar tayang untuk publik.
   - `pending_review`: Komentar ditahan karena hasil moderasi `FLAG`, menunggu persetujuan admin.
   - `hidden`: Komentar disembunyikan oleh tindakan moderator/admin.
   - `removed`: Komentar dihapus.

### 2.2 Pipeline Moderasi Konten Otomatis
1. **Kebijakan Tautan / URL [Usulan - Perlu Konfirmasi Tim]:**
   - Seluruh tautan/URL luar (termasuk shortlink seperti `bit.ly`, `s.id`, `t.me`, tautan WhatsApp `wa.me`, dan domain tanpa protokol `http://`) otomatis ditolak (**BLOCK**) atau ditahan (**FLAG**), kecuali domain yang secara eksplisit ada di *allowlist* internal BioNusantara (misalnya link ke jurnal ilmiah `brin.go.id` atau repositori taksonomi terpercaya).
2. **Kebijakan Normalisasi Anti-Evasion:**
   - Deteksi wajib memeriksa teks setelah proses normalisasi: konversi huruf kecil, penghapusan karakter *zero-width*, pemetaan leetspeak (misal `j0k1`, `jud1`, `sl0t`), dan perapatan karakter berspasi/bertanda baca (`j.u.d.i`, `j u d i`).
3. **Tindakan Berjenjang:**
   - `ALLOW`: Lolos semua filter -> status komentar langsung `visible`.
   - `FLAG`: Terindikasi kata kasar ringan atau heuristik spam rendah -> status komentar disimpan sebagai `pending_review`, dicatat di `moderation_events`, menunggu review admin di panel moderasi.
   - `BLOCK`: Terdeteksi kata kunci judi online, pornografi, ancaman berat, atau tautan dilarang -> komentar ditolak langsung (tidak disimpan di tabel `comments`), dicatat di `moderation_events`, dan respon error dikembalikan ke pengguna.
4. **Eskalasi Pelanggar Berulang [Usulan - Perlu Konfirmasi Tim]:**
   - Jika pengguna terkena keputusan `BLOCK` sebanyak 3 kali dalam rentang 1 jam, sistem otomatis memberikan status pembatasan sementara (`mute`) selama 24 jam melalui tabel `user_comment_restrictions`.
   - Pelanggaran berat lanjutan dapat dieskalasi admin menjadi larangan permanen (`ban`).

### 2.3 Poin Kontribusi & Leaderboard
1. **Prinsip Double-Entry Ledger:**
   - Nilai total poin tidak disimpan sebagai counter lepas, melainkan hasil akumulasi transaksi di `point_transactions`.
   - Tabel `user_point_summaries` bertindak sebagai *materialized cache* untuk performa baca cepat (*fast read*) leaderboard, yang selalu disinkronkan saat penulisan transaksi poin terjadi.
2. **Konfigurasi Aturan Poin (`point_rules`) [Usulan - Perlu Konfirmasi Tim]:**
   - `observation_verified`: **+10 poin** untuk pembuat observasi ketika observasi disetujui oleh pakar.
   - `observation_verification_reversed`: **-10 poin** (penalti/pembalikan) jika verifikasi observasi dibatalkan atau direvisi menjadi ditolak.
   - `comment_posted`: **0 poin** (dinonaktifkan secara default untuk mencegah spam komentar demi poin).
   - `review_completed`: **0 poin / +5 poin** untuk pakar yang menyelesaikan verifikasi (nonaktif secara default, dapat diaktifkan kemudian).
3. **Idempotensi Ketat:**
   - Transaksi poin untuk suatu entitas hanya boleh terjadi satu kali. Dijamin oleh *unique key* `(action_key, reference_type, reference_id)`. Contoh: `('observation_verified', 'Observation', 101)` hanya dapat dicatat satu kali seumur hidup data tersebut.
4. **Pembalikan Poin (Reversal):**
   - Ketika pakar merevisi verifikasi dari `is_valid = true` menjadi `is_valid = false`, sistem mencatat entri ledger baru dengan `action_key = 'observation_verification_reversed'` dan poin `-10`, lalu memperbarui counter pada `user_point_summaries`.
5. **Privasi & Tampilan Leaderboard:**
   - Pengguna berhak menyembunyikan diri dari papan peringkat publik (`leaderboard_visible = false` pada `user_point_summaries`).
   - Akun pengguna yang tidak aktif (`users.is_active = false`) otomatis dikeluarkan dari kueri leaderboard.
   - Periode leaderboard mendukung dua filter: *All-Time* dan *Bulanan* (berdasarkan kueri agregasi waktu transaksi).

---

## 3. Skema Data & Diagram ERD

### 3.1 Ringkasan 8 Tabel Baru

| No | Nama Tabel | Deskripsi & Tujuan |
|---|---|---|
| 1 | `comments` | Menyimpan komentar observasi, struktur balasan (*parent-child*), status visibilitas, audit penghapusan (*soft delete*). |
| 2 | `comment_reports` | Menampung laporan pelanggaran komentar oleh komunitas, status tinjauan, dan audit admin yang menangani. |
| 3 | `moderation_terms` | Kamus istilah terlarang, pola regex, frasa, dan domain yang dikelola dinamis oleh admin. |
| 4 | `moderation_events` | Log audit deteksi moderasi (keputusan ALLOW/FLAG/BLOCK, cuplikan konten yang disensor, pencocokan aturan). |
| 5 | `user_comment_restrictions` | Menyimpan catatan sanksi pembatasan interaksi pengguna (*mute* sementara atau *ban* permanen). |
| 6 | `point_rules` | Katalog aturan perolehan poin yang dapat dikonfigurasi aktif/nonaktif dan batas harian (*daily cap*). |
| 7 | `point_transactions` | Buku besar (*ledger*) mutasi poin pengguna yang bersifat *append-only* dan idempoten. |
| 8 | `user_point_summaries` | Tabel ringkasan akumulasi poin dan observasi terverifikasi untuk efisiensi kueri leaderboard. |

### 3.2 Diagram ERD (Mermaid)

```mermaid
erDiagram
    users ||--o{ observations : "submits"
    species ||--o{ observations : "categorizes"
    observations ||--o{ verifications : "reviewed_by_expert"

    users ||--o{ comments : "authors"
    observations ||--o{ comments : "contains"
    comments ||--o{ comments : "parent_to_reply"
    users ||--o{ comments : "moderates_hidden_by"

    comments ||--o{ comment_reports : "reported_in"
    users ||--o{ comment_reports : "reported_by"
    users ||--o{ comment_reports : "reviewed_by"

    users ||--o{ moderation_terms : "created_by"
    users ||--o{ moderation_events : "evaluated_for"
    observations ||--o{ moderation_events : "target_observation"
    comments ||--o{ moderation_events : "target_comment"

    users ||--o{ user_comment_restrictions : "restricted_user"
    users ||--o{ user_comment_restrictions : "restricted_by_admin"

    users ||--o{ point_transactions : "owns_ledger"
    users ||--|| user_point_summaries : "has_summary"

    comments {
        bigint id PK
        bigint observation_id FK
        bigint user_id FK
        bigint parent_id FK
        text body
        string status
        json moderation_flags
        bigint hidden_by FK
        string hidden_reason
        timestamp edited_at
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at
    }

    comment_reports {
        bigint id PK
        bigint comment_id FK
        bigint reporter_id FK
        string reason
        text details
        string status
        bigint reviewed_by FK
        timestamp reviewed_at
        timestamp created_at
        timestamp updated_at
    }

    moderation_terms {
        bigint id PK
        string term
        string match_type
        string category
        string action
        boolean is_active
        text notes
        bigint created_by FK
        timestamp created_at
        timestamp updated_at
    }

    moderation_events {
        bigint id PK
        bigint user_id FK
        bigint observation_id FK
        bigint comment_id FK
        string decision
        json matched_terms
        string content_excerpt
        timestamp created_at
    }

    user_comment_restrictions {
        bigint id PK
        bigint user_id FK
        string type
        text reason
        timestamp starts_at
        timestamp ends_at
        bigint created_by FK
        timestamp lifted_at
        bigint lifted_by FK
        timestamp created_at
        timestamp updated_at
    }

    point_rules {
        bigint id PK
        string action_key UK
        string label
        int points
        boolean is_active
        int daily_cap
        timestamp created_at
        timestamp updated_at
    }

    point_transactions {
        bigint id PK
        bigint user_id FK
        string action_key
        int points
        string reference_type
        bigint reference_id
        string note
        timestamp created_at
    }

    user_point_summaries {
        bigint user_id PK_FK
        int total_points
        int verified_observations_count
        boolean leaderboard_visible
        timestamp last_awarded_at
        timestamp created_at
        timestamp updated_at
    }
```

### 3.3 Daftar Konstanta Model (Pengganti Database Enum)
Untuk mencegah kendala modifikasi *native enum* pada masa mendatang, kolom status dan tipe didefinisikan sebagai `string` di tingkat database dan dikelola sebagai konstanta PHP di tingkat Eloquent Model:

```php
// Comment Model
const STATUS_VISIBLE = 'visible';
const STATUS_PENDING_REVIEW = 'pending_review';
const STATUS_HIDDEN = 'hidden';
const STATUS_REMOVED = 'removed';

// CommentReport Model
const STATUS_OPEN = 'open';
const STATUS_RESOLVED = 'resolved';
const STATUS_DISMISSED = 'dismissed';

// ModerationTerm Model
const MATCH_KEYWORD = 'keyword';
const MATCH_PHRASE  = 'phrase';
const MATCH_REGEX   = 'regex';
const MATCH_DOMAIN  = 'domain';

const CATEGORY_JUDOL   = 'judol';
const CATEGORY_KASAR   = 'kasar';
const CATEGORY_SARA    = 'sara';
const CATEGORY_SPAM    = 'spam';
const CATEGORY_KONTAK  = 'kontak';
const CATEGORY_LAINNYA = 'lainnya';

const ACTION_BLOCK = 'block';
const ACTION_FLAG  = 'flag';

// ModerationEvent Model
const DECISION_ALLOW = 'allow';
const DECISION_FLAG  = 'flag';
const DECISION_BLOCK = 'block';

// UserCommentRestriction Model
const TYPE_MUTE = 'mute';
const TYPE_BAN  = 'ban';

// PointRule & PointTransaction Models
const ACTION_OBS_VERIFIED   = 'observation_verified';
const ACTION_OBS_REVERSED   = 'observation_verification_reversed';
const ACTION_COMMENT_POSTED = 'comment_posted';
const ACTION_REVIEW_DONE    = 'review_completed';
```

---

## 4. Pipeline Moderasi Konten Otomatis

Pipeline moderasi dieksekusi secara sinkron sebelum komentar disimpan ke dalam basis data. Alur evaluasi berjalan melalui 6 tahap berurutan:

```mermaid
flowchart TD
    Start["Pengguna Mengirim Komentar"] --> CekSanksi{"Cek user_comment_restrictions<br/>(Apakah aktif mute/ban?)"}
    CekSanksi -- Ya --> TolakSanksi["Tolak Kirim Komentar (HTTP 403 Forbidden)"]
    CekSanksi -- Tidak --> Normalisasi["Tahap 1: Normalisasi Teks<br/>(Lowercase, strip zero-width, rapatkan spasi, leetspeak map)"]
    
    Normalisasi --> CekLink{"Tahap 2: Deteksi Tautan & URL<br/>(Domain luar, shortlink, t.me, wa.me)"}
    CekLink -- "Ditemukan link luar tidak resmi" --> CatatBlockLink["Keputusan: BLOCK<br/>(Catat ke moderation_events)"]
    CatatBlockLink --> TolakPengguna["Tolak dengan pesan: Tautan eksternal tidak diizinkan"]
    
    CekLink -- "Lolos / Tidak ada link" --> PencocokanKamus{"Tahap 3: Kamus Istilah (moderation_terms)<br/>(Regex / Keyword / Judol / SARA / Kasar)"}
    PencocokanKamus -- "Cocok ACTION_BLOCK (e.g. judol)" --> CatatBlockTerm["Keputusan: BLOCK<br/>(Catat ke moderation_events)"]
    CatatBlockTerm --> CekEskalasi{"Eskalasi Pelanggaran?<br/>(>= 3x block dalam 1 jam)"}
    CekEskalasi -- Ya --> PasangMute["Buat Sanksi Otomatis MUTE 24 Jam<br/>di user_comment_restrictions"]
    CekEskalasi -- Tidak --> TolakPengguna
    PasangMute --> TolakPengguna
    
    PencocokanKamus -- "Cocok ACTION_FLAG (e.g. kasar ringan)" --> SetFlag["Keputusan: FLAG<br/>Status Komentar = pending_review"]
    
    PencocokanKamus -- "Tidak ada kata dilarang" --> HeuristikSpam{"Tahap 4: Heuristik Spam<br/>(Duplicate text, CAPS LOCK berlebih, emoji flood, rate limit)"}
    HeuristikSpam -- "Terindikasi Spam" --> SetFlag
    HeuristikSpam -- "Lolos Spam" --> SetAllow["Keputusan: ALLOW<br/>Status Komentar = visible"]
    
    SetFlag --> SimpanKomentar["Tahap 5: Simpan ke tabel comments<br/>Catat ke moderation_events"]
    SetAllow --> SimpanKomentar
    SimpanKomentar --> End["Komentar Diproses (Visible atau Menunggu Review)"]
```

### Rincian Tahap Pemrosesan:
1. **Pengecekan Pembatasan Aktif (*Pre-flight Check*):** Memeriksa apakah `user_id` memiliki baris aktif di `user_comment_restrictions` di mana `starts_at <= now()` dan (`ends_at is null` atau `ends_at > now()`) serta `lifted_at is null`.
2. **Normalisasi Anti-Evasion:**
   - Hapus karakter *zero-width* (`\u200B`, `\u200C`, `\u200D`, `\uFEFF`).
   - Ubah teks ke huruf kecil (*lowercase*).
   - Petakan leetspeak standar: `0 -> o`, `1/!/| -> i`, `3 -> e`, `4/@ -> a`, `5/$ -> s`, `7 -> t`, `8 -> b`.
   - Normalisasi pemisah karakter penyamar seperti titik, koma, spasi berlebih (`j.u.d.i` -> `judi`).
3. **Deteksi Tautan Luar:**
   - Deteksi pola URL (`https?://`, `ftp://`), domain tanpa skema (`.com`, `.id`, `.xyz`, `.top`, `.vip`), serta pola URL WhatsApp (`wa.me`, `api.whatsapp.com`) dan Telegram (`t.me`).
   - Kebijakan standar: Tautan apa pun yang tidak terdaftar pada *allowlist* internal langsung menghasilkan keputusan `BLOCK`.
4. **Pencocokan Istilah Terlarang (`moderation_terms`):**
   - Mengambil istilah aktif (`is_active = true`) yang dicache di memori aplikasi.
   - Kategori Judol (*slot*, *gacor*, *maxwin*, *zeus*, *togel*): Action `BLOCK`.
   - Kategori Kata Kasar / Makian: Action `FLAG` atau `BLOCK`.
   - Kategori SARA & Ujaran Kebencian: Action `BLOCK`.
   - Kategori Kontak Pribadi (telepon/WA tidak wajar): Action `FLAG`.
5. **Heuristik Spam & Rate Limiting:**
   - Memeriksa batas frekuensi pengiriman (maksimal 3 komentar per menit per pengguna via Laravel RateLimiter).
   - Deteksi pengulangan pesan identik (*duplicate hash*) pada observasi yang sama dalam 10 menit terakhir.
   - Deteksi rasio huruf kapital (*uppercase ratio*) > 70% pada teks panjang atau banjir emoji > 10 karakter berturut-turut.
6. **Keputusan Akhir & Pencatatan Log:**
   - Setiap evaluasi yang menghasilkan `FLAG` atau `BLOCK` wajib mencatat entri pada `moderation_events` dengan cuplikan `content_excerpt` (maksimal 255 karakter, disensor sebagian untuk perlindungan privasi).

---

## 5. Sistem Poin dan Leaderboard

### 5.1 Sumber Kebenaran (Ledger vs Cache)
- **Tabel Sumber Kebenaran:** `point_transactions` mencatat riwayat perubahan poin dengan timestamp dan nomor referensi entitas.
- **Tabel Ringkasan Efisien:** `user_point_summaries` menyimpan total akumulasi poin (`total_points`) dan jumlah observasi valid (`verified_observations_count`).
- Pembaruan ringkasan poin dilakukan secara atomik di dalam database transaction yang sama saat transaksi poin dicatat.

### 5.2 Titik Pemicu dalam Kode Lama (Hasil Pemeriksaan Awal)
Titik pemicu pemberian poin berada pada layanan verifikasi pakar:
- **Lokasi File:** `app/Services/Expert/VerificationService.php`
- **Method Verifikasi Utama:** `processVerification(array $data, int $expertId)`
  - *Kondisi Disetujui (Lines 44-58):*
    ```php
    $observation->status = 'verified';
    // -> TITIK PEMICU: Dispatch event ObservationVerifiedEvent($observation)
    // -> Listener memanggil PointService::awardPoints(...) untuk observation.user_id (+10 poin)
    ```
  - *Kondisi Ditolak (Lines 25-39):*
    `$observation->status = 'rejected';` (tidak memperoleh poin).
- **Method Revisi Verifikasi Pakar:** `updateVerification(int $verificationId, array $data, int $expertId)`
  - *Kondisi Pembatalan Status Verifikasi (Lines 80-84):*
    ```php
    if (isset($data['is_valid']) && $data['is_valid'] !== $oldData['is_valid']) {
        $observation = Observation::findOrFail($verification->observation_id);
        $observation->status = $data['is_valid'] ? 'verified' : 'rejected';
        $observation->save();
        // -> TITIK PEMICU: 
        // Jika sebelumnya true menjadi false: Dispatch ObservationVerificationReversedEvent($observation) (-10 poin)
        // Jika sebelumnya false menjadi true: Dispatch ObservationVerifiedEvent($observation) (+10 poin)
    }
    ```

### 5.3 Mekanisme Idempotensi & Pembalikan
- Pengisian poin observasi diverifikasi menggunakan *unique constraint*:
  `action_key = 'observation_verified'`, `reference_type = 'Observation'`, `reference_id = $observation->id`.
- Jika verifikasi dibatalkan, sistem tidak menghapus baris lama, melainkan menyisipkan baris kompensasi:
  `action_key = 'observation_verification_reversed'`, `points = -10`, `reference_type = 'Observation'`, `reference_id = $observation->id`.
  Dengan demikian seluruh jejak riwayat audit tersimpan utuh dan nilai `total_points` dikurangi sebesar 10.

---

## 6. Rencana Teknis Tanpa Implementasi

Berikut adalah rekomendasi arsitektur komponen yang harus dikembangkan oleh rekan tim:

### 6.1 Backend (Laravel)

#### Model Eloquent (`app/Models/`)
1. `Comment.php`: Relasi `belongsTo(Observation::class)`, `belongsTo(User::class)`, `hasMany(Comment::class, 'parent_id')`, `belongsTo(Comment::class, 'parent_id')`, `hasMany(CommentReport::class)`. Menggunakan trait `SoftDeletes`.
2. `CommentReport.php`: Relasi `belongsTo(Comment::class)`, `belongsTo(User::class, 'reporter_id')`, `belongsTo(User::class, 'reviewed_by')`.
3. `ModerationTerm.php`: Menyimpan definisi kata kunci/regex, relasi `belongsTo(User::class, 'created_by')`.
4. `ModerationEvent.php`: Log moderasi, relasi `belongsTo(User::class)`, `belongsTo(Observation::class)`, `belongsTo(Comment::class)`.
5. `UserCommentRestriction.php`: Relasi `belongsTo(User::class)`. Scope `scopeActive($query)`.
6. `PointRule.php`: Katalog aturan poin.
7. `PointTransaction.php`: Ledger poin, relasi `belongsTo(User::class)`.
8. `UserPointSummary.php`: Primary key `user_id`, relasi `belongsTo(User::class)`.

#### Services (`app/Services/`)
1. `App\Services\Comment\CommentService.php`:
   - `createComment(Observation $observation, User $user, string $body, ?int $parentId): Comment`
   - `updateComment(Comment $comment, string $body): Comment`
   - `deleteComment(Comment $comment, User $user): bool`
2. `App\Services\Moderation\ContentModerationService.php`:
   - `evaluateText(string $text, User $user, ?int $observationId): ModerationResult`
   - Mengorkestrasi normalisasi, pengecekan URL, kamus istilah, dan deteksi spam.
3. `App\Services\Point\PointService.php`:
   - `award(User $user, string $actionKey, ?Model $reference = null, ?string $note = null): ?PointTransaction`
   - `deduct(User $user, string $actionKey, ?Model $reference = null, ?string $note = null): ?PointTransaction`
   - Menghitung ulang dan memperbarui `UserPointSummary`.
4. `App\Services\Leaderboard\LeaderboardService.php`:
   - `getLeaderboard(string $period = 'all-time', int $limit = 50)`
   - Menyediakan data peringkat, total poin, observasi valid, dan avatar/nama pengguna.

#### Form Requests (`app/Http/Requests/`)
1. `StoreCommentRequest.php`: Validasi `body` (required|string|min:3|max:1000), `parent_id` (nullable|exists:comments,id).
2. `ReportCommentRequest.php`: Validasi `reason` (required|string|max:100), `details` (nullable|string|max:500).
3. `StoreModerationTermRequest.php`: Validasi `term`, `match_type`, `category`, `action`.

#### Controllers (`app/Http/Controllers/`)
1. `CommentController.php`: Endpoint publik/user untuk menampilkan list komentar pada observasi, store, update, delete.
2. `CommentReportController.php`: Endpoint user untuk melaporkan komentar.
3. `LeaderboardController.php`: Endpoint publik/user untuk menampilkan halaman papan peringkat.
4. `Admin\CommentModerationController.php`: Endpoint admin untuk meninjau komentar `pending_review`, komentar yang dilaporkan, dan menyembunyikan/menghapus komentar.
5. `Admin\ModerationTermController.php`: Endpoint CRUD admin untuk mengelola kamus istilah terlarang.
6. `Admin\LeaderboardController.php`: Endpoint admin untuk melihat ringkasan poin dan memodifikasi status tampil pengguna.

#### Events & Listeners (`app/Events/` & `app/Listeners/`)
1. `ObservationVerifiedEvent.php`: Dipicu saat observasi disetujui di `VerificationService`.
2. `ObservationVerificationReversedEvent.php`: Dipicu saat verifikasi observasi dibatalkan.
3. `AwardObservationVerifiedPointsListener.php`: Memanggil `PointService::award()` saat event verifikasi terjadi.
4. `ReverseObservationPointsListener.php`: Memanggil `PointService::deduct()` saat status verifikasi dibalikkan.

---

### 6.2 Perubahan File Lama yang Perlu Dikerjakan Tim

> [!IMPORTANT]
> File-file berikut dicatat sebagai panduan integrasi untuk rekan tim. Sesuai batasan tugas architect, file-file ini **TIDAK DIUBAH** saat ini.

1. **`resources/js/components/app-sidebar.tsx`**:
   - Menu Admin (`roleId === 1`):
     - Tambahkan rute `'Moderasi Komentar'` (`/admin/moderasi-komentar`, icon: `ShieldAlert`)
     - Tambahkan rute `'Kelola Istilah Terlarang'` (`/admin/istilah-moderasi`, icon: `FileWarning`)
     - Tambahkan rute `'Leaderboard'` (`/admin/leaderboard`, icon: `Trophy` / `Award`)
   - Menu User (`roleId === 3`):
     - Tambahkan rute `'Papan Peringkat / Leaderboard'` (`/leaderboard`, icon: `Trophy`)
2. **`routes/web.php`**:
   - Mendaftarkan rute publik/authed untuk komentar, laporan komentar, dan leaderboard.
   - Mendaftarkan rute grup admin untuk moderasi komentar dan pengelolaan istilah.
3. **`app/Http/Controllers/ExploreController.php`**:
   - Memastikan `ExploreController::show($id)` hanya memuat observasi yang berstatus `verified` atau mengembalikan 404 jika belum terverifikasi.
   - Memuat relasi komentar yang disetujui (`comments` dengan kondisi `status = 'visible'` dan urutan bersarang `parent_id`).
4. **`resources/js/pages/detailSpesies.tsx`**:
   - Mengintegrasikan komponen baru `<CommentSection observationId={observation.id} comments={comments} currentUser={auth.user} />` pada bagian bawah detail observasi.
5. **`app/Services/Expert/VerificationService.php`**:
   - Menambahkan event dispatch pada baris verifikasi sukses (line 48) dan baris revisi status (line 83) untuk memicu kalkulasi poin otomatis.

---

### 6.3 Frontend (React / Inertia.js)

1. `resources/js/components/comments/CommentSection.tsx`: Komponen utama pembungkus komentar observasi.
2. `resources/js/components/comments/CommentItem.tsx`: Baris komentar individu, tombol balas, edit, hapus, dan laporkan.
3. `resources/js/components/comments/CommentForm.tsx`: Form input komentar/balasan dengan validasi karakter.
4. `resources/js/components/comments/ReportModal.tsx`: Dialog konfirmasi pelaporan komentar dengan pilihan kategori pelanggaran.
5. `resources/js/pages/Leaderboard/Index.tsx`: Halaman utama leaderboard (tab: Semua Waktu & Bulanan, tabel peringkat, badge top 3, filter pencarian).
6. `resources/js/pages/admin/moderasi/index.tsx`: Halaman admin review komentar bermasalah (`pending_review` dan `comment_reports`).
7. `resources/js/pages/admin/moderasi/terms.tsx`: Halaman admin manajemen kamus kata/istilah terlarang.

---

## 7. Pembagian Pekerjaan Rekan Tim (Backlog)

| No Tiket | Judul Tugas | Dependensi | Estimasi | Kriteria Selesai (Definition of Done) |
|---|---|---|---|---|
| **TASK-01** | Implementasi Eloquent Models & Hubungan Relasi | Tidak ada | 1 Hari | Seluruh model (Comment, Report, Term, Event, Restriction, Rule, Transaction, Summary) terbuat lengkap dengan `$fillable`, `$casts`, relasi Eloquent, dan konstanta status. |
| **TASK-02** | Content Moderation Engine & Normalizer Service | TASK-01 | 2 Hari | Service `ContentModerationService` mampu menormalisasi leetspeak, mendeteksi link luar dilarang, mencocokkan kata dilarang di `moderation_terms`, dan mengembalikan keputusan ALLOW/FLAG/BLOCK disertai unit test. |
| **TASK-03** | API & Controller Komentar Observasi | TASK-01, TASK-02 | 2 Hari | Endpoint POST/PUT/DELETE komentar berfungsi dengan verifikasi status observasi verified, filtering moderasi otomatis, dan pembatasan balasan 1 tingkat. |
| **TASK-04** | Fitur Pelaporan Komentar & Restriksi Pengguna | TASK-03 | 1 Hari | Pengguna dapat melaporkan komentar (maks 1x per komentar), admin dapat meninjau laporan, dan sistem dapat mengenakan sanksi mute/ban. |
| **TASK-05** | Point Engine (Ledger & Idempotency) | TASK-01 | 2 Hari | `PointService` mencatat perolehan poin idempoten ke `point_transactions`, menangani pembalikan poin, dan mengupdate `user_point_summaries`. |
| **TASK-06** | Integrasi Event Poin pada VerificationService | TASK-05 | 1 Hari | Dispatcer event ditambahkan pada `VerificationService` (saat `processVerification` dan `updateVerification`), listener berhasil memberikan +10 poin untuk observasi terverifikasi dan -10 poin saat pembatalan. |
| **TASK-07** | UI Komentar pada Halaman Detail Observasi | TASK-03 | 2 Hari | Komponen `<CommentSection />` terpasang di `detailSpesies.tsx`, interaksi kirim/balas komentar responsif, status pending_review ditampilkan informatif ke pembuat. |
| **TASK-08** | UI Halaman Papan Peringkat (Leaderboard) | TASK-05 | 1.5 Hari | Halaman `/leaderboard` selesai dengan tab all-time/bulanan, kartu podium top 3, tabel peringkat, dan toggle sembunyikan profil dari leaderboard. |
| **TASK-09** | Panel Admin: Moderasi Komentar & Kelola Istilah | TASK-02, TASK-04 | 2 Hari | Admin dapat menyetujui/menolak komentar `pending_review`, menyelesaikan laporan komentar, dan melakukan CRUD kamus istilah terlarang. |
| **TASK-10** | Pembaruan Navigasi Sidebar User & Admin | TASK-07, TASK-08, TASK-09 | 0.5 Hari | File `resources/js/components/app-sidebar.tsx` ditambahkan tautan navigasi leaderboard dan panel admin moderasi sesuai role. |

---

## 8. Catatan & Risiko Kode Lama

Hasil audit kode pada repositori saat ini menemukan beberapa risiko kritis yang perlu diperhatikan oleh rekan tim saat melakukan implementasi:

1. **Kebocoran Observasi Belum Terverifikasi pada Detail Publik (`ExploreController::show`):**
   - **Temuan:** Pada `app/Http/Controllers/ExploreController.php` method `show($id)` (baris 54), kueri dilakukan menggunakan `Observation::with(['species', 'user', 'photos'])->findOrFail($id)` **tanpa** filter `->where('status', 'verified')`.
   - **Dampak/Risiko:** Siapa pun dapat membuka observasi yang berstatus `pending` atau `rejected` melalui URL `/detailSpesies/{id}` jika mengetahui ID-nya.
   - **Rekomendasi Tim:** Tambahkan pengecekan `where('status', 'verified')` pada kueri tersebut atau tambahkan abort 404 jika status bukan verified, agar komentar tidak dapat diakses pada observasi yang belum terverifikasi.
2. **Penamaan Route & Parameter yang Mengaburkan Entitas:**
   - **Temuan:** Route bernama `/detailSpesies/{id}` dengan name `species.detail` sebenarnya menerima `observations.id` dan memuat model `Observation`, bukan `Species`.
   - **Rekomendasi Tim:** Beri dokumentasi yang jelas pada komponen React `detailSpesies.tsx` bahwa `id` yang dioper adalah ID observasi, dan relasi komentar harus dihubungkan ke `observation.id`.
3. **Method `updateVerification` Belum Terhubung ke Route:**
   - **Temuan:** Pada `app/Services/Expert/VerificationService.php` terdapat method `updateVerification(int $verificationId, array $data, int $expertId)` yang mampu mengubah status verifikasi observasi dari `verified` ke `rejected` atau sebaliknya. Namun, method ini belum dihubungkan ke controller maupun route manapun di `routes/web.php`.
   - **Rekomendasi Tim:** Jika tim mengaktifkan fitur revisi verifikasi oleh pakar di masa mendatang, pastikan pemanggilan `updateVerification` memicu event pembatalan/penambahan poin (`observation_verification_reversed`).
4. **Penanganan Error Menggunakan `dd()` pada Controller Produksi:**
   - **Temuan:** Pada `app/Http/Controllers/Expert/VerificationController.php` baris 57, blok `catch (\Exception $e)` masih memanggil `dd($e->getMessage())`.
   - **Rekomendasi Tim:** Ganti dengan `Log::error()` dan kembalikan feedback error yang ramah melalui Inertia session flash.

---

## 9. Pertanyaan Terbuka untuk Tim

1. **Kebijakan Poin Komentar Berbobot:** Apakah pengguna yang memberikan komentar yang ditandai "sangat membantu / identifikasi terkonfirmasi" berhak mendapatkan poin tambahan di masa depan, atau tetap 0 poin untuk menghindari eksploitasi spam antar akun?
2. **Penalti Poin Pelanggaran Moderasi:** Apakah pengguna yang komentarnya berulang kali terkena `BLOCK` akibat judi online atau ujaran kebencian perlu dipotong poin kontribusinya secara otomatis (misal -20 poin per sanksi)?
3. **Domain Allowlist:** Domain apa saja selain subdomain internal BioNusantara yang diizinkan untuk dicantumkan di kolom komentar (misalnya `brin.go.id`, `gbif.org`, `iNaturalist.org`)?
4. **Visibilitas Komentar Saat Observasi Direvisi:** Jika sebuah observasi yang sudah verified kemudian direvisi menjadi rejected oleh pakar, apakah komentar yang sudah ada pada observasi tersebut harus ikut disembunyikan otomatis dari publik?
5. **Kebijakan Notifikasi:** Apakah pemilik observasi perlu menerima notifikasi in-app / email ketika ada komentar baru di observasinya?

