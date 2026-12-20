# Sistem Pelaporan Kerusakan Infrastruktur & Fasilitas Umum

Tugas Besar **Pemrograman Web II** — Topik 2.

## Deskripsi Masalah
Warga kesulitan melaporkan jalan berlubang, lampu penerangan jalan umum (PJU) mati, atau saluran air tersumbat secara terstruktur dan memantau tindak lanjutnya.

## Role Pengguna
1. **Masyarakat (Pelapor)**: Membuat laporan kerusakan, mengunggah foto & titik lokasi pada peta, serta memantau status penanganan.
2. **Admin Dinas / Kelurahan**: Memverifikasi laporan masuk, menugaskan petugas lapangan, dan mengelola data laporan.
3. **Petugas Lapangan**: Melakukan survei, memperbarui progres pengerjaan, dan mengunggah bukti foto setelah perbaikan.

## Fitur Utama
- Unggah foto laporan dengan penanda titik lokasi pada peta (Leaflet.js / OpenStreetMap)
- Pelacakan status penanganan (`diterima`, `disurvei`, `dikerjakan`, `selesai`)
- Unggah bukti foto setelah perbaikan oleh petugas lapangan
- Peta publik sebaran laporan kerusakan

## Tech Stack
- **Backend**: PHP Native
- **Database**: MySQL
- **Frontend**: HTML, CSS, JavaScript (+ Leaflet.js untuk peta)

## Pembagian & Alur Branch (Git Workflow)
Repository ini menggunakan beberapa branch agar pengerjaan kelompok tidak langsung menimpa `main`:
- `main` — kode stabil / siap rilis (UAS)
- `dev` — integrasi fitur sebelum masuk ke `main`
- `dfrick` — branch pengerjaan Dfrick
- `nanda` — branch pengerjaan Nanda

### Cara Kerja dengan Branch
```bash
# 1. Clone repo
git clone https://github.com/DFRICK05/sistem-pelaporan-infrastruktur.git
cd sistem-pelaporan-infrastruktur

# 2. Pindah ke branch masing-masing (contoh: nanda)
git checkout nanda

# 3. Setelah selesai mengerjakan fitur, commit & push ke branch sendiri
git add .
git commit -m "feat: deskripsi perubahan"
git push origin nanda

# 4. Buat Pull Request di GitHub dari branch masing-masing -> dev
```
