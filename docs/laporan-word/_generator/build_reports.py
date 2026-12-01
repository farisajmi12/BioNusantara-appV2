import os
import docx
from docx.shared import Inches, Pt, RGBColor
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.enum.table import WD_TABLE_ALIGNMENT
from docx.enum.section import WD_SECTION, WD_ORIENT
from docx_helper import (
    create_base_document, setup_footer, add_heading_1, add_heading_2, add_heading_3,
    add_paragraph, add_bullet_item, add_callout_box, add_code_block,
    set_table_styling, set_cell_background, set_cell_margins, format_cell_text,
    format_status_cell, add_image_with_caption
)

BASE_DOCS_DIR = os.path.abspath(os.path.join(os.path.dirname(__file__), ".."))
GAMBAR_DIR = os.path.join(BASE_DOCS_DIR, "gambar")

def build_00_cover():
    doc = create_base_document("BioNusantara | Cover & Daftar Isi")
    
    # Title Cover Page
    p_pre = doc.add_paragraph()
    p_pre.paragraph_format.space_before = Pt(36)
    p_pre.paragraph_format.space_after = Pt(8)
    r_pre = p_pre.add_run("LAPORAN ANALISIS TEKNIS MINIMUM VIABLE PRODUCT (MVP)")
    r_pre.font.name = 'Calibri'
    r_pre.font.size = Pt(12)
    r_pre.font.bold = True
    r_pre.font.color.rgb = RGBColor(15, 118, 110) # Emerald/Teal
    
    p_title = doc.add_paragraph()
    p_title.paragraph_format.space_before = Pt(0)
    p_title.paragraph_format.space_after = Pt(8)
    r_title = p_title.add_run("BIONUSANTARA")
    r_title.font.name = 'Calibri'
    r_title.font.size = Pt(28)
    r_title.font.bold = True
    r_title.font.color.rgb = RGBColor(17, 24, 39)
    
    p_sub = doc.add_paragraph()
    p_sub.paragraph_format.space_before = Pt(0)
    p_sub.paragraph_format.space_after = Pt(24)
    r_sub = p_sub.add_run("Platform Citizen Science Biodiversitas Indonesia Berbasis Laravel 12 + Inertia.js + React")
    r_sub.font.name = 'Calibri'
    r_sub.font.size = Pt(13)
    r_sub.font.color.rgb = RGBColor(75, 85, 99)
    
    # Metadata Box
    add_callout_box(
        doc,
        "Dokumen ini memuat hasil audit statis kode basis (read-only code analysis) yang membuktikan keutuhan "
        "alur fungsional, arsitektur berlapis, hak akses multi-peran, dan kesiapan evaluasi MVP untuk presentasi UTS.",
        bold_title="Ringkasan Eksekutif:"
    )
    
    # Tech Stack Highlights Table
    add_heading_2(doc, "Ringkasan Parameter Teknis Proyek")
    tbl = doc.add_table(rows=6, cols=2)
    set_table_styling(tbl, [Inches(2.2), Inches(4.3)])
    
    metadata = [
        ("Nama Proyek", "BioNusantara (Citizen Science Biodiversitas Indonesia)"),
        ("Teknologi Inti", "Laravel 12.0 + Inertia.js 2.0 + React 19.2 + TypeScript"),
        ("Autentikasi & Keamanan", "Laravel Fortify (Email Verification, 2FA) & Socialite (Google OAuth)"),
        ("Layanan Pendukung", "Python AI Engine (Microservice Flask/FastAPI di port 5000)"),
        ("Metode Evaluasi", "Static Source Code Audit (Verifikasi rantai Controller-Service-Model-UI)"),
        ("Tanggal Penyusunan", "7 November 2026")
    ]
    
    for i, (k, v) in enumerate(metadata):
        c0, c1 = tbl.cell(i, 0), tbl.cell(i, 1)
        set_cell_background(c0, "F8FAFC")
        set_cell_margins(c0, top=80, bottom=80, left=120, right=120)
        set_cell_margins(c1, top=80, bottom=80, left=120, right=120)
        format_cell_text(c0, k, bold=True, font_size=9.5)
        format_cell_text(c1, v, font_size=9.5)
        
    doc.add_paragraph().paragraph_format.space_after = Pt(12)
    
    # Table of Contents
    add_heading_2(doc, "Daftar Isi & Struktur Berkas Laporan")
    add_paragraph(doc, "Laporan teknis ini dibagi ke dalam modul berkas terpisah untuk memudahkan peninjauan komprehensif:")
    
    toc_items = [
        ("01_Identitas_Teknis_Proyek.docx", "Bagian 1: Identitas teknis, tujuan platform, versi dependensi, arsitektur berlapis, dan struktur repositori."),
        ("02_Peran_Pengguna.docx", "Bagian 2: Analisis 4 peran (Admin, Expert, Citizen Scientist, Guest) dan masalah spesifik yang diselesaikan."),
        ("03_Inventaris_Fitur.docx", "Bagian 3: Matriks inventarisasi 38 fitur aplikasi lengkap dengan route, controller, service, model, dan status fungsional."),
        ("04_Alur_Bisnis_Utama.docx", "Bagian 4: Pembuktian rantai bisnis E2E observasi berbasis AI dan verifikasi taksonomi pakar hingga penayangan galeri."),
        ("05_Autentikasi_dan_Sesi.docx", "Bagian 5: Arsitektur autentikasi Fortify, verifikasi email, Socialite Google OAuth, 2FA OTP, dan database session."),
        ("06_Hal_Tidak_Dapat_Dipastikan.docx", "Catatan Batasan: Parameter eksternal yang tidak dapat dipastikan karena batasan aturan audit statis read-only.")
    ]
    
    for fname, desc in toc_items:
        add_bullet_item(doc, bold_prefix=fname + ": ", text=desc)
        
    out_path = os.path.join(BASE_DOCS_DIR, "00_Cover_dan_Daftar_Isi.docx")
    doc.save(out_path)
    print(f"Generated: {out_path}")

