# PPDB Online SMA Negeri 3 Denpasar

Aplikasi web Penerimaan Peserta Didik Baru (PPDB) untuk SMA Negeri 3 Denpasar. Proyek ini dibuat untuk mata kuliah **Web Back End** dengan mengacu pada dokumen PRD *PPDB Online SMK Nusantara*, lalu disesuaikan untuk SMA (jurusan SMK diganti menjadi peminatan MIPA, IPS, dan Bahasa).

## Teknologi

| Bagian | Teknologi |
|---|---|
| Backend | PHP 8 (PDO) |
| Database | MySQL (nama database: `db_ppdb_sman3`) |
| Frontend | HTML, CSS, Bootstrap 5, JavaScript |
| Server | Apache (XAMPP) |

## Fitur

**Calon siswa**
- Registrasi, login, dan logout
- Dashboard (nomor pendaftaran, status, jurusan, jadwal)
- Biodata dengan validasi (NISN 10 digit dan unik)
- Pendaftaran dan pemilihan jurusan, nomor pendaftaran dibuat otomatis (contoh: `PPDB2027-0001`)
- Upload berkas: KK, Akta Kelahiran, Rapor, Pas Foto (JPG/JPEG/PNG/PDF, maks. 2 MB)
- Status pendaftaran beserta riwayat perubahannya
- Pengumuman hasil seleksi

**Admin**
- Dashboard statistik pendaftar
- CRUD data siswa (cari, ubah, hapus)
- CRUD jurusan (tambah, ubah, aktif/nonaktif, atur kuota)
- Verifikasi pendaftaran dan pemeriksaan berkas, lengkap dengan catatan
- Seleksi (terima/tolak) dengan pengecekan kuota
- Laporan dengan filter dan ekspor CSV (bisa dibuka di Excel)
- Pengaturan tahun ajaran, periode pendaftaran, dan tombol buka pengumuman

## Cara Menjalankan (XAMPP)

1. **Pasang XAMPP** (PHP 8 ke atas).
2. **Salin folder proyek.** Ekstrak `ppdb-sman3.zip`, lalu pindahkan folder `ppdb-sman3` ke `C:\xampp\htdocs\`.
3. **Nyalakan server.** Buka XAMPP Control Panel, klik *Start* pada **Apache** dan **MySQL**.
4. **Import database.**
   - Buka `http://localhost/phpmyadmin`
   - Klik tab **Import**
   - Pilih file `db_ppdb_sman3.sql`, lalu klik **Go**
   - Database `db_ppdb_sman3` beserta data awal akan terbuat otomatis
5. **Buka aplikasi** di `http://localhost/ppdb-sman3/`

## Login Multi User Level

Aplikasi menggunakan satu halaman login untuk dua level pengguna, yaitu **admin** dan **siswa**. Setelah email dan password diverifikasi, sistem membaca role dari tabel `users`, lalu mengarahkan pengguna ke dashboard yang sesuai.

| Role | Dashboard | Hak akses |
|---|---|---|
| `admin` | `admin/dashboard.php` | Mengelola data siswa, jurusan, pendaftaran, verifikasi, seleksi, laporan, dan pengaturan. |
| `siswa` | `siswa/dashboard.php` | Mengelola biodata dan pendaftaran, mengunggah berkas, serta melihat status dan pengumuman. |

Role akun siswa ditetapkan otomatis sebagai `siswa` saat registrasi. Role tidak dipilih pada formulir login atau registrasi. Setiap halaman internal juga memeriksa role untuk membatasi akses.

### Alur Login

1. Pengguna memasukkan email dan password pada halaman login.
2. Sistem mencari akun berdasarkan email dan memeriksa password.
3. Sistem membaca role akun dari database.
4. Admin diarahkan ke dashboard admin; siswa diarahkan ke dashboard siswa.
5. Jika email atau password salah, sistem menampilkan pesan kesalahan.

Implementasi menggunakan **PHP dan PDO** sesuai teknologi yang sudah digunakan proyek ini.

