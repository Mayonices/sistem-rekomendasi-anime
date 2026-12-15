# PRODUCT REQUIREMENTS DOCUMENT — NOCTURNE
## V22 · Design System, UX Refinement & Codex Handoff

| Atribut | Spesifikasi |
|---|---|
| Produk | NOCTURNE — Sistem Rekomendasi Anime |
| Judul penelitian | Penerapan Metode Hybrid User-Based Collaborative Filtering dan Content-Based Filtering pada Sistem Rekomendasi Anime |
| Versi dokumen | PRD v22.0 · 23 November 2026 |
| Jenis pekerjaan | Audit UX, perancangan sistem desain, refactor frontend bertahap, pengujian |
| Pengguna dokumen | Codex / developer yang memegang akses ke repository lokal |
| Direktori proyek pengguna | `C:\Project S7\anime-atlas` (verifikasi ulang di mesin target) |
| Target aplikasi | Laravel + Inertia React/TypeScript, Vite, PHP Herd, MariaDB/MySQL, Windows lokal |
| Status | Spesifikasi untuk implementasi; **bukan** klaim bahwa v22 telah dikodekan |

> **Instruksi pertama untuk Codex:** repository lokal adalah *source of truth*. Dokumen ini disusun dari sejarah pengembangan, berkas patch, dan hasil audit yang tersedia, bukan dari inspeksi checkout laptop yang sedang berjalan. Jangan berasumsi semua paket pernah dipasang. Mulailah dengan audit read-only, daftar route aktual, screenshot awal, dan cek perubahan Git sebelum mengedit apa pun.

---

## 1. Ringkasan eksekutif

NOCTURNE adalah web discovery dan rekomendasi anime **offline-first**, bukan layanan streaming. Produk mempunyai tiga pengalaman: **Guest** menelusuri katalog; **User** menilai anime, menyusun koleksi, serta menerima rekomendasi personal; **Admin** mengelola katalog, akun, dataset, model, dan penelitian. Mesin rekomendasi memakai **User-Based Collaborative Filtering (UBCF)** dan **Content-Based Filtering (CBF)** melalui pembobotan hybrid adaptif dengan fallback berdasarkan ketersediaan sinyal.

Sistem telah berkembang secara bertahap dan memiliki beberapa halaman serta stylesheet tambahan. Risiko fase berikutnya bukan kekurangan fitur semata, tetapi **fragmentasi visual, navigasi, pengelolaan state, dan hierarki konten**. V22 harus memperbaiki kualitas produk tanpa merekayasa ulang hasil penelitian atau menambah modul yang tidak diperlukan.

**Prinsip inti:** desain harus tampak dirancang dengan sengaja oleh tim produk, bukan seperti keluaran template dashboard AI. Setiap keputusan visual harus membantu menemukan anime, memberi rating, memahami rekomendasi, atau membaca data penelitian.

### Keputusan produk yang tidak boleh dibatalkan secara diam-diam

1. **Navbar satu sumber** dan berbeda menurut role; jangan menghidupkan sidebar starter kit lama atau membuat navbar halaman yang saling bertentangan.
2. Pada pengalaman **User**, `Dashboard` adalah pintu masuk utama dan tampil paling kiri; jangan menambahkan menu `Beranda` yang redundan pada navigasi User.
3. **Guest** dapat menjelajah katalog publik tanpa login; fitur pribadi memerlukan login.
4. **Admin** memiliki ruang kerja yang jelas berbeda dari User, tetapi identitas visual NOCTURNE tetap konsisten.
5. Rating pribadi skala **1–10**; rating komunitas internal dipisahkan dari skor eksternal. Jangan memberi nilai default yang terpilih diam-diam.
6. Preferensi genre merupakan sinyal CBF; rating User memengaruhi UBCF/CBF berdasarkan logika yang ada.
7. Data **SYNTHETIC_ONLY** (v16–v20) tidak boleh digabung atau dilabeli sebagai data responden nyata (v21).
8. v15 Auto Queue Windows **dibatalkan oleh pengguna**. Jangan memasang Task Scheduler/service/cron tanpa permintaan baru.
9. Perubahan UI **tidak otomatis** mengganti bobot atau hyperparameter engine produksi dengan angka eksperimen v18/v19.
10. Tidak boleh menjalankan perintah destruktif seperti `migrate:fresh`, `db:wipe`, atau menghapus rating dan snapshot riset.

## 2. Status yang diketahui vs harus diverifikasi

