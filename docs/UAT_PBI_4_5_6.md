# Dokumen User Acceptance Testing (UAT) — PBI 4, PBI 5, dan PBI 6

- **Proyek:** InfraCheck — Sistem Monitoring dan Pelaporan Infrastruktur Teknologi Kampus
- **Developer:** Ikhsan Fadli Nugraha (`102022580019` / GitHub: `icannns`)
- **Branch:** `Ikhsan_Branch`
- **Cakupan Modul (FR-02 — Pengelolaan Master Data Infrastruktur):**
  - **PBI 4 (`PN9KEITF-7`):** Mengelola Data Gedung (Sprint 1 + Revisi Integrasi)
  - **PBI 5 (`PN9KEITF-13`):** Mengelola Data Ruangan (Sprint 1 + Revisi Integrasi)
  - **PBI 6 (`PN9KEITF-8`):** Mengelola Kategori Infrastruktur Teknologi (Sprint 2 + Revisi Integrasi)
- **Lingkungan Verifikasi Otomatis:**
  - PHP 8.4.27, Laravel 13.39.0, MySQL 8.0 (`si4805_mysql`), Nginx (`http://localhost:8000`), Selenium Chromium (`si4805_selenium`).
  - Feature Test: PHPUnit pada SQLite `:memory:` terisolasi (`phpunit.xml`).
  - Browser E2E Test: Laravel Dusk pada Chromium/Selenium + MySQL 8.0 dengan cleanup terisolasi (`try/finally`).

> **Catatan Kejujuran Status Pengujian:**
> Kolom **Hasil Otomatis** mencerminkan hasil eksekusi aktual PHPUnit Feature Test dan Laravel Dusk pada tanggal 15 Desember 2026. Kolom **Sign-Off Manual PM/Stakeholder** dibiarkan berstatus **Belum Dieksekusi** hingga Project Manager / penguji manual melakukan verifikasi langsung setelah review Pull Request.

---

## 1. Skenario UAT PBI 4 — Mengelola Data Gedung (`PN9KEITF-7`)

**Prasyarat:** Akun Admin aktif (`admin@infracheck.ac.id`) dan akun non-Admin (`pelapor@infracheck.ac.id`, `teknisi@infracheck.ac.id`, `pimpinan@infracheck.ac.id`) tersedia.

| ID | Skenario | Langkah Pengujian | Hasil yang Diharapkan | Hasil Otomatis Aktual | Sign-Off Manual |
| :--- | :--- | :--- | :--- | :--- | :--- |
| UAT-4.1 | Lihat daftar gedung & statistik relasi | Login sebagai Admin, buka `/buildings`. | Daftar gedung tampil dengan kode, nama, jumlah ruangan, jumlah perangkat, dan pagination 10 data/halaman. | **Passed** (`BuildingTest`, `Pbi4KelolaGedungTest`) | Belum Dieksekusi |
| UAT-4.2 | Tambah gedung baru & normalisasi input | Buka `/buildings/create`, isi kode unik & nama gedung (termasuk spasi berlebih), klik Simpan. | Gedung tersimpan rapi tanpa spasi ganda, redirect ke `/buildings` dengan notifikasi sukses. | **Passed** (`BuildingTest`, `Pbi4KelolaGedungTest`) | Belum Dieksekusi |
| UAT-4.3 | Tolak duplikasi kode gedung & konkurensi | Simpan/ubah gedung dengan `kode_gedung` yang sudah ada (termasuk skenario benturan paralel). | Validasi menolak dengan pesan `Kode gedung sudah digunakan.` tanpa error HTTP 500. | **Passed** (`BuildingTest`) | Belum Dieksekusi |
| UAT-4.4 | Ubah data gedung | Buka `/buildings/{id}/edit`, ubah nama atau kode gedung, klik Simpan. | Data gedung terbarui, tetap mempertahankan kode unik miliknya sendiri jika tidak berubah. | **Passed** (`BuildingTest`, `Pbi4KelolaGedungTest`) | Belum Dieksekusi |
| UAT-4.5 | Pencarian & escape wildcard | Cari gedung dengan kode/nama (termasuk karakter `%` / `_`) dan pindah ke halaman 2. | Hasil pencarian akurat sesuai kata kunci dan query `q` dipertahankan di pagination. | **Passed** (`BuildingTest`, `Pbi4KelolaGedungTest`) | Belum Dieksekusi |
| UAT-4.6 | Proteksi penghapusan gedung berisi ruangan | Klik Hapus pada gedung yang masih memiliki ruangan, konfirmasi dialog. | Penghapusan ditolak, gedung dan ruangan tetap utuh, muncul alert error. | **Passed** (`BuildingTest`, `Pbi4KelolaGedungTest`) | Belum Dieksekusi |
| UAT-4.7 | Hapus gedung tanpa ruangan | Klik Hapus pada gedung kosong tanpa ruangan, konfirmasi dialog. | Gedung terhapus dari database dengan notifikasi sukses. | **Passed** (`BuildingTest`) | Belum Dieksekusi |
| UAT-4.8 | Otorisasi Admin & RBAC per aksi | Akses `/buildings` sebagai tamu, non-Admin, Admin nonaktif, atau Admin tanpa permission aksi terkait. | Tamu redirect ke `/login`; non-Admin, Admin nonaktif, dan Admin tanpa permission ditolak HTTP 403; tombol tulis disembunyikan bila hanya memiliki `buildings.view`. | **Passed** (`BuildingTest`) | Belum Dieksekusi |