def build_01_identitas():
    doc = create_base_document("BioNusantara | Bagian 1: Identitas Teknis")
    
    add_heading_1(doc, "1. Identitas Teknis Proyek")
    
    # 1.1
    add_heading_2(doc, "1.1 Nama Proyek & Tujuan Aplikasi")
    add_paragraph(doc, bold_prefix="Nama Proyek: ", text="BioNusantara")
    add_paragraph(
        doc,
        "Pembuktian nama terkonfirmasi pada antarmuka publik welcome.tsx:490-510, ExploreController.php:32, "
        "dan seeder utama BioNusantaraSeeder.php:13. Pada composer.json baris ke-3 tercantum paket laravel/react-starter-kit "
        "sebagai fondasi awal repositori."
    )
    add_paragraph(doc, bold_prefix="Tujuan Aplikasi: ", text=(
        "Platform Citizen Science biodiversitas Indonesia berbasis web yang memfasilitasi pendokumentasian "
        "kekayaan flora dan fauna nusantara oleh warga, dilengkapi deteksi awal kecerdasan buatan (AI Engine), "
        "serta validasi taksonomi berjenjang oleh pakar biodiversitas independen guna menghasilkan basis data "
        "keanekaragaman hayati terverifikasi untuk kepentingan sains dan konservasi (welcome.tsx:491-510)."
    ))
    
    # 1.2
    add_heading_2(doc, "1.2 Tech Stack & Versi Dependensi")
    add_paragraph(doc, "Daftar teknologi dan paket pustaka yang digunakan berdasarkan berkas composer.json dan package.json:")
    
    tech_data = [
        ("Bahasa Pemrograman (Backend)", "PHP", "^8.2", "composer.json:12"),
        ("Framework Web Backend", "Laravel Framework", "^12.0", "composer.json:15"),
        ("Monolith Bridge", "Inertia.js (Laravel Adapter)", "^2.0", "composer.json:13"),
        ("Autentikasi Headless", "Laravel Fortify", "^1.30", "composer.json:14"),
        ("OAuth 2.0 Integration", "Laravel Socialite", "*", "composer.json:16"),
        ("Testing Framework", "Pest PHP + Pest Plugin Laravel", "^3.8 / ^3.2", "composer.json:29-30"),
        ("UI Library (Frontend)", "React & React DOM", "^19.2.0", "package.json:62-63"),
        ("Frontend Client Bridge", "@inertiajs/react", "^2.3.7", "package.json:32"),
        ("Bahasa Frontend", "TypeScript", "^5.7.2", "package.json:69"),
        ("Build Tool & Bundler", "Vite & @vitejs/plugin-react", "^7.0.4 / ^5.0.0", "package.json:51,70"),
        ("Styling Engine", "Tailwind CSS (v4)", "^4.0.0", "package.json:67"),
        ("Peta Spasial Interaktif", "Leaflet & React-Leaflet", "^1.9.4 / ^5.0.0", "package.json:60,64"),
        ("Ekstraksi Metadata EXIF", "exifr (EXIF/GPS Reader)", "^7.1.3", "package.json:55"),
        ("Animasi UI", "Framer Motion", "^12.38.0", "package.json:56"),
        ("Ikonografi Sistem", "Lucide React", "^0.475.0", "package.json:61"),
        ("Komponen UI Primitif", "Radix UI Suite", "@radix-ui/react-*", "package.json:33-47"),
        ("Visualisasi Grafik", "Recharts", "^3.8.1", "package.json:65"),
        ("Layanan AI Eksternal", "Python Microservice (Flask/FastAPI)", "http://127.0.0.1:5000", "ObservationController.php:84")
    ]
    
    tbl = doc.add_table(rows=len(tech_data)+1, cols=4)
    set_table_styling(tbl, [Inches(1.8), Inches(2.2), Inches(1.1), Inches(1.4)])
    
    # Headers
    headers = ["Komponen Stack", "Teknologi / Pustaka", "Versi Terpasang", "Bukti File:Baris"]
    for c_idx, h_text in enumerate(headers):
        cell = tbl.cell(0, c_idx)
        set_cell_background(cell, "0F766E")
        set_cell_margins(cell, top=100, bottom=100, left=100, right=100)
        format_cell_text(cell, h_text, is_header=True, font_size=9)
        
    for r_idx, row_data in enumerate(tech_data):
        bg = "F9FAFB" if r_idx % 2 == 1 else "FFFFFF"
        for c_idx, val in enumerate(row_data):
            cell = tbl.cell(r_idx+1, c_idx)
            set_cell_background(cell, bg)
            set_cell_margins(cell, top=70, bottom=70, left=100, right=100)
            is_code = (c_idx == 3)
            font_name = 'Consolas' if is_code else 'Calibri'
            format_cell_text(cell, val, font_size=8.5, font_name=font_name)
            
    doc.add_paragraph().paragraph_format.space_after = Pt(10)
    
    # 1.3
    add_heading_2(doc, "1.3 Arsitektur Berlapis (Layered Architecture)")
    add_paragraph(doc, "Aplikasi menerapkan pemisahan tanggung jawab berbasis pola MVC yang diperluas dengan Service Layer:")
    add_bullet_item(doc, bold_prefix="Presentation / Routing Layer (routes/): ", text="routes/web.php mengelola perutean web publik dan rute berpelindung middleware; routes/settings.php menangani pengaturan akun.")
    add_bullet_item(doc, bold_prefix="Controller Layer (app/Http/Controllers/): ", text="Mengatur validasi request HTTP, mengorkestrasi service, dan merender tampilan Inertia React (namespace Admin, Expert, User, Auth, Settings).")
    add_bullet_item(doc, bold_prefix="Service Layer (app/Services/): ", text="Mengisolasi logika bisnis dan transaksi DB (ObservationService.php, VerificationService.php, UserService.php, SpeciesService.php, ReportService.php).")
    add_bullet_item(doc, bold_prefix="Data Access / Model Layer (app/Models/): ", text="Entitas Eloquent ORM: User, Role, Observation, ObservationPhoto, Species, Verification, ExpertApplication.")
    add_bullet_item(doc, bold_prefix="Action & Form Request Layer: ", text="CreateNewUser.php, ResetUserPassword.php, dan TwoFactorAuthenticationRequest.php.")
    
    # 1.4
    add_heading_2(doc, "1.4 Struktur Folder Repositori Utama")
    folder_tree = (
        "BioNusantara-app/\n"
        "├── app/\n"
        "│   ├── Actions/Fortify/       # Aksi registrasi & reset password\n"
        "│   ├── Concerns/              # Trait validasi profil & password\n"
        "│   ├── Http/\n"
        "│   │   ├── Controllers/       # Admin, Expert, User, Auth, Settings\n"
        "│   │   ├── Middleware/        # RoleCheck, HandleInertiaRequests, HandleAppearance\n"
        "│   │   └── Requests/          # Form Requests\n"
        "│   ├── Mail/                  # Mailable email notifikasi pakar\n"
        "│   ├── Models/                # Entitas basis data Eloquent\n"
        "│   ├── Providers/             # FortifyServiceProvider, AppServiceProvider\n"
        "│   └── Services/              # Logika bisnis transaksi (Admin, Expert, User)\n"
        "├── bootstrap/app.php          # Konfigurasi middleware, routing, exception\n"
        "├── config/                    # database, fortify, session, filesystems, auth, dll.\n"
        "├── database/\n"
        "│   ├── migrations/            # Skema DDL tabel\n"
        "│   └── seeders/               # Master roles, user awal, spesies\n"
        "├── resources/\n"
        "│   ├── js/\n"
        "│   │   ├── components/        # UI components (sidebar, modal, map)\n"
        "│   │   ├── layouts/           # AppLayout, AuthLayout, SettingsLayout\n"
        "│   │   └── pages/             # Halaman antarmuka React per modul\n"
        "│   └── views/app.blade.php    # Root HTML wrapper untuk Inertia\n"
        "├── routes/                    # web.php, settings.php, console.php\n"
        "├── storage/app/public/        # Folder publik fisik foto observasi & dokumen pakar\n"
        "├── public/                    # Aset statis build, images\n"
        "└── tests/                     # Feature & Unit tests (Pest PHP)"
    )
    add_code_block(doc, folder_tree)
    
    out_path = os.path.join(BASE_DOCS_DIR, "01_Identitas_Teknis_Proyek.docx")
    doc.save(out_path)
    print(f"Generated: {out_path}")