| Area | Bukti yang sudah tersedia | Tugas verifikasi Codex |
|---|---|---|
| Katalog | Audit pernah menunjukkan 46 anime publik dan 46 vektor setelah rebuild | Baca jumlah dan kualitas katalog **saat ini**; jangan hard-code `46` |
| Rating/Queue | 64 rating pada audit sebelumnya; queue database `retry_after=1200`; worker tidak dibuat permanen | Cek status saat ini, jangan mengklaim worker aktif hanya karena antrean kosong |
| v16 Synthetic Lab | Laporan 30 dummy User, 600 rating, 46 anime telah dikirim | Pastikan route `/admin/research/simulation`, file laporan, dan halaman ada |
| v17 Rating Center | Patch ZIP dan test diberikan; belum ada bukti instalasi dan uji UI terkini | Cek `/user/rating-center`, route, TSX, test, perilaku simpan batch |
| v18 Hybrid Weights | Laporan validasi aktual tersedia | Pastikan fitur ada; hasil validasi tidak dianggap produksi |
| v19 Hyperparameters | Screenshot Admin dan JSON validasi sudah dibagikan | Pastikan halaman aktif, pertahankan ekspor/metrik |
| v20 Research Results | Patch disiapkan; tidak ada verifikasi live yang terlihat | Cek `/admin/research/results`, kesiapan laporan v16/v18/v19 |
| v21 Real Cohort | Patch disiapkan; belum ada bukti integrasi live | Cek `/admin/research/real-cohort`, pemilihan akun, consent, laporan agregat |
| UI pusat | Terdapat implementasi `NocturneHeader` serta layout guest/user/admin dari patch | Temukan komponen **yang benar-benar diimpor** saat ini; cegah nav ganda |

**Tidak ada angka/peristiwa dalam PRD ini yang menggantikan pengujian langsung repo.** Buat inventaris `verified / present-but-untested / missing / conflicting` sebelum menulis kode.

---

## 3. Masalah produk dan peluang desain

### 3.1 Masalah UX yang perlu diaudit, bukan dianggap sudah terbukti pada setiap halaman

- **Inkonsistensi antarversi:** CSS v17, v20, v21 menggunakan berkas mandiri (`nocturne-...-vXX.css`), berisiko menghasilkan token, spacing, border, dan komponen yang berbeda.
- **Navigasi bertumbuh tanpa informasi arsitektur:** Admin memiliki banyak halaman penelitian yang dapat berubah menjadi deretan tautan bernama versi, bukan struktur tugas yang jelas.
- **Kepadatan visual tidak terkontrol:** data riset sebaiknya memakai hierarki judul → ringkasan → perbandingan → interpretasi → ekspor, bukan semua statistik menjadi kartu yang sama penting.
- **Status async tidak jelas:** rating tersimpan di database sebelum queue rekomendasi selesai. UX harus membedakan `tersimpan`, `menunggu perhitungan`, `sedang diproses`, `hasil terbaru`, dan `gagal menjadwalkan`.
- **Ketidakjelasan alasan rekomendasi:** badge `hybrid/content/popularity` harus mempunyai penjelasan, bukan sekadar dekorasi yang menyiratkan kepastian tinggi.
- **Aksesibilitas dan mobile:** tabel/diagram eksperimen lebar perlu cara baca yang benar pada layar kecil, bukan sekadar scroll horizontal tersembunyi.

### 3.2 Outcome utama v22

1. Bahasa visual tunggal: tipografi, warna, densitas, grid, komponen, dan motion yang konsisten.
2. Pengguna baru tahu ke mana harus pergi dan apa yang harus dilakukan selanjutnya.
3. Pemberian rating menjadi cepat dan terasa aman; draft, simpan, dan pembaruan rekomendasi mudah dibedakan.
4. Admin dapat menemukan katalog, pengguna, eksperimen, dan laporan tanpa menelusuri banyak tautan kecil.
5. Data penelitian dibaca secara jujur; tidak ada penyatuan metrik yang berasal dari protokol berbeda.
6. Perubahan dapat dibuktikan lewat screenshot dan tes, tanpa merusak backend.

### 3.3 Non-goals (tidak masuk v22)

- Menambahkan metode rekomendasi baru atau memodifikasi Pearson, cosine, formula hybrid, dan split evaluator.
- Mengimpor katalog dari MAL/API atau menggunakan internet sebagai dependensi baru.
- Menambah sistem streaming/video, pembayaran, komunitas, AI chatbot, maupun fitur rekomendasi generatif.
- Menambah user dummy ke database rating nyata.
- Membuat scheduled task Windows atau otomatisasi queue permanen.
- Migrasi framework besar, mengganti React/Inertia, menambahkan design library berat, atau rewrite seluruh CSS tanpa audit.

---

## 4. Personas dan Jobs-to-be-Done

### Guest — calon penonton

**Tujuan:** mengetahui anime yang menarik tanpa akun. **Sukses:** menemukan judul, mengecek genre/sinopsis/detail, memahami langkah login untuk aksi pribadi. **Masalah yang dihindari:** pop-up login sebelum pencarian, halaman katalog tanpa konteks, skor yang ambigu.

### User — penonton dan pemberi rating

**Tujuan:** mencari tontonan sesuai selera, menilai anime yang pernah ditonton, dan mengelola koleksi. **Sukses:** mengerti berapa rating tersimpan, rekomendasi mana yang relevan dan alasannya, serta kapan hasilnya diperbarui. **Masalah yang dihindari:** rating tersimpan tetapi UI seolah gagal, refresh manual tanpa indikasi, anime yang sudah dirating direkomendasikan kembali.

### Admin katalog

**Tujuan:** menjaga metadata anime, poster, genre, status publish/archive, serta integritas data. **Sukses:** CRUD mudah, validasi spesifik, umpan balik setelah save/arsip/pulihkan, tidak ada perubahan tak terduga.

### Admin penelitian

