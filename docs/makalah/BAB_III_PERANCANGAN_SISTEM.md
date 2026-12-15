# BAB III PERANCANGAN SISTEM

## 3.1 Gambaran Umum Sistem

NOCTURNE merupakan aplikasi web untuk pengelolaan katalog anime dan penyajian rekomendasi personal. Aplikasi ini dibangun dengan Laravel 13 pada sisi server, React 19 dan TypeScript pada sisi antarmuka, Inertia.js 3 sebagai penghubung antara respons Laravel dan halaman React, serta MariaDB atau MySQL sebagai penyimpanan data utama. Proses komputasi rekomendasi yang dipicu oleh perubahan profil pengguna ditempatkan pada Laravel Queue agar penyimpanan rating dan preferensi tidak harus menunggu seluruh perhitungan rekomendasi selesai.

Sistem membedakan tiga aktor. Guest dapat membuka halaman utama, menelusuri katalog publik, melihat detail anime, serta mengakses proses registrasi dan login. User merupakan akun aktif dengan peran `user` yang dapat memilih preferensi genre, memberikan rating dalam skala 1 sampai 10, mengelola daftar tontonan dan favorit, menyembunyikan anime, serta menerima rekomendasi personal. Admin merupakan akun aktif dengan peran `admin` yang dapat mengelola katalog dan genre, mengubah status akun, mengimpor data CSV, memantau konfigurasi model, menjadwalkan proses model, serta mengakses modul penelitian. Pembatasan tersebut diterapkan melalui middleware autentikasi, `EnsureActive`, `EnsureUser`, dan `EnsureAdmin`.

Rekomendasi online menggabungkan User-Based Collaborative Filtering (UBCF) dan Content-Based Filtering (CBF). UBCF memanfaatkan kesamaan pola rating antarpengguna, sedangkan CBF membandingkan profil konten pengguna dengan vektor metadata anime. Kedua skor berada pada rentang 0 sampai 1 sebelum digabungkan. Kontribusi UBCF tidak selalu sama untuk seluruh kandidat karena sistem menurunkan bobotnya ketika jumlah rating pengguna atau dukungan tetangga terhadap kandidat masih sedikit. Dengan demikian, implementasi yang digunakan lebih tepat disebut *adaptive weighted hybrid recommendation*.

Data yang mengalir pada proses tersebut berasal dari dua kelompok utama. Rating eksplisit membentuk matriks pengguna-anime untuk UBCF dan menjadi dasar pembentukan profil CBF bagi anime yang diberi nilai sekurang-kurangnya 7. Metadata genre, tema, studio, dan sinopsis membentuk vektor konten berbobot TF-IDF. Preferensi genre yang dipilih pengguna menambahkan bobot pada dimensi genre dalam profil konten. Hasil akhir diurutkan, dibatasi sesuai `top_n`, lalu disimpan pada tabel `recommendations` agar dapat disajikan tanpa menghitung ulang algoritma pada setiap permintaan halaman.

![Arsitektur sistem NOCTURNE](diagrams/01-arsitektur-sistem.png)

**Gambar 3.1 Arsitektur sistem NOCTURNE.** Frontend React/Inertia mengirim permintaan ke route dan controller Laravel. Model dan service membaca atau menulis data aplikasi, sedangkan pekerjaan personalisasi berjalan melalui Queue dan menghasilkan daftar rekomendasi tersimpan.

## 3.2 Analisis Sistem

Masalah yang ditangani NOCTURNE adalah pemilihan anime dari katalog ketika kebutuhan setiap pengguna berbeda. Urutan berdasarkan popularitas atau skor komunitas memberi daftar yang sama bagi banyak orang dan belum mencerminkan selera individual. Sebaliknya, rekomendasi yang hanya bergantung pada rating juga menghadapi keterbatasan ketika seorang pengguna baru mempunyai sedikit rating atau ketika sebuah anime belum banyak dinilai. Implementasi hybrid dipakai untuk memanfaatkan sinyal kolaboratif ketika tersedia dan tetap menggunakan kemiripan konten ketika dukungan kolaboratif belum cukup.

Alur penggunaan dimulai dari akses katalog publik. Setelah registrasi, akun baru dibuat sebagai User aktif dengan status onboarding `pending`. User dapat memilih satu sampai lima genre dan, secara opsional, memberikan sampai sepuluh rating pada tahap onboarding. User juga dapat melewati onboarding tanpa sistem membuat rating sintetis atau menghapus preferensi yang telah ada. Setelah itu, rating dapat diberikan melalui halaman detail atau secara berkelompok melalui Rating Center. Perubahan preferensi, rating, atau tindakan menyembunyikan anime memicu penjadwalan pembaruan rekomendasi.

Penyimpanan rating dipisahkan dari komputasi rekomendasi. Controller lebih dahulu memvalidasi anime, skala nilai, dan kepemilikan data. Rating kemudian ditulis dalam transaksi. Baris anime dikunci ketika agregat komunitas dihitung ulang untuk mengurangi risiko pembaruan bersamaan menimpa hasil satu sama lain. Setelah transaksi berhasil, `RecommendationRefreshQueue` menandai status pending dan mengirim `RefreshUserRecommendations` ke antrean `recommendations`. Job mengambil keadaan User terbaru, mencegah dua proses untuk User yang sama berjalan bersamaan, menjalankan `HybridRecommender`, dan membersihkan status pending sesuai token job.

Admin mengelola kualitas masukan melalui form katalog atau impor CSV. Importer antarmuka membatasi berkas sampai 5 MB dan 3.000 baris, mewajibkan kolom `title_romaji`, menormalkan nilai enumerasi, membatasi genre, serta hanya mempublikasikan anime nondewasa dengan klasifikasi `GENERAL` atau `TEEN`. Perintah impor konservatif versi 8 menyediakan mode pratinjau sebagai bawaan dan baru menyimpan ketika opsi `--apply` diberikan. Kedua jalur impor tersebut tidak membuktikan bahwa katalog berasal dari MyAnimeList. Hasil audit basis data pada 23 November 2026 menunjukkan 46 entri aktif berlabel sumber `manual`.

Saat halaman rekomendasi dibuka, controller hanya membaca rekomendasi yang sudah tersimpan. Anime yang sudah dinilai, disembunyikan, tidak dipublikasikan, berkategori dewasa, atau berada di luar klasifikasi usia yang diizinkan tetap dikeluarkan pada tahap penyajian. Apabila daftar masih kosong dan terdapat kandidat yang layak, controller dapat menjadwalkan refresh awal dengan pembatas cache selama dua menit. Pendekatan ini mempertahankan respons HTTP sebagai operasi baca ringan dan memindahkan komputasi utama ke Queue.

![Alur proses rekomendasi](diagrams/02-alur-rekomendasi.png)

**Gambar 3.2 Alur proses rekomendasi.** Diagram memperlihatkan pembentukan sinyal UBCF dan CBF, pemilihan fallback, pengurutan, serta penyimpanan Top-N.