def build_02_peran():
    doc = create_base_document("BioNusantara | Bagian 2: Peran Pengguna")
    
    add_heading_1(doc, "2. Daftar Peran (Role) dan Masalah yang Diselesaikan")
    add_paragraph(doc, (
        "Berdasarkan definisi tabel database/migrations/0000_00_00_000000_create_roles_table.php:15-18 "
        "dan data awal database/seeders/BioNusantaraSeeder.php:25-30, sistem mengimplementasikan 3 peran pengguna terotentikasi "
        "serta 1 status pengguna publik (tamu):"
    ))
    
    # Diagram Peran
    img_path = os.path.join(GAMBAR_DIR, "flowchart_peran.png")
    add_image_with_caption(
        doc,
        img_path,
        "Gambar 1. Diagram Alur Hubungan & Interaksi Antar-Peran Platform BioNusantara",
        width_inches=5.8
    )
    
    # 2.1
    add_heading_2(doc, "2.1 Administrator (Role ID: 1, Name: 'admin')")
    add_paragraph(doc, bold_prefix="Definisi Kode: ", text="BioNusantaraSeeder.php:26, RoleCheck.php:27, app-sidebar.tsx:50-56.")
    add_paragraph(doc, "Masalah utama yang diselesaikan:")
    add_bullet_item(doc, bold_prefix="Tata Kelola Akun & Keamanan: ", text="Mengawasi seluruh akun pengguna, mengaktifkan/menonaktifkan akun (toggleStatus), mereset kata sandi pengguna secara darurat, dan mengelola hak akses/role (Admin/UserController.php:30-87).")
    add_bullet_item(doc, bold_prefix="Pencegahan Fraud Identitas Pakar: ", text="Memverifikasi dokumen dan sertifikat akademik calon pakar (downloadCredential), menyetujui pengajuan yang mempromosikan role_id dari 3 ke 2, atau menolak pengajuan dengan alasan resmi (Admin/VerificationController.php:24-50).")
    add_bullet_item(doc, bold_prefix="Pengawasan Metrik Operasional: ", text="Memantau statistik pengguna aktif, sebaran observasi per status, serta pertumbuhan data bulanan (DashboardController.php:20-59).")
    
    # 2.2
    add_heading_2(doc, "2.2 Pakar Biodiversitas (Role ID: 2, Name: 'expert')")
    add_paragraph(doc, bold_prefix="Definisi Kode: ", text="BioNusantaraSeeder.php:27, RoleCheck.php:28, app-sidebar.tsx:59-66.")
    add_paragraph(doc, "Masalah utama yang diselesaikan:")
    add_bullet_item(doc, bold_prefix="Integritas Ilmiah Data Temuan: ", text="Menilai kebenaran data temuan citizen scientist yang masih pending, memeriksa foto dan koordinat, serta menetapkan taksonomi ilmiah yang sah (species_id) atau menolaknya jika tidak valid (Expert/VerificationService.php:15-60).")
    add_bullet_item(doc, bold_prefix="Rujukan Taksonomi Baku: ", text="Mengakses daftar taksonomi spesies terverifikasi sebagai acuan validasi ilmiah flora dan fauna (Expert/ValidationController.php:11-18).")
    add_bullet_item(doc, bold_prefix="Rekapitulasi Kinerja Evaluasi: ", text="Melacak riwayat telaah ilmiah yang telah diberikan kepada komunitas (Expert/HistoryService.php:12-22).")
    
    # 2.3
    add_heading_2(doc, "2.3 Citizen Scientist / Pengguna Umum (Role ID: 3, Name: 'user')")
    add_paragraph(doc, bold_prefix="Definisi Kode: ", text="BioNusantaraSeeder.php:28, RoleCheck.php:29, app-sidebar.tsx:68-75.")
    add_paragraph(doc, "Masalah utama yang diselesaikan:")
    add_bullet_item(doc, bold_prefix="Bantuan Identifikasi Cerdas: ", text="Membantu mengenali jenis spesies dari foto secara otomatis melalui inferensi AI Engine sebelum ditinjau oleh pakar (User/ObservationController.php:78-107).")
    add_bullet_item(doc, bold_prefix="Pencatatan Data Spasial Lapangan: ", text="Menyimpan temuan biodiversitas dengan koordinat peta GPS (Leaflet / EXIF), catatan habitat, serta opsi penyimpanan draf sementara (User/ObservationService.php:17-42).")
    add_bullet_item(doc, bold_prefix="Apresiasi & Rekam Jejak Kontribusi: ", text="Memantau status observasi dari draf, pending, hingga verified yang masuk ke rekap kontribusi pribadi (User/ObservationController.php:48-58).")
    add_bullet_item(doc, bold_prefix="Pengembangan Peran: ", text="Mengajukan diri menjadi pakar biodiversitas resmi platform (User/ExpertApplicationController.php:22-60).")
    
    # 2.4
    add_heading_2(doc, "2.4 Tamu Publik (Unauthenticated Guest)")
    add_paragraph(doc, bold_prefix="Definisi Kode: ", text="routes/web.php:27-42, ExploreController.php:13-72, WelcomeController.php:12-49.")
    add_paragraph(doc, "Masalah utama yang diselesaikan:")
    add_bullet_item(doc, bold_prefix="Akses Terbuka Sains Keanekaragaman Hayati: ", text="Menjelajahi peta sebaran temuan satwa dan tumbuhan nusantara serta galeri foto spesies tanpa kewajiban memiliki akun (ExploreController.php:13-72).")
    add_bullet_item(doc, bold_prefix="Akses Pendaftaran Akun & Pakar: ", text="Melakukan pendaftaran akun citizen scientist atau langsung mengajukan kredensial pakar dari halaman publik (expert-application/create.tsx).")
    
    out_path = os.path.join(BASE_DOCS_DIR, "02_Peran_Pengguna.docx")
    doc.save(out_path)
    print(f"Generated: {out_path}")

