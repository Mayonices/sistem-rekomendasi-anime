# MATERI PERHITUNGAN METODE HYBRID USER-BASED COLLABORATIVE FILTERING DAN CONTENT-BASED FILTERING

**Studi Kasus:** Sistem Rekomendasi Anime Berbasis Web (Laravel dan MySQL)  
**Versi:** 1.0 — 13 November 2026  
**Kegunaan:** Bahan laporan makalah (Landasan Teori, Metode Penelitian, Hasil dan Pembahasan)  
**Kesesuaian:** Mengikuti rancangan PRD dan skema database `schema_anime_hybrid.sql`.

> **Penting:** Seluruh rating, anime A–E, serta evaluasi di dalam dokumen ini merupakan **data simulasi yang dibuat untuk memperlihatkan perhitungan manual**. Bukan data observasi penelitian dan **bukan bukti bahwa sistem Hybrid lebih akurat** daripada metode lain pada dataset nyata. Pada proyek akhir, angka perlu diganti dengan hasil perhitungan dataset penelitian.

## 1. Tujuan dan alur perhitungan

Penelitian bertujuan menggabungkan **User-Based Collaborative Filtering (UBCF)**, yang mencari kemiripan pola rating antarpengguna, dan **Content-Based Filtering (CBF)**, yang mengukur kesesuaian fitur anime dengan profil selera pengguna. Hasil kedua metode dinormalisasi dan digabung menggunakan *Adaptive Weighted Hybrid*.

**Urutan:** dataset → preprocessing → rata-rata rating → Pearson → shrinkage → tetangga → prediksi rating CF → TF-IDF fitur → profil selera → cosine similarity CBF → normalisasi CF → bobot adaptif → skor Hybrid → filter → pemeringkatan Top-N → evaluasi.

### 1.1 Notasi

| Lambang | Arti |
|---|---|
| $u,v$ | Pengguna target dan tetangganya |
| $i,j$ | Anime/item |
| $r_{ui}$ | Rating pengguna $u$ pada anime $i$ |
| $\bar r_u$ | Rata-rata **seluruh rating pelatihan** pengguna $u$ |
| $I_{uv}$ | Himpunan anime yang dinilai oleh $u$ dan $v$ |
| $\bar r_{u,I}$ | Rata-rata rating pengguna $u$ **pada anime bersama** $I_{uv}$ |
| $n_{uv}$ | Banyak anime yang dinilai oleh $u$ dan $v$ bersama-sama |
| $\lambda$ | Konstanta shrinkage untuk mengurangi similarity dari overlap kecil |
| $N(u,i)$ | Tetangga positif valid dari $u$ yang menilai item kandidat $i$ |
| $p_u$ | Vektor profil konten pengguna $u$ |
| $v_i$ | Vektor TF-IDF anime $i$ |
| $\alpha(u,i)$ | Bobot adaptif UBCF untuk pengguna $u$ dan item $i$ |
| $S(u,i)$ | Skor akhir Hybrid pada rentang 0–1 |

## 2. Persiapan dan preprocessing dataset

### 2.1 Matriks rating eksplisit (skala 1–10)

| Pengguna | Anime A | Anime B | Anime C | Anime D | Anime E |
|:--|--:|--:|--:|--:|--:|
| U1 (target) | 9 | 7 | 5 | — | — |
| U2 | 8 | 7 | 6 | 9 | 4 |
| U3 | 9 | 7 | 5 | 7 | 8 |
| U4 | 5 | 7 | 9 | 3 | 9 |

Tanda **—** adalah rating yang **belum ada**, bukan 0. Targetnya adalah memperkirakan minat U1 pada Anime D dan Anime E yang belum dinilai. Dalam proses evaluasi, rating target yang dijadikan *ground truth* harus disembunyikan dari data pelatihan.

### 2.2 Metadata yang dipakai sebagai fitur konten