## 3.3 Analisis Kebutuhan Sistem

### 3.3.1 Kebutuhan Fungsional

Kebutuhan fungsional disusun dari route, controller, model, dan service yang tersedia. Kolom implementasi menunjukkan komponen utama yang memenuhi kebutuhan tersebut.

**Tabel 3.1 Kebutuhan fungsional NOCTURNE**

| Kode | Aktor | Kebutuhan Fungsional | Implementasi |
|---|---|---|---|
| KF-01 | Guest, User | Sistem menampilkan halaman utama dan katalog anime publik. | `HomeController`, `AnimeController@index`, route `/` dan `/anime` |
| KF-02 | Guest, User | Sistem menampilkan detail anime yang dapat diakses publik. | `AnimeController@show`, route `/anime/{anime}` |
| KF-03 | Guest | Sistem menyediakan registrasi, login, reset kata sandi, dan konfirmasi autentikasi. | Laravel Fortify, `CreateNewUser`, route autentikasi Fortify |
| KF-04 | User | Sistem memfasilitasi onboarding dengan satu sampai lima genre dan rating opsional. | `OnboardingController@index`, `complete`, dan `skip` |
| KF-05 | User | Sistem menyimpan, memperbarui, dan menghapus rating eksplisit 1 sampai 10. | `RatingController`, tabel `user_ratings` |
| KF-06 | User | Sistem menyimpan sampai 100 perubahan rating dalam satu transaksi melalui Rating Center. | `RatingCenterV17Controller@store` |
| KF-07 | User | Sistem menghitung ulang jumlah dan rerata rating komunitas setelah rating berubah. | Agregasi `COUNT` dan `AVG` pada controller rating |
| KF-08 | User | Sistem menyimpan satu sampai lima preferensi genre. | `PreferenceController@update`, tabel `user_genre_preferences` |
| KF-09 | User | Sistem mengelola status daftar tontonan. | `LibraryController@store`, tabel `user_anime_lists` |
| KF-10 | User | Sistem menambah atau menghapus favorit. | `LibraryController@favorite`, tabel `user_favorites` |
| KF-11 | User | Sistem menyembunyikan anime dari rekomendasi. | `LibraryController@hide`, tabel `user_anime_feedback` |
| KF-12 | User | Sistem membangkitkan rekomendasi hybrid personal melalui Queue. | `RecommendationRefreshQueue`, `RefreshUserRecommendations`, `HybridRecommender` |
| KF-13 | User | Sistem menampilkan Top-20 tersimpan beserta sumber skor dan alasan ringkas. | `RecommendationController@index`, halaman `me/recommendations` |
| KF-14 | Admin | Sistem mengelola anime, status publikasi, arsip, dan genre. | `AnimeManagementController`, `GenreManagementController` |
| KF-15 | Admin | Sistem mengaktifkan atau menonaktifkan akun pengguna. | `UserManagementController@toggle` |
| KF-16 | Admin | Sistem mengimpor katalog melalui CSV dengan validasi. | `ImportController@store`, `ImportAnimeCatalogV8` |
| KF-17 | Admin | Sistem mengubah konfigurasi rekomendasi dan mencatat audit. | `ModelController@updateConfig`, `site_settings`, `admin_audit_logs` |
| KF-18 | Admin | Sistem menjadwalkan rebuild rekomendasi dan evaluasi model. | `ModelController@rebuild`, `evaluate`, job model |
| KF-19 | Admin | Sistem menghasilkan dan menilai dataset sintetis secara terpisah dari data utama. | `SyntheticDatasetV16`, `OfflineResearchEvaluator` |
| KF-20 | Admin | Sistem melakukan eksperimen bobot dan hyperparameter pada inner validation. | `HybridWeightSweepV18`, `HyperparameterSweepV19` |
| KF-21 | Admin | Sistem menyajikan proyeksi laporan penelitian tanpa baris rating sensitif. | `ResearchResultsV20`, dashboard hasil penelitian |
| KF-22 | Admin | Sistem mengevaluasi kohort yang dipilih dan dinyatakan nyata oleh Admin secara eksploratif. | `RealCohortV21Controller`, `RealCohortV21` |

### 3.3.2 Kebutuhan Nonfungsional

Keamanan akses diwujudkan melalui autentikasi Fortify dan pemisahan role pada middleware. Route User mensyaratkan akun terautentikasi dan aktif, kemudian `EnsureUser` memastikan role `user`. Route Admin menambahkan `EnsureAdmin`, yang hanya menerima akun aktif berperan `admin`. Model User menyembunyikan kata sandi, token ingat, serta rahasia autentikasi dua faktor dari serialisasi. Validasi sisi server tetap dijalankan walaupun antarmuka menyediakan kontrol masukan.

Integritas data didukung oleh foreign key, unique key, check constraint, transaksi, dan penguncian baris. Satu User hanya dapat memiliki satu rating untuk satu anime karena pasangan `user_id` dan `anime_id` unik. Skala rating dibatasi 1 sampai 10. Rating Center memperoleh seluruh lock anime dalam urutan ID sebelum membaca dan menulis rating, lalu melakukan commit secara utuh. Permintaan yang memuat anime tidak tersedia ditolak sebelum perubahan parsial disimpan.

Reliabilitas Queue didukung oleh token status pending, pengiriman setelah commit, `WithoutOverlapping` per User, maksimum lima percobaan, timeout 240 detik, dan backoff 15, 30, 60, serta 120 detik. Token mencegah job lama menghapus status pending milik job yang lebih baru. Sistem menolak menjalankan pekerjaan rekomendasi dari request web ketika koneksi Queue disetel `sync`, sehingga kegagalan penjadwalan tidak membatalkan rating yang sudah tersimpan. Fitur tersebut memperjelas status operasi, tetapi tidak dengan sendirinya membuktikan target waktu layanan tertentu.

Kinerja dijaga dengan vektor sparse JSON, pembatas jumlah tetangga, pembatas Top-N, pemrosesan User per chunk saat rebuild, dan pemindahan komputasi personal ke worker. Cache kemiripan anime hanya dibangun jika jumlah vektor tidak lebih dari 400 untuk mencegah pekerjaan kuadratik yang terlalu besar. Meski demikian, pengujian beban skala produksi belum ditemukan sehingga kapasitas maksimum tidak diklaim telah terverifikasi.

Usability dan responsivitas diterapkan melalui halaman React yang mempunyai layout User dan Admin terpisah, navigasi desktop dan seluler, status antrean, kontrol pencarian serta filter, dan atribut aksesibilitas seperti `aria-label`, `aria-current`, `aria-live`, serta `aria-pressed`. Rating Center mempertahankan draft ketika User mencari, memfilter, atau berpindah halaman pada komponen tersebut, dan memberi peringatan sebelum meninggalkan halaman ketika masih ada perubahan yang belum disimpan. Implementasi ini mendukung penggunaan responsif, sedangkan pengujian aksesibilitas formal dengan pengguna atau alat khusus belum menjadi bukti yang tersedia.