def build_03_fitur():
    doc = create_base_document("BioNusantara | Bagian 3: Inventaris Fitur")
    
    # Configure section to Landscape
    sec = doc.sections[0]
    sec.orientation = WD_ORIENT.LANDSCAPE
    sec.page_width = Inches(11.69)
    sec.page_height = Inches(8.27)
    sec.top_margin = Inches(0.8)
    sec.bottom_margin = Inches(0.8)
    sec.left_margin = Inches(0.8)
    sec.right_margin = Inches(0.8)
    setup_footer(sec, "BioNusantara | Bagian 3: Inventaris Fitur")
    
    add_heading_1(doc, "3. Inventaris Fitur Sistem BioNusantara")
    add_paragraph(
        doc,
        "Tabel berikut merangkum seluruh 38 fitur sistem yang teridentifikasi secara statis pada kode basis, "
        "mencakup rute HTTP, pengendali controller/service, tabel model, antarmuka React, dan status fungsionalnya."
    )
    
    features = [
        ("1", "Beranda & Statistik Agregat", "Publik / Tamu", "GET / (home)", "WelcomeController::index (L14)", "Observation, Species, User", "resources/js/pages/welcome.tsx", "Berfungsi", None),
        ("2", "Peta & Galeri Observasi Publik", "Publik / Tamu", "GET /jelajah (explore)", "ExploreController::index (L13)", "Species, Observation (observations)", "resources/js/pages/Jelajah.tsx", "Berfungsi", None),
        ("3", "Detail Observasi Temuan", "Publik / Tamu", "GET /detailSpesies/{id} (species.detail)", "ExploreController::show (L51)", "Observation, ObservationPhoto", "resources/js/pages/detailSpesies.tsx", "Berfungsi", "(Rute belum memfilter status verified)"),
        ("4", "Pengajuan Calon Pakar (Form)", "Tamu & User (Role 3)", "GET /ajukan-pakar (expert-application.create)", "ExpertApplicationController::create (L22)", "ExpertApplication (expert_applications)", "resources/js/pages/expert-application/create.tsx", "Berfungsi", None),
        ("5", "Kirim Pengajuan Calon Pakar", "Tamu & User (Role 3)", "POST /ajukan-pakar (expert-application.store)", "ExpertApplicationController::store (L43)", "ExpertApplication, User", "N/A (Form redirect)", "Berfungsi", None),
        ("6", "Login Google OAuth (Redirect)", "Tamu / Publik", "GET /auth/google (google.login)", "SocialAuthController::redirectToGoogle (L16)", "N/A", "N/A (Redirect ke Google)", "Berfungsi", "(Perlu kunci OAuth di .env)"),
        ("7", "Callback Google OAuth", "Tamu / Publik", "GET /auth/google/callback", "SocialAuthController::handleGoogleCallback (L24)", "User (users)", "N/A (Redirect ke /dashboard)", "Berfungsi", None),
        ("8", "Registrasi Pengguna Baru", "Tamu / Publik", "POST /register", "CreateNewUser::create via Fortify (L20)", "User (users)", "resources/js/pages/auth/register.tsx", "Berfungsi", None),
        ("9", "Login Kredensial Email/Password", "Tamu / Publik", "POST /login", "Fortify Authenticator", "User, Session", "resources/js/pages/auth/login.tsx", "Berfungsi", None),
        ("10", "Verifikasi Email Pengguna", "User Login", "GET/POST /email/verification-notification", "Fortify EmailVerification", "User (users)", "resources/js/pages/auth/verify-email.tsx", "Berfungsi", None),
        ("11", "Reset Password (Lupa Sandi)", "Tamu / Publik", "POST /forgot-password & /reset-password", "ResetUserPassword via Fortify (L21)", "User, password_reset_tokens", "resources/js/pages/auth/forgot-password.tsx & reset-password.tsx", "Berfungsi", None),
        ("12", "Autentikasi Dua Faktor (2FA)", "Semua User Login", "GET /settings/two-factor (two-factor.show)", "TwoFactorAuthenticationController::show (L28)", "User (users)", "resources/js/pages/settings/two-factor.tsx", "Berfungsi", None),
        ("13", "Dashboard Terpersonalisasi", "Admin, Expert, User", "GET /dashboard (dashboard)", "DashboardController::index (L14)", "User, Observation, Species", "admin/dashboard, expert/dashboard, user/dashboard", "Berfungsi", None),
        ("14", "Form Buat Observasi Baru", "User (Role 3)", "GET /user/observasi/buat (observations.create)", "ObservationController::create (L29)", "Species (species)", "resources/js/pages/user/observasi/buat.tsx", "Berfungsi", None),
        ("15", "Simpan Observasi & Prediksi AI", "User (Role 3)", "POST /user/observasi (observations.store)", "ObservationController::store (L60) & ObservationService (L17)", "Observation, ObservationPhoto", "Form submission redirect", "Berfungsi", None),
        ("16", "Riwayat Observasi Pengguna", "User (Role 3)", "GET /user/observasi/riwayat (observations.history)", "ObservationController::history (L36)", "Observation, ObservationPhoto", "resources/js/pages/user/observasi/riwayat.tsx", "Berfungsi", None),
        ("17", "Daftar Kontribusi Terverifikasi", "User (Role 3)", "GET /user/kontribusi (user.contributions)", "ObservationController::contributions (L48)", "Observation, Verification", "resources/js/pages/user/kontribusi.tsx", "Berfungsi", None),
        ("18", "Form Edit Observasi Draft/Pending", "User (Role 3)", "GET /user/observasi/{observation}/edit (observations.edit)", "ObservationController::edit (L151)", "Observation, Species", "resources/js/pages/user/observasi/edit.tsx", "Berfungsi", None),
        ("19", "Perbarui Observasi & Re-eval AI", "User (Role 3)", "PUT /user/observasi/{observation} (observations.update)", "ObservationController::update (L162)", "Observation, ObservationPhoto", "Form submission redirect", "Berfungsi", None),
        ("20", "Hapus Observasi Pengguna", "User (Role 3)", "DELETE /user/observasi/{observation} (observations.destroy)", "ObservationController::destroy (L138) & ObservationService (L73)", "Observation, ObservationPhoto", "Action redirect", "Berfungsi", None),
        ("21", "Daftar Seluruh Observasi User", "User (Role 3)", "GET /user/observasi (observations.index)", "ObservationController::index (L18)", "Observation", "user/observasi (file hilang)", "Sebagian", "(Error Inertia: Komponen tidak ditemukan)"),
        ("22", "Detail Observasi Internal User", "User (Role 3)", "GET /user/observasi/{observation} (observations.show)", "ObservationController::show (L130)", "Observation", "User/Observation/Show (file hilang)", "Sebagian", "(Error Inertia: Komponen tidak ditemukan)"),
        ("23", "Antrean Verifikasi Observasi", "Expert (Role 2)", "GET /expert/verifikasi (expert.verification.index)", "ExpertVerificationController::index (L15)", "Observation, Species", "resources/js/pages/expert/verifikasi/index.tsx", "Berfungsi", None),
        ("24", "Eksekusi Verifikasi Pakar", "Expert (Role 2)", "POST /expert/verifikasi (expert.verification.store)", "ExpertVerificationController::store (L26) & VerificationService (L15)", "Observation, Verification", "Action redirect", "Berfungsi", None),
        ("25", "Riwayat Verifikasi Pakar", "Expert (Role 2)", "GET /expert/riwayat (expert.history.index)", "HistoryController::index (L12) & HistoryService (L12)", "Verification, Observation", "resources/js/pages/expert/riwayat/index.tsx", "Berfungsi", None),
        ("26", "Daftar Validasi Rujukan Spesies", "Expert (Role 2)", "GET /expert/validasi (expert.validation.index)", "ValidationController::index (L11)", "Species (species)", "resources/js/pages/expert/validasi/index.tsx", "Berfungsi", None),
        ("27", "Statistik Kinerja Pakar", "Expert (Role 2)", "GET /expert/statistik (expert.statistics.index)", "Closure inline web.php:78 (Bypass StatisticsController)", "N/A (Tanpa props)", "expert/stastistik/index.tsx (typo path)", "Sebagian", "(Error Inertia: path closure mismatch)"),
        ("28", "Manajemen User (List & Search)", "Admin (Role 1)", "GET /admin/users (admin.users.index)", "UserController::index (L22) & UserService", "User (users)", "resources/js/pages/admin/users/index.tsx", "Berfungsi", None),
        ("29", "Ubah Peran / Role Pengguna", "Admin (Role 1)", "PATCH /admin/users/{user}/role (admin.users.role)", "UserController::updateRole (L30)", "User (users)", "Modal action redirect", "Berfungsi", None),
        ("30", "Toggle Status Aktif Pengguna", "Admin (Role 1)", "PATCH /admin/users/{user}/toggle (admin.users.toggle)", "UserController::toggleStatus", "User (users)", "Action redirect", "Berfungsi", None),
        ("31", "Reset Password User oleh Admin", "Admin (Role 1)", "PUT /admin/users/{user}/reset-password (admin.users.reset-password)", "UserController::resetPassword", "User (users)", "Modal action redirect", "Berfungsi", None),
        ("32", "Hapus Akun User oleh Admin", "Admin (Role 1)", "DELETE /admin/users/{user} (admin.users.destroy)", "UserController::destroy", "User (users)", "Action redirect", "Berfungsi", None),
        ("33", "Daftar Master Spesies Admin", "Admin (Role 1)", "GET /admin/spesies (admin.species.index)", "SpeciesController::index (L19)", "Species (species)", "resources/js/pages/admin/spesies/index.tsx", "Berfungsi", None),
        ("34", "Tambah & Hapus Spesies Admin", "Admin (Role 1)", "Tidak ada route di web.php", "SpeciesController::store (L30) & destroy (L42)", "Species (species)", "Modal form spesies", "Sebagian", "(Method siap, route belum didaftarkan)"),
        ("35", "Antrean Pengajuan Pakar Admin", "Admin (Role 1)", "GET /admin/verifikasi-ahli (admin.verification.index)", "AdminVerification::index (L16)", "ExpertApplication", "resources/js/pages/admin/verifikasi/index.tsx", "Berfungsi", None),
        ("36", "Persetujuan / Penolakan Pakar", "Admin (Role 1)", "PATCH /admin/verifikasi-ahli/{application} (admin.verification.verify)", "AdminVerification::verify (L24) & VerificationService (L31)", "ExpertApplication, User", "Action redirect", "Berfungsi", None),
        ("37", "Unduh Berkas Kredensial Pakar", "Admin (Role 1)", "GET /admin/verifikasi-ahli/{application}/kredensial (admin.verification.credential)", "AdminVerification::downloadCredential (L42)", "ExpertApplication", "Unduhan file biner privat", "Berfungsi", None),
        ("38", "Laporan Statistik Eksekutif", "Admin (Role 1)", "GET /admin/laporan (admin.reports)", "ReportController::index (L18) & ReportService", "User, Species, Observation", "resources/js/pages/admin/reports/index.tsx", "Berfungsi", None)
    ]
    
    col_widths = [
        Inches(0.4),  # No
        Inches(1.5),  # Fitur
        Inches(1.1),  # Peran
        Inches(1.5),  # Route
        Inches(1.7),  # Controller/Service
        Inches(1.1),  # Model
        Inches(1.5),  # Halaman React
        Inches(1.2)   # Status
    ]
    
    tbl = doc.add_table(rows=len(features)+1, cols=8)
    set_table_styling(tbl, col_widths=col_widths, is_landscape=True)
    
    headers = ["No", "Fitur", "Peran Pengguna", "Route", "Controller / Service", "Model & Tabel", "Halaman React", "Status"]
    for c_idx, h_text in enumerate(headers):
        cell = tbl.cell(0, c_idx)
        set_cell_background(cell, "0F766E")
        set_cell_margins(cell, top=80, bottom=80, left=80, right=80)
        format_cell_text(cell, h_text, is_header=True, font_size=8.5)
        
    for r_idx, f in enumerate(features):
        bg = "F9FAFB" if r_idx % 2 == 1 else "FFFFFF"
        for c_idx in range(7):
            cell = tbl.cell(r_idx+1, c_idx)
            set_cell_background(cell, bg)
            set_cell_margins(cell, top=60, bottom=60, left=70, right=70)
            is_code = (c_idx in [3, 4, 5, 6])
            font_name = 'Consolas' if is_code else 'Calibri'
            format_cell_text(cell, f[c_idx], font_size=8, font_name=font_name)
            
        # Status column
        cell_status = tbl.cell(r_idx+1, 7)
        set_cell_background(cell_status, bg)
        set_cell_margins(cell_status, top=60, bottom=60, left=70, right=70)
        format_status_cell(cell_status, f[7], extra_note=f[8], font_size=8)
        
    out_path = os.path.join(BASE_DOCS_DIR, "03_Inventaris_Fitur.docx")
    doc.save(out_path)
    print(f"Generated: {out_path}")

