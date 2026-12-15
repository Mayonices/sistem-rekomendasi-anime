# INDEKS DIAGRAM

Seluruh source diagram memakai Mermaid dan disimpan di `docs/makalah/diagrams/`. File PNG dibuat dari definisi tata letak lokal yang setara agar dapat dimasukkan ke DOCX. Mermaid CLI, PlantUML, dan Graphviz tidak tersedia pada lingkungan audit, sehingga source `.mmd` belum divalidasi oleh renderer Mermaid otomatis. Struktur dan label telah diperiksa terhadap route, class, migration, serta service aktual.

| No. | Judul | Source Mermaid | Gambar | Dipakai pada |
|---:|---|---|---|---|
| 1 | Arsitektur Sistem NOCTURNE | `diagrams/01-arsitektur-sistem.mmd` | `diagrams/01-arsitektur-sistem.png` | Gambar 3.1 |
| 2 | Alur Proses Rekomendasi | `diagrams/02-alur-rekomendasi.mmd` | `diagrams/02-alur-rekomendasi.png` | Gambar 3.2 |
| 3 | Use Case NOCTURNE | `diagrams/03-use-case.mmd` | `diagrams/03-use-case.png` | Gambar 3.4 |
| 4 | Activity Registrasi dan Login | `diagrams/04-activity-autentikasi.mmd` | `diagrams/04-activity-autentikasi.png` | Gambar 3.5 |
| 5 | Activity Pemberian Rating | `diagrams/05-activity-rating.mmd` | `diagrams/05-activity-rating.png` | Gambar 3.6 |
| 6 | Activity Pembaruan Rekomendasi | `diagrams/06-activity-pembaruan-rekomendasi.mmd` | `diagrams/06-activity-pembaruan-rekomendasi.png` | Gambar 3.7 |
| 7 | Activity Pengelolaan Katalog Admin | `diagrams/07-activity-admin-katalog.mmd` | `diagrams/07-activity-admin-katalog.png` | Gambar 3.8 |
| 8 | Class Diagram Komponen Rekomendasi | `diagrams/08-class-diagram.mmd` | `diagrams/08-class-diagram.png` | Gambar 3.9 |
| 9 | Entity Relationship Diagram | `diagrams/09-erd.mmd` | `diagrams/09-erd.png` | Gambar 3.10 |
| 10 | Proses Adaptive Weighted Hybrid | `diagrams/10-proses-hybrid.mmd` | `diagrams/10-proses-hybrid.png` | Gambar 3.3 |

## Petunjuk Ekspor Mermaid

Jika Mermaid CLI tersedia pada lingkungan lain, source dapat diekspor dengan pola berikut:

```powershell
mmdc -i docs/makalah/diagrams/01-arsitektur-sistem.mmd -o docs/makalah/diagrams/01-arsitektur-sistem.svg
```

Ulangi perintah untuk setiap file `.mmd`. Sebelum mengganti PNG lokal, periksa hasil ekspor terutama pada ERD dan class diagram karena ukurannya lebih besar daripada diagram alur.