Maintainability diperoleh melalui pemisahan controller, model, service, job, dan komponen antarmuka. Fungsi matematika berada pada kelas `Math`, pembentukan vektor pada `ContentVectorBuilder`, dan orkestrasi hybrid pada `HybridRecommender`. Modul penelitian menggunakan evaluator offline yang tidak menulis rekomendasi produksi. Konfigurasi model disimpan dalam `site_settings`, sedangkan versi vektor diberi identitas `hybrid-v1`.

## 3.4 Perancangan Sumber Data

### 3.4.1 Sumber Data Katalog Anime

Skema `anime.source` menerima nilai `manual`, `csv`, atau `anilist`. Aplikasi mempunyai tiga jalur yang dapat memasukkan metadata: form Admin, importer CSV pada antarmuka, dan perintah impor konservatif versi 8. Repository juga menyediakan `AnimeDemoSeeder` dan `database/demo_catalog.csv` yang berisi judul fiktif untuk pengujian alur. Komentar seeder menyatakan secara langsung bahwa data tersebut bukan basis data anime nyata.

Tidak ditemukan bukti bahwa dataset MyAnimeList digunakan sebagai sumber aktual. Oleh sebab itu, istilah "Seed Dataset MyAnimeList" tidak digunakan. Judul yang dipakai adalah "Sumber Data Katalog Anime". Audit read-only pada 23 November 2026 mencatat 46 anime aktif dan seluruhnya berlabel `manual`; 46 anime tersebut publik, tidak ada draft atau arsip, seluruhnya memiliki genre dan sinopsis, serta seluruhnya tidak mempunyai `external_score`. Nilai ini merupakan snapshot lingkungan audit, bukan jumlah permanen sistem.

### 3.4.2 Data Rating Pengguna Aplikasi

Rating disimpan pada tabel `user_ratings` sebagai bilangan bulat 1 sampai 10. Kolom `user_id` dan `anime_id` menghubungkan rating dengan User dan anime, sedangkan unique key mencegah duplikasi pasangan. Rating dapat dibuat atau diperbarui melalui `updateOrCreate`, dan dapat dihapus pada halaman detail. Rating Center menerima satu sampai 100 pasangan `anime_id` dan `rating` yang berbeda dalam satu request.

Perubahan rating memengaruhi tiga bagian sistem. Pertama, agregat `community_rating` dan `community_rating_count` pada anime dihitung ulang. Kedua, rating seluruh User aktif pada katalog publik membentuk matriks UBCF. Ketiga, rating milik User dengan nilai minimal 7 membentuk profil CBF, dengan bobot yang semakin besar untuk rating yang lebih tinggi. Anime yang sudah dinilai dikeluarkan dari kandidat rekomendasi online.

Audit read-only pada tanggal yang sama mencatat 6 akun User aktif dan 84 rating valid pada 46 anime publik. Ruang pasangan yang mungkin berjumlah 276, sehingga kepadatan matriks adalah 30,43 persen dan sparsity 69,57 persen. Sebagian data dalam repository dan basis data dapat berasal dari akun demo; angka tersebut tidak dapat langsung disebut data responden nyata.

### 3.4.3 Integrasi dan Validasi Data

Metadata dan rating diintegrasikan melalui ID anime. `ContentVectorBuilder` hanya membaca anime yang lolos scope `publicVisible`, yaitu dipublikasikan, bukan konten dewasa, serta mempunyai `audience_rating` `GENERAL` atau `TEEN`. `HybridRecommender` menerapkan filter yang sama pada baris rating dan kandidat. Dengan demikian, rating pada anime di luar katalog publik tidak digunakan dalam pembentukan matriks online.

Data tidak lengkap ditangani sesuai jenisnya. Sinopsis kosong menghasilkan tidak adanya token sinopsis, tetapi genre, tema, atau studio masih dapat membentuk vektor. Istilah yang muncul pada seluruh dokumen memperoleh IDF nol dan tidak disimpan karena bobotnya tidak positif. Anime tanpa vektor yang memiliki skor CF masih dapat dinilai oleh UBCF. Jika profil CBF dan prediksi CF sama-sama tidak tersedia, sistem menggunakan popularity fallback. Importer mengganti nilai format atau klasifikasi usia yang tidak dikenal dengan `UNKNOWN`, menolak atau mengosongkan URL yang tidak valid, dan mencegah publikasi konten yang tidak memenuhi filter keamanan.

### 3.4.4 Pemisahan Data Simulasi dan Data Pengguna

NOCTURNE memisahkan data sintetis, data demo, dan rating aplikasi. `SyntheticDatasetV16` menghasilkan ID User sintetis di memori dengan fungsi hash deterministik berdasarkan seed. Data tersebut disimpan dalam berkas laporan bertipe `SYNTHETIC_ONLY`, bukan pada tabel `user_ratings`. `AnimeDemoSeeder` berbeda dari generator tersebut karena dapat membuat akun dan rating demo di basis data untuk menguji alur UBCF. Oleh sebab itu, keberadaan rating di tabel aplikasi belum membuktikan bahwa pemilik akun adalah responden nyata.

Modul v21 hanya membaca akun yang dipilih Admin setelah dua pernyataan eksplisit: akun dinyatakan nyata dan persetujuan penggunaan penelitian dinyatakan telah tersedia. Perangkat lunak tidak memverifikasi kedua pernyataan itu secara independen. Laporan hanya menyimpan agregat dan HMAC fingerprint, bukan ID terpilih atau matriks rating tingkat baris. Snapshot v21 yang tersedia berlabel `ADMIN_DECLARED_REAL_COHORT_EXPLORATORY`, berisi 4 User, 48 rating, dan 12 item yang dinilai dari 46 item katalog. Laporan itu sendiri memperingatkan bahwa ukuran sampel terlalu kecil, data lama dapat berasal dari seeding atau demo, dan hasil tidak boleh diperlakukan sebagai bukti performa final independen.

## 3.5 Perancangan User-Based Collaborative Filtering

### 3.5.1 Pembentukan User-Item Matrix

Matriks pengguna-anime dibentuk dari `user_ratings` yang digabung dengan `users` dan `anime`. Hanya akun aktif berperan `user` dan anime publik yang layak yang dimasukkan. Struktur internalnya berupa array sparse `ratings[user_id][anime_id] = rating`, sehingga pasangan yang belum dinilai tidak diisi dengan nol. Perlakuan ini penting karena nilai nol bukan bagian dari skala rating 1 sampai 10 dan tidak boleh ditafsirkan sebagai ketidaksukaan.

**Tabel 3.2 Contoh matriks pengguna-anime ilustratif**

| User | Anime A | Anime B | Anime C | Anime D |
|---|---:|---:|---:|---:|
| U1 target | 9 | 7 | 5 | belum dinilai |
| U2 | 8 | 7 | 6 | 9 |
| U3 | 5 | 7 | 9 | 4 |