def build_04_alur():
    doc = create_base_document("BioNusantara | Bagian 4: Alur Bisnis Utama")
    
    add_heading_1(doc, "4. Alur Bisnis Utama End-to-End")
    add_paragraph(doc, (
        "Analisis ini membedah dua alur bisnis inti yang merepresentasikan operasional utama platform BioNusantara, "
        "mulai dari antarmuka input, lapisan validasi, integrasi layanan AI, persistensi basis data, "
        "hingga penayangan terbuka ke galeri publik."
    ))
    
    # 4.1
    add_heading_2(doc, "4.1 Alur 1: Pengajuan Observasi Baru oleh Citizen Scientist & Deteksi AI Engine")
    add_paragraph(doc, (
        "Alur ini merupakan gerbang utama masuknya data lapangan ke dalam sistem, menghubungkan formulir web "
        "dengan layanan inferensi kecerdasan buatan eksternal:"
    ))
    
    img_path1 = os.path.join(GAMBAR_DIR, "alur1_observasi.png")
    add_image_with_caption(
        doc,
        img_path1,
        "Gambar 2. Diagram Urutan (Sequence Diagram) Alur 1: Pengajuan Observasi Baru & Inferensi AI",
        width_inches=6.2
    )
    
    add_heading_3(doc, "Uraian Langkah Berurutan Alur 1:")
    add_bullet_item(doc, bold_prefix="Langkah 1 (Antarmuka Form): ", text="Pengguna membuka resources/js/pages/user/observasi/buat.tsx. Komponen menyediakan unggah foto, pembaca metadata EXIF/GPS otomatis (exifr pada buat.tsx:98-124), peta Leaflet untuk penentuan titik, kategori satwa (auto, mamalia, burung, reptil, amfibi), serta tombol opsi Simpan Draf atau Kirim.")
    add_bullet_item(doc, bold_prefix="Langkah 2 (Routing): ", text="Data dikirim melalui HTTP POST /user/observasi, diterima pada routes/web.php:90 di bawah proteksi middleware auth, verified, dan role:user.")
    add_bullet_item(doc, bold_prefix="Langkah 3 (Validasi & Inferensi AI): ", text="ObservationController.php:62-71 memvalidasi berkas foto (maks 10MB), koordinat, kategori, dan status. Jika status pending, controller memanggil microservice AI (ObservationController.php:80-86) via Http::timeout(30)->attach('image', ...)->post('http://127.0.0.1:5000/predict'). Jika AI gagal/mati, blok catch (ObservationController.php:104-107) menerapkan graceful degradation dengan mencatat log dan memberi label 'Gagal mendeteksi (Server AI Mati)' tanpa membatalkan penyimpanan data.")
    add_bullet_item(doc, bold_prefix="Langkah 4 (Penyimpanan Transaksional): ", text="ObservationService.php:17-42 mengeksekusi DB::transaction untuk membuat record Observation (status pending/draft) dan menyimpan berkas foto fisik ke storage/app/public/observations/ serta mencatat relasi di tabel observation_photos.")
    add_bullet_item(doc, bold_prefix="Langkah 5 (Feedback Pengguna): ", text="Controller mengembalikan 302 Redirect ke /user/observasi/riwayat disertai flash message hasil deteksi AI (ObservationController.php:115-123).")
    
    add_paragraph(doc, bold_prefix="Penilaian Keutuhan Alur 1: ", text="Alur UTUH dari awal sampai akhir (Berfungsi secara statis).")
    
    # 4.2
    add_heading_2(doc, "4.2 Alur 2: Verifikasi Observasi oleh Pakar hingga Penayangan Galeri Publik")
    add_paragraph(doc, (
        "Alur ini menjamin kualitas ilmiah data dengan menempatkan pakar biodiversitas sebagai kurator "
        "sebelum temuan dapat dikonsumsi oleh masyarakat luas di peta dan galeri terbuka:"
    ))
    
    img_path2 = os.path.join(GAMBAR_DIR, "alur2_verifikasi.png")
    add_image_with_caption(
        doc,
        img_path2,
        "Gambar 3. Diagram Urutan (Sequence Diagram) Alur 2: Verifikasi Observasi & Penayangan Galeri Publik",
        width_inches=6.2
    )
    
    add_heading_3(doc, "Uraian Langkah Berurutan Alur 2:")
    add_bullet_item(doc, bold_prefix="Langkah 1 (Antrean Verifikasi): ", text="Pakar membuka resources/js/pages/expert/verifikasi/index.tsx. ExpertVerificationController.php:16-24 menyuplai daftar observasi dengan status pending beserta foto temuan dan tebakan AI.")
    add_bullet_item(doc, bold_prefix="Langkah 2 (Pengiriman Keputusan): ", text="Pakar memilih Setuju (memilih taksonomi resmi dari speciesList) atau Tolak (memberikan catatan evaluasi). Data dikirim via POST /expert/verifikasi (routes/web.php:74).")
    add_bullet_item(doc, bold_prefix="Langkah 3 (Validasi Server): ", text="ExpertVerificationController.php:28-33 memvalidasi observation_id, is_valid, species_id, dan notes.")
    add_bullet_item(doc, bold_prefix="Langkah 4 (Mutasi Transaksional): ", text="VerificationService.php:15-60 memvalidasi ulang status masih pending (L122-132). Jika ditolak: status diubah menjadi rejected (L27) dan catatan disimpan di verifications. Jika disetujui: status diubah menjadi verified (L44), species_id resmi dikaitkan (L46), dan record verifikasi sukses dibuat.")
    add_bullet_item(doc, bold_prefix="Langkah 5 (Publikasi Terbuka): ", text="Saat publik mengakses GET /jelajah (routes/web.php:39), ExploreController.php:27-42 mengeksekusi kueri Observation::where('status', 'verified')->get(). Data observasi yang baru disetujui langsung muncul di tab Peta dan Galeri (resources/js/pages/Jelajah.tsx:135-240).")
    
    add_paragraph(doc, bold_prefix="Penilaian Keutuhan Alur 2: ", text="Alur UTUH dari awal sampai akhir (Berfungsi secara statis).")
    
    out_path = os.path.join(BASE_DOCS_DIR, "04_Alur_Bisnis_Utama.docx")
    doc.save(out_path)
    print(f"Generated: {out_path}")

