# KampusTrack — Manajemen Tugas & Catatan Kuliah

Aplikasi web full-stack berbasis **PHP (native)** dan **MySQL** untuk mengelola mata kuliah, tugas beserta deadline/prioritas, dan catatan kuliah dalam satu dashboard terpusat dengan sistem *color-coding* solid (tanpa gradien).

---

## 1. Gambaran Umum & Tujuan

**KampusTrack** menyatukan data mata kuliah, tugas, dan catatan kuliah yang sebelumnya terpisah (grup chat, catatan HP, atau file lepas) ke dalam satu antarmuka web yang rapi.

**Tujuan utama:**
- Memantau seluruh tugas dan deadline dari satu tempat.
- Membedakan mata kuliah, prioritas, dan status pengerjaan secara cepat melalui warna solid yang tegas.
- Menyediakan struktur data relasional yang jelas dan mudah didemonstrasikan saat presentasi mata kuliah.

---

## 2. Spesifikasi Sesuai Preferensi

- **Modul & Fitur:** CRUD inti saja untuk `Mata Kuliah`, `Tugas`, dan `Catatan` (tanpa filter/pencarian tambahan).
- **Autentikasi:** Login & Logout sederhana (1 akun default admin/mahasiswa) berbasis `$_SESSION`, `password_hash()`, dan `password_verify()`.
- **Database:** MySQL (XAMPP lokal / MySQL via SSH tunnel) dengan **4 tabel berelasi**.
- **Aturan Visual CSS (Solid / Flat, Tanpa Gradien):**
  - Latar utama: *White Bone* (`#F7F5F0`)
  - Setiap elemen memakai satu warna solid tetap (tanpa `linear-gradient` / `radial-gradient`)
  - **Tabel:** warna header (`thead`) berbeda tegas dari isi baris (`tbody`)
  - **Tombol Hapus (Delete):** merah jelas (`#DC2626`)
  - **Tombol Konfirmasi / Simpan:** hijau jelas (`#16A34A`)
  - **Color-coding:** label warna per mata kuliah, badge prioritas (`Tinggi` / `Sedang` / `Rendah`), dan badge status (`Belum` / `Proses` / `Selesai`)
- **JavaScript Minim (~35 baris, tanpa library):**
  - Buka/tutup **modal popup** Tambah & Edit (beserta autofill field saat klik Edit)
  - Dialog **`confirm()`** sebelum menghapus data

---

## 3. Skema Database (4 Tabel)

| Tabel | Kolom Utama | Relasi |
| :--- | :--- | :--- |
| `users` | `id`, `username`, `password_hash`, `nama_lengkap`, `created_at` | — |
| `mata_kuliah` | `id`, `kode_mk`, `nama_mk`, `dosen`, `warna_label` | — |
| `tugas` | `id`, `id_mk`, `judul_tugas`, `deskripsi`, `deadline`, `prioritas`, `status` | `id_mk` → `mata_kuliah(id)` (`ON DELETE CASCADE`) |
| `catatan` | `id`, `id_mk`, `judul`, `isi`, `tanggal_dibuat` | `id_mk` → `mata_kuliah(id)` (`ON DELETE CASCADE`) |

---

## 4. Rencana Struktur Proyek

```text
PWEB/
├── README.md
└── kampustrack/
    ├── config/
    │   └── koneksi.php        # Koneksi MySQL (mysqli) — mendukung lokal / SSH tunnel
    ├── sql/
    │   └── kampustrack.sql    # DDL 4 tabel + data contoh & 1 akun login default
    ├── auth/
    │   ├── cek_session.php    # Guard redirect jika belum login
    │   ├── login.php          # Form login sederhana
    │   └── logout.php         # Hapus session & redirect ke login
    ├── index.php              # Dashboard ringkasan & CRUD Tugas (modal)
    ├── matkul.php             # CRUD Mata Kuliah & pilihan warna label
    ├── catatan.php            # CRUD Catatan per Mata Kuliah
    └── assets/
        ├── style.css          # Desain solid flat, white bone, tabel & badge
        └── app.js             # JS minim (modal Tambah/Edit + confirm hapus)
```