Tabel 3.2 adalah contoh perhitungan ilustratif, bukan data responden penelitian. U1 dan U2 mempunyai tiga rating bersama. U3 mempunyai pola berlawanan terhadap U1 dan, setelah korelasi dihitung, tidak dipakai sebagai tetangga karena sistem hanya menyimpan kemiripan yang bernilai positif untuk prediksi.

### 3.5.2 Perhitungan Mean Rating Pengguna

Rata-rata rating target untuk prediksi dihitung dari seluruh rating milik User pada matriks:

\[
\bar{r}_u = \frac{1}{|I_u|}\sum_{i \in I_u} r_{u,i}
\]

`I_u` adalah himpunan anime yang dinilai User `u`, `r_{u,i}` adalah rating User `u` terhadap anime `i`, dan `|I_u|` adalah jumlah rating User. Jika User belum mempunyai rating, engine online memakai nilai awal 6,0. Untuk U1 pada Tabel 3.2, rata-ratanya adalah `(9 + 7 + 5) / 3 = 7,0`.

Implementasi menggunakan dua jenis mean yang perlu dibedakan. Fungsi Pearson menghitung mean dari item yang sama-sama dinilai oleh sepasang User. Pada saat memprediksi kandidat, deviasi rating tetangga dihitung terhadap rata-rata seluruh rating tetangga yang tersedia pada matriks, bukan hanya rating bersama.

### 3.5.3 Perhitungan Pearson Correlation Similarity

Kemiripan awal antara User `u` dan `v` dihitung hanya pada himpunan anime bersama `I_{uv}`:

\[
sim_{P}(u,v) =
\frac{\sum_{i \in I_{uv}}(r_{u,i}-\bar{r}_{u,uv})(r_{v,i}-\bar{r}_{v,uv})}
{\sqrt{\sum_{i \in I_{uv}}(r_{u,i}-\bar{r}_{u,uv})^2}\sqrt{\sum_{i \in I_{uv}}(r_{v,i}-\bar{r}_{v,uv})^2}}
\]

`\bar{r}_{u,uv}` dan `\bar{r}_{v,uv}` adalah mean masing-masing User pada item bersama. Fungsi mengembalikan `null` jika jumlah item bersama kurang dari `min_common_ratings` atau salah satu User mempunyai variansi nol pada item bersama. Konfigurasi produksi hasil audit menggunakan minimum tiga rating bersama.

Sistem kemudian menerapkan shrinkage agar korelasi dari overlap kecil tidak langsung mempunyai pengaruh penuh:

\[
sim(u,v) = sim_{P}(u,v)\frac{n_{uv}}{n_{uv}+\lambda}
\]

`n_{uv}` adalah jumlah rating bersama dan `\lambda` adalah `shrinkage_lambda`. Konfigurasi produksi menggunakan `\lambda = 10`. Pada contoh U1 dan U2, mean pada tiga item bersama sama-sama 7. Deviasi U1 adalah `[2, 0, -2]` dan deviasi U2 `[1, 0, -1]`, sehingga Pearson bernilai 1. Setelah shrinkage, kemiripan menjadi `1 × 3 / (3 + 10) = 0,230769`.

### 3.5.4 Penentuan K-Nearest Neighbors

Setelah seluruh pasangan yang memenuhi minimum overlap dihitung, sistem hanya mempertahankan similarity hasil shrinkage yang lebih besar dari nol. Daftar diurutkan menurun dan dipotong sebanyak `neighbors_k`. Snapshot konfigurasi produksi menetapkan `neighbors_k = 20`. Istilah K-Nearest Neighbors pada bagian ini menunjuk pada pemilihan paling banyak K User yang paling mirip untuk collaborative filtering, bukan algoritma klasifikasi KNN terpisah.

Nilai similarity, jumlah rating bersama, versi model, dan waktu perhitungan ditulis ke `user_similarities`. ID pasangan disimpan dalam urutan lebih kecil sebagai `user_a_id` dan lebih besar sebagai `user_b_id`, sehingga satu pasangan tidak dibuat dua kali dengan arah berbeda. Walaupun similarity negatif masih valid menurut constraint tabel, engine online hanya memasukkan nilai positif ke daftar tetangga prediksi.

### 3.5.5 Perhitungan Prediksi Rating

Prediksi rating target `u` terhadap kandidat `j` menggunakan deviasi mean tetangga:

\[
\hat{r}_{u,j} = clamp_{[1,10]}\left(
\bar{r}_u +
\frac{\sum_{v \in N_u(j)} sim(u,v)(r_{v,j}-\bar{r}_v)}
{\sum_{v \in N_u(j)} |sim(u,v)|}
\right)
\]

`N_u(j)` adalah tetangga terpilih yang mempunyai rating untuk kandidat `j`, `\bar{r}_v` adalah mean seluruh rating tetangga `v`, dan fungsi `clamp` membatasi hasil ke skala 1 sampai 10. Prediksi tidak tersedia jika tidak ada tetangga terpilih yang menilai kandidat sehingga denominator nol. Jumlah tetangga yang benar-benar mendukung kandidat disimpan sebagai `neighbor_support`.

Pada contoh ilustratif, U2 mempunyai mean seluruh rating `(8 + 7 + 6 + 9) / 4 = 7,5`. Hanya U2 yang mendukung Anime D dengan rating 9. Prediksi untuk U1 adalah:

\[
\hat{r}_{U1,D} = 7 +
\frac{0{,}230769(9-7{,}5)}{|0{,}230769|}
= 8{,}5
\]

Hasil 8,5 berada dalam rentang 1 sampai 10 sehingga tidak berubah oleh clamp. Contoh tersebut telah diperiksa ulang dengan mekanisme yang setara dengan fungsi `Math::pearson` dan rumus pada `HybridRecommender`. Angka ini hanya ilustrasi perhitungan, bukan hasil rating responden.

## 3.6 Perancangan Content-Based Filtering

### 3.6.1 Identifikasi Fitur Konten Anime

CBF menggunakan empat kelompok fitur. Genre diberi prefiks `genre:`, tema `theme:`, studio `studio:`, dan token sinopsis `syn:`. Bobot term frequency awal masing-masing genre adalah 3,0, tema 2,0, dan studio 0,8. Sinopsis diubah menjadi huruf kecil, tag HTML dihapus, lalu teks dipisahkan menggunakan karakter nonhuruf atau nonangka. Hanya 160 token pertama yang diperiksa. Token dengan panjang kurang dari empat karakter dan token dalam daftar stopword Indonesia atau Inggris dikeluarkan.

Setiap kemunculan token sinopsis menambah 0,20 pada term frequency sampai batas 1,20. Dengan demikian, implementasi bukan sekadar multi-hot encoding. Keberadaan fitur kategorikal direpresentasikan melalui term berbobot, sementara token sinopsis dapat mempunyai frekuensi terbatas. Seluruh term kemudian dikalikan IDF sebelum disimpan sebagai vektor sparse.

