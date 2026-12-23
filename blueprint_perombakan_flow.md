# Blueprint Perombakan Alur Bisnis Psikotes (UTest Laravel)

Dokumen ini merancang ulang arsitektur aplikasi dari alur lama (registrasi manual + aktivasi admin + pengaturan tes global) menjadi platform psikotes berbasis **Sesi Psikotes** dengan dua pintu akses (**By Invitation** & **By Code**), autentikasi peserta **passwordless**, dan **paket tes modular**.

---

## 1. Keputusan Arsitektur yang Disepakati

| Aspek | Keputusan |
|---|---|
| **Autentikasi Peserta** | **Passwordless** — peserta tidak perlu register/login akun; masuk lewat link unik atau kode sesi + verifikasi identitas (email / No. HP). |
| **Metode Akses per Sesi** | **Eksklusif** — setiap 1 Sesi Psikotes memilih salah satu: `invitation` (By Invitation) **atau** `code` (By Code). |
| **Pengiriman Undangan** | **Email otomatis (SMTP + Laravel Queue)** disertai fitur **copy link & export daftar link (CSV)** untuk pengiriman manual. |
| **Strategi Database** | **Migrasi bertahap** — bank soal lama (`tbl_soal`, `tbl_soal_2`, `disc_personalities`, `papi_questions`) dipertahankan; seluruh entitas sesi, undangan, peserta, dan attempt menggunakan skema tabel baru yang ternormalisasi. |
| **Auth HR / Admin** | Tetap menggunakan autentikasi Laravel standar (`tbl_user` / role Admin/HR), terpisah dari sesi pengerjaan peserta. |

---

## 2. Alur Bisnis End-to-End

```mermaid
flowchart TD
    A["HR Membuat Sesi Psikotes (Paket Tes, Jadwal, Aturan)"] --> B{"Pilih Metode Akses"}

    B -->|"By Invitation"| C1["Input / Import Peserta (CSV)"]
    C1 --> C2["Generate Link Unik per Peserta"]
    C2 --> C3["Kirim Undangan (Email SMTP / Copy & Export Link)"]
    C3 --> C4["Peserta Membuka Link Unik"]

    B -->|"By Code"| D1["Generate Kode Sesi Unik"]
    D1 --> D2["Atur Kuota Peserta"]
    D2 --> D3["Bagikan Kode Akses"]
    D3 --> D4["Peserta Memasukkan Kode di Portal Akses"]

    C4 --> E["Validasi Akses & Identitas (Cek Jadwal, Kuota, Resume)"]
    D4 --> E

    E --> F["Lengkapi Profil Peserta"]
    F --> G["Persetujuan (NDA/Aturan) & Instruksi (+ Cek Kamera jika aktif)"]
    G --> H["Pengerjaan Psikotes Modular (Timer Server + Autosave)"]
    H --> I["Submit Psikotes (Manual / Auto-Submit)"]
    I --> J["Scoring Otomatis & Laporan Hasil per Sesi (HR)"]
```

---

## 3. Skema Database Baru (ERD)

Bank soal yang sudah ada (`tbl_soal`, `tbl_soal_2`, `disc_personalities`, `papi_questions`) tetap dipakai sebagai sumber soal. Tabel baru berikut mengelola siklus hidup sesi hingga hasil scoring:

```mermaid
erDiagram
    test_modules ||--o{ test_session_modules : "included in"
    test_sessions ||--o{ test_session_modules : "contains"
    test_sessions ||--o{ session_invitations : "has"
    test_sessions ||--o{ test_attempts : "has"
    participants ||--o{ test_attempts : "takes"
    session_invitations |o--o| test_attempts : "redeemed by"
    test_attempts ||--o{ attempt_module_states : "tracks"
    test_session_modules ||--o{ attempt_module_states : "instantiated as"

    test_modules {
        bigint id PK
        string code UK "tes1, tes2, disc, papi"
        string name
        string description
        int default_duration_minutes
        boolean is_active
    }

    test_sessions {
        bigint id PK
        string title
        text description
        enum access_method "invitation | code"
        string access_code UK "nullable, khusus By Code"
        int quota "nullable, khusus By Code"
        datetime starts_at
        datetime ends_at
        enum status "draft | scheduled | active | closed"
        json rules "require_camera, shuffle, rules_text, dll"
        bigint created_by FK
    }

    test_session_modules {
        bigint id PK
        bigint test_session_id FK
        bigint test_module_id FK
        int sort_order
        int duration_minutes
        int min_score "nullable"
        json config "pengaturan spesifik modul"
    }

    session_invitations {
        bigint id PK
        bigint test_session_id FK
        string name
        string email
        string phone "nullable"
        string token UK "random 64-char"
        enum status "pending | sent | opened | used | revoked"
        datetime sent_at
        datetime opened_at
        datetime expires_at
    }

    participants {
        bigint id PK
        string email UK
        string phone "nullable"
        string nama
        date tgl_lahir "nullable"
        string jk "nullable"
        text alamat "nullable"
        string pendidikan "nullable"
        string posisi_dilamar "nullable"
    }

    test_attempts {
        bigint id PK
        bigint test_session_id FK
        bigint participant_id FK
        bigint session_invitation_id FK "nullable"
        string attempt_token UK "cookie/session resume"
        enum status "verified | profile_completed | consented | in_progress | submitted | scored | expired"
        datetime consented_at
        datetime started_at
        datetime submitted_at
        json webcam_photos "path foto verifikasi & per subtes"
        string ip_address
        string user_agent
    }

    attempt_module_states {
        bigint id PK
        bigint test_attempt_id FK
        bigint test_session_module_id FK
        enum status "pending | in_progress | completed | timed_out"
        datetime started_at
        datetime ends_at
        datetime submitted_at
        json answers "jawaban mentah per subtes"
        decimal score "nullable"
        boolean passed "nullable"
        json result_summary "detail scoring (benar/salah/DISC/PAPI)"
    }
```