**Tujuan:** mengevaluasi metode dan mengekspor bukti penelitian. **Sukses:** mengetahui jenis dataset, protokol split, ukuran sampel, keterbatasan interpretasi dan metrik setiap metode. **Masalah yang dihindari:** metrik sintetis disajikan sebagai empiris, angka MAE untuk metode yang tidak menghasilkan prediksi rating eksplisit, label `terbaik` tanpa konteks validasi.

---

## 5. Information architecture dan navigasi

### 5.1 Guest

- **Beranda** (`/`) — editorial discovery, pengantar produk ringkas, judul pilihan berbasis data nyata.
- **Jelajahi Anime** (`/anime`) — pencarian, filter, sorting, daftar hasil.
- **Detail Anime** (`/anime/{slug}` atau route aktual) — informasi anime, CTA login untuk rating/koleksi.
- **Masuk / Daftar** — hanya tombol pada area utilitas.

### 5.2 User

Navbar desktop, urutan yang diinginkan:
`Dashboard` → `Jelajahi Anime` → `Rekomendasi` → `Koleksi` → `Rating Center` *(jika v17 benar-benar terpasang)* → menu akun.

- **Dashboard User** (`/user/dashboard` jika valid): ringkasan pribadi, rekomendasi utama, koleksi dan preferensi; jangan duplikasi halaman beranda.
- **Jelajahi** (`/anime`): filter, detail, rating personal dalam konteks.
- **Rekomendasi** (`/me/recommendations`): hasil personalized, confidence/fallback dijelaskan dengan kata-kata sederhana, aksi simpan/sembunyikan.
- **Koleksi & Preferensi** (`/me` atau route aktual): watchlist, favorit, status menonton dan genre.
- **Rating Center** (`/user/rating-center` bila tersedia): batch rating 1–10, draft yang belum disimpan, validasi dan feedback.

### 5.3 Admin

**Navigasi utama**: `Ringkasan` → `Anime` → `Pengguna` → `Dataset & Impor` → `Model` → `Penelitian`.

**Penelitian** adalah satu kategori dengan subnavigasi berbasis pekerjaan, bukan baris panjang berisi versi:
- `Simulasi data` → `/admin/research/simulation` (v16)
- `Eksperimen bobot` → `/admin/research/hybrid-weights` (v18)
- `Parameter model` → `/admin/research/hyperparameters` (v19)
- `Hasil penelitian` → `/admin/research/results` (v20)
- `Responden nyata` → `/admin/research/real-cohort` (v21)

Pertahankan route backend yang ada. **Refactor UI label dan navigasi, bukan rename route sembarangan.** Menu aktif harus terlihat, termasuk pada nested routes; menu mobile harus dapat ditutup via Escape, backdrop, dan setelah navigasi sesuai implementasi yang dipilih.

### 5.4 Standar navigasi

- Satu komponen header bersama; data menu role-specific dideklarasikan di satu lokasi.
- Tidak ada sidebar starter kit lama yang muncul kembali di halaman tertentu.
- Breadcrumb dipakai hanya pada halaman dalam (contoh `Admin / Anime / Edit`), bukan dipaksa di semua halaman.
- Tautan tidak ada = jangan render navigasi rusak; audit dulu instalasi modul.
- Admin tidak diarahkan ke halaman milik role User karena kebetulan URL-nya mirip.

---

## 6. Visual design direction — *anti-AI-slop contract*

### 6.1 Identitas visual

Nama NOCTURNE mengarah pada **nighttime editorial anime archive**: rapi, atmosferik, presisi, dan sedikit sinematik. Referensinya adalah indeks film digital yang terkurasi, bukan dashboard SaaS generik dan bukan homepage streaming tiruan.

**Kata kunci:** quiet confidence, curated, readable, restrained motion, deliberate hierarchy, nuanced dark surfaces.

### 6.2 Yang WAJIB dilakukan

- Pertahankan karakter **dark ink / midnight** yang sudah dibangun, tetapi pastikan teks dan tombol kontras.
- Maksimal **satu warna aksen primer** per konteks utama dan satu warna status semantik; jangan gunakan warna aksen berbeda pada setiap panel.
- Definisikan token semantik di satu sumber (`background`, `surface`, `surface-raised`, `text`, `text-muted`, `border`, `accent`, `focus`, `success`, `warning`, `danger`) tanpa memaksa CSS global yang merusak UI lama.
- Tipografi menciptakan hierarki melalui ukuran, berat dan whitespace. Gunakan satu keluarga UI yang konsisten dan, bila benar-benar mendukung mood editorial, satu gaya display untuk judul besar. Jangan mengimpor banyak font demi efek visual.
- Poster anime adalah unsur visual dominan di sisi Guest/User. Tampilkan rasio poster konsisten (misalnya 2:3), object-fit tepat, fallback kalau file kosong, loading/lazy loading.
- Navigasi dan tabel data menekankan fungsi; hindari visual berlebihan yang mengaburkan informasi.
- Sediakan state `hover`, `focus-visible`, `active`, `disabled`, `loading`, `empty`, `error`, `success` pada komponen interaktif.
- Animasi hanya jika memperjelas hubungan elemen atau status; hormati `prefers-reduced-motion`.

### 6.3 Larangan estetika generik