def build_05_auth():
    doc = create_base_document("BioNusantara | Bagian 5: Autentikasi dan Sesi")
    
    add_heading_1(doc, "5. Autentikasi dan Pengelolaan Sesi")
    
    # 5.1
    add_heading_2(doc, "5.1 Mekanisme Registrasi Akun Pengguna")
    add_paragraph(doc, (
        "Registrasi ditangani oleh Laravel Fortify (config/fortify.php:147) yang mendaftarkan endpoint POST /register. "
        "Pembuatan entitas user dikelola oleh CreateNewUser.php:20-32:"
    ))
    add_bullet_item(doc, bold_prefix="Aturan Validasi: ", text="name (required|string|max:255), email (required|email|max:255|unique:users), password (required|min:8 via PasswordValidationRules).")
    add_bullet_item(doc, bold_prefix="Nilai Bawaan (Defaults): ", text="Berdasarkan DDL migrasi 0001_01_01_000000_create_users_table.php:18-19, user otomatis memiliki role_id = 3 (Citizen Scientist) dan is_active = true.")
    add_bullet_item(doc, bold_prefix="Hashing Kata Sandi: ", text="Atribut password otomatis di-hash dengan algoritma Bcrypt 12 rounds melalui Eloquent cast 'password' => 'hashed' pada User.php:65.")
    add_bullet_item(doc, bold_prefix="Antarmuka Pengguna: ", text="resources/js/pages/auth/register.tsx.")
    
    # 5.2
    add_heading_2(doc, "5.2 Verifikasi Akun (Email Verification)")
    add_paragraph(doc, (
        "Model User mengimplementasikan interface MustVerifyEmail (User.php:13). Seluruh grup rute privat "
        "pada routes/web.php:50 dilindungi oleh middleware ganda Route::middleware(['auth', 'verified'])->group(...). "
        "Pengguna yang belum memverifikasi email akan dicegat dan diarahkan ke layar resources/js/pages/auth/verify-email.tsx "
        "(didaftarkan via FortifyServiceProvider.php:65-67)."
    ))
    
    # 5.3
    add_heading_2(doc, "5.3 Login, Logout, dan Reset Kata Sandi")
    add_paragraph(doc, bold_prefix="Login Kredensial: ", text="Ditampilkan via resources/js/pages/auth/login.tsx dan diproteksi rate limiter Fortify sebesar 5 percobaan per menit per kombinasi email/IP (FortifyServiceProvider.php:85-89).")
    add_paragraph(doc, bold_prefix="Logout: ", text="Ditangani endpoint POST /logout bawaan Fortify yang menginvaliasi session id dan meregenerasi token CSRF.")
    add_paragraph(doc, bold_prefix="Reset Kata Sandi: ", text="Permintaan tautan reset ditangani resources/js/pages/auth/forgot-password.tsx, sedangkan pembaruan sandi ditangani resources/js/pages/auth/reset-password.tsx melalui ResetUserPassword.php:21-30.")
    
    # 5.4
    add_heading_2(doc, "5.4 Integrasi Google OAuth 2.0 (Socialite)")
    add_paragraph(doc, (
        "Diimplementasikan pada SocialAuthController.php:16-67 dengan rute GET /auth/google dan GET /auth/google/callback:"
    ))
    add_bullet_item(doc, bold_prefix="User Baru: ", text="Jika email Google belum ada di database, sistem membuat user baru dengan role_id = 3, auth_provider = 'google', is_active = 1, password acak bcrypt(Str::random(16)), dan otomatis menandai email terverifikasi via $user->markEmailAsVerified() (SocialAuthController.php:35-46).")
    add_bullet_item(doc, bold_prefix="User Eksisting: ", text="Jika email sudah terdaftar sebelumnya, sistem menautkan google_id tanpa menimpa kata sandi lama (SocialAuthController.php:49-54).")
    add_bullet_item(doc, bold_prefix="Otorisasi Sesi: ", text="Pengguna langsung diautentikasi dengan Auth::login($user, true) dan diarahkan ke /dashboard.")
    
    # 5.5
    add_heading_2(doc, "5.5 Autentikasi Dua Faktor (Two-Factor Authentication / 2FA)")
    add_paragraph(doc, (
        "Fitur 2FA diaktifkan pada Fortify dengan opsi konfirmasi wajib Features::twoFactorAuthentication(['confirm' => true, 'confirmPassword' => true]) "
        "(config/fortify.php:150-154). Data tersimpan pada tabel users melalui migrasi 2025_08_14_170933_add_two_factor_columns_to_users_table.php "
        "(two_factor_secret, two_factor_recovery_codes, two_factor_confirmed_at). Pengaturan QR Code dikelola di "
        "resources/js/pages/settings/two-factor.tsx dan tantangan OTP login di resources/js/pages/auth/two-factor-challenge.tsx."
    ))
    
    # 5.6
    add_heading_2(doc, "5.6 Pengelolaan Sesi (Session Management)")
    add_paragraph(doc, bold_prefix="Driver Sesi: ", text="Menggunakan database driver (config/session.php:20 dan .env.example:30 pada kunci SESSION_DRIVER).")
    add_paragraph(doc, bold_prefix="Skema Tabel: ", text="Tabel sessions (0001_01_01_000000_create_users_table.php:33-40) mencatat id, user_id, ip_address, user_agent, payload, dan last_activity.")
    add_paragraph(doc, bold_prefix="Masa Kedaluwarsa: ", text="Ditetapkan selama 120 menit tidak aktif (config/session.php:33).")
    add_paragraph(doc, bold_prefix="Keamanan Cookie: ", text="Enkripsi cookie aktif secara global di bootstrap/app.php:18 (kecuali appearance dan sidebar_state), serta flag HttpOnly = true (config/session.php:147) dan SameSite = 'lax' (config/session.php:171) untuk memitigasi risiko pencurian sesi.")
    
    out_path = os.path.join(BASE_DOCS_DIR, "05_Autentikasi_dan_Sesi.docx")
    doc.save(out_path)
    print(f"Generated: {out_path}")