### 3.6.2 Representasi dan Pembobotan Vektor Fitur

Untuk katalog berisi `N` anime dan term `t` yang muncul pada `df_t` dokumen, implementasi menghitung:

\[
idf(t) = \ln\left(\frac{N+1}{df_t+1}\right)
\]

Bobot akhir term pada anime `i` adalah:

\[
w_{i,t} = tf_{i,t} \times idf(t)
\]

Bobot hanya disimpan jika lebih besar dari nol dan dibulatkan sampai delapan angka desimal. Vektor disimpan sebagai JSON sparse pada `anime_feature_vectors` dengan versi `hybrid-v1`. Rumus ini tidak menambahkan konstanta 1 setelah logaritma. Konsekuensinya, term yang terdapat pada seluruh `N` dokumen memiliki `idf = ln(1) = 0` dan tidak disimpan.

Sebagai contoh ilustratif, misalkan katalog berisi lima anime dan term genre `fantasy` muncul pada dua anime. IDF term tersebut adalah `ln((5+1)/(2+1)) = ln(2) = 0,693147`. Karena genre mempunyai `tf = 3,0`, bobotnya menjadi `3 × 0,693147 = 2,079442`. Jika satu token sinopsis muncul dua kali pada anime yang sama dan pada dua dokumen, `tf` token tersebut adalah 0,40 dan bobotnya `0,40 × 0,693147 = 0,277259`. Perhitungan ini merupakan ilustrasi mekanisme builder, bukan nilai yang diambil dari responden.

### 3.6.3 Pembentukan Profil Preferensi Pengguna

Profil CBF dibentuk dari vektor anime yang telah diberi rating oleh User. Hanya rating minimal 7 yang dianggap sebagai sinyal positif. Untuk setiap dimensi term, sistem menjumlahkan vektor anime setelah dikalikan bobot rating. Jumlah tersebut kemudian dibagi total bobot positif. Profil tidak dinormalisasi terlebih dahulu ke panjang satu; normalisasi geometris terjadi di dalam cosine similarity.

Setelah agregasi rating selesai, preferensi genre eksplisit ditambahkan. Setiap `preference_weight` dikalikan 0,8 dan ditambahkan pada dimensi `genre:{slug}`. Controller preferensi saat ini menyimpan bobot 1 untuk setiap genre yang dipilih, sehingga kontribusi tiap pilihan adalah 0,8. Jika sebuah dimensi genre telah terbentuk dari rating, nilai preferensi menambah nilai yang sudah ada.

### 3.6.4 Pembobotan Profil Berdasarkan Rating

Bobot sebuah anime yang disukai dihitung sebagai:

\[
q_{u,i} = \max(0, r_{u,i}-6), \quad r_{u,i} \ge 7
\]

Profil awal User untuk term `t` adalah:

\[
p_{u,t} =
\frac{\sum_{i \in L_u} q_{u,i}w_{i,t}}
{\sum_{i \in L_u} q_{u,i}}
\]

`L_u` adalah anime yang diberi rating minimal 7 dan mempunyai vektor. Rating 7, 8, 9, dan 10 masing-masing mempunyai bobot 1, 2, 3, dan 4. Rating 1 sampai 6 tidak ikut membentuk profil positif. Setelah itu, untuk genre preferensi `g`, sistem menjalankan `p_{u,g} = p_{u,g} + 0,8 × preference_weight`.

Pendekatan tersebut membuat rating tinggi memberi kontribusi lebih besar tanpa memperlakukan rating rendah sebagai vektor negatif. Jika User tidak mempunyai anime bernilai minimal 7 tetapi telah memilih genre, profil tetap dapat terbentuk dari preferensi genre. Jika keduanya tidak tersedia, skor CBF untuk kandidat menjadi `null` pada engine online.

### 3.6.5 Perhitungan Cosine Similarity

Kemiripan profil User `p_u` dan vektor kandidat `w_j` dihitung dengan:

\[
CBF(u,j) = cos(p_u,w_j) =
\frac{\sum_t p_{u,t}w_{j,t}}
{\sqrt{\sum_t p_{u,t}^{2}}\sqrt{\sum_t w_{j,t}^{2}}}
\]

Fungsi mengembalikan 0 jika salah satu vektor kosong atau mempunyai panjang nol. Hasil dibatasi ke rentang 0 sampai 1. Karena builder menghasilkan bobot nonnegatif dan profil merupakan penjumlahan bobot nonnegatif, cosine pada penggunaan normal juga nonnegatif.

### 3.6.6 Perhitungan Content-Based Score

Sebagai contoh ilustratif, sebuah anime bernilai 9 mempunyai vektor pada dua dimensi `[2,0; 1,0]`. Bobot ratingnya adalah 3, sehingga setelah dibagi total bobot 3, profil awal tetap `[2,0; 1,0]`. Jika User juga memilih genre pada dimensi pertama dengan bobot preferensi 1, profil menjadi `[2,8; 1,0]`. Untuk kandidat dengan vektor `[1,0; 2,0]`, cosine similarity adalah:

\[
CBF = \frac{(2{,}8\times1)+(1\times2)}
{\sqrt{2{,}8^2+1^2}\sqrt{1^2+2^2}}
= \frac{4{,}8}{\sqrt{8{,}84}\sqrt{5}}
\approx 0{,}7220
\]

Nilai 0,7220 langsung menjadi skor CBF pada rentang 0 sampai 1. Nilai vektor pada contoh dibuat untuk memperlihatkan operasi profil dan cosine setelah tahap TF-IDF; contoh tersebut bukan ekstraksi dari rating atau laporan penelitian.

## 3.7 Perancangan Hybrid Recommendation

### 3.7.1 Normalisasi Skor UBCF dan CBF

Prediksi UBCF masih berada pada skala rating 1 sampai 10. Sistem menormalisasikannya dengan transformasi linear berikut:

\[
CF_{u,j} = \frac{\hat{r}_{u,j}-1}{9}
\]

Prediksi 1 menjadi 0, prediksi 10 menjadi 1, dan prediksi 8,5 pada contoh sebelumnya menjadi `(8,5-1)/9 = 0,833333`. Implementasi tidak menggunakan Min-Max Scaling berdasarkan nilai minimum dan maksimum yang berubah pada setiap kumpulan kandidat. Skor CBF sudah berupa cosine similarity yang dibatasi 0 sampai 1, sehingga tidak mengalami transformasi tambahan.

### 3.7.2 Penentuan Bobot Hybrid

Jika skor CF dan CBF sama-sama tersedia, bobot CF aktual ditentukan per kandidat:

\[
w_{CF}(u,j) = b_{CF}
\times \min\left(1,\frac{|I_u|}{R_{full}}\right)
\times \min\left(1,\frac{support(u,j)}{S_{full}}\right)
\]