## CRUD Data oleh Admin

Setelah login sebagai admin, pengelolaan data tersedia melalui menu **Data Calon Siswa** dan **Data Jurusan**.

### Data calon siswa

Di menu **Data Calon Siswa**, admin dapat:

- **Tambah (Create):** membuat akun siswa sekaligus mengisi biodata awal, seperti email, password, NISN, jenis kelamin, tanggal lahir, alamat, asal sekolah, dan nomor HP. Email harus berformat valid, password minimal 6 karakter, dan NISN harus terdiri dari 10 digit. Email dan NISN tidak boleh sudah terdaftar.
- **Lihat dan cari (Read):** melihat daftar calon siswa beserta NISN, nama, jenis kelamin, asal sekolah, nomor HP, dan email. Data dapat dicari berdasarkan nama atau NISN.
- **Ubah (Update):** memperbarui nama lengkap, asal sekolah, nomor HP, dan alamat melalui tombol **Ubah**.
- **Hapus (Delete):** menghapus siswa melalui tombol **Hapus** dan konfirmasi. Akun dan biodata siswa, pendaftaran terkait, serta berkas unggahannya ikut dihapus.

### Data jurusan

Di menu **Data Jurusan**, admin dapat:

- **Tambah (Create):** menambahkan jurusan dengan mengisi kode, nama, kuota, dan deskripsi. Kode jurusan harus unik dan kuota tidak boleh negatif.
- **Lihat (Read):** melihat kode dan nama jurusan, kuota, serta status aktif atau nonaktif.
- **Ubah (Update):** memperbarui kode, nama, kuota, dan deskripsi jurusan. Kode yang sudah digunakan tidak dapat dipakai kembali.
- **Hapus (Delete):** menghapus jurusan jika belum digunakan dalam pendaftaran. Jika sudah digunakan, jurusan tidak dapat dihapus dan dapat dinonaktifkan sebagai gantinya.
- **Aktifkan atau nonaktifkan:** mengatur ketersediaan jurusan tanpa menghapus riwayat pendaftarannya.

## Upload Pas Foto

Siswa dapat mengunggah pas foto melalui website PPDB SMAN 3 dengan langkah berikut:

1. Login menggunakan akun siswa.
2. Lengkapi biodata dan kirim formulir pendaftaran.
3. Buka menu **Upload Berkas**.
4. Pilih jenis berkas **Pas Foto**, lalu pilih foto dari perangkat.
5. Gunakan foto potret ukuran **3 × 4** dengan format **JPG, JPEG, atau PNG**. Ukuran file maksimal **2 MB**.
6. Klik **Upload**. Foto yang berhasil diunggah akan muncul di daftar berkas.

Admin dapat melihat pratinjau pas foto pada halaman detail **Verifikasi Pendaftaran**. Berkas hanya dapat dibuka oleh siswa pemilik akun atau admin melalui website.

## Ekspor Laporan PDF

Admin dapat mengunduh laporan pendaftaran dalam format PDF melalui menu **Laporan**.

### Cara Menggunakan

1. Login sebagai admin.
2. Buka menu **Laporan**.
3. Pilih filter pencarian, jurusan, atau status jika diperlukan.
4. Klik **Ekspor PDF**.
5. File laporan PDF akan terunduh sesuai filter yang dipilih.

Laporan PDF memuat data pendaftar, antara lain nomor pendaftaran, nama, NISN, jenis kelamin, asal sekolah, jurusan, status, dan tanggal pendaftaran. Ringkasan jumlah pendaftar, siswa diterima, dan siswa ditolak juga ditampilkan.

### Library

Pembuatan PDF menggunakan **FPDF**. Library disimpan di dalam proyek pada:

