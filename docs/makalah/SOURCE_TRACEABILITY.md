# SOURCE TRACEABILITY

Dokumen ini memetakan klaim teknis BAB III dan BAB IV ke source code atau artefak audit. Nomor baris mengacu pada keadaan repository saat audit 23 November 2026. Status **Terverifikasi** berarti klaim ditemukan langsung pada kode, migration, test, atau laporan yang disebutkan. Status **Snapshot** berarti nilai berasal dari pemeriksaan read-only pada tanggal audit dan dapat berubah kemudian.

| Subbab | Klaim Implementasi | Bukti | Class atau Function | Baris atau Lokasi | Status |
|---|---|---|---|---|---|
| 3.1 | Backend menggunakan Laravel 13 dan Inertia Laravel 3. | `composer.json` | dependency | 12–18 | Terverifikasi |
| 3.1 | Frontend menggunakan React 19, TypeScript, dan Inertia React 3. | `package.json` | dependency | 13–45 | Terverifikasi |
| 3.1 | Route web memakai middleware Inertia dan appearance. | `bootstrap/app.php` | konfigurasi middleware | 11–29 | Terverifikasi |
| 3.1 | Proses personalisasi berjalan melalui Queue bernama `recommendations`. | `app/Services/Recommendation/RecommendationRefreshQueue.php` | `dispatch` | 33–48 | Terverifikasi |
| 3.1 | Engine menyimpan hasil Top-N pada tabel rekomendasi. | `app/Services/Recommendation/HybridRecommender.php` | `generateForUser` | 91–99 | Terverifikasi |
| 3.2 | GET rekomendasi tidak menghitung langsung dan hanya membaca hasil tersimpan. | `app/Http/Controllers/User/RecommendationController.php` | `index` | 18–34 | Terverifikasi |
| 3.2 | Refresh awal dibatasi cache dua menit. | `app/Http/Controllers/User/RecommendationController.php` | `index` | 36–55 | Terverifikasi |
| 3.2 | Scheduler rebuild bawaan tidak aktif. | `config/nocturne.php`; `routes/console.php` | konfigurasi scheduler | 4–7; 10–17 | Terverifikasi |
| 3.3.1 | Guest mempunyai route home, katalog, dan detail. | `routes/web.php` | route publik | 24–26 | Terverifikasi |
| 3.3.1 | User mempunyai route onboarding, koleksi, preferensi, rating, favorit, hide, dan rekomendasi. | `routes/web.php` | route User | 28–49, 86–90 | Terverifikasi |
| 3.3.1 | Admin mempunyai route katalog, user, impor, model, dan penelitian. | `routes/web.php` | route Admin | 51–70, 76–126 | Terverifikasi |
| 3.3.2 | Akun tidak aktif dikeluarkan dari sesi. | `app/Http/Middleware/EnsureActive.php` | `handle` | 6–11 | Terverifikasi |
| 3.3.2 | Route Admin memerlukan akun aktif berperan Admin. | `app/Http/Middleware/EnsureAdmin.php` | `handle` | 6–8 | Terverifikasi |
| 3.3.2 | Job mencegah overlap, mempunyai lima percobaan, timeout, dan backoff. | `app/Jobs/RefreshUserRecommendations.php` | properti, `middleware`, `backoff` | 21–40 | Terverifikasi |
| 3.3.2 | Status pending memakai token agar job lama tidak menghapus status baru. | `app/Services/Recommendation/RecommendationRefreshQueue.php`; `app/Jobs/RefreshUserRecommendations.php` | `dispatch`; `clearPendingIfCurrent` | 35–47; 63–67 | Terverifikasi |
| 3.4.1 | Skema sumber anime mendukung `manual`, `csv`, dan `anilist`. | `database/migrations/2026_11_13_000100_create_anime_hybrid_tables.php` | definisi tabel `anime` | 43–46 | Terverifikasi |
| 3.4.1 | Seeder menyatakan katalog demo fiktif. | `database/seeders/AnimeDemoSeeder.php` | komentar dan `run` | 11–16 | Terverifikasi |
| 3.4.1 | Import UI menerima CSV dan mewajibkan `title_romaji`. | `app/Http/Controllers/Admin/ImportController.php` | `store` | 16–25 | Terverifikasi |
| 3.4.1 | Import konservatif mempunyai mode pratinjau dan `--apply`. | `app/Console/Commands/ImportAnimeCatalogV8.php` | signature dan `handle` | 12–25, 36–78 | Terverifikasi |
| 3.4.1 | Snapshot katalog mempunyai 46 anime publik dan sumber aktif seluruhnya `manual`. | `anime:dataset-report-v8`; query group-by read-only | audit 23 November 2026 | output audit | Snapshot |
| 3.4.2 | Rating berupa bilangan bulat 1 sampai 10 dan unik per User-anime. | `database/migrations/2026_11_13_000100_create_anime_hybrid_tables.php` | tabel `user_ratings` | 131–144 | Terverifikasi |
| 3.4.2 | Rating tunggal memperbarui agregat komunitas dalam transaksi. | `app/Http/Controllers/User/RatingController.php` | `store`, `refreshRating` | 15–34, 63–73 | Terverifikasi |
| 3.4.2 | Rating Center menerima maksimal 100 perubahan dan hanya satu job setelah commit. | `app/Http/Controllers/User/RatingCenterV17Controller.php` | `store` | 45–94 | Terverifikasi |
| 3.4.2 | Snapshot mempunyai 6 User aktif dan 84 rating valid dengan kepadatan 30,43 persen. | `app/Console/Commands/AnimeDatasetReportV8.php`; output command | `handle` | 14–50 | Snapshot |
| 3.4.3 | Kandidat publik harus dipublikasikan, nondewasa, dan GENERAL atau TEEN. | `app/Models/Anime.php` | `scopePublicVisible` | 19–22 | Terverifikasi |
| 3.4.4 | Generator v16 tidak mengakses basis data atau Queue. | `app/Services/Research/SyntheticDatasetV16.php` | class dan `generate` | 8–23 | Terverifikasi |
| 3.4.4 | v21 menyimpan laporan agregat dan HMAC, bukan ID atau baris rating. | `app/Http/Controllers/Admin/RealCohortV21Controller.php` | `store` | 132–159 | Terverifikasi |
| 3.4.4 | Snapshot v21 berlabel eksploratif dan memuat peringatan ukuran kecil. | `storage/app/research/v21-verified-cohort/admin-5.json` | `type`, `cohort`, `warnings` | key JSON | Terverifikasi |
| 3.5.1 | Matriks rating dibentuk dari User aktif dan anime publik. | `app/Services/Recommendation/HybridRecommender.php` | `generateForUser` | 29–36 | Terverifikasi |
| 3.5.2 | Mean target memakai seluruh rating dan fallback 6,0. | `app/Services/Recommendation/HybridRecommender.php` | `generateForUser` | 36–37 | Terverifikasi |
| 3.5.3 | Pearson memakai item bersama, minimum overlap, dan menolak variansi nol. | `app/Services/Recommendation/Math.php` | `pearson` | 9–25 | Terverifikasi |
| 3.5.3 | Similarity memakai shrinkage `common/(common+lambda)`. | `app/Services/Recommendation/HybridRecommender.php` | `generateForUser` | 39–49 | Terverifikasi |
| 3.5.4 | Hanya similarity positif yang diurutkan dan dipotong sebanyak K. | `app/Services/Recommendation/HybridRecommender.php` | `generateForUser` | 49–52 | Terverifikasi |
| 3.5.5 | Prediksi memakai deviasi terhadap mean seluruh rating peer dan clamp 1–10. | `app/Services/Recommendation/HybridRecommender.php` | `generateForUser` | 60–68 | Terverifikasi |
| 3.5.5 | Unit test memverifikasi Pearson positif, negatif, overlap kurang, dan variansi nol. | `tests/Unit/RecommendationMathTest.php` | test Pearson | 7–22 | Terverifikasi |
| 3.6.1 | Fitur CBF adalah genre, tema, studio, dan token sinopsis. | `app/Services/Recommendation/ContentVectorBuilder.php` | `rebuild` | 13–29 | Terverifikasi |
| 3.6.1 | Bobot awal genre 3, tema 2, studio 0,8, token 0,2 dengan batas 1,2. | `app/Services/Recommendation/ContentVectorBuilder.php` | `rebuild` | 16–27 | Terverifikasi |
| 3.6.2 | IDF adalah `log((N+1)/(df+1))` dan vektor disimpan jika positif. | `app/Services/Recommendation/ContentVectorBuilder.php` | `rebuild` | 31–47 | Terverifikasi |
| 3.6.3 | Profil memakai rating minimal 7 dan preferensi genre dengan faktor 0,8. | `app/Services/Recommendation/HybridRecommender.php` | `profile` | 102–118 | Terverifikasi |
| 3.6.4 | Bobot rating positif adalah `rating - 6`. | `app/Services/Recommendation/HybridRecommender.php` | `profile` | 104–111 | Terverifikasi |
| 3.6.5 | Cosine menghitung dot product dan norma lalu clamp 0–1. | `app/Services/Recommendation/Math.php` | `cosine` | 28–35 | Terverifikasi |
| 3.7.1 | Normalisasi CF adalah `(predicted-1)/9`. | `app/Services/Recommendation/HybridRecommender.php` | `generateForUser` | 67–68 | Terverifikasi |
| 3.7.2 | Bobot CF adaptif memakai base weight, jumlah rating, dan support. | `app/Services/Recommendation/HybridRecommender.php` | `generateForUser` | 69–73 | Terverifikasi |
| 3.7.2 | Snapshot produksi tetap memakai base CF 0,6, K 20, minimum common 3, lambda 10. | `site_settings.recommendation_config` | query read-only | audit 23 November 2026 | Snapshot |
| 3.7.2 | v18 memilih 0,1 hanya pada validasi sintetis dan tidak mengubah produksi. | `app/Services/Research/HybridWeightSweepV18.php`; laporan v18 | `run`, `notes` | 120–139; key JSON | Terverifikasi |
| 3.7.3 | Hybrid menangani kedua skor, satu skor, dan popularity fallback. | `app/Services/Recommendation/HybridRecommender.php` | `generateForUser`, `popularity` | 69–79, 121–125 | Terverifikasi |
| 3.7.4 | Ranking menurun, seri berdasarkan ID, lalu Top-N. | `app/Services/Recommendation/HybridRecommender.php` | `generateForUser` | 91–94 | Terverifikasi |
| 3.7.4 | Hasil mengganti daftar User dalam transaksi. | `app/Services/Recommendation/HybridRecommender.php` | `generateForUser` | 95–98 | Terverifikasi |
| 3.8 | Diagram aktor mengikuti route dan middleware aktual. | `routes/web.php` | seluruh kelompok route | 24–126 | Terverifikasi |
| 3.8 | Registrasi membuat role User aktif dengan onboarding pending. | `app/Actions/Fortify/CreateNewUser.php` | `create` | 12–25 | Terverifikasi |
| 3.8 | Rating Center memakai lock terurut dan transaksi all-or-nothing. | `app/Http/Controllers/User/RatingCenterV17Controller.php` | `store` | 55–89 | Terverifikasi |
| 3.9 | Tabel dan constraint berasal dari migration hybrid. | `database/migrations/2026_11_13_000100_create_anime_hybrid_tables.php` | `up` | 12–349 | Terverifikasi |
| 3.9 | Model mendefinisikan relasi User, Anime, rating, rekomendasi, dan genre. | `app/Models/User.php`; `app/Models/Anime.php` | relation methods | 17–20; 14–22 | Terverifikasi |
| 3.11.3 | Rating Center menyediakan pencarian, draft, ARIA, pagination, dan status antrean. | `resources/js/pages/user/rating-center-v17.tsx` | `RatingCenterV17` | 41–653 | Terverifikasi |
| 3.11.4 | Halaman rekomendasi menampilkan rincian komponen skor dan status pending. | `resources/js/pages/me/recommendations.tsx` | `ScoreDetail`, `Recommendations` | 16–55 | Terverifikasi |
| 3.11.6 | Watchlist mendukung lima status dan favorit toggle. | `app/Http/Controllers/User/LibraryController.php` | `store`, `favorite` | 27–40 | Terverifikasi |
| 3.11.8 | Modul hasil v20 hanya membaca snapshot dan menghapus data sensitif dari proyeksi. | `app/Services/Research/ResearchResultsV20.php` | `compile` | 61–102 | Terverifikasi |
| 4.1 | Evaluator offline memakai train untuk tetangga, profil, dan baseline. | `app/Services/Research/OfflineResearchEvaluator.php` | `evaluate` | 10–14, 74–159 | Terverifikasi |
| 4.1 | Metrik ranking mengecualikan User tanpa label test relevan. | `app/Services/Research/OfflineResearchEvaluator.php` | `evaluate` | 170–200 | Terverifikasi |
| 4.1 | Evaluator memperingatkan dataset kecil dan tidak menyimpulkan keunggulan. | `app/Services/Research/OfflineResearchEvaluator.php` | `evaluate` | 222–252 | Terverifikasi |

## Artefak Snapshot Penelitian

| Artefak | Jenis | Batas Interpretasi |
|---|---|---|
| `storage/app/research/v16-synthetic/admin-5.json` | `SYNTHETIC_ONLY` | Data buatan berbasis kecenderungan genre; bukan responden nyata. |
| `storage/app/research/v18-hybrid-weights/admin-5.json` | `SYNTHETIC_VALIDATION_ONLY` | Pemilihan bobot pada inner validation; outer test v16 tidak dipakai untuk memilih bobot. |
| `storage/app/research/v19-hyperparameters/admin-5.json` | `SYNTHETIC_HYPERPARAM_VALIDATION_ONLY` | Pencarian bertahap pada validation yang telah digunakan; bukan grid search atau test final independen. |
| `storage/app/research/v21-verified-cohort/admin-5.json` | `ADMIN_DECLARED_REAL_COHORT_EXPLORATORY` | Status nyata dan persetujuan dinyatakan Admin, bukan diverifikasi perangkat lunak; sampel terlalu kecil. |