> [!TIP]
> Menyimpan `answers` dan `result_summary` dalam format terstruktur per `attempt_module_states` membuat sistem **tidak lagi terbatas pada 1 peserta = 1 kali tes**. Kandidat yang sama dapat mengikuti sesi rekrutmen berbeda di masa depan tanpa menimpa riwayat tes sebelumnya.

---

## 4. State Machine & Keamanan Alur Peserta

### A. Status Sesi (`TestSessionStatus` Enum)
1. **`Draft`**: HR sedang menyusun paket tes, jadwal, aturan, dan daftar undangan. Peserta belum bisa masuk.
2. **`Scheduled`**: Sesi dipublikasikan, namun waktu sekarang masih `< starts_at`. Peserta yang mencoba masuk mendapat info jadwal mulai.
3. **`Active`**: Waktu berada di rentang `starts_at <= now <= ends_at` (atau diaktifkan manual). Peserta dapat mengakses sesi.
4. **`Closed`**: Waktu melewati `ends_at` atau ditutup manual oleh HR. Peserta baru tidak bisa masuk; attempt yang masih berjalan otomatis disubmit.

### B. Status Pengerjaan Peserta (`AttemptStatus` Enum)
```mermaid
stateDiagram-v2
    [*] --> Verified : Validasi Link / Kode + Identitas
    Verified --> ProfileCompleted : Simpan Profil Peserta
    ProfileCompleted --> Consented : Setuju Aturan + Foto Verifikasi
    Consented --> InProgress : Mulai Subtes Pertama
    InProgress --> Submitted : Semua Subtes Selesai / Waktu Habis
    Submitted --> Scored : ScoringService Menghitung Hasil
    InProgress --> Expired : Sesi Ditutup / Batas Waktu Terlewati
```

Setiap route peserta dilindungi oleh **Middleware `EnsureValidAttempt`** yang:
- Membaca `attempt_token` dari encrypted HTTP-only cookie / session Laravel.
- Memastikan peserta tidak bisa melompati tahap (misal langsung membuka `/tes/run` sebelum `Consented`, atau kembali mengubah jawaban setelah `Submitted`).

### C. Penanganan Edge Cases Kritis
1. **Proteksi Kuota (*By Code*)**: Saat peserta baru mengklaim kode sesi, query menggunakan `DB::transaction()` + `TestSession::lockForUpdate()` untuk menghitung jumlah attempt aktif agar tidak terjadi *race condition* melebihi `quota`.
2. **Resume / Koneksi Terputus**:
   - *By Invitation*: Peserta cukup klik ulang link undangan yang sama → sistem mencocokkan `invitation_id` → langsung diarahkan ke step terakhir sesuai status `test_attempts`.
   - *By Code*: Peserta memasukkan kode sesi + email yang sama → sistem mendeteksi `(test_session_id, participant_id)` sudah ada → langsung **resume** tanpa memakan kuota baru.
3. **Timer Server-Side**: Saat peserta menekan "Mulai Subtes", server mencatat `started_at` dan `ends_at = now + duration_minutes`. Frontend menampilkan countdown berdasarkan selisih `ends_at - server_now`, sehingga refresh halaman atau manipulasi jam perangkat tidak bisa menambah waktu.
4. **Autosave Jawaban**: Setiap perubahan jawaban dikirim secara periodik/debounced ke endpoint autosave agar jawaban aman jika listrik/internet mati.

---

## 5. Peta Halaman & Route (Laravel + Inertia Vue 3)

