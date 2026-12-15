# NOCTURNE V22 — Implementation Log

Tanggal: 23 November 2026  
Cakupan: V22-00, V22-01, V22-02

## 1. Milestone

| Milestone                       | Status                      | Ringkasan                                                                           |
| ------------------------------- | --------------------------- | ----------------------------------------------------------------------------------- |
| V22-00 Audit                    | Selesai untuk source/build  | Route, modul, layout, CSS, risiko, dan batas QA visual didokumentasikan             |
| V22-01 Design System Foundation | Selesai                     | Token semantik dan foundation scoped ditambahkan tanpa menghapus CSS lama           |
| V22-02 Navigation Refinement    | Selesai secara source/build | Navigasi role-specific, Rating Center, Research Hub, active/mobile state diperbaiki |

## 2. Temuan

- Route Laravel aktif berjumlah 64.
- Route Rating Center v17 dan modul riset v16/v18/v19/v20/v21 benar-benar tersedia.
- Rating Center sebelumnya hanya ada pada profile menu, bukan navigasi User utama.
- Navigasi Admin sebelumnya datar dan tidak menyajikan lima modul riset sebagai satu kelompok tugas.
- Token warna, spacing, radius, dan motion tersebar pada banyak stylesheet versioned.
- Typecheck awal gagal karena `router.reload()` masih menerima opsi Inertia v2 yang sudah tidak valid pada Inertia v3.
- Browser QA belum dapat dilakukan karena browser access host tidak dapat memastikan URL Windows secara aman.

Audit lengkap: `docs/UX_AUDIT_V22.md`.

## 3. Perubahan

### File baru

- `resources/css/nocturne-tokens.css`
- `resources/css/nocturne-foundation.css`
- `docs/UX_AUDIT_V22.md`
- `docs/V22_IMPLEMENTATION_LOG.md`

### File dimodifikasi

- `resources/js/components/navigation/NocturneHeader.tsx`
- `resources/js/components/portal/PortalFrame.tsx`
- `resources/js/components/atlas/shell.tsx`
- `resources/css/nocturne-navigation.css`
- `resources/js/hooks/use-recommendation-refresh-v14.ts`

### Output build

- `public/build/manifest.json` dan asset production diperbarui oleh Vite.
- Tidak ada dependency baru.

## 4. Keputusan UI/UX

- Muted lavender dipakai sebagai aksen utama lintas Guest/User/Admin untuk menjaga identitas tunggal.
- Token baru memakai prefix `--nc-*` agar tidak menimpa token starter kit atau feature CSS secara agresif.
- Foundation hanya berlaku pada `.atlas-app` dan `.noct-portal--topnav`.
- Dashboard tetap menu pertama User; Rating Center ditambahkan setelah Koleksi.
- Menu Admin disederhanakan menjadi Ringkasan, Anime, Pengguna, Dataset & Impor, Model, Penelitian.
- Research Hub desktop memakai disclosure yang dapat ditutup lewat Escape/outside click.
- Research Hub mobile ditampilkan sebagai daftar langsung agar tidak membuat nested dropdown.
- Mobile navigation memiliki backdrop, close-after-navigation, Escape, dan focus return.
- CTA header dibuat solid tanpa gradient dan arrow dekoratif.
- Tidak ada route, middleware, payload, atau algoritma rekomendasi yang diubah.

## 5. Pengujian

| Pemeriksaan                          | Hasil                                                        |
| ------------------------------------ | ------------------------------------------------------------ |
| Node                                 | PASS — v26.13.0                                              |
| npm                                  | PASS — v11.20.0                                              |
| PHP Herd                             | PASS — PHP 8.4.22                                            |
| `artisan route:list --except-vendor` | PASS — 64 route                                              |
| `npm run build`                      | PASS — 2344 modul, manifest 25.39 kB                         |
| `npm run types:check`                | PASS setelah perbaikan Inertia reload options                |
| `vp check` terarah pada 8 file V22   | PASS — no warnings/lint errors                               |
| Rating Center v17                    | PASS — 4 test, 29 assertion, SQLite in-memory                |
| Fixture v16                          | PASS — data sintetis deterministic dan split tervalidasi     |
| Fixture v18                          | PASS — weight sweep dan validation isolation                 |
| Fixture v19                          | PASS — staged tuning dan baseline produksi dipertahankan     |
| Fixture v20                          | PASS — compatibility/fingerprint dan ekspor ringkasan        |
| Fixture v21                          | PASS — agregasi tanpa identifier baris dan split tervalidasi |

`npm run check` global masih FAIL karena memindai 124 file historis, termasuk seluruh folder `backups/`. Tidak dijalankan `--fix` global agar tidak menulis ulang file historis milik pengguna. Semua file yang disentuh milestone ini telah diperiksa secara terarah dan lulus.

## 6. Kendala

- Screenshot before/after dan viewport QA 360/390/768/1024/1440 masih tertunda.
- Tidak ada repository Git aktif, sehingga rollback memakai backup file terverifikasi.
- Audit visual berbasis browser tidak diklaim selesai.

## 7. Risiko

- Urutan CSS lama masih kompleks; halaman feature-specific perlu screenshot regression pada milestone berikutnya.
- Header Admin berpindah ke mobile menu pada lebar di bawah 1280px untuk mencegah kepadatan/overflow; perlu konfirmasi visual aktual.
- Research Hub memperbaiki navigasi, tetapi halaman `/admin/research` sendiri belum menjadi indeks modul v16–v21.
- File historis `pages/admin/index.tsx` tetap ada meski controller aktual merender `admin/dashboard`.

## 8. Rollback

Backup sebelum perubahan:

`backups/v22_20261123_pre_foundations/`

Salin kembali file backup ke path asal. Jika seluruh foundation dibatalkan, hapus hanya:

- `resources/css/nocturne-tokens.css`
- `resources/css/nocturne-foundation.css`

Build ulang frontend setelah rollback. Jangan menjalankan migrasi, seed, reset database, atau penghapusan storage.

## 9. Next milestone

1. V22-03 — Rating Center: draft persistence, save/pending/error copy, mobile controls.
2. V22-04 — Browse/detail: filter state, poster fallback, empty/loading/error hierarchy.
3. V22-06 — Konten Research Hub dengan label dataset dan status laporan.
4. V22-08 — Browser QA dan screenshot saat akses URL dapat diverifikasi secara aman.
