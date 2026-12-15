# DAFTAR ISI REVISI

Dokumen ini hanya merevisi struktur BAB III dan BAB IV. Judul besar BAB I dan BAB II tetap dipertahankan untuk diisi oleh penulis menggunakan referensi ilmiah. Nomor halaman ditentukan setelah seluruh makalah digabungkan dan tidak dicantumkan sebagai angka sementara.

## BAB I PENDAHULUAN

Isi tidak disusun atau diubah dalam pekerjaan ini.

## BAB II TINJAUAN PUSTAKA

Isi tidak disusun atau diubah dalam pekerjaan ini.

## BAB III PERANCANGAN SISTEM

- 3.1 Gambaran Umum Sistem
- 3.2 Analisis Sistem
- 3.3 Analisis Kebutuhan Sistem
  - 3.3.1 Kebutuhan Fungsional
  - 3.3.2 Kebutuhan Nonfungsional
- 3.4 Perancangan Sumber Data
  - 3.4.1 Sumber Data Katalog Anime
  - 3.4.2 Data Rating Pengguna Aplikasi
  - 3.4.3 Integrasi dan Validasi Data
  - 3.4.4 Pemisahan Data Simulasi dan Data Pengguna
- 3.5 Perancangan User-Based Collaborative Filtering
  - 3.5.1 Pembentukan User-Item Matrix
  - 3.5.2 Perhitungan Mean Rating Pengguna
  - 3.5.3 Perhitungan Pearson Correlation Similarity
  - 3.5.4 Penentuan K-Nearest Neighbors
  - 3.5.5 Perhitungan Prediksi Rating
- 3.6 Perancangan Content-Based Filtering
  - 3.6.1 Identifikasi Fitur Konten Anime
  - 3.6.2 Representasi dan Pembobotan Vektor Fitur
  - 3.6.3 Pembentukan Profil Preferensi Pengguna
  - 3.6.4 Pembobotan Profil Berdasarkan Rating
  - 3.6.5 Perhitungan Cosine Similarity
  - 3.6.6 Perhitungan Content-Based Score
- 3.7 Perancangan Hybrid Recommendation
  - 3.7.1 Normalisasi Skor UBCF dan CBF
  - 3.7.2 Penentuan Bobot Hybrid
  - 3.7.3 Perhitungan Hybrid Score
  - 3.7.4 Ranking Top-N Recommendation
- 3.8 Perancangan UML
  - 3.8.1 Use Case Diagram
  - 3.8.2 Activity Diagram
  - 3.8.3 Class Diagram
- 3.9 Perancangan Basis Data
  - 3.9.1 Identifikasi Tabel
  - 3.9.2 Struktur Tabel dan Relasi Kunci
- 3.10 Entity Relationship Diagram
- 3.11 Rancangan Antarmuka
  - 3.11.1 Home Page dan Jelajahi Anime
  - 3.11.2 Login dan Register
  - 3.11.3 Halaman Pemberian Rating
  - 3.11.4 Halaman Rekomendasi
  - 3.11.5 Halaman Detail Anime
  - 3.11.6 Halaman Watchlist dan Favorit
  - 3.11.7 Halaman Profil dan Preferensi
  - 3.11.8 Dashboard Admin dan Modul Penelitian

## BAB IV PENUTUP

- 4.1 Kesimpulan
- 4.2 Saran

## Perubahan Berdasarkan Audit Implementasi

| Istilah atau Struktur Awal | Revisi | Alasan Teknis |
|---|---|---|
| Seed Dataset MyAnimeList | Sumber Data Katalog Anime | Tidak ditemukan bukti penggunaan MyAnimeList. Snapshot audit menunjukkan sumber `manual`; repository juga mempunyai seeder fiktif dan importer CSV. |
| Multi-Hot Encoding sebagai keseluruhan CBF | Representasi dan Pembobotan Vektor Fitur | Implementasi menggunakan bobot genre, tema, studio, token sinopsis, dan IDF, bukan vektor biner murni. |
| User Genre Profile | Pembentukan Profil Preferensi Pengguna | Profil mencakup vektor anime bernilai minimal 7 dan tambahan preferensi genre, bukan genre saja. |
| Weighted Hybrid dengan bobot tetap | Adaptive Weighted Hybrid Recommendation | Bobot CF aktual dikalikan faktor jumlah rating dan dukungan tetangga per kandidat. |
| Hasil eksperimen sebagai konfigurasi website | Pemisahan konfigurasi produksi dan eksperimen | Bobot 0,1 hasil v18 tidak diterapkan otomatis; konfigurasi produksi yang diaudit tetap 0,6. |
| Evaluasi tanpa klasifikasi dataset | Pemisahan data simulasi dan data pengguna | v16, v18, dan v19 bersifat sintetis; v21 hanya kohort yang dinyatakan nyata oleh Admin dan tetap eksploratif. |
| Penomoran subbab yang tumpang tindih | Hierarki 3.1 sampai 3.11 | Seluruh subbab ditempatkan konsisten di bawah induknya. |