| Anime | Action | Adventure | Romance |
|:--|--:|--:|--:|
| A | 1 | 1 | 0 |
| B | 0 | 1 | 0 |
| C | 0 | 0 | 1 |
| D | 1 | 0 | 1 |
| E | 1 | 1 | 0 |

Nilai 1 menunjukkan genre dimiliki anime, sedangkan 0 menunjukkan tidak. Contoh manual ini memakai tiga fitur genre dan $TF=1$ untuk fitur yang ada. **Implementasi produksi** menggunakan genre, tema, sinopsis, studio, dan bobot awal fitur yang sudah disebutkan dalam PRD; hasil angka akan berbeda dari contoh tiga genre ini.

### 2.3 Aturan kebersihan data

1. Hapus duplikasi rating `(user_id, anime_id)`; pembaruan rating menggantikan nilai sebelumnya.
2. Hanya rating bilangan bulat 1–10 yang valid; rating kosong tidak boleh diisi 0.
3. Normalisasi metadata: lowercase, hilangkan markup, tokenisasi, dan pilih stopword sesuai bahasa sinopsis.
4. Filter anime yang tidak dipublikasikan dan tidak sesuai kelayakan audiens; jangan rekomendasikan anime yang sudah dinilai U1.
5. Semua statistik model (termasuk IDF dan rata-rata rating) pada eksperimen **harus dihitung dari data pelatihan**, bukan data uji.

## 3. Langkah UBCF: kemiripan, tetangga, dan prediksi rating

### 3.1 Menghitung rata-rata rating setiap pengguna

$$
\bar r_u=\frac{\sum_{i\in I_u} r_{ui}}{|I_u|}
$$

Contoh:

$$
\bar r_{U1}=\frac{9+7+5}{3}=7.00
$$

$$
\bar r_{U2}=\frac{8+7+6+9+4}{5}=6.80
$$

$$
\bar r_{U3}=\frac{9+7+5+7+8}{5}=7.20
$$

$$
\bar r_{U4}=\frac{5+7+9+3+9}{5}=6.60
$$

Rata-rata **seluruh rating pelatihan** di atas dipakai untuk memprediksi rating. Untuk *Pearson pada item bersama*, gunakan rata-rata rating pada irisan item A, B, C (bukan otomatis rata-rata seluruh item).

### 3.2 Menghitung Pearson Correlation pada anime bersama

$$
\operatorname{Pearson}(u,v)=\frac{\sum_{i\in I_{uv}}(r_{ui}-\bar r_{u,I})(r_{vi}-\bar r_{v,I})}{\sqrt{\sum_{i\in I_{uv}}(r_{ui}-\bar r_{u,I})^2}\sqrt{\sum_{i\in I_{uv}}(r_{vi}-\bar r_{v,I})^2}}
$$

U1 dan U2 sama-sama menilai A, B, C. Rata-rata pada **irisan** ialah 7 untuk kedua pengguna. Tabel selisihnya:

| Anime | U1 | U2 | $U1-7$ | $U2-7$ | Perkalian |
|:--|--:|--:|--:|--:|--:|
| A | 9 | 8 | 2 | 1 | 2 |
| B | 7 | 7 | 0 | 0 | 0 |
| C | 5 | 6 | -2 | -1 | 2 |
| **Jumlah** | | | | | **4** |

$$
\operatorname{Pearson}(U1,U2)=\frac{2(1)+0(0)+(-2)(-1)}{\sqrt{2^2+0^2+(-2)^2}\sqrt{1^2+0^2+(-1)^2}}=\frac{4}{4}=1
$$

Perhitungan pasangan lain menggunakan irisan yang sama:

$$
\operatorname{Pearson}(U1,U3)=1,\qquad \operatorname{Pearson}(U1,U4)=-1
$$

Interpretasi: nilai positif menunjukkan pola penilaian searah, negatif menunjukkan pola berlawanan, dan nol menunjukkan tidak ada hubungan linear terukur. Data simulasi tiga titik di sini membuat korelasi sempurna; data nyata biasanya tidak demikian. Jika simpangan baku pada irisan nol, Pearson tidak dapat dihitung dan pasangan diabaikan.