---

## 2. Skenario UAT PBI 5 — Mengelola Data Ruangan (`PN9KEITF-13`)

**Prasyarat:** Minimal satu data gedung tersedia di tabel `buildings`.

| ID | Skenario | Langkah Pengujian | Hasil yang Diharapkan | Hasil Otomatis Aktual | Sign-Off Manual |
| :--- | :--- | :--- | :--- | :--- | :--- |
| UAT-5.1 | Lihat daftar ruangan & jumlah referensi | Login sebagai Admin, buka `/rooms`. | Daftar ruangan tampil bersama gedung terkait, jumlah perangkat, jumlah laporan, dan pagination 10 data/halaman. | **Passed** (`RoomTest`, `Pbi5KelolaRuanganTest`) | Belum Dieksekusi |
| UAT-5.2 | Tambah ruangan & kondisi gedung kosong | Buka `/rooms/create`; saat gedung kosong tampil peringatan + tombol Simpan nonaktif; saat gedung ada pilih gedung, isi kode & nama, klik Simpan. | Ruangan tersimpan terhubung ke gedung yang dipilih dengan notifikasi sukses. | **Passed** (`RoomTest`, `Pbi5KelolaRuanganTest`) | Belum Dieksekusi |
| UAT-5.3 | Ubah ruangan & pindahkan gedung | Buka `/rooms/{id}/edit`, ubah gedung/kode/nama ruangan, klik Simpan. | Data ruangan dan relasi gedung terbarui dengan pesan sukses. | **Passed** (`RoomTest`, `Pbi5KelolaRuanganTest`) | Belum Dieksekusi |
| UAT-5.4 | Pencarian & filter gedung | Pilih dropdown Filter Gedung dan isi kotak pencarian `q` di `/rooms`, klik Cari. | Hanya ruangan yang sesuai gedung dan kata kunci ditampilkan; parameter filter dipertahankan pada pagination. | **Passed** (`RoomTest`, `Pbi5KelolaRuanganTest`) | Belum Dieksekusi |
| UAT-5.5 | Validasi foreign key & konkurensi gedung | Kirim `id_gedung` tidak valid atau gedung yang terhapus bersamaan. | Ditolak dengan pesan validasi `Gedung yang dipilih tidak tersedia.` tanpa HTTP 500. | **Passed** (`RoomTest`) | Belum Dieksekusi |
| UAT-5.6 | Proteksi penghapusan ruangan tereferensi | Hapus ruangan yang masih dirujuk oleh perangkat (`devices`) atau laporan (`reports`). | Penghapusan ditolak dengan alert error dan seluruh data relasi tetap terjaga. | **Passed** (`RoomTest`) | Belum Dieksekusi |
| UAT-5.7 | Hapus ruangan tanpa referensi | Hapus ruangan yang belum dirujuk perangkat maupun laporan. | Ruangan terhapus sementara gedung induk tetap utuh. | **Passed** (`RoomTest`) | Belum Dieksekusi |
| UAT-5.8 | Otorisasi Admin & RBAC per aksi | Uji seluruh aksi ruangan oleh tamu, non-Admin, Admin nonaktif, dan Admin tanpa permission granular `rooms.*`. | Tamu redirect ke `/login`; akses tidak berwenang ditolak HTTP 403; kontrol UI menyesuaikan permission. | **Passed** (`RoomTest`) | Belum Dieksekusi |

