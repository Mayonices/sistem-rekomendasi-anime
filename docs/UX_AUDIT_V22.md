# NOCTURNE V22 — Repository & UX Audit

**Tanggal audit:** 23 November 2026  
**Cakupan:** V22-00, baseline V22-01, dan baseline V22-02  
**Sumber kebenaran:** checkout lokal `C:\Project S7\anime-atlas`

## 1. Status verifikasi

| Area                      | Status                   | Bukti                                                                          |
| ------------------------- | ------------------------ | ------------------------------------------------------------------------------ |
| Dokumen PRD dan kickoff   | Terverifikasi            | `docs/PRD_NOCTURNE_CODEX_UIUX_V22.md`, `docs/CODEX_KICKOFF_PROMPT.md`          |
| Stack aplikasi            | Terverifikasi            | Laravel 13, Inertia React/TypeScript, Vite Plus, Tailwind 4, PHP 8.4           |
| Route Laravel             | Terverifikasi            | `php.bat artisan route:list --except-vendor`: 64 route                         |
| Build frontend baseline   | Terverifikasi            | `npm.cmd run build`; `public/build/manifest.json` tersedia                     |
| TypeScript baseline       | Konflik, lalu diperbaiki | Opsi Inertia v2 pada `router.reload` gagal terhadap tipe Inertia v3            |
| Git                       | Tidak tersedia           | Direktori tidak dikenali sebagai repository Git; tidak dilakukan `git init`    |
| Screenshot desktop/mobile | Tertunda                 | Browser access host tidak dapat memastikan URL Windows secara aman             |
| Audit visual langsung     | Tertunda                 | Temuan visual pada dokumen ini berasal dari source/CSS, bukan klaim screenshot |

Tidak ada migrasi, seed, truncate, penghapusan data, perubahan middleware, atau perubahan algoritma rekomendasi selama audit.

## 2. Inventaris route aktual

### Guest

| Method   | Route               | Tujuan                                                        |
| -------- | ------------------- | ------------------------------------------------------------- |
| GET      | `/`                 | Beranda publik dari data anime aktual                         |
| GET      | `/anime`            | Katalog, pencarian, genre, tahun, sorting, filter rating User |
| GET      | `/anime/{anime}`    | Detail anime publik                                           |
| GET/POST | Fortify auth routes | Masuk, daftar, dan keluar; dikelola Fortify                   |

`AnimeController` membatasi detail pada anime published, non-adult, dan audience `GENERAL`/`TEEN`. Katalog memakai `publicVisible()` dan pagination 12 item.

### User

Semua route berikut berada di middleware `auth` + `EnsureActive`; route privat User juga memakai `EnsureUser`.

| Method      | Route                       | Tujuan                    |
| ----------- | --------------------------- | ------------------------- |
| GET         | `/user/dashboard`           | Dashboard utama User      |
| GET         | `/user/onboarding`          | Onboarding preferensi     |
| POST        | `/user/onboarding/complete` | Menyimpan onboarding      |
| POST        | `/user/onboarding/skip`     | Melewati onboarding       |
| GET         | `/user/rating-center`       | Rating Center v17         |
| POST        | `/user/rating-center`       | Batch rating v17          |
| GET         | `/me`                       | Koleksi dan preferensi    |
| GET         | `/me/recommendations`       | Rekomendasi personal      |
| POST        | `/me/preferences`           | Preferensi genre          |
| POST/DELETE | `/anime/{anime}/rating`     | Rating individual         |
| POST        | `/anime/{anime}/list`       | Watchlist/status menonton |
| POST        | `/anime/{anime}/favorite`   | Favorit                   |
| POST        | `/anime/{anime}/hide`       | Sembunyikan rekomendasi   |

`/dashboard` hanya mengarahkan berdasarkan role; Dashboard User tetap pintu masuk utama.

### Admin operasional

Semua route Admin memakai `auth` + `EnsureActive` + `EnsureAdmin`.