### 3.3 Similarity Shrinkage

Pearson dari tiga rating bersama bisa terlalu meyakinkan. Karena itu, PRD mengusulkan:

$$
\operatorname{sim}_{UB}(u,v)=\operatorname{Pearson}(u,v)\frac{n_{uv}}{n_{uv}+\lambda}
$$

Gunakan minimum 3 anime bersama, $\lambda=10$, dan $n_{uv}=3$.

$$
\operatorname{sim}_{UB}(U1,U2)=1\times\frac{3}{3+10}=0.230769
$$

$$
\operatorname{sim}_{UB}(U1,U3)=0.230769,\qquad \operatorname{sim}_{UB}(U1,U4)=-0.230769
$$

| Pasangan | Pearson | Overlap | Shrinkage | Keputusan |
|:--|--:|--:|--:|:--|
| U1–U2 | 1,000000 | 3 | 0,230769 | Tetangga positif |
| U1–U3 | 1,000000 | 3 | 0,230769 | Tetangga positif |
| U1–U4 | -1,000000 | 3 | -0,230769 | Tidak dipilih |

Pilih hingga $K=20$ tetangga terdekat dengan kemiripan **positif** yang juga memberikan rating pada anime kandidat. Dalam contoh hanya dua tetangga yang valid: U2 dan U3.

### 3.4 Prediksi rating anime yang belum dinilai

$$
\hat r_{ui}=\bar r_u+\frac{\sum_{v\in N(u,i)}\operatorname{sim}_{UB}(u,v)(r_{vi}-\bar r_v)}{\sum_{v\in N(u,i)}\lvert\operatorname{sim}_{UB}(u,v)\rvert}
$$

Perhatikan bahwa $\bar r_{U2}=6.8$ dan $\bar r_{U3}=7.2$ berasal dari **seluruh rating pelatihan** kedua pengguna.

**Anime D:**

$$
\begin{aligned}
\hat r_{U1,D}&=7+\frac{0.230769(9-6.8)+0.230769(7-7.2)}{0.230769+0.230769}\\
&=7+\frac{0.507692-0.046154}{0.461538}\\
&=7+1=\boxed{8.00}
\end{aligned}
$$

**Anime E:**

$$
\begin{aligned}
\hat r_{U1,E}&=7+\frac{0.230769(4-6.8)+0.230769(8-7.2)}{0.230769+0.230769}\\
&=7+\frac{-0.646154+0.184615}{0.461538}\\
&=7-1=\boxed{6.00}
\end{aligned}
$$

Jika hasil prediksi melebihi batas, lakukan *clamp* ke $[1,10]$. Jika penyebut nol (tidak ada tetangga valid), skor CF adalah **tidak tersedia**, bukan 0. UBCF saja menempatkan **D di atas E**.

## 4. Langkah CBF: TF-IDF, profil pengguna, dan cosine similarity

### 4.1 Menghitung Document Frequency (DF)

Dari tabel metadata, `Action` ada pada A, D, E (DF=3), `Adventure` ada pada A, B, E (DF=3), dan `Romance` ada pada C, D (DF=2). Jumlah anime $N=5$.

### 4.2 Menghitung IDF dan TF-IDF

Konsisten dengan rumus pada PRD:

$$
IDF(t)=\ln\left(\frac{N+1}{DF(t)+1}\right),\qquad TFIDF(t,d)=TF(t,d)\times IDF(t)
$$

**Catatan teknis:** versi ini memakai *smoothed IDF tanpa +1 setelah log*. Implementasi `TfidfVectorizer(smooth_idf=True)` default scikit-learn memakai $\ln((N+1)/(DF+1))+1$. Keduanya konvensi berbeda; pilih dan laporkan satu konvensi agar angka sistem sama dengan makalah. Perhitungan di sini mengikuti PRD (tanpa +1 ekstra).