---

## 5. Tahapan Pengerjaan (Step-by-Step Completion)

Centang (`[x]`) setiap tahap setelah selesai dan terverifikasi.

- [x] **Tahap 0 — Perencanaan & Dokumentasi**
  - Finalisasi ide, preferensi UI/warna, skema 4 tabel, dan pembuatan `README.md`.
- [x] **Tahap 1 — Database & Koneksi**
  - Buat file `sql/kampustrack.sql` (4 tabel + relasi `FOREIGN KEY` + data contoh + akun default `OSHAN`).
  - Buat `config/koneksi.php` dengan dukungan konfigurasi host/port/user/password terpisah (jangan hardcode kredensial produksi di Git).
  - Import database ke target aktif (`pweb.simgun.my.id` di aaPanel).
- [x] **Tahap 2 — Autentikasi (Login & Logout)**
  - Buat `auth/login.php`, `auth/logout.php`, dan `auth/cek_session.php`.
  - Pastikan semua halaman CRUD memeriksa `$_SESSION` sebelum merender data.
  - Verifikasi login berhasil, login salah ditolak, dan logout menghapus session.
- [x] **Tahap 3 — Desain Dasar CSS (Solid Flat)**
  - Buat `assets/style.css` dengan latar *white bone* (`#F7F5F0`), tanpa gradien.
  - Terapkan pembeda warna tegas antara `thead` dan `tbody`.
  - Terapkan tombol Simpan/Konfirmasi (`#16A34A`), tombol Hapus (`#DC2626`), modal popup, dan badge warna solid.
- [x] **Tahap 4 — JavaScript Minim**
  - Buat `assets/app.js` untuk buka/tutup modal Tambah/Edit, autofill input dari atribut `data-*`, dan `confirm()` saat hapus.
- [x] **Tahap 5 — Modul CRUD Inti (Berurutan)**
  - [x] `matkul.php` — Create, Read, Update, Delete mata kuliah & `warna_label`.
  - [x] `index.php` — Dashboard ringkasan + Create, Read, Update, Delete tugas (relasi ke `mata_kuliah`).
  - [x] `catatan.php` — Create, Read, Update, Delete catatan kuliah (relasi ke `mata_kuliah`).
- [ ] **Tahap 6 — Uji Coba & Verifikasi Akhir**
  - Cek seluruh alur CRUD (termasuk `ON DELETE CASCADE` saat mata kuliah dihapus).
  - Cek kontras warna pada ukuran layar laptop & proyektor.
  - Pastikan tidak ada error PHP (`E_ALL`) atau warning `mysqli`.
- [ ] **Tahap 7 — Persiapan Presentasi**
  - Siapkan skenario demo 3 menit: Login → Dashboard → Tambah Matkul berwarna → Tambah Tugas (modal) → Edit status ke *Selesai* (hijau) → Hapus (konfirmasi JS) → Logout.

---

## 6. Konfigurasi MySQL via SSH (2 Versi)

Gunakan placeholder di bawah sesuai server masing-masing. **Jangan simpan password asli atau private key di repository Git.**

### Versi A — Cloud Tencent (SSH)

Cocok jika database MySQL berada di instance Tencent Cloud.

1. **Buat SSH Tunnel dari lokal ke MySQL Tencent (port lokal `3307`):**
   ```powershell
   ssh -N -L 3307:127.0.0.1:3306 <SSH_USER_TENCENT>@<HOST_TENCENT> -p <SSH_PORT_TENCENT>
   ```
   *(Jika memakai SSH key, tambahkan `-i "<PATH_KEY_TENCENT>"`.)*