- **Dilarang** membuat semua section berupa kartu identik berjajar 3/4 kolom tanpa prioritas visual.
- **Dilarang** gradien ungu-biru mencolok, glow neon permanen, kaca buram/glassmorphism di semua komponen, atau orb abstrak sebagai dekorasi default.
- **Dilarang** judul besar tidak proporsional, kalimat hero bombastis, atau jargon seperti “Explore the future of anime” yang tidak memberi informasi.
- **Dilarang** icon pada setiap kata, emoji berlebihan, dan badge status berwarna hanya untuk dekorasi.
- **Dilarang** skeleton shimmer terus-menerus, autoplay carousel tanpa kontrol, parallax agresif, atau scroll-jacking.
- **Dilarang** meniru tata letak Netflix/Crunchyroll secara langsung, menggunakan poster yang tidak sesuai data, atau mengarang rating.
- **Dilarang** mengganti UX berbasis data nyata dengan mockup hard-coded hanya untuk screenshot.
- **Dilarang** menambahkan dependency UI/animation besar hanya untuk menghasilkan efek yang dapat dibuat dengan CSS sederhana.

### 6.4 Design tokens (nilai awal untuk diaudit, bukan konstanta wajib)

| Token | Arah awal | Aturan |
|---|---|---|
| App background | near-black / midnight neutral | Minimalkan area hitam pekat tanpa kontras |
| Surface level 1/2 | perubahan luminansi halus | Hierarki lewat kedalaman dan spacing, bukan shadow keras |
| Border | garis tipis low-contrast | Jelas untuk input dan fokus |
| Accent | muted lavender **atau** blue-grey sesuai UI aktual | Pilih satu berdasarkan audit screenshot; jangan keduanya untuk elemen sama |
| Text | warm off-white untuk dark mode | Body text tetap mudah dibaca |
| Type scale | 12 / 14 / 16 / 20 / 28 / 40 (desktop terpilih) | Implementasi responsif, jangan semua judul 40px |
| Spacing | 4 / 8 / 12 / 16 / 24 / 32 / 48 | Konsisten antarhalaman |
| Radius | small 8, medium 12, large 16 (px awal) | Pilih sesuai fungsi, bukan semuanya pill |
| Max width | konten katalog 1200–1320px; forms lebih sempit | Hindari teks berbaris sangat panjang |
| Motion | microinteraction 120–220ms | Perubahan state sederhana, bukan dekorasi |

Codex harus **menginventaris token existing** lebih dulu dan memigrasikan secara bertahap. Jangan langsung mengganti seluruh palet sebelum ada perbandingan screenshot.

---

## 7. Spesifikasi layar & acceptance criteria

### UX-01 — Guest Beranda

**Konten prioritas:** headline yang menjelaskan nilai produk; satu CTA ke katalog; blok film kurasi/pilihan nyata; cara kerja rekomendasi dalam 2–3 langkah singkat; autentikasi sekunder.

**Tata letak:** satu focal point yang jelas; poster/komposisi gambar nyata dari DB; blok editorial dengan skala berbeda (bukan semua card setara); tidak ada angka statistik fiktif.

**AC:** Guest dapat membuka katalog dalam satu klik; gambar gagal menampilkan fallback; hero tidak mendorong hasil pencarian terlalu jauh; mobile 390px tanpa overflow horizontal; CTA login tidak menutup hasil telusur.

### UX-02 — Jelajahi Anime

**Konten:** search, genre, status/format/tahun hanya jika backend mendukung, urutan, jumlah hasil, reset filter, daftar poster.

**Interaction:** filter state sinkron URL/query sesuai implementasi sekarang; search debounce atau submit jelas; kategori terpilih terlihat; empty state menjelaskan filter aktif dan aksi `Hapus filter`; pagination mempertahankan filter.

**AC:** kata kunci menghasilkan item sesuai data; kombinasi filter tidak hilang saat pagination; tidak ada poster rusak tanpa fallback; keyboard dapat membuka detail; loading tidak menyebabkan layout shift besar.

### UX-03 — Detail Anime

**Tata letak:** poster + judul + metadata utama; sinopsis mudah dipindai; genre dan fakta episode/tahun; community score vs external score ditandai eksplisit; aksi rating/watchlist/favorit terlihat tetapi tidak mendominasi.

**AC:** rating 1–10 tidak preselected; Guest mendapat CTA login yang ramah; rating User terpilih sesuai DB setelah reload; pernyataan skor tidak bertentangan dengan data; usia/konten publik tetap sesuai filter server.

### UX-04 — Dashboard User

**Kebutuhan:** rekomendasi terpilih di area atas; status sumber data dibedakan; koleksi/watchlist, preferensi genre dekat panel koleksi sesuai keputusan sebelumnya; rating progress dan akses cepat ke Rating Center; judul baru sebagai discovery sekunder.

**AC:** User dapat menuju `Rekomendasi`, `Rating Center`, dan `Koleksi` maksimal dua klik; konten tidak membuat duplikasi beranda; tidak ada permintaan `polling` tanpa batas saat tidak pending; empty state untuk akun baru tidak menyamar sebagai personal recommendation.

### UX-05 — Rating Center v17 (jika ditemukan)

**Kebutuhan:** pencarian, filter genre/status, daftar 12 item/halaman atau paginasi aktual, draft state, rating 1–10, tombol simpan batch, ringkasan perubahan, validasi kegagalan.