$$
IDF(\mathrm{Action})=\ln(6/4)=0.405465
$$

$$
IDF(\mathrm{Adventure})=\ln(6/4)=0.405465
$$

$$
IDF(\mathrm{Romance})=\ln(6/3)=0.693147
$$

| Anime | Action TF-IDF | Adventure TF-IDF | Romance TF-IDF |
|:--|--:|--:|--:|
| A | 0,405465 | 0,405465 | 0 |
| B | 0 | 0,405465 | 0 |
| C | 0 | 0 | 0,693147 |
| D | 0,405465 | 0 | 0,693147 |
| E | 0,405465 | 0,405465 | 0 |

### 4.3 Membentuk profil konten U1

Dalam contoh ini, hanya anime yang diberi rating $\geq7$ yang membentuk profil: A (rating 9) dan B (rating 7). Gunakan bobot preferensi eksperimental:

$$
w_{ui}=\max(r_{ui}-6,0)
$$

Sehingga $w_A=3$ dan $w_B=1$.

$$
p_{U1}=\frac{3v_A+1v_B}{3+1}=\frac{3(0.405465,0.405465,0)+(0,0.405465,0)}{4}
$$

$$
\boxed{p_{U1}=(0.304099,\ 0.405465,\ 0)}
$$

Contoh ini **tidak** menambahkan genre onboarding karena profil rating sudah tersedia. Pada user baru, genre onboarding dapat menjadi profil pengganti. Jika memakai bobot metadata yang berbeda, vektor dihitung ulang dengan bobot tersebut.

### 4.4 Menghitung Cosine Similarity

$$
\operatorname{sim}_{CB}(u,i)=\frac{p_u\cdot v_i}{\|p_u\|\,\|v_i\|}
$$

Norma profil:

$$
\|p_{U1}\|=\sqrt{0.304099^2+0.405465^2}=0.506831
$$

**Anime D**, dengan $v_D=(0.405465,0,0.693147)$:

$$
\operatorname{sim}_{CB}(U1,D)=\frac{(0.304099)(0.405465)+(0.405465)(0)+(0)(0.693147)}{\sqrt{0.304099^2+0.405465^2}\sqrt{0.405465^2+0.693147^2}}
$$

$$
\boxed{\operatorname{sim}_{CB}(U1,D)=0.302952}
$$

**Anime E**, dengan $v_E=(0.405465,0.405465,0)$:

$$
\operatorname{sim}_{CB}(U1,E)=\frac{(0.304099)(0.405465)+(0.405465)(0.405465)}{\sqrt{0.304099^2+0.405465^2}\sqrt{0.405465^2+0.405465^2}}
$$

$$
\boxed{\operatorname{sim}_{CB}(U1,E)=0.989949}
$$

CBF saja menempatkan **E di atas D**, karena Anime E lebih cocok dengan karakteristik anime yang disukai U1.

## 5. Normalisasi dan Adaptive Weighted Hybrid

### 5.1 Normalisasi skor Collaborative Filtering

CF menghasilkan **prediksi rating 1–10**, sedangkan CBF menghasilkan cosine similarity 0–1 untuk vektor nonnegatif. Oleh sebab itu:

$$
s_{CF}(u,i)=\frac{\hat r_{ui}-1}{10-1}=\frac{\hat r_{ui}-1}{9}
$$

$$
s_{CF}(U1,D)=\frac{8-1}{9}=0.777778
$$

$$
s_{CF}(U1,E)=\frac{6-1}{9}=0.555556
$$

Pada studi kasus genre nonnegatif, $s_{CB}=\operatorname{sim}_{CB}$ sehingga tidak diperlukan normalisasi tambahan pada CBF.

### 5.2 Menentukan bobot adaptif

Sebagaimana konfigurasi awal PRD:

$$
\alpha(u,i)=0.6\times\min\left(1,\frac{n_{ratings}(u)}{10}\right)\times\min\left(1,\frac{n_{neighbors}(u,i)}{5}\right)
$$