```text
ppdb-sman3/libraries/fpdf/

### Akun untuk login

| Role | Email | Password |
|---|---|---|
| Admin | `admin@sman3denpasar.sch.id` | `admin123` |
| Siswa | daftar sendiri lewat halaman Registrasi | - |

### Pengaturan koneksi

Jika konfigurasi MySQL atau nama folder kamu berbeda, ubah di `config/database.php`:

```php
$host = "localhost";
$user = "root";
$pass = "";                      // password MySQL (kosong di XAMPP bawaan)
$db   = "db_ppdb_sman3";
define('BASE_URL', '/ppdb-sman3/');   // sesuaikan dengan nama folder di htdocs
```

## Alur Pengujian

**Sebagai siswa**
1. Registrasi akun, lalu login
2. Isi **Biodata**
3. Buka **Pendaftaran**, pilih jurusan, lalu kirim
4. Buka **Berkas**, unggah dokumen persyaratan
5. Pantau di menu **Status**

**Sebagai admin**
1. Login dengan akun admin
2. Buka **Verifikasi**, periksa data dan berkas, lalu ubah status menjadi *Diverifikasi*
3. Buka **Seleksi**, klik *Terima* atau *Tolak*
4. Buka **Pengaturan**, centang *Buka pengumuman hasil seleksi*
5. Kembali ke akun siswa, hasil terlihat di menu **Pengumuman**
6. Buka **Laporan** untuk melihat rekap dan ekspor data

> Hasil Diterima/Ditolak sengaja disembunyikan dari siswa sampai admin membuka pengumuman.

## Struktur Folder

```
ppdb-sman3/
├── config/database.php      # koneksi PDO, session, fungsi bantu
├── includes/                # header (navbar) dan footer
├── auth/                    # login, register, logout
├── siswa/                   # dashboard, biodata, pendaftaran, upload_berkas, status, pengumuman
├── admin/                   # dashboard, siswa, jurusan, verifikasi, seleksi, laporan, pengaturan
├── assets/css/style.css
├── uploads/                 # berkas siswa (diblokir lewat .htaccess)
├── lihat_berkas.php         # penampil berkas dengan cek hak akses
├── index.php                # halaman beranda
└── db_ppdb_sman3.sql        # struktur dan data awal database
```

## Desain Database

Tabel: `users`, `siswa`, `jurusan`, `pendaftaran`, `berkas`, `riwayat_status`, dan `pengaturan`.

Relasi:
- `users` 1:1 `siswa`
- `siswa` 1:N `pendaftaran`
- `jurusan` 1:N `pendaftaran`
- `pendaftaran` 1:N `berkas`
- `pendaftaran` 1:N `riwayat_status`
- `users` (admin) 1:N `riwayat_status`

Tabel `pengaturan` hanya berisi satu baris untuk tahun ajaran dan periode PPDB.

## Penerapan Aturan PRD

| Aturan | Penerapan |
|---|---|
| Email unik | Dicek di `auth/register.php`, kolom `email` bersifat `UNIQUE` |
| Password di-hash | `password_hash()` saat registrasi, `password_verify()` saat login |
| NISN unik | Dicek di `siswa/biodata.php`, kolom `nisn` bersifat `UNIQUE` |
| Satu pendaftaran per tahun ajaran | `UNIQUE (id_siswa, tahun_ajaran)` pada tabel `pendaftaran` |
| Diterima tidak melebihi kuota | Dicek di `admin/seleksi.php` sebelum status diubah |
| Data terverifikasi tidak bisa diubah | Biodata dan berkas terkunci jika status bukan *Menunggu* |
| Perubahan status tercatat | Fungsi `ubah_status()` menulis ke `riwayat_status` |
| Hak akses per role | Fungsi `wajib_login()` di setiap halaman |
| Keamanan SQL dan XSS | PDO prepared statement dan fungsi `e()` (`htmlspecialchars`) |
| Keamanan upload | Validasi ekstensi, MIME, dan ukuran; nama file diacak; folder `uploads/` tidak bisa diakses langsung |

## Catatan

- Pembayaran online dan integrasi Dapodik tidak termasuk dalam MVP.
- Fitur tahap 2 yang belum dibuat: cetak bukti pendaftaran dan ekspor PDF.
- Ganti password admin setelah aplikasi dipakai sungguhan.