**AC:** rating lama jelas dibedakan dari draft; pindah filter/page tidak menghilangkan draft dalam sesi yang sama; reset hanya membuang draft; no-op tidak membuat job baru; save sukses menampilkan jumlah berubah; jika queue tidak aktif, tampil `Rating tersimpan; rekomendasi menunggu proses` dan jangan menjanjikan update instan. Batas kirim 100 sesuai backend; tidak ada auto-submit setiap klik.

### UX-06 — Rekomendasi User

**Kebutuhan:** peringkat yang mudah dibaca; reason grounded (`genre yang cocok`, `sinyal pengguna serupa`, `popularity fallback`) **hanya jika ada di payload**; tanggal/hint kapan diperbarui; CTA `beri rating`, `tambahkan ke koleksi`, `sembunyikan` sesuai aksi aktual.

**AC:** item yang dinilai/disembunyikan tidak muncul jika rule backend mengecualikannya; jangan tampil angka confidence palsu; status pending dan stale tidak dipalsukan sebagai baru; halaman tidak rusak bila daftar kosong/timeout/worker offline.

### UX-07 — Admin Katalog

**Kebutuhan:** tabel/list operasional dengan aksi jelas; search, status publish/archive, draft/real score, create/edit, upload poster dengan preview, genre manager. Aksi permanen dipisah dari archive.

**AC:** Add/Edit kembali ke lokasi yang benar; pesan validasi field-specific; save tidak menghapus input tanpa peringatan; archive/restore aman; hard delete tidak diekspos jika backend patchnya tidak terverifikasi terpasang; status setelah penyimpanan jelas.

### UX-08 — Admin Research Hub

**Tata letak:** indeks modul penelitian dengan kategori `Simulasi`, `Optimasi`, `Evaluasi`, `Hasil`. Halaman eksperimen mempunyai pola umum: judul → label dataset → konfigurasi → jalankan → loading → ringkasan → grafik → tabel rincian → keterbatasan → ekspor.

**AC:** nav tidak bergantung pada file patch yang belum ada; semua panel mengidentifikasi dataset (`SYNTHETIC_ONLY` atau kohort dinyatakan real oleh Admin), fold/split, ukuran sample, dan waktu pembuatan; ketiadaan laporan memiliki CTA tepat, bukan tabel kosong yang seolah nol.

### UX-09 — v20 Hasil Penelitian (jika ditemukan)

**AC:** v16 TEST dan v18/v19 VALIDATION dipisahkan secara visual; fingerprint berbeda memunculkan blokir/peringatan; NDCG/Precision/Recall/Coverage format konsisten; MAE/RMSE hanya ditampilkan jika prediksi rating memang tersedia; ekspor JSON/CSV/Markdown memakai laporan server aktual, bukan state chart sementara.

### UX-10 — v21 Evaluasi Responden (jika ditemukan)

**AC:** daftar ID internal + jumlah rating; Admin perlu menandai verifikasi akun dan persetujuan secara sadar; jangan auto-select semua; data demo tidak otomatis digolongkan peserta asli; laporan ekspor agregat tanpa email/nama/ID peserta/baris rating; indikator `eksploratif` jelas; tidak ada klaim bahwa persetujuan telah diverifikasi otomatis oleh sistem.

---

## 8. Komponen reusable dan arsitektur CSS

**Target struktur (sesuaikan dengan repo; jangan membuat file yang menduplikasi nama existing):**

```text
resources/
  js/
    components/
      navigation/            # menu role-specific dari satu sumber
      nocturne/
        PageHeading.tsx
        MetricStrip.tsx       # hanya untuk metrik yang benar-benar ringkas
        EmptyState.tsx
        AsyncStatus.tsx
        AnimePoster.tsx
        AnimeTile.tsx
        FilterBar.tsx
        DataTable.tsx
        DatasetBadge.tsx      # sintetik vs kohort nyata
        ResearchChart.tsx
    layouts/                  # gunakan layout Admin/User existing
    pages/                    # pertahankan page dan route existing
  css/
    nocturne-tokens.css      # jika belum ada setara; migrasi inkremental
    nocturne-components.css  # shared primitives seperlunya
```

**Aturan komponen:** buat komponen shared hanya setelah ada minimal dua kasus penggunaan nyata. Komponen tunggal yang sangat khusus tetap lokal. Jangan membuat library abstraksi besar untuk seluruh frontend sebelum audit.

**Migrasi CSS:** cari token/kelas yang saling menduplikasi; utamakan menggabungkan token dan komponen berulang, jangan menulis ulang semua stylesheet v17/v20/v21 sekaligus. Jangan gunakan selector global agresif seperti `button { ... }` yang merusak Laravel starter kit.

---

## 9. Perilaku state dan microcopy