`b_CF` adalah `base_cf_weight`, `|I_u|` jumlah rating target, `R_full` jumlah rating untuk kontribusi CF penuh, `support(u,j)` jumlah tetangga yang menilai kandidat, dan `S_full` dukungan tetangga untuk kontribusi CF penuh. Snapshot produksi menggunakan `b_CF = 0,6`, `R_full = 10`, dan `S_full = 5`.

Bobot dasar 0,6 bukan bobot aktual yang selalu digunakan. Pada contoh dengan tiga rating User dan satu tetangga pendukung, bobot aktual adalah `0,6 × min(1,3/10) × min(1,1/5) = 0,036`. Mekanisme ini mengurangi pengaruh CF pada kondisi data jarang dan menyerahkan porsi yang lebih besar kepada CBF.

Modul penelitian v18 pernah memilih bobot dasar 0,1 pada validasi sintetis, dan v19 memilih `neighbors_k = 5`, `min_common_ratings = 3`, serta `shrinkage_lambda = 0` pada inner validation yang sama. Hasil tersebut tidak otomatis diterapkan pada produksi. Audit `site_settings` pada 23 November 2026 masih menunjukkan 0,6; 20; 3; dan 10. Pemisahan ini mencegah angka eksperimen disajikan sebagai konfigurasi website yang sedang dipakai.

### 3.7.3 Perhitungan Hybrid Score

Ketika kedua skor tersedia, skor akhir dihitung sebagai:

\[
score_{u,j} = w_{CF}(u,j)CF_{u,j} + (1-w_{CF}(u,j))CBF_{u,j}
\]

Dengan `CF = 0,833333`, `CBF = 0,800000`, dan `w_CF = 0,036`, skor ilustratif adalah `0,036 × 0,833333 + 0,964 × 0,8 = 0,8012`. Hasil akhir kembali dibatasi ke rentang 0 sampai 1.

Empat kondisi ketersediaan skor ditangani secara eksplisit:

1. Jika CF dan CBF tersedia, sistem memakai rumus hybrid adaptif.
2. Jika hanya CF tersedia, `w_CF` menjadi 1 dan skor akhir sama dengan CF.
3. Jika hanya CBF tersedia, `w_CF` menjadi 0 dan skor akhir sama dengan CBF.
4. Jika keduanya tidak tersedia, sistem menggunakan popularity fallback.

Popularity fallback engine online dihitung sebagai:

\[
pop(j) = clamp_{[0,1]}\left[
0{,}75\left(\frac{rating_j}{10}\right) +
0{,}25\min\left(1,\frac{\ln(1+count_j)}{\ln(101)}\right)
\right]
\]

`rating_j` memakai `community_rating`, kemudian `external_score`, dan akhirnya 5,0 jika keduanya kosong. `count_j` adalah `community_rating_count`. Komponen confidence meningkat secara logaritmik sampai jumlah 100. Sebagai ilustrasi, rating komunitas 8 dengan 10 rating menghasilkan `0,75 × 0,8 + 0,25 × ln(11)/ln(101) ≈ 0,7299`.

![Proses adaptive weighted hybrid](diagrams/10-proses-hybrid.png)

**Gambar 3.3 Proses adaptive weighted hybrid.** Bobot CF aktual bergantung pada jumlah rating target dan dukungan tetangga untuk setiap kandidat.

### 3.7.4 Ranking Top-N Recommendation

Kandidat berasal dari `Anime::publicVisible()`. Anime yang telah dinilai atau terdapat pada `user_anime_feedback` dikeluarkan sebelum skor dihitung. Daftar kemudian diurutkan berdasarkan `final_score` menurun. Jika dua skor sama, ID anime yang lebih kecil ditempatkan lebih dahulu agar urutan deterministik. Snapshot produksi membatasi hasil pada `top_n = 20`.

Setiap baris hasil memuat sumber rekomendasi, skor CF, skor CBF, bobot CF aktual, skor akhir, posisi ranking, waktu pembuatan, dan alasan JSON. Alasan memuat genre kandidat yang cocok dengan profil, jumlah dukungan tetangga, serta prediksi rating bila tersedia. Penyimpanan dilakukan dalam transaksi dengan menghapus daftar User sebelumnya lalu memasukkan hasil baru. Unique key pada pasangan User-anime dan User-posisi ranking menjaga konsistensi daftar.

## 3.8 Perancangan UML

### 3.8.1 Use Case Diagram

Use case diturunkan dari route aktual. Guest mempunyai akses baca ke home, katalog, dan detail anime, serta dapat memulai autentikasi. User mewarisi akses publik dan memperoleh fungsi personal seperti preferensi, rating, koleksi, feedback, dan rekomendasi. Admin tidak menggunakan route personal User karena route tersebut dilindungi `EnsureUser`; Admin mempunyai kumpulan route sendiri untuk katalog, akun, impor, model, dan penelitian.

![Use case NOCTURNE](diagrams/03-use-case.png)

**Gambar 3.4 Use case NOCTURNE.** Setiap use case pada diagram memiliki route atau controller yang dapat ditelusuri pada repository.

### 3.8.2 Activity Diagram

Proses registrasi dan login menggunakan Laravel Fortify. Registrasi memvalidasi nama, email unik, kata sandi, dan konfirmasi kata sandi. `CreateNewUser` membuat username dari bagian awal email yang ditambah string acak, menetapkan role `user`, status aktif, dan onboarding `pending`. Setelah login, route dashboard mengarahkan Admin ke dashboard Admin dan User ke dashboard User.

![Activity autentikasi](diagrams/04-activity-autentikasi.png)

**Gambar 3.5 Activity registrasi dan login.** Pemisahan dashboard terjadi setelah autentikasi berdasarkan role akun.

Activity pemberian rating menunjukkan transaksi Rating Center. Request divalidasi, ID anime diurutkan, seluruh anime yang diminta dikunci, lalu perubahan diterapkan. Rating yang nilainya sama dengan data tersimpan diperlakukan sebagai no-op. Satu job refresh dikirim setelah commit hanya apabila sekurang-kurangnya satu rating berubah.

![Activity pemberian rating](diagrams/05-activity-rating.png)

**Gambar 3.6 Activity pemberian rating.** Transaksi bersifat utuh dan job rekomendasi tidak dikirim untuk batch tanpa perubahan.

Activity pembaruan rekomendasi memperlihatkan pemisahan proses web dan worker. Job menggunakan token pending dan middleware `WithoutOverlapping`. Kegagalan job dapat dicoba ulang sesuai kebijakan backoff, sedangkan kegagalan penjadwalan tidak membatalkan rating yang telah committed.

![Activity pembaruan rekomendasi](diagrams/06-activity-pembaruan-rekomendasi.png)

**Gambar 3.7 Activity pembaruan rekomendasi.** Worker membaca keadaan User terbaru dan menulis daftar Top-N di luar request penyimpanan rating.