U1 mempunyai **3 rating pelatihan** dan untuk D/E tersedia **2 tetangga positif yang merating kandidat**.

$$
\alpha(U1,D)=\alpha(U1,E)=0.6\times\frac{3}{10}\times\frac{2}{5}=0.072
$$

Bobot UBCF = **7,2%**; bobot CBF = **92,8%**. Konstanta $0.6$, ambang 10 rating, dan ambang 5 tetangga adalah **hiperparameter awal yang harus diuji pada data validasi**, bukan nilai universal yang terbukti paling baik.

### 5.3 Menggabungkan kedua skor

$$
S(u,i)=\alpha(u,i)s_{CF}(u,i)+[1-\alpha(u,i)]s_{CB}(u,i)
$$

**Anime D:**

$$
S(U1,D)=0.072(0.777778)+0.928(0.302952)=\boxed{0.337139}
$$

**Anime E:**

$$
S(U1,E)=0.072(0.555556)+0.928(0.989949)=\boxed{0.958673}
$$

### 5.4 Tabel hasil perbandingan ketiga strategi

| Anime | Prediksi UBCF (1–10) | CF ternormalisasi | CBF | Bobot CF $\alpha$ | **Hybrid** |
|:--|--:|--:|--:|--:|--:|
| D | 8,000000 | 0,777778 | 0,302952 | 0,072 | **0,337139** |
| E | 6,000000 | 0,555556 | 0,989949 | 0,072 | **0,958673** |

**Peringkat akhir:** (1) **Anime E** — skor 0,958673; (2) **Anime D** — skor 0,337139. Nilai Hybrid merupakan **skor kesesuaian untuk pemeringkatan**, **bukan probabilitas** user akan menyukai anime. Angka 0,958673 tidak boleh dijelaskan sebagai “95,87% kepastian akan menyukai anime”.

### 5.5 Fallback saat skor tidak tersedia (*cold start*)

- **CF dan CBF tersedia:** gunakan skor Hybrid seperti rumus di atas.
- **CF belum valid, CBF tersedia:** gunakan skor CBF saja dan simpan sumber `content`.
- **CBF tidak tersedia, CF valid:** gunakan skor CF ternormalisasi dan simpan sumber `collaborative`.
- **Keduanya tidak tersedia:** tampilkan anime populer nonpersonal dan simpan sumber `popular`.

Pilihan skor popularitas yang mempertimbangkan jumlah rating:

$$
\operatorname{BayesianScore}(i)=\frac{n_i}{n_i+m}\bar r_i+\frac{m}{n_i+m}C
$$

Di sini $n_i$ adalah banyak rating anime ke-$i$, $\bar r_i$ adalah rata-rata rating anime itu, $C$ adalah rata-rata rating seluruh anime (dengan definisi konsisten), dan $m$ adalah *prior count* yang dipilih melalui eksperimen. Skor 1–10 dapat dinormalisasi dengan $(score-1)/9$ bila akan disimpan sebagai skor 0–1. Rumus fallback ini tidak ikut menentukan hasil simulasi E dan D.

## 6. Pascapemrosesan dan output ke website

1. Bentuk kandidat anime yang belum dinilai U1.
2. Buang anime yang tidak dipublikasikan, tidak sesuai kelayakan audiens, disembunyikan pengguna, atau berstatus `completed`/`dropped` sesuai kebijakan rekomendasi penemuan baru.
3. Gabungkan skor, urutkan dari skor Hybrid terbesar. Jika diperlukan, lakukan *diversity reranking* yang eksplisit dan terukur; pada contoh ini **tidak ada reranking tambahan**.
4. Ambil Top-N. Dalam contoh, hanya ada **dua kandidat**, maka hasilnya adalah Top-2, bukan Top-20.
5. Simpan skor per-komponen ke tabel `recommendations` dan tampilkan alasan berdasarkan fitur yang benar-benar berkontribusi.

### 6.1 Contoh data disimpan pada database