2. **Verifikasi & Import Skema (di terminal terpisah atau langsung lewat SSH):**
   ```powershell
   mysql -h 127.0.0.1 -P 3307 -u <DB_USER_TENCENT> -p <DB_NAME> < kampustrack/sql/kampustrack.sql
   ```

3. **Parameter `config/koneksi.php` (Versi Tencent):**
   ```text
   DB_HOST = 127.0.0.1
   DB_PORT = 3307
   DB_NAME = kampustrack
   DB_USER = <DB_USER_TENCENT>
   DB_PASS = <DB_PASS_TENCENT>
   ```

4. **Checklist Versi A:**
   - [ ] Koneksi SSH ke Tencent berhasil tanpa error autentikasi.
   - [ ] Tunnel lokal port `3307` aktif saat mengakses aplikasi PHP lokal.
   - [ ] 4 tabel `kampustrack` sudah ter-import di MySQL Tencent.
   - [ ] Aplikasi lokal berhasil login & menjalankan CRUD ke DB Tencent.

---

### Versi B — Cloud Homelab (SSH)

Cocok jika database MySQL berjalan di server Homelab (jaringan lokal/VPN/tunnel).

1. **Buat SSH Tunnel dari lokal ke MySQL Homelab (port lokal `3308`):**
   ```powershell
   ssh -N -L 3308:127.0.0.1:3306 <SSH_USER_HOMELAB>@<HOST_HOMELAB> -p <SSH_PORT_HOMELAB>
   ```
   *(Memakai port lokal berbeda `3308` agar tidak bentrok dengan XAMPP `3306` maupun tunnel Tencent `3307`.)*

2. **Verifikasi & Import Skema:**
   ```powershell
   mysql -h 127.0.0.1 -P 3308 -u <DB_USER_HOMELAB> -p <DB_NAME> < kampustrack/sql/kampustrack.sql
   ```

3. **Parameter `config/koneksi.php` (Versi Homelab):**
   ```text
   DB_HOST = 127.0.0.1
   DB_PORT = 3308
   DB_NAME = kampustrack
   DB_USER = <DB_USER_HOMELAB>
   DB_PASS = <DB_PASS_HOMELAB>
   ```

4. **Checklist Versi B:**
   - [ ] Koneksi SSH ke Homelab berhasil (LAN / VPN / domain tunnel aktif).
   - [ ] Tunnel lokal port `3308` aktif saat mengakses aplikasi PHP lokal.
   - [ ] 4 tabel `kampustrack` sudah ter-import di MySQL Homelab.
   - [ ] Aplikasi lokal berhasil login & menjalankan CRUD ke DB Homelab.

---

### Pembanding — Lokal XAMPP (Default Presentasi Offline)

Jika presentasi dilakukan tanpa koneksi server:
```text
DB_HOST = 127.0.0.1
DB_PORT = 3306
DB_NAME = kampustrack
DB_USER = root
DB_PASS = (kosong)
```
Import `kampustrack/sql/kampustrack.sql` melalui **phpMyAdmin** (`http://localhost/phpmyadmin`).

---

## 7. Alur Demo Presentasi (±3 Menit)

1. Buka halaman **Login** dan masuk dengan akun default.
2. Tampilkan **Dashboard**, jelaskan arti warna pada header tabel, badge prioritas, status, dan label mata kuliah.
3. Buka **Mata Kuliah**, tambah 1 mata kuliah baru dengan warna solid pilihan.
4. Kembali ke **Tugas**, buka modal **Tambah Tugas**, pilih mata kuliah baru, set prioritas *Tinggi*, lalu klik **Simpan** (tombol hijau).
5. Klik **Edit** pada tugas tersebut, ubah status menjadi *Selesai* (warna badge berubah hijau).
6. Klik **Hapus** (tombol merah), tunjukkan konfirmasi JS, lalu hapus data.
7. Buka **Catatan**, tunjukkan CRUD singkat, lalu **Logout**.