Admin dapat menambah atau memperbarui katalog melalui form dan CSV. Setelah perubahan katalog, Admin dapat menjadwalkan rebuild model. Scheduler rebuild harian tersedia secara opsional pada pukul 03.00 zona waktu yang dikonfigurasi, tetapi bawaan `NOCTURNE_SCHEDULE_REBUILD` adalah tidak aktif.

![Activity pengelolaan katalog](diagrams/07-activity-admin-katalog.png)

**Gambar 3.8 Activity pengelolaan katalog Admin.** Impor dan publikasi mengikuti validasi metadata serta kelayakan konten.

### 3.8.3 Class Diagram

Class diagram memusatkan kelas yang terlibat langsung dalam data personal dan rekomendasi. Model `User`, `Anime`, `UserRating`, dan `Recommendation` menyediakan relasi Eloquent. Controller menerima request dan melakukan validasi atau orkestrasi transaksi. `RecommendationRefreshQueue` menjadi satu titik dispatch perubahan profil, `RefreshUserRecommendations` menjalankan proses secara asinkron, sedangkan `HybridRecommender` menggabungkan `ContentVectorBuilder` dan operasi matematika pada kelas `Math`.

![Class diagram NOCTURNE](diagrams/08-class-diagram.png)

**Gambar 3.9 Class diagram komponen rekomendasi.** Diagram membedakan tanggung jawab controller, model, service, dan job.

## 3.9 Perancangan Basis Data

### 3.9.1 Identifikasi Tabel

Skema aplikasi menggunakan tabel autentikasi Laravel, tabel domain anime, tabel interaksi User, dan tabel operasional model. Tabel berikut merupakan tabel yang paling relevan terhadap katalog, personalisasi, rekomendasi, dan evaluasi.

**Tabel 3.3 Tabel basis data yang relevan**

| Nama Tabel | Fungsi | Keterkaitan dengan Sistem |
|---|---|---|
| `users` | Menyimpan akun, role, status aktif, dan status onboarding. | Sumber identitas rating, preferensi, rekomendasi, serta otorisasi. |
| `genres` | Menyimpan master genre aktif. | Fitur konten dan preferensi eksplisit User. |
| `themes` | Menyimpan master tema. | Fitur konten berbobot 2,0 sebelum IDF. |
| `studios` | Menyimpan master studio. | Fitur konten berbobot 0,8 sebelum IDF. |
| `anime` | Menyimpan metadata, status publikasi, klasifikasi usia, dan agregat komunitas. | Katalog dan kandidat rekomendasi. |
| `anime_genres` | Pivot anime dan genre. | Membentuk dimensi genre vektor konten. |
| `anime_themes` | Pivot anime dan tema. | Membentuk dimensi tema vektor konten. |
| `anime_studios` | Pivot anime dan studio. | Membentuk dimensi studio vektor konten. |
| `user_genre_preferences` | Menyimpan genre pilihan dan bobot preferensi User. | Menambah 0,8 kali bobot ke profil CBF. |
| `user_ratings` | Menyimpan rating eksplisit 1 sampai 10. | Matriks UBCF, profil CBF, dan agregat komunitas. |
| `user_anime_lists` | Menyimpan status tontonan dan catatan pribadi. | Koleksi User; tidak dipakai langsung pada skor hybrid. |
| `user_favorites` | Menyimpan anime favorit. | Fitur koleksi; tidak dipakai langsung pada skor hybrid. |
| `user_interactions` | Menyimpan event detail, klik rekomendasi, favorit, list, atau pencarian. | Data interaksi tersedia, tetapi tidak dibaca oleh engine hybrid-v1. |
| `user_anime_feedback` | Menyimpan feedback `not_interested` atau `hide`. | Mengeluarkan anime dari kandidat dan tampilan rekomendasi. |
| `anime_feature_vectors` | Menyimpan vektor sparse TF-IDF per versi model. | Masukan perhitungan CBF. |
| `anime_similarities` | Menyimpan paling banyak sepuluh anime serupa per anime untuk inspeksi. | Cache inspeksi Admin; tidak wajib untuk ranking online. |
| `user_similarities` | Menyimpan Pearson shrinkage dan jumlah rating bersama. | Jejak similarity UBCF. |
| `recommendations` | Menyimpan Top-N personal dan rincian skor. | Sumber data halaman rekomendasi. |
| `model_runs` | Mencatat proses pembangkitan atau evaluasi model. | Menyimpan konfigurasi, status, ringkasan, dan kegagalan. |
| `model_evaluations` | Menyimpan metrik per strategi untuk sebuah model run. | Riwayat evaluasi UBCF, CBF, hybrid, dan popularity. |
| `anime_import_batches` | Mencatat batch impor, jumlah baris, dan kesalahan. | Audit proses impor CSV. |
| `site_settings` | Menyimpan konfigurasi rekomendasi dan katalog publik dalam JSON. | Sumber parameter runtime. |
| `admin_audit_logs` | Mencatat perubahan administratif. | Audit perubahan konfigurasi model. |
| `jobs`, `failed_jobs`, `job_batches` | Infrastruktur Queue Laravel. | Menyimpan pekerjaan asinkron dan kegagalan. |

### 3.9.2 Struktur Tabel dan Relasi Kunci

Tabel `user_ratings` mempunyai primary key `id`, foreign key `user_id` dan `anime_id`, serta unique key gabungan untuk satu rating per pasangan. Check constraint membatasi `rating BETWEEN 1 AND 10`. Relasi User-rating dan anime-rating adalah one-to-many.

Relasi anime dengan genre, tema, dan studio bersifat many-to-many melalui `anime_genres`, `anime_themes`, dan `anime_studios`. Ketiga pivot memakai primary key gabungan. Preferensi User dan genre juga many-to-many melalui `user_genre_preferences`, yang menambahkan `preference_weight` antara 0 dan 1 serta timestamp.

Tabel `recommendations` menghubungkan User dan anime dengan optional `model_run_id`. Selain unique key User-anime, terdapat unique key User-rank agar satu User tidak mempunyai dua item pada posisi yang sama. Constraint memastikan `cf_score`, `cb_score`, `cf_weight`, dan `final_score` berada dalam rentang 0 sampai 1 ketika nilainya tersedia.

Tabel vektor dan similarity menggunakan kunci gabungan yang menyertakan `model_version`. `anime_feature_vectors` memakai `(anime_id, model_version)`, `anime_similarities` memakai `(anime_id, similar_anime_id, model_version)`, dan `user_similarities` memakai `(user_a_id, user_b_id, model_version)`. Bentuk tersebut memungkinkan data beberapa versi dibedakan secara logis, walaupun builder saat ini menghapus dan membangun ulang data versi `hybrid-v1`.

Foreign key umumnya memakai `ON DELETE CASCADE` untuk data yang tidak lagi bermakna tanpa User atau anime, seperti rating dan rekomendasi. `model_run_id` pada rekomendasi memakai `ON DELETE SET NULL`, sedangkan `initiated_by` dan `imported_by` juga dapat menjadi null jika akun Admin dihapus. Anime menggunakan soft delete; scope publik menambahkan syarat status publikasi, konten nondewasa, dan klasifikasi usia.