| Area            | Route utama             | Operasi                             |
| --------------- | ----------------------- | ----------------------------------- |
| Ringkasan       | `/admin`                | Statistik dan model runs            |
| Anime           | `/admin/anime`          | List, create, edit, update, archive |
| Arsip anime     | `/admin/anime/archived` | List arsip dan restore              |
| Genre           | `/admin/anime/genres`   | Tambah genre                        |
| Pengguna        | `/admin/users`          | List dan toggle status              |
| Dataset & Impor | `/admin/import`         | Form dan proses CSV                 |
| Model           | `/admin/models`         | Konfigurasi, rebuild, evaluate      |
| Evaluasi lama   | `/admin/research`       | Laporan evaluasi v8C                |

### Admin Research Hub

| Versi | Route                             | Operasi tersedia                         |
| ----- | --------------------------------- | ---------------------------------------- |
| v16   | `/admin/research/simulation`      | index, generate, delete, ratings, report |
| v18   | `/admin/research/hybrid-weights`  | index, run, CSV, report                  |
| v19   | `/admin/research/hyperparameters` | index, run, CSV, report                  |
| v20   | `/admin/research/results`         | index, JSON, CSV, Markdown               |
| v21   | `/admin/research/real-cohort`     | index, run, report, CSV                  |

## 3. Status fitur v16–v21

| Fitur                | Route | Controller/service | Page/CSS |             Test |                       Report aktual | Status                      |
| -------------------- | ----: | -----------------: | -------: | ---------------: | ----------------------------------: | --------------------------- |
| v16 Synthetic        |   Ada |                Ada |      Ada |              Ada |                                 Ada | **Present, route-verified** |
| v17 Rating Center    |   Ada |                Ada |      Ada | Feature test ada |                                 N/A | **Present, route-verified** |
| v18 Hybrid weights   |   Ada |                Ada |      Ada |              Ada |                                 Ada | **Present, route-verified** |
| v19 Hyperparameters  |   Ada |                Ada |      Ada |              Ada |                                 Ada | **Present, route-verified** |
| v20 Research results |   Ada |                Ada |      Ada |              Ada | Dikompilasi dari laporan kompatibel | **Present, route-verified** |
| v21 Real cohort      |   Ada |                Ada |      Ada |              Ada |                                 Ada | **Present, route-verified** |

Laporan v16/v18/v19 tersimpan dengan fingerprint yang sama pada snapshot yang diperiksa. v16 dilabeli `SYNTHETIC_ONLY`; v21 dilabeli `ADMIN_DECLARED_REAL_COHORT_EXPLORATORY`. Identitas peserta tidak disalin ke dokumen audit ini.

## 4. Layout dan komponen UI

### Layout aktif

- `components/atlas/shell.tsx`: shell Guest dan halaman publik.
- `layouts/UserLayout.tsx` → `components/portal/PortalFrame.tsx`: shell User.
- `layouts/AdminLayout.tsx` → `components/portal/PortalFrame.tsx`: shell Admin.
- `components/navigation/NocturneHeader.tsx`: header bersama ketiga role.
- Layout starter kit masih dipakai oleh halaman auth/settings, tetapi tidak menjadi navigasi portal Guest/User/Admin.

### Komponen yang layak dipertahankan

- `NocturneHeader`: sudah menjadi satu sumber header dan tepat untuk diperbaiki, bukan digandakan.
- `NocturneProfileMenu`: sudah menutup melalui outside click/Escape dan memuat akses Rating Center.
- `AnimeCard`: menggunakan data aktual serta fallback poster.
- `rating-source.tsx` dan `recommendation-why.tsx`: memisahkan sumber rating dan alasan rekomendasi.
- `PortalFrame`: flash/error live region dan skip link sudah tersedia.
- `UserLayout` dan `AdminLayout`: pemisahan ruang kerja tanpa mengubah otorisasi backend.

### Artefak/komponen yang perlu diawasi

- `pages/admin/index.tsx` dan `components/atlas/admin-nav.tsx` tampak sebagai implementasi lama; controller aktual merender `admin/dashboard`.
- Komponen starter sidebar masih ada di repository, tetapi portal aktif memakai top navigation. CSS lama memiliki selector defensif untuk menyembunyikan sidebar bila terbungkus.
- Beberapa halaman lama dan file `.backup_*` berada di tree sumber; tidak dihapus pada V22.

## 5. Struktur navigasi sebelum V22-02