def build_06_tidak_dapat_dipastikan():
    doc = create_base_document("BioNusantara | Bagian 6: Hal Tidak Dapat Dipastikan")
    
    add_heading_1(doc, "6. Hal yang Tidak Dapat Dipastikan")
    add_paragraph(doc, (
        "Sesuai prinsip kepatuhan dan integritas analisis teknis, terdapat beberapa batasan yang tidak dapat "
        "dipastikan secara mutlak karena kode tidak dijalankan di server aktif dan berkas lingkungan produksi (.env) "
        "tidak dibaca:"
    ))
    
    limitations = [
        ("Validitas & Ketersediaan Endpoint AI Eksternal", 
         "Pada ObservationController.php:84, kode memanggil http://127.0.0.1:5000/predict. Karena dilarang menjalankan server Python atau melakukan network probe aktif, tidak dapat dipastikan apakah service AI tersebut saat ini sedang aktif atau memiliki skema respons JSON yang persis sama dengan ekspektasi controller (prediction, category). Namun, mekanisme penanganan kegagalan (fail-soft graceful degradation) terbukti siap di baris 104-107."),
        
        ("Kredensial Aktif Google OAuth", 
         "Berkas .env tidak dibaca sesuai aturan keamanan; hanya berkas .env.example yang dikonfirmasi memiliki kunci konfigurasi GOOGLE_CLIENT_ID dan GOOGLE_CLIENT_SECRET. Oleh karena itu, fungsionalitas live Google login belum dapat dipastikan dapat terhubung langsung ke Google API tanpa pengujian dinamis di lingkungan aktif."),
         
        ("Kesiapan Alur Eksekusi Migrasi Fisik", 
         "Perintah php artisan migrate dan db:seed dilarang dijalankan. Oleh sebab itu, eksekusi fisik skema pada SQLite/MySQL belum diuji secara langsung, meskipun struktur DDL dan indeks telah diverifikasi sintaksnya (php -l lolos 100%).")
    ]
    
    for title, desc in limitations:
        add_callout_box(doc, desc, bold_title=title + ":")
        
    out_path = os.path.join(BASE_DOCS_DIR, "06_Hal_Tidak_Dapat_Dipastikan.docx")
    doc.save(out_path)
    print(f"Generated: {out_path}")

if __name__ == "__main__":
    print("Starting generation of Word documents...")
    build_00_cover()
    build_01_identitas()
    build_02_peran()
    build_03_fitur()
    build_04_alur()
    build_05_auth()
    build_06_tidak_dapat_dipastikan()
    print("All documents generated successfully!")

