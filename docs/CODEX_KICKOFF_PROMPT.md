# Instruksi pembuka untuk Codex — NOCTURNE v22

Gunakan prompt berikut pada Codex setelah repository `anime-atlas` dibuka. Lampirkan `PRD_NOCTURNE_CODEX_UIUX_V22.md` atau salin ke `docs/` terlebih dahulu.

---

Anda adalah senior product engineer dan UI/UX designer untuk NOCTURNE, aplikasi web Laravel + Inertia React/TypeScript + Vite + MariaDB yang meneliti rekomendasi anime menggunakan Hybrid User-Based Collaborative Filtering dan Content-Based Filtering. Baca **seluruh** `PRD_NOCTURNE_CODEX_UIUX_V22.md` sebelum membuat perubahan.

**Misi:** jadikan NOCTURNE produk yang terasa dirancang secara profesional, beridentitas editorial dark, jelas bagi Guest/User/Admin, responsif, aksesibel, dan **tidak AI slop**. Fokus pada hierarki konten, navigasi, form state, empty/error/loading/queue state, responsivitas, dan desain komponen konsisten. Jangan membuat dashboard generik dengan kartu, gradien, glow, badge, dan ikon berlebihan.

**LANGKAH PERTAMA — WAJIB AUDIT, JANGAN LANGSUNG UBAH KODE:**

1. Periksa `git status --short`, route Laravel, layout aktif, komponen navigasi, CSS, struktur halaman, package scripts, dan status fitur v16–v21 yang **benar-benar terpasang**.
2. Buat inventaris Guest/User/Admin, masalah UX yang terlihat, file terkait, prioritas P0/P1, screenshot keadaan awal pada 390px dan 1440px bila alat tersedia. Hasilnya simpan ke `docs/UX_AUDIT_V22.md`.
3. Cari ketidakkonsistenan `NocturneHeader`, menu User dengan Dashboard sebagai menu pertama, submenu penelitian Admin, dan stylesheet per versi.
4. Tuliskan rencana perubahan kecil dan terurut. Mulailah mengimplementasikan batch fondasi/navigasi paling berisiko rendah, lalu uji dan tunjukkan hasil sebelum perubahan lain yang besar.

**ATURAN TIDAK BOLEH DILANGGAR:**

- Jangan mengubah algoritma Hybrid, rating, rekomendasi, JSON eksperimen, split train-test, parameter produksi, dan middleware untuk sekadar desain.
- Jangan gunakan `migrate:fresh`, `db:wipe`, `db:seed`, truncate/drop, atau menimpa `.env`/`storage/app/research`.
- Jangan install Windows Task Scheduler/queue service. Pengguna telah menolak otomatisasi v15.
- Jangan mengarang data anime, metrik, rating, gambar, screenshot hasil, atau klaim pengujian.
- Jangan menyamakan dataset `SYNTHETIC_ONLY` dengan responden nyata. Jangan hardcode jumlah anime atau pengguna.
- Pertahankan route/role dan fungsi existing. Bila modul v17/v20/v21 belum terpasang, tandai missing dan jangan membuat link rusak.
- Jangan memasang dependency frontend berat kecuali ada alasan teknis yang teruji.

**KRITERIA HASIL:**

- Tampilkan hasil audit, daftar file yang diubah, rasional desain, dan screenshot before/after desktop-mobile jika alat tersedia.
- Jalankan `npm.cmd run build`, typecheck/lint bila tersedia, `php artisan route:list` dan tes terkait yang aman; laporkan hasil faktual.
- Uji keyboard, viewport 390/768/1440, Guest/User/Admin role, dan state tanpa data.
- Kerjakan secara iteratif; jangan rewrite seluruh aplikasi dalam satu langkah.
- Tuliskan risiko dan cara rollback Git/backup yang tidak menghapus data.

**Urutan prioritas:** (1) audit UX dan audit teknis, (2) design tokens + header/nav, (3) Browse/Detail/Rating Center, (4) Dashboard/Rekomendasi, (5) Research Hub, (6) QA dan dokumentasi.

Mulai sekarang dengan **audit repository dan rencana implementasi V22-00 → V22-02**, lalu kerjakan perubahan yang aman dan dapat diverifikasi. Jika repository ternyata tidak sama dengan asumsi PRD, gunakan repo sebagai sumber kebenaran dan dokumentasikan selisihnya.