### Guest

`Beranda` → `Jelajahi Anime` → auth actions. Struktur sudah sederhana dan sesuai route publik.

### User

Sebelum perubahan: `Dashboard` → `Jelajahi Anime` → `Rekomendasi` → `Koleksi & Preferensi`.  
Konflik P0: Rating Center v17 aktif tetapi tidak muncul pada navigasi utama.

### Admin

Sebelum perubahan: `Console` → `Kelola Anime` → `Arsip Anime` → `Kelola User` → `Impor Dataset` → `Model & Evaluasi` → `Evaluasi Riset`.  
Konflik P0: nama menu berorientasi implementasi, arsip mengambil slot utama, dan v16–v21 tidak dapat ditemukan langsung dari header.

## 6. Audit stylesheet

### Fondasi dan shell

- `app.css`: token starter-kit Tailwind/shadcn.
- `atlas.css`: shell publik dan komponen katalog/detail/form lama.
- `portals.css`: portal role lama; masih memuat aturan sidebar yang tidak aktif.
- `nocturne-refresh.css`: override visual global NOCTURNE.
- `nocturne-topnav.css`: implementasi top navigation lama.
- `nocturne-navigation.css`: header aktif bersama.

### Stylesheet fitur/versioned

- User: dashboard v14, explainability v13, onboarding v12, rating v6, Rating Center v17, discovery v11, user experience.
- Admin: genre modal, hybrid v18, hyperparameters v19, simulation v16, results v20, real cohort v21, research.
- Operasional: local images, upgrade v5.

### Risiko duplikasi

1. Token warna memiliki beberapa nama (`--bg`, `--surface`, `--surface2`, `--surface-2`, `--portal-*`) dan nilai berbeda.
2. User memakai lavender sementara Admin memakai teal; instruksi V22 meminta satu aksen primer yang konsisten.
3. Ukuran teks operasional banyak berada pada 9–12px, di bawah sasaran 14px untuk label yang sering digunakan.
4. Radius, border, shadow, dan durasi motion tersebar sebagai literal.
5. `atlas.css`, `nocturne-refresh.css`, `portals.css`, dan feature CSS dapat saling override berdasarkan urutan import.
6. Gradient/glow dan panel dekoratif masih lebih banyak daripada arah V22; perlu migrasi bertahap, bukan penghapusan massal.

## 7. Audit tipografi, spacing, warna, dan responsive

### Terverifikasi dari source

- Font UI utama sudah mengarah ke Segoe UI Variable/Inter/system; display memakai Georgia.
- Container lama bervariasi 1360–1600px.
- Spacing memakai banyak nilai literal meskipun mayoritas dekat skala 4/8/12/16/24/32/48.
- Public poster grid memiliki breakpoint 820px dan 570px; portal/topnav memiliki breakpoint berbeda 1050/1120/1220/1320px.
- Focus-visible dan reduced-motion sudah ada pada beberapa shell, tetapi tidak berasal dari satu token.
- Mobile nav lama menutup setelah navigasi, tetapi belum memiliki backdrop dan penutupan Escape pada header utama.

### Masih memerlukan verifikasi visual

- Overflow aktual pada 360/390/768/1024/1440px.
- Kontras aktual setelah seluruh urutan CSS diterapkan.
- Posisi dropdown terhadap viewport dan content stacking.
- Layout shift poster dan kondisi gambar gagal.
- Keyboard order lengkap dan perilaku focus return seluruh menu.
- Screenshot before/after Guest/User/Admin.

## 8. Prioritas temuan

### P0

1. Rating Center v17 tidak dapat ditemukan dari navigasi User utama.
2. Modul penelitian Admin tidak memiliki Research Hub yang terstruktur.
3. Token visual terfragmentasi dan aksen role tidak konsisten.
4. Typecheck baseline gagal akibat opsi `router.reload` yang sudah dihapus dari Inertia v3.
5. QA visual tertunda karena browser automation tidak dapat memastikan URL dengan aman.

### P1