| Kolom `recommendations` | Anime E | Anime D |
|:--|:--|:--|
| `user_id` | U1 (ID sebenarnya) | U1 (ID sebenarnya) |
| `anime_id` | ID anime E | ID anime D |
| `recommendation_source` | `hybrid` | `hybrid` |
| `cf_score` | `0.555556` | `0.777778` |
| `cb_score` | `0.989949` | `0.302952` |
| `cf_weight` | `0.0720` | `0.0720` |
| `final_score` | `0.958673` | `0.337139` |
| `rank_position` | `1` | `2` |

`reason_json` dapat menyimpan fitur pendukung dan model version, tanpa membocorkan identitas atau rating pribadi tetangga. Contoh alasan anime E: **“Sesuai dengan genre Action dan Adventure yang sering muncul pada anime yang kamu sukai.”**

### 6.2 Query pembacaan hasil rekomendasi

```sql
SELECT r.rank_position, a.title, r.cf_score, r.cb_score,
       r.cf_weight, r.final_score, r.recommendation_source
FROM recommendations AS r
JOIN anime AS a ON a.id = r.anime_id
WHERE r.user_id = :authenticated_user_id
ORDER BY r.rank_position ASC
LIMIT 20;
```

`authenticated_user_id` **harus** diperoleh dari sesi pengguna yang telah diautentikasi, bukan menerima ID sembarang dari pengunjung. Laravel dapat menghitung rekomendasi melalui Queue dan menyimpan hasil batch untuk mempercepat tampilan.

## 7. Evaluasi untuk laporan penelitian

**Evaluasi harus menggunakan data uji tersembunyi.** Contoh berikut memakai nilai ground truth **tambahan yang tidak dimasukkan ke perhitungan sebelumnya**: setelah periode pelatihan, diketahui U1 memberikan rating aktual **7 untuk D** dan **9 untuk E**. Angka ini hanya untuk menunjukkan cara menghitung metrik, bukan mengklaim kinerja penelitian nyata.

### 7.1 MAE (Mean Absolute Error) untuk prediksi rating UBCF

$$
MAE=\frac{1}{n}\sum_{k=1}^{n}|r_k-\hat r_k|
$$

$$
MAE=\frac{|7-8|+|9-6|}{2}=\boxed{2.000}
$$

### 7.2 RMSE (Root Mean Squared Error)

$$
RMSE=\sqrt{\frac{1}{n}\sum_{k=1}^{n}(r_k-\hat r_k)^2}
$$

$$
RMSE=\sqrt{\frac{(7-8)^2+(9-6)^2}{2}}=\sqrt{5}=\boxed{2.236}
$$

**Penting:** MAE dan RMSE di atas mengukur **prediksi rating UBCF**, bukan langsung skor Hybrid 0–1. Untuk mengevaluasi prediksi rating Hybrid dengan MAE/RMSE, penelitian harus mendefinisikan dulu model Hybrid yang benar-benar menghasilkan prediksi rating 1–10 pada skala yang sama. Jangan menghitung selisih antara rating 1–10 dan skor ranking 0–1.

### 7.3 Precision@K dan Recall@K

Tetapkan **relevan = rating uji $\geq8$**. Dalam contoh, E (aktual 9) relevan, D (aktual 7) tidak relevan. Hasil Hybrid adalah [E, D].

$$
Precision@K=\frac{|\operatorname{TopK}(u)\cap\operatorname{Rel}(u)|}{K}
$$

$$
Recall@K=\frac{|\operatorname{TopK}(u)\cap\operatorname{Rel}(u)|}{|\operatorname{Rel}(u)|}
$$

- **Precision@1** = 1/1 = **1,000**.
- **Recall@1** = 1/1 = **1,000**.
- **Precision@2** = 1/2 = **0,500**.
- **Recall@2** = 1/1 = **1,000**.