| Kondisi | Copy yang disarankan | Perlakuan UX |
|---|---|---|
| Rating belum dipilih | `Belum dinilai` | Kontrol 1–10 kosong |
| Draft rating | `3 perubahan belum disimpan` | Tombol Simpan aktif; perubahan tetap ada ketika filter berubah |
| Rating tersimpan + job queued | `Rating tersimpan. Rekomendasi akan diperbarui setelah pemrosesan selesai.` | Jangan beri spinner permanen |
| Queue dispatch gagal | `Rating tersimpan, tetapi pembaruan rekomendasi belum berhasil dijadwalkan.` | Arahkan ke status/Admin jika relevan |
| Rekomendasi kosong akun baru | `Mulai dengan menilai beberapa anime yang sudah Anda tonton.` | CTA Rating Center / Jelajahi |
| Tidak ada hasil filter | `Tidak ada anime yang cocok dengan filter ini.` | CTA Hapus filter |
| Research report missing | `Belum ada laporan untuk eksperimen ini.` | CTA ke modul sumber jika benar-benar tersedia |
| Laporan tidak kompatibel | `Laporan berasal dari dataset atau konfigurasi yang berbeda.` | Blokir gabungan; jelaskan tindakan aman |
| v21 belum ada cohort | `Belum ada akun responden yang diverifikasi untuk evaluasi.` | Aksi verifikasi manual, bukan auto-select |

Jangan gunakan copy bombastis, klaim “100% akurat”, “AI memahami jiwa Anda”, atau bahasa yang mengimplikasikan rekomendasi selalu instan.

---

## 10. Batasan implementasi backend dan data

### 10.1 Backend tetap *source of truth*

- Otorisasi server-side untuk Guest/User/Admin tetap berlaku; menyembunyikan tombol bukan pengamanan.
- Validasi rating (bilangan bulat 1–10), unik per user–anime, dan pembatasan anime publik/aman harus tetap ada.
- Rating komunitas dari `user_ratings` tidak boleh dicampur dengan external score.
- Queue personal berada pada queue `recommendations`; frontend tidak boleh menghitung rekomendasi sendiri atau mengasumsikan worker menyala.
- Penanda refresh pending hanyalah indikator queue, bukan bukti eksekusi sukses; jangan klaim ranking pasti berubah.
- Eksperimen v16–v19 tetap memakai laporan sintetis; v20 tidak memadukan split validasi dengan TEST dalam satu ranking kinerja.
- Evaluasi v21 adalah kohort yang **dinyatakan** valid oleh Admin; sistem tidak dapat membuktikan identitas/consent otomatis.
- Semua ekspor riset mempertahankan label jenis dataset, konfigurasi, ukuran sampel, seed/fingerprint bila ada, dan catatan keterbatasan.

### 10.2 Larangan risiko data

- Jangan menjalankan `php artisan migrate:fresh`, `migrate:refresh`, `db:wipe`, `db:seed`, `truncate`, `DROP`, reset account, atau menghapus tabel `jobs`, `recommendations`, `user_ratings`, `anime_feature_vectors` tanpa mandat khusus.
- Jangan menimpa `.env`, `storage/app/research`, poster lokal, atau database dengan fixture.
- Jangan memasang plugin/konektor layanan eksternal atau service background secara diam-diam.
- Jangan memperbaiki problem UX dengan mengganti isi report JSON, hardcoded chart, atau menambahkan data rating sintetis ke tabel produksi.
- Jika perubahan backend diperlukan, jelaskan alasan, ruang lingkup, migrasi yang aman, tes, dan rollback **sebagai task terpisah** sebelum implementasi.

### 10.3 Kode dan integrasi

- Pertahankan stack Laravel/Inertia/React/TSX/Vite yang sudah ada; gunakan route alias/Wayfinder sesuai repo aktual.
- Hindari hardcoded jumlah anime/User/rating dan tanggal; prop Inertia harus berasal dari sumber aktual.
- Hindari duplikasi request untuk polling dan akses network yang tidak diperlukan.
- Refactor style tidak boleh mengubah schema respon, business rules, filter adult/nonpublic, dan caching model.
- Tambahan UI tidak boleh menyebabkan `Vite manifest not found` atau konflik hidrasi SSR.

---

## 11. Aksesibilitas, responsivitas, dan kinerja

### Accessibility acceptance

- Target **WCAG 2.2 AA** untuk komponen baru/diubah; kontras teks normal minimal 4.5:1 dan teks besar minimal 3:1; fokus terlihat.
- Seluruh interaksi utama bisa dengan keyboard dan memiliki nama aksesibel; `aria-current` untuk nav aktif, `aria-expanded` pada menu.
- Label input eksplisit; error tersambung ke field; jangan mengandalkan warna saja untuk membedakan rating/status.
- Ketika toast/simpan berjalan, gunakan live region yang tidak mengganggu; modal mempunyai fokus dan tombol tutup.
- Target sentuh mobile minimal sekitar 44×44 CSS px bila ruang memungkinkan; rating 1–10 dibuat cukup mudah disentuh.
- Dukung `prefers-reduced-motion` dan hindari video/grafik bergerak otomatis.

### Responsive acceptance

Uji pada viewport lebar **360/390**, **768**, **1024**, dan **1440** px (serta satu pengujian 1920 jika tersedia). Navbar mobile, kartu anime, filter, form, tabel, dan chart tidak terpotong; tidak ada overflow halaman horizontal yang tidak disengaja. Tabel data kompleks boleh scroll **di dalam kontainer** dengan indikasi yang jelas.

### Performance target (sasaran, bukan klaim saat ini)