---

## 3. Skenario UAT PBI 6 — Mengelola Kategori Infrastruktur (`PN9KEITF-8`)

**Prasyarat:** Akun Admin aktif dengan permission `categories.*` dan shared layout sidebar aktif.

| ID | Skenario | Langkah Pengujian | Hasil yang Diharapkan | Hasil Otomatis Aktual | Sign-Off Manual |
| :--- | :--- | :--- | :--- | :--- | :--- |
| UAT-6.1 | Lihat daftar kategori, jenis perangkat & total perangkat | Login sebagai Admin, buka `/categories` melalui menu sidebar `Kategori Infrastruktur`. | Daftar kategori tampil dengan jumlah jenis perangkat, jumlah perangkat terkait, dan navigasi shared layout. | **Passed** (`InfrastructureCategoryTest`, `Pbi6KelolaKategoriInfrastrukturTest`) | Belum Dieksekusi |
| UAT-6.2 | Tambah kategori & normalisasi nama | Buka `/categories/create`, isi nama kategori baru, klik Simpan. | Kategori tersimpan rapi dengan notifikasi sukses dan tampil pada pencarian. | **Passed** (`InfrastructureCategoryTest`, `Pbi6KelolaKategoriInfrastrukturTest`) | Belum Dieksekusi |
| UAT-6.3 | Tolak duplikasi nama & race condition | Simpan/ubah kategori dengan nama sama (termasuk perbedaan spasi ganda atau penulisan paralel). | Ditolak dengan pesan `Nama kategori sudah digunakan.` tanpa error HTTP 500. | **Passed** (`InfrastructureCategoryTest`) | Belum Dieksekusi |
| UAT-6.4 | Ubah nama kategori tanpa memutus relasi | Buka `/categories/{id}/edit`, ubah nama kategori yang sudah memiliki jenis perangkat. | Nama kategori terbarui dan relasi ke `device_types` tetap terjaga. | **Passed** (`InfrastructureCategoryTest`, `Pbi6KelolaKategoriInfrastrukturTest`) | Belum Dieksekusi |
| UAT-6.5 | Pencarian, pagination & keamanan input | Cari kategori berdasarkan nama (termasuk wildcard `%`/`_` dan payload SQL/XSS). | Pencarian akurat, output di-escape, dan pagination menjaga parameter `q`. | **Passed** (`InfrastructureCategoryTest`, `Pbi6KelolaKategoriInfrastrukturTest`) | Belum Dieksekusi |
| UAT-6.6 | Proteksi penghapusan kategori terpakai | Klik Hapus pada kategori yang masih digunakan oleh jenis perangkat, konfirmasi dialog. | Penghapusan ditolak dengan pesan `Kategori tidak dapat dihapus karena masih digunakan oleh jenis perangkat.`; kategori, jenis perangkat, dan perangkat tetap utuh. | **Passed** (`InfrastructureCategoryTest`, `Pbi6KelolaKategoriInfrastrukturTest`) | Belum Dieksekusi |
| UAT-6.7 | Hapus kategori tidak terpakai | Klik Hapus pada kategori yang belum digunakan jenis perangkat, konfirmasi dialog. | Kategori terhapus bersih dengan notifikasi sukses. | **Passed** (`InfrastructureCategoryTest`, `Pbi6KelolaKategoriInfrastrukturTest`) | Belum Dieksekusi |
| UAT-6.8 | Otorisasi Admin & RBAC granular | Uji seluruh endpoint `categories.*` dengan tamu, non-Admin (meski diberi permission), Admin nonaktif, dan Admin view-only. | Tamu redirect ke `/login`; akses tidak berwenang ditolak HTTP 403; menu sidebar & tombol tulis tersembunyi sesuai hak akses. | **Passed** (`InfrastructureCategoryTest`) | Belum Dieksekusi |
