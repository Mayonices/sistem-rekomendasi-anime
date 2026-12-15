# LAPORAN VALIDASI MAKALAH NOCTURNE

## 1. Ruang Lingkup

Validasi akhir dilaksanakan pada 24 November 2026 terhadap BAB III dan BAB IV yang disusun berdasarkan source code NOCTURNE. Pemeriksaan mencakup kesesuaian klaim dengan implementasi, konsistensi data penelitian, pengujian regresi terkait rekomendasi, integritas source aplikasi, kelengkapan diagram, serta inspeksi visual dokumen DOCX.

Audit aplikasi dan basis data yang menjadi dasar angka snapshot dilakukan secara read-only pada 23 November 2026. Tidak ada migration, seeder, worker, scheduler, atau perintah penulisan basis data yang dijalankan selama penyusunan dokumen.

## 2. Artefak yang Divalidasi

| Artefak | Hasil |
|---|---|
| `BAB_III_PERANCANGAN_SISTEM.md` | Lengkap, subbab 3.1 sampai 3.11 |
| `BAB_IV_PENUTUP.md` | Lengkap, subbab 4.1 dan 4.2 |
| `DAFTAR_ISI_REVISI.md` | Struktur revisi dan pemetaan istilah tersedia |
| `SOURCE_TRACEABILITY.md` | Klaim teknis dipetakan ke source code, migration, test, atau artefak audit |
| `DIAGRAM_INDEX.md` | Indeks 10 diagram beserta sumber dan tujuan pemakaiannya tersedia |
| `diagrams/*.mmd` | 10 source diagram Mermaid tersedia |
| `diagrams/*.png` | 10 diagram raster untuk DOCX tersedia |
| `MAKALAH_NOCTURNE_BAB_III_IV.docx` | Terbentuk dan lolos inspeksi struktur serta visual |

## 3. Validasi Bukti dan Provenance Data

Dokumen membedakan dengan tegas tiga jenis sumber data: data aplikasi, data sintetis v16 sampai v19, dan kohort v21 yang dinyatakan nyata oleh Admin. Label `SYNTHETIC_ONLY` tidak ditulis sebagai data responden. Label `ADMIN_DECLARED_REAL_COHORT_EXPLORATORY` juga tidak diperlakukan sebagai bukti performa final karena status nyata dan persetujuan penggunaan data tidak diverifikasi oleh perangkat lunak serta ukuran kohortnya kecil.

Tidak ditemukan bukti bahwa MyAnimeList merupakan sumber aktual katalog. Dokumen karena itu menggunakan istilah "Sumber Data Katalog Anime" dan mencatat snapshot audit apa adanya: 46 anime aktif berlabel `manual`, 6 User aktif, 84 rating valid, kepadatan matriks 30,43 persen, dan sparsity 69,57 persen.

Seluruh rumus pada pembahasan UBCF, CBF, adaptive weighted hybrid, normalisasi, dan fallback diturunkan dari implementasi aktual. Contoh numerik ditandai sebagai ilustrasi terverifikasi, bukan hasil eksperimen pengguna. Konfigurasi produksi yang dicatat adalah 20 tetangga, minimum 3 item bersama, shrinkage 10, bobot dasar CF 0,6, minimum 10 rating untuk CF, minimum support 5, dan Top-N 20.

## 4. Hasil Pengujian

Pengujian PHPUnit berikut berhasil:

```text
php artisan test tests/Unit/RecommendationMathTest.php tests/Feature/RatingCenterV17Test.php
8 test lulus, 36 assertion, 0 kegagalan
```

Enam fixture mandiri juga berhasil:

| Fixture | Cakupan utama | Hasil |
|---|---|---|
| `tests/test_synthetic_v16.php` | 600 rating sintetis, split 480/120, empat metode, determinisme | Lulus |
| `tests/test_hybrid_weights_v18.php` | pencarian 11 bobot, tiga inner fold, anti-leakage, reproduksibilitas | Lulus |
| `tests/test_hyperparameters_v19.php` | tiga tahap tuning dan preservasi baseline produksi | Lulus |
| `tests/test_research_results_v20.php` | kompatibilitas laporan, agregasi, dan isolasi mismatch | Lulus |
| `tests/test_real_cohort_v21.php` | agregat kohort, split, pemilihan terverifikasi, empat metode | Lulus |
| `tests/test_evaluator_v8c.php` | split, determinisme, anti-leakage, metrik, dan TF-IDF | Lulus |

Fixture mandiri tersebut tidak mengakses basis data aplikasi.

## 5. Validasi DOCX

Dokumen final diperiksa melalui Microsoft Word Automation, diekspor ke PDF, lalu seluruh halamannya dirender menjadi PNG untuk inspeksi visual. Renderer standar berbasis LibreOffice/Poppler tidak tersedia lengkap pada lingkungan ini, sehingga digunakan jalur Word dan renderer PDF Windows sebagai pengganti.

| Pemeriksaan | Hasil |
|---|---:|
| Jumlah halaman | 34 |
| Jumlah kata menurut Word | 6.862 |
| Daftar isi native | 1 |
| Tabel | 3 |
| Gambar inline | 10 |
| Halaman hasil render yang diperiksa | 34 |

Sampul, daftar isi, tabel, sepuluh diagram, caption, pemisahan subbab, dan halaman penutup telah diperiksa. Nomor halaman konsisten di sisi kanan. Tidak ditemukan clipping, caption bertumpuk, judul yatim, atau gambar yang keluar dari area halaman pada render final. Rumus ditampilkan dalam notasi linear UnicodeMath yang tetap terbaca saat dibuka di Word.

## 6. Integritas Aplikasi

Integritas 344 berkas pada `app`, `bootstrap`, `config`, `database/migrations`, `database/seeders`, `resources`, `routes`, dan `tests` diperiksa menggunakan manifest jalur absolut dan SHA-256 masing-masing berkas. SHA-256 agregat setelah penyusunan dokumen sama dengan baseline sebelum pekerjaan dokumentasi:

```text
7B631CC78D92EEC8FF3A534110EB60DBE36ADF27B2E9C3E1E80CB790BDC7B6C2
```

Hasil cocok tersebut menunjukkan tidak ada perubahan pada source aplikasi, algoritma Hybrid UBCF + CBF, migration, seeder, antarmuka, route, maupun test selama tahap penyusunan makalah. Perubahan hanya berupa artefak dokumentasi di `docs/makalah`.

## 7. Pekerjaan Manual yang Masih Diperlukan

Sebelas lokasi screenshot antarmuka telah diberi placeholder eksplisit pada subbab 3.11. Screenshot perlu diambil dari aplikasi yang berjalan agar tidak merekayasa kondisi UI. Tahap finalisasi naskah juga perlu menggabungkan BAB I, BAB II, dan daftar pustaka dari naskah utama, menyesuaikan gaya selingkung kampus, lalu memperbarui daftar isi setelah seluruh bab digabungkan.

Hasil eksperimen sintetis dan kohort eksploratif tidak boleh diubah menjadi klaim bahwa metode terbukti unggul pada populasi nyata. Evaluasi final semacam itu memerlukan kohort responden nyata yang lebih besar, terdokumentasi, dan test set independen.