Hasil ini hanya berlaku untuk satu pengguna simulasi. Untuk laporan akhir, metrik dihitung pada seluruh pengguna uji yang memenuhi syarat, kemudian dirata-ratakan sesuai protokol evaluasi.

### 7.4 NDCG@K (Normalized Discounted Cumulative Gain)

Gunakan label relevansi biner: posisi 1 (E) relevan = 1, posisi 2 (D) tidak relevan = 0.

$$
DCG@K=\sum_{j=1}^{K}\frac{2^{rel_j}-1}{\log_2(j+1)},\quad NDCG@K=\frac{DCG@K}{IDCG@K}
$$

$$
DCG@2=\frac{2^1-1}{\log_2(2)}+\frac{2^0-1}{\log_2(3)}=1
$$

Urutan ideal juga meletakkan E pada posisi pertama, sehingga $IDCG@2=1$ dan **NDCG@2 = 1,000**.

### 7.5 Coverage dan diversity (opsional)

**Catalog coverage** pada banyak pengguna:

$$
Coverage@K=\frac{|\bigcup_{u\in U}\operatorname{TopK}(u)|}{|I_{eligible}|}
$$

Penyebut perlu didefinisikan secara konsisten, yaitu seluruh anime kandidat yang layak direkomendasikan. Nilai coverage pada satu pengguna simulasi tidak mencerminkan kondisi keseluruhan katalog.

Untuk diversity berdasarkan genre, misalnya:

$$
Diversity(i,j)=1-\frac{|G_i\cap G_j|}{|G_i\cup G_j|}
$$

Anime D memiliki {Action, Romance}, E memiliki {Action, Adventure}. Karena irisan genre = 1 dan gabungan = 3, diversity kedua anime = $1-1/3=\boxed{0.666667}$.

### 7.6 Desain pengujian yang layak untuk makalah

Gunakan pembagian **waktu** data rating, misalnya 80% rating lebih awal untuk train dan 20% lebih akhir untuk test, dengan pengaturan minimum data per-user yang dijelaskan dalam metodologi. Buat **validation set** terpisah untuk memilih bobot, minimum overlap, $K$, dan $\lambda$. Bandingkan empat strategi pada **test set dan kumpulan kandidat yang sama**: Popularitas, UBCF, CBF, dan Hybrid. Jangan menggunakan nilai rating test, konten dari masa depan yang belum tersedia, atau interaksi masa depan ketika melatih/mengatur model. Jika item baru muncul sesudah periode train, perlakukan itu sebagai eksperimen *cold start* yang dilaporkan secara khusus.

## 8. Hubungan rumus dengan tabel MySQL dan Laravel

| Proses | Data / tabel | Fungsi |
|:--|:--|:--|
| Rata-rata rating dan Pearson | `user_ratings` | Matriks rating dan overlap |
| Simpan similarity antarpengguna | `user_similarities` | Nilai Pearson setelah shrinkage, jumlah overlap dan versi |
| Metadata konten | `anime`, `anime_genres`, `anime_themes`, `anime_studios` | Dokumen fitur dan kandidat |
| Simpan TF-IDF | `anime_feature_vectors` | Vektor per-anime dan versi model |
| Similaritas antar-anime (opsional) | `anime_similarities` | Cache similarity antar-item; **berbeda** dari cosine profil user–kandidat yang dipakai pada contoh |
| Onboarding genre | `user_genre_preferences` | Profil CBF awal bila rating belum cukup |
| Hasil ranking personal | `recommendations` | `cf_score`, `cb_score`, `cf_weight`, `final_score`, `rank_position` |
| Konfigurasi dan eksekusi | `model_runs` | Parameter, seed, versi, status job |
| Evaluasi penelitian | `model_evaluations` | MAE, RMSE, Precision, Recall, NDCG, Coverage |

**Saran alur implementasi:** `RecommendationService` membaca rating dan preferensi; `CalculateUserSimilaritiesJob` menghitung kemiripan; `BuildAnimeVectorsJob` membangun fitur; `GenerateUserRecommendationsJob` menghitung komponen dan Hybrid; `EvaluateRecommendationModelsJob` menghitung metrik offline. Uji semua fungsi dengan angka simulasi agar kode Laravel dan tabel laporan selalu konsisten.