- Target LCP ≤ 2.5 s, CLS ≤ 0.1, INP ≤ 200 ms di kondisi uji yang didokumentasikan (jika tool pengukur tersedia); jangan menyatakan tercapai tanpa pengukuran.
- Gambar memakai ukuran responsif/fallback/lazy-load, kecuali hero yang benar-benar kritis.
- JS chart/table tidak memuat seluruh hasil bila bisa ditampilkan secara terukur; jangan import library chart raksasa tanpa alasan.
- Hindari animasi scroll dan polling terus-menerus yang tidak diperlukan.

---

## 12. Prioritas backlog v22

| ID | Prioritas | Ticket | Output yang bisa diverifikasi |
|---|---|---|---|
| V22-00 | P0 | Audit repository, route, komponen, CSS, data state, screenshots awal | `docs/UX_AUDIT_V22.md`, tabel status terverifikasi, screenshot 390/1440 |
| V22-01 | P0 | Menetapkan token desain dan panduan komponen shared | token semantik, contoh sebelum/sesudah, tanpa regresi |
| V22-02 | P0 | Perbaiki navigasi Guest/User/Admin (tanpa route rusak) | menu konsisten, aktif, mobile accessible |
| V22-03 | P0 | Rapikan Rating Center dan alur status rating bila ada | draft/save/queue copy tepat, tes batch tetap lolos |
| V22-04 | P0 | Rapikan Browse + Detail + empty/loading/error | search/filter/layout responsif, alt/poster fallback |
| V22-05 | P1 | Dashboard User + Rekomendasi (hierarki, transparansi) | alur dua klik, alasan/fallback akurat |
| V22-06 | P1 | Admin Research Hub lintas v16–v21 | navigasi tunggal, label dataset jelas, mobile tables |
| V22-07 | P1 | Admin katalog & formulir CRUD (operasional) | feedback save, validasi, arsip sesuai hak akses |
| V22-08 | P1 | A11y + performance QA | checklist keyboard/screen size, perbaikan temuan |
| V22-09 | P1 | Screenshot regression + dokumentasi desain dan handoff | before/after, file touched, instruksi QA/rollback |
| V22-10 | P2 | Editorial polish dan motion kecil yang fungsional | motion aman, prefer-reduced-motion, no unnecessary deps |

**Urutan:** audit → desain shared → navigasi → alur rating/discovery → rekomendasi → Admin research → QA. Jangan mengerjakan seluruh v22 dalam satu commit raksasa.

---

## 13. Delivery plan untuk Codex

### Milestone 0 — Discovery (harus selesai sebelum edit)

1. Jalankan `git status --short` dan dokumentasikan local changes yang sudah ada.
2. Periksa struktur `resources/js`, `resources/css`, `routes/web.php`, `app/Http/Controllers`, middleware, layout, dan `package.json`.
3. Inventaris route dengan `php artisan route:list` (read-only). Jangan mengubah environment.
4. Inventaris halaman v16–v21 yang benar-benar ada, test terkait, dan file report di lokasi yang sah tanpa menampilkan PII.
5. Jalankan aplikasi lokal yang sudah tersedia bila aman; ambil screenshot **sebelum** pada 390px dan 1440px untuk Guest Beranda/Browse, User Dashboard/Rating Center/Rekomendasi, Admin Overview/Research (role test saja).
6. Buat `docs/UX_AUDIT_V22.md`: masalah berdasarkan bukti, prioritas, file relevan, risiko, usulan milestone.

### Milestone 1 — Foundations

1. Satukan token yang ada; pilih tipografi, spacing, warna aksen yang konsisten berdasarkan screenshot aktual.
2. Uji komponen `Header`, `Button`, `Field`, `EmptyState`, `Toast`, `Status`, dan `PageHeading` yang berulang.
3. Rapikan navigasi role-specific. Jangan menambahkan sidebar bawaan kembali.
4. Review screenshot diff sebelum lanjut ke halaman banyak.

### Milestone 2 — User journeys

1. Browse → Detail → Rating/Koleksi.
2. Rating Center: draft → save batch → status refresh yang jujur.
3. Dashboard → Rekomendasi → alasan → aksi.
4. Pastikan Guest tidak melihat aksi User yang tidak dapat dieksekusi tanpa penjelasan.

### Milestone 3 — Admin & Research

1. CRUD katalog dan status operasional.
2. Penelitian v16–v21 melalui Research Hub yang mudah ditemukan.
3. Label `Simulasi/Sintetis` dan `Kohort responden` tidak ambigu.
4. Tabel dan chart dengan konteks, jumlah sampel, dan kemampuan ekspor tetap berfungsi.

### Milestone 4 — Acceptance QA

1. Tes backend yang ada, Vite build, typecheck/lint jika script tersedia.
2. Manual QA role matrix, keyboard, mobile, dark mode, error/empty/loading.
3. Screenshot *before/after* untuk setiap flow terdampak.
4. Ringkasan file yang berubah, risiko tersisa, pengujian lulus/gagal, serta langkah rollback.

---

## 14. Matriks acceptance dan definition of done

**DOD untuk setiap pull request / batch perubahan:**