1. Browse/detail/rating masih memakai label 9–12px pada beberapa bagian penting.
2. Rating Center perlu audit draft lintas pagination/filter dan feedback queue melalui browser.
3. Admin Dashboard mengulang operasi cepat dan aktivitas model dalam lebih dari satu blok.
4. Research Hub page `/admin/research` belum menjadi indeks v16–v21; navigasi baru menyelesaikan discoverability, bukan seluruh konten hub.
5. Banyak halaman mencampur Bahasa Indonesia dan microcopy Bahasa Inggris.
6. Empty/error/loading state belum memakai primitive shared secara konsisten.

### P2

1. Hero publik dan dekorasi orbital/glow perlu direduksi setelah screenshot tersedia.
2. Arrow glyph dan ikon dekoratif masih banyak pada halaman lama.
3. Stylesheet lama/topnav/sidebar yang tidak aktif perlu dibersihkan hanya setelah regression QA.
4. Halaman source lama yang tidak dirender perlu dipetakan sebelum penghapusan apa pun.

## 9. Risiko perubahan

| Risiko                                  | Mitigasi                                                                                                     |
| --------------------------------------- | ------------------------------------------------------------------------------------------------------------ |
| Override CSS memengaruhi feature pages  | Foundation baru di-scope ke `.atlas-app` dan `.noct-portal--topnav`; stylesheet lama tidak dihapus           |
| Dropdown menutup akses menu pada mobile | Mobile merender Research Hub sebagai daftar langsung, bukan nested popup                                     |
| Active state salah pada nested route    | Matching menggunakan path exact/prefix dan query dihapus sebelum perbandingan                                |
| Otorisasi dianggap berasal dari UI      | Semua route dan middleware backend dipertahankan; header hanya navigation affordance                         |
| Polling rekomendasi berubah             | Hanya opsi tipe usang dihapus; Inertia v3 `reload()` sendiri menetapkan `preserveScroll` dan `preserveState` |
| Tidak ada Git rollback                  | Backup file dibuat sebelum edit; tidak ada database yang disentuh                                            |

## 10. Implementasi V22-00 → V22-02

### V22-00 — selesai secara source/build

- Route dan modul diinventaris.
- Baseline build dan typecheck dijalankan.
- Status visual ditandai tertunda, bukan diklaim lulus.
- Backup: `backups/v22_20261123_pre_foundations/`.

### V22-01 — fondasi diimplementasikan

- Token semantik baru: `nocturne-tokens.css`.
- Foundation scoped baru: `nocturne-foundation.css`.
- Aksen tunggal muted lavender, focus token, status semantic, spacing/radius/motion/container.
- Normalisasi minimum button/input/focus/empty state dan reduced-motion tanpa menghapus CSS lama.

### V22-02 — navigasi diimplementasikan

- User: Dashboard tetap pertama; Rating Center ditambahkan setelah Koleksi.
- Admin: `Ringkasan`, `Anime`, `Pengguna`, `Dataset & Impor`, `Model`, `Penelitian`.
- Desktop Admin: Research Hub dengan lima modul terverifikasi.
- Mobile Admin: daftar Research Hub langsung agar tidak membuat nested interaction.
- Mobile: backdrop, Escape, close-after-navigation, focus kembali ke toggle.
- CTA header tidak memakai gradient atau arrow dekoratif.

## 11. Rollback aman

File sebelum perubahan tersedia di:

`backups/v22_20261123_pre_foundations/`

Rollback dilakukan dengan menyalin kembali file dengan struktur path yang sama, lalu menghapus hanya dua file baru berikut jika seluruh V22-01 dibatalkan:

- `resources/css/nocturne-tokens.css`
- `resources/css/nocturne-foundation.css`

Jangan menggunakan reset database, migrate fresh, seed, atau penghapusan storage sebagai mekanisme rollback UI.

## 12. Milestone berikutnya

1. V22-03: verifikasi dan perbaiki draft/save/queue state Rating Center.
2. V22-04: Browse, AnimeCard, detail, poster fallback, filter/empty state.
3. V22-05: rapikan hierarki Dashboard dan Recommendations tanpa mengubah payload rekomendasi.
4. V22-06: ubah `/admin/research` menjadi hub konten yang mengidentifikasi tipe dataset dan status laporan.
5. V22-08: browser QA dan screenshot saat akses browser dapat diverifikasi dengan aman.