## 3.10 Entity Relationship Diagram

ERD menampilkan entitas domain utama dan tabel pemrosesan rekomendasi. Tabel autentikasi tambahan seperti session dan token reset tidak dimasukkan agar diagram tetap berfokus pada topik penelitian. Relasi ganda dari `anime_similarities` ke `anime` serta dari `user_similarities` ke `users` menunjukkan peran entitas sebagai objek sumber dan pembanding.

![Entity relationship diagram](diagrams/09-erd.png)

**Gambar 3.10 Entity Relationship Diagram NOCTURNE.** Kardinalitas dan foreign key mengikuti migration `create_anime_hybrid_tables`.

## 3.11 Rancangan Antarmuka

### 3.11.1 Home Page dan Jelajahi Anime

Home Page dan halaman `/anime` dapat dibuka tanpa login. Katalog yang ditampilkan telah melalui filter publik, sehingga anime yang belum dipublikasikan, berkategori dewasa, atau di luar klasifikasi `GENERAL` dan `TEEN` tidak disajikan. Halaman jelajah menyediakan akses ke detail anime melalui slug. Navigasi menyesuaikan keadaan autentikasi dan role akun.

`[Gambar 3.11 — Screenshot Home Page NOCTURNE perlu dimasukkan]`

`[Gambar 3.12 — Screenshot halaman Jelajahi Anime perlu dimasukkan]`

### 3.11.2 Login dan Register

Halaman login dan register berasal dari integrasi starter kit React dengan Laravel Fortify. Registrasi meminta nama, email, kata sandi, dan konfirmasi kata sandi. Backend tetap menjadi sumber validasi akhir. Akun yang dinonaktifkan dikeluarkan dari sesi oleh `EnsureActive` ketika mencoba mengakses kelompok route yang dilindungi.

`[Gambar 3.13 — Screenshot halaman Login perlu dimasukkan]`

`[Gambar 3.14 — Screenshot halaman Register perlu dimasukkan]`

### 3.11.3 Halaman Pemberian Rating

Rating dapat diberikan pada halaman detail anime dan Rating Center. Rating Center memuat judul Romaji atau Inggris, sampul, genre, rating tersimpan, dan kontrol 1 sampai 10. Halaman menyediakan pencarian, filter status, pengurutan, pagination antarmuka, ringkasan progres, serta draft perubahan. `aria-pressed` digunakan pada pilihan skor dan `aria-live` pada status penyimpanan. Batas batch 100 dikirim oleh controller agar antarmuka dan validasi server mempunyai batas yang sama.

Ketika penyimpanan berhasil, hasil menampilkan jumlah perubahan dan keadaan antrean. Rating aman di basis data meskipun refresh belum berhasil dijadwalkan. Draft tanpa perubahan tidak memicu job. Sebelum meninggalkan halaman, User diperingatkan jika masih ada rating belum tersimpan.

`[Gambar 3.15 — Screenshot Rating Center perlu dimasukkan]`

### 3.11.4 Halaman Rekomendasi

Halaman rekomendasi membaca paling banyak 20 baris tersimpan berdasarkan `rank_position`. Setiap kartu memuat anime dan genre, sumber rekomendasi, skor akhir, serta detail skor CF, CBF, bobot, genre cocok, dukungan tetangga, dan prediksi rating bila tersedia. Jika refresh masih pending, halaman menampilkan status dan tombol untuk memuat ulang hasil. Jika daftar kosong, halaman mengarahkan User untuk melengkapi genre dan rating atau menambah katalog ketika seluruh anime telah dinilai.

`[Gambar 3.16 — Screenshot halaman Rekomendasi perlu dimasukkan]`

### 3.11.5 Halaman Detail Anime

Halaman detail menampilkan metadata anime publik dan interaksi User yang tersedia. User dapat memberikan atau menghapus rating, mengubah status daftar tontonan, menandai favorit, serta menyembunyikan anime. Controller rating memvalidasi kembali kelayakan anime, sehingga request manual tidak dapat menulis rating untuk anime yang tidak dapat diakses publik.

`[Gambar 3.17 — Screenshot halaman Detail Anime perlu dimasukkan]`

### 3.11.6 Halaman Watchlist dan Favorit

Status daftar tontonan mendukung `planned`, `watching`, `completed`, `on_hold`, dan `dropped`. Data disimpan pada `user_anime_lists`, sedangkan favorit disimpan pada pivot `user_favorites` dan dapat ditambah atau dihapus melalui operasi toggle. Halaman koleksi `/me` menampilkan rating terbaru, daftar tontonan, genre aktif, dan preferensi terpilih. Data favorit tersedia pada backend dan detail anime, tetapi halaman koleksi saat ini terutama menyajikan rating dan daftar tontonan; karena itu tidak diklaim mempunyai layar favorit terpisah.

`[Gambar 3.18 — Screenshot halaman Koleksi User perlu dimasukkan]`

### 3.11.7 Halaman Profil dan Preferensi

Pengaturan profil memungkinkan User memperbarui data profil melalui route settings. Penghapusan profil dilindungi middleware autentikasi dan verifikasi, sedangkan halaman keamanan memerlukan konfirmasi kata sandi. Preferensi genre dikelola pada halaman koleksi atau onboarding dan dibatasi satu sampai lima genre aktif. Setelah preferensi berubah, sistem menjadwalkan pembaruan rekomendasi.

`[Gambar 3.19 — Screenshot halaman Profil dan Preferensi perlu dimasukkan]`

### 3.11.8 Dashboard Admin dan Modul Penelitian

Dashboard Admin menyediakan navigasi menuju pengelolaan anime, pengguna, impor, model, dan penelitian. Halaman model menampilkan konfigurasi runtime, jumlah vektor, jumlah similarity User, riwayat model run, dan evaluasi. Perubahan konfigurasi divalidasi, disimpan ke `site_settings`, dan dicatat pada `admin_audit_logs`.

Modul penelitian terdiri atas Synthetic Research v16, eksperimen bobot v18, eksperimen hyperparameter v19, dashboard hasil v20, dan evaluasi kohort v21. v16 menghasilkan dataset sintetis dan outer holdout. v18 memilih bobot dasar melalui inner validation yang hanya berasal dari outer train. v19 melakukan pencarian bertahap atas jumlah tetangga, minimum rating bersama, dan shrinkage dengan bobot v18 dibekukan. v20 hanya memproyeksikan snapshot tersimpan. v21 membaca rating akun yang dipilih Admin dan menyimpan laporan agregat eksploratif. Tidak satu pun modul tersebut otomatis menulis konfigurasi pilihan ke model produksi.

`[Gambar 3.20 — Screenshot Dashboard Admin perlu dimasukkan]`

`[Gambar 3.21 — Screenshot halaman Model dan Modul Penelitian perlu dimasukkan]`
