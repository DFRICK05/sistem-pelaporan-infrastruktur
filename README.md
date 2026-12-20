# SIPRASKU — Sistem Pelaporan Kerusakan Infrastruktur & Fasilitas Umum

Tugas Besar **Pemrograman Web II (UAS)** — Universitas Informatika dan Bisnis Indonesia (UNIBI), 2026.

**Kelompok:**
- Muhamad Dhaffa Ardisa Pratama (`124111022`)
- Nanda Cahya Kusuma (`124111029`)

## Fitur Utama & Alur 5 Tahap (Sequential Status Locking)
1. **Warga (Pelapor)** — Registrasi akun, buat laporan kerusakan lengkap dengan foto awal (`before`) dan titik koordinat peta interaktif (Leaflet.js + GPS), dukungan warga (*"Saya Juga Terdampak"*), komentar, dan rating kepuasan.
2. **Ketua RT/RW (Verifikator)** — Dasbor antrean verifikasi terfilter per wilayah RW, urut prioritas (`darurat`, `tinggi`, `normal`, `rendah`), menyetujui + foto survei opsional, atau menolak dengan alasan wajib.
3. **Admin Kelurahan / Dinas** — Disposisi laporan terverifikasi, menerbitkan **Surat Tugas Resmi** (nomor otomatis + halaman siap cetak), manajemen master data, log aktivitas keamanan, dan rekapitulasi Musrenbang (Chart.js, cetak PDF, ekspor CSV).
4. **Petugas Teknis Lapangan** — Menerima surat tugas, memperbarui status ke `dikerjakan` beserta catatan kendala & foto progres, serta **wajib mengunggah foto bukti perbaikan (`after`)** sebelum menutup tiket menjadi `selesai`.

Aturan penguncian status sekuensial & kewajiban foto `after` ditegakkan di **dua lapisan**: logika PHP (`includes/auth.php`, `laporan_detail.php`) dan **MySQL Trigger** (`trg_laporan_before_update_validate`).

## Arsitektur Database (`db_lapor_infrastruktur`)
Skema relasional MySQL 8+ (InnoDB, utf8mb4) terdiri dari **15 tabel**, **3 trigger**, dan **4 view SQL**:
- Master & RBAC: `roles`, `wilayah`, `dinas_instansi`, `kategori_kerusakan`, `users`, `pengaturan_sistem`
- Transaksional: `laporan`, `lampiran_foto`, `surat_tugas`, `riwayat_status`, `komentar_laporan`, `dukungan_laporan`, `rating_penanganan`, `notifikasi`, `log_aktivitas`
- Triggers: `trg_dukungan_after_insert`, `trg_dukungan_after_delete`, `trg_laporan_before_update_validate`
- Views: `v_laporan_lengkap`, `v_statistik_wilayah`, `v_statistik_kategori`, `v_kinerja_petugas`

```mermaid
erDiagram
    ROLES ||--o{ USERS : assigns
    WILAYAH ||--o{ USERS : scopes
    DINAS_INSTANSI ||--o{ USERS : employs
    DINAS_INSTANSI ||--o{ KATEGORI_KERUSAKAN : handles
    USERS ||--o{ LAPORAN : reports
    KATEGORI_KERUSAKAN ||--o{ LAPORAN : categorizes
    WILAYAH ||--o{ LAPORAN : locates
    LAPORAN ||--o{ LAMPIRAN_FOTO : documents
    LAPORAN ||--o{ SURAT_TUGAS : dispatches
    LAPORAN ||--o{ RIWAYAT_STATUS : audits
    LAPORAN ||--o{ KOMENTAR_LAPORAN : discusses
    LAPORAN ||--o{ DUKUNGAN_LAPORAN : upvotes
    LAPORAN ||--o| RATING_PENANGANAN : rates
    USERS ||--o{ NOTIFIKASI : receives
    USERS ||--o{ LOG_AKTIVITAS : tracks
```

## Akun Demo — Wilayah Kecamatan Kiaracondong, Kota Bandung (Password: `password123`)
| Peran | Email |
|---|---|
| Admin Kiaracondong | `admin@kcd.go.id` |
| Ketua RW 01 Babakansari | `rw01@kcd.go.id` |
| Ketua RW 02 Babakansurabaya | `rw02@kcd.go.id` |
| Petugas DSDABM | `petugas.bina@kcd.go.id` |
| Petugas Dishub PJU | `petugas.pju@kcd.go.id` |
| Warga (Nanda Cahya) | `nanda@warga.id` |
| Warga (Muhamad Dhaffa) | `dhaffa@warga.id` |

## Menjalankan di Laragon
1. Letakkan folder repo (atau directory junction) di `C:\laragon\www\sistem-pelaporan-infrastruktur`.
2. Jalankan **Apache** dan **MySQL** di Laragon.
3. Impor `database/schema.sql` lalu `database/seed.sql` via CLI atau Adminer (`http://localhost/adminer`).
4. Buka aplikasi di `http://localhost/sistem-pelaporan-infrastruktur/`.

## Alur Branch Git
- `main` — kode stabil
- `dev` — integrasi fitur
- `dfrick` — branch Dfrick
- `nanda` — branch Nanda
- `nanda-dafa` — branch pengerjaan kolaboratif Nanda & Dhaffa