## 9. Contoh narasi untuk makalah

> Penelitian ini menerapkan metode Hybrid yang menggabungkan User-Based Collaborative Filtering dan Content-Based Filtering. Pada tahap Collaborative Filtering, kemiripan antar-pengguna dihitung menggunakan Pearson Correlation berdasarkan anime yang sama-sama diberi rating, kemudian dilakukan similarity shrinkage untuk mengurangi pengaruh jumlah rating bersama yang terbatas. Kemiripan positif digunakan dalam pendekatan neighborhood-based untuk memperoleh prediksi rating pada anime yang belum dinilai pengguna. Pada tahap Content-Based Filtering, metadata anime diubah menjadi vektor TF-IDF, kemudian dibentuk profil preferensi pengguna berdasarkan anime yang memperoleh rating tinggi. Nilai kesesuaian antara profil pengguna dan anime kandidat dihitung melalui Cosine Similarity. Kedua skor dinormalisasi ke skala 0–1 dan digabungkan menggunakan Weighted Hybrid dengan bobot adaptif berdasarkan jumlah rating dan tetangga yang valid. Hasil akhir diurutkan dari skor tertinggi untuk menghasilkan daftar rekomendasi anime.

> Berdasarkan simulasi lima anime dan empat pengguna, metode User-Based Collaborative Filtering menghasilkan prediksi rating 8,00 untuk Anime D dan 6,00 untuk Anime E. Sementara itu, Content-Based Filtering menghasilkan kemiripan 0,302952 untuk Anime D dan 0,989949 untuk Anime E. Dengan bobot Collaborative Filtering sebesar 0,072, skor Hybrid menjadi 0,337139 untuk Anime D dan 0,958673 untuk Anime E. Oleh karena itu, Anime E ditempatkan pada peringkat pertama. Hasil simulasi tersebut menjelaskan proses integrasi kedua metode, tetapi belum dapat digunakan untuk menarik kesimpulan tentang keunggulan performa model tanpa evaluasi dataset penelitian yang memadai.

## 10. Daftar pustaka awal

1. Resnick, P., Iacovou, N., Suchak, M., Bergstrom, P., & Riedl, J. (1994). *GroupLens: An Open Architecture for Collaborative Filtering of Netnews.* Proceedings of the 1994 ACM Conference on Computer Supported Cooperative Work, 175–186. https://doi.org/10.1145/192844.192905
2. Srifi, M., Oussous, A., Ait Lahcen, A., & Mouline, S. (2020). *Recommender Systems Based on Collaborative Filtering Using Review Texts—A Survey.* *Information, 11*(6), 317. https://doi.org/10.3390/info11060317
3. scikit-learn Developers. (n.d.). *TfidfTransformer documentation* dan *Feature extraction: TF-IDF term weighting*. https://scikit-learn.org/stable/modules/feature_extraction.html
4. Zhao, W. X., Lin, Z., Feng, Z., Wang, P., & Wen, J.-R. (2022). *A Revisiting Study of Appropriate Offline Evaluation for Top-N Recommendation Algorithms.* *ACM Transactions on Information Systems, 41*(2), Article 32. https://doi.org/10.1145/3545796
5. Järvelin, K., & Kekäläinen, J. (2002). *Cumulated gain-based evaluation of IR techniques.* ACM Transactions on Information Systems, 20(4), 422–446. https://doi.org/10.1145/582415.582418

**Catatan referensi:** rumus bobot adaptif, shrinkage $\lambda=10$, profil berbobot $w=\max(r-6,0)$ dan fallback popularitas adalah *keputusan metodologis untuk sistem ini* yang perlu dilaporkan dan divalidasi secara empiris; jangan menisbatkannya sebagai parameter baku yang ditetapkan salah satu sumber di atas.