### Area HR / Admin (`/admin/...`)
| Route | Halaman Vue | Fungsi |
|---|---|---|
| `GET /admin/sessions` | `Admin/Sessions/Index.vue` | Daftar semua sesi psikotes, filter status, ringkasan kuota/peserta |
| `GET /admin/sessions/create` | `Admin/Sessions/Form.vue` | Buat sesi: pilih paket tes (drag/urutkan + durasi), jadwal, aturan, metode akses |
| `GET /admin/sessions/{id}` | `Admin/Sessions/Show.vue` | Detail sesi: kelola undangan (input/import CSV, kirim email, copy/export link) atau tampilkan kode & kuota |
| `GET /admin/sessions/{id}/results` | `Admin/Sessions/Results.vue` | Tabel hasil & scoring seluruh peserta di sesi tersebut, filter lulus/tidak, export laporan |
| `GET /admin/attempts/{id}` | `Admin/Attempts/Show.vue` | Detail hasil 1 peserta (Tes 1, Tes 2, grafik DISC, PAPI, foto webcam) |
| `/admin/soal/*` | `Admin/KelolaSoal/*` | Bank soal yang sudah ada (dipertahankan & dirapikan) |

### Area Peserta (Public + Passwordless Session)
| Route | Halaman Vue | Tahap Flow |
|---|---|---|
| `GET /akses` | `Participant/AccessCode.vue` | Portal masukkan **Kode Sesi** (*By Code*) |
| `GET /invite/{token}` | `Participant/InviteVerify.vue` | Landing **Link Unik** (*By Invitation*) |
| `POST /akses/verify` | *(Action)* | **Validasi akses & identitas** (cek jadwal, kuota, resume) |
| `GET /sesi/profil` | `Participant/Profile.vue` | **Lengkapi profil peserta** (pre-filled jika *By Invitation*) |
| `GET /sesi/persetujuan` | `Participant/Consent.vue` | **Persetujuan & instruksi** + verifikasi webcam (jika diwajibkan aturan sesi) |
| `GET /sesi/kerjakan` | `Participant/TestRunner.vue` | **Pengerjaan psikotes** (lobby subtes → pengerjaan Tes 1 / Tes 2 / DISC / PAPI + timer + autosave) |
| `POST /sesi/submit` | *(Action)* | **Submit psikotes** & trigger scoring |
| `GET /sesi/selesai` | `Participant/Completed.vue` | Halaman konfirmasi selesai (opsi tampilkan ringkasan atau hanya ucapan terima kasih sesuai aturan sesi) |

---

## 6. Roadmap Implementasi Bertahap

Agar perombakan besar ini rapi, aman, dan teruji di setiap tahap:

- **Fase 1 — Fondasi Database & Domain**: Buat migrations untuk 7 tabel baru, Eloquent Models, PHP 8 Enums (`AccessMethod`, `TestSessionStatus`, `InvitationStatus`, `AttemptStatus`, `ModuleStatus`), dan Seeder `test_modules` (`tes1`, `tes2`, `disc`, `papi`).
- **Fase 2 — Manajemen Sesi HR**: CRUD Sesi Psikotes, konfigurasi paket tes & aturan, generate kode sesi unik & kuota, kontrol publikasi sesi (`draft` → `active` → `closed`).
- **Fase 3 — Sistem Undangan (*By Invitation*)**: Input peserta manual, import CSV, generate token link unik, Mailable + Queue pengiriman email undangan, tracking status undangan, serta copy/export CSV link.
- **Fase 4 — Portal Akses & Onboarding Peserta**: Halaman `/akses` & `/invite/{token}`, validasi identitas & proteksi kuota atomik, middleware `EnsureValidAttempt`, halaman Lengkapi Profil, dan halaman Persetujuan + Instruksi (+ cek kamera).
- **Fase 5 — Modular Test Runner**: Membungkus 4 modul tes yang sudah ada (Tes 1, Tes 2, DISC, PAPI) ke dalam alur pengerjaan berbasis `attempt_module_states`, lengkap dengan timer server-side, autosave, dan auto-submit.
- **Fase 6 — Scoring Engine & Laporan HR per Sesi**: Adaptasi `ScoringService` agar menghitung skor dari `attempt_module_states`, dashboard perbandingan hasil peserta per sesi, detail laporan individu, serta test suite (PHPUnit Feature Tests) untuk seluruh alur kritis.

---

> [!IMPORTANT]
> Silakan tinjau blueprint di atas. Jika ada penyesuaian (misalnya: field profil peserta yang wajib diisi, aturan anti-curang tertentu, atau apakah peserta boleh melihat hasil skornya setelah selesai), beri tahu saya agar bisa disesuaikan sebelum kita mulai eksekusi **Fase 1**.