- [ ] Tujuan dan halaman sasaran jelas; tidak ada refactor besar di luar cakupan.
- [ ] Ada screenshot *before/after* desktop dan mobile untuk layar yang diubah.
- [ ] Tidak ada navigasi ganda/route 404/403 tak terduga; role server tetap aman.
- [ ] Nilai rating dan dataset tidak berubah hanya akibat perubahan frontend.
- [ ] Error, empty, loading, success, dan pending diuji sesuai konteks.
- [ ] Kontras, keyboard dan ukuran target sentuh diperiksa.
- [ ] Tidak ada CSS selector global yang membuat halaman lain rusak.
- [ ] `npm.cmd run build` sukses; manifest build terbentuk; tidak ada error hydration/console signifikan.
- [ ] PHP tests relevan dijalankan ketika tersedia; hasil dilaporkan apa adanya (bukan diasumsikan PASS).
- [ ] Tidak ada akses data sintetis yang diberi label sebagai responden nyata.
- [ ] Tidak ada perintah database destruktif dan tidak ada service Windows baru.
- [ ] Dokumentasi alasan desain dan daftar file berubah sudah tersedia.

### UAT flow minimal

| ID | Pengguna | Skenario | Harus berhasil |
|---|---|---|---|
| UAT-G1 | Guest | Cari judul, filter, buka detail | Browse tetap publik, filter konsisten, poster fallback |
| UAT-G2 | Guest | Klik tindakan pribadi | Ajakan login jelas, tanpa crash |
| UAT-U1 | User baru | Masuk, pilih genre, buka dashboard | Empty state dan rekomendasi fallback akurat |
| UAT-U2 | User | Pilih beberapa rating, ubah filter, simpan | Draft bertahan; hanya satu job bila ada perubahan nyata |
| UAT-U3 | User | Simpan rating saat worker mati | Rating sukses, pesan queue jujur, tidak ada spinner abadi |
| UAT-U4 | User | Buka rekomendasi tanpa hasil | CTA yang relevan, tidak ada klaim skor palsu |
| UAT-A1 | Admin | Edit metadata, save, kembali ke list | Data tersimpan dan feedback spesifik |
| UAT-A2 | Admin | Akses eksperimen sintetis | Label sintetis, ekspor, grafik/tabel valid |
| UAT-A3 | Admin | Akses hasil v20 belum lengkap | Missing state jelas; fingerprint invalid diblokir |
| UAT-A4 | Admin | Pilih kohort v21 | Consent manual wajib; ekspor agregat tanpa identitas |
| UAT-R1 | Semua | Uji 390px dan keyboard | Tidak ada clipping; fokus dan menu dapat digunakan |

---

## 15. Risiko, mitigasi, dan aturan perubahan

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Repo berbeda dari patch histori | Link mati, konflik halaman, duplikasi nav | Audit read-only dan inventaris status, jangan menebak |
| CSS per versi ditimpa besar-besaran | Regresi layar lain | Migrasi token bertahap, screenshot regression |
| UI menyamakan queue queued dengan completed | Menyesatkan User | Status berbasis data aktual, microcopy jujur |
| Konten poster hilang/tidak cocok | Katalog tampak rusak | Periksa `public/storage`, fallback, ukuran poster |
| Dataset sintetis tercampur dengan real | Interpretasi penelitian keliru | Label eksplisit, validasi fingerprint, zero mixing |
| Parameter tuning diterapkan otomatis | Hasil produksi berubah tanpa uji | Proteksi konfigurasi dan model, v22 frontend-first |
| Refactor route mengubah otorisasi | Kebocoran data/akses admin | Middleware dan tests server tetap; route path jangan diganti sembarangan |
| Backend worker tidak aktif | Rekomendasi tidak cepat berubah | Bedakan rating tersimpan vs hasil dihitung; jangan instal scheduler otomatis |
| Screenshot mockup tak sesuai data | Produk tidak dapat dipercaya | Render data aktual dan state kosong; bukan hardcode |

**Rollback:** gunakan Git commit yang scoped atau backup terverifikasi. Jangan “rollback” dengan `migrate:fresh` atau menghapus storage. Perubahan frontend harus dapat dihapus tanpa kehilangan rating ataupun hasil penelitian.

---

## 16. Format pelaporan pekerjaan Codex (WAJIB)

Pada akhir setiap milestone, Codex harus memberikan:

1. **Audit/temuan:** apa yang benar-benar ditemukan di repository; pisahkan asumsi.
2. **Perubahan:** daftar file, rute, komponen, dan alasan UX masing-masing.
3. **Bukti visual:** screenshot sebelum/sesudah desktop dan mobile, atau jelaskan keterbatasan bila alat screenshot tidak tersedia.
4. **QA:** perintah yang benar-benar dijalankan dan ringkasan PASS/FAIL; jangan mengarang hasil.
5. **Risk & rollback:** perubahan yang berpotensi mengganggu, serta langkah pembatalan aman.
6. **Next milestone:** paling banyak 3–5 pekerjaan prioritas, bukan roadmap fitur acak.

## 17. Definition of success — V22

V22 dinyatakan siap ketika Guest dapat menelusuri anime, User dapat menilai dan memahami status rekomendasinya, dan Admin dapat mengelola serta membaca laporan penelitian secara konsisten pada desktop/mobile, **dengan visual yang terkurasi, tanpa gimmick generik, tanpa regresi backend, dan disertai bukti pengujian**.

> **Keputusan akhir:** kualitas UX lebih penting daripada jumlah animasi, komponen, atau fitur baru. Audit dahulu; pertahankan fungsi yang baik; redesign hanya ketika ada masalah pengguna yang dapat dijelaskan dan diuji.
