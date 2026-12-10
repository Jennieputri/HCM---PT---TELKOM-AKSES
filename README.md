# HCM Telkom Akses Palangkaraya

Aplikasi web untuk mengelola karyawan PT. Telkom Akses Branch Palangkaraya. Data karyawan, pengajuan absen, alat kerja, lokasi STO, dan struktur organisasi ada di satu tempat.

**HCM** adalah singkatan dari *Human Capital Management*, yaitu pengelolaan karyawan. Di aplikasi ini, HCM juga berarti petugas yang mengelola data dan memberi persetujuan.

## Daftar Isi

- [Fitur](#fitur)
- [Hak Akses](#hak-akses)
- [Alur Utama](#alur-utama)
- [Teknologi](#teknologi)
- [Cara Memasang](#cara-memasang)
- [Pengaturan `.env`](#pengaturan-env)
- [Struktur Aplikasi](#struktur-aplikasi)
- [Struktur Database](#struktur-database)
- [Keamanan](#keamanan)
- [Pengembangan](#pengembangan)
- [Masalah yang Sering Terjadi](#masalah-yang-sering-terjadi)

## Fitur

| Menu | Kegunaan | Alamat |
| --- | --- | --- |
| Beranda | Ringkasan karyawan, absen, alat kerja, dan STO | `/` |
| Struktur Organisasi | Bagan pimpinan, tim, dan anggotanya | `/operasional/struktur-organisasi` |
| Absen | Pengajuan cuti, sakit, dan perjalanan dinas (SPPD), lengkap dengan PDF | `/operasional/absen` |
| Alat Kerja | Catatan alat yang dipegang karyawan dan kondisinya | `/operasional/alat-kerja` |
| STO | Peta dan daftar Sentral Telepon Otomat | `/operasional/sto` |
| Persetujuan Akun | Menyetujui atau menolak pendaftar baru | `/administrator/approval` |
| Karyawan | Mengelola akun karyawan | `/administrator/employee` |
| Hak Akses | Mengelola daftar hak akses | `/administrator/role` |
| Jabatan | Mengelola daftar nama jabatan | `/administrator/position` |
| Ganti Password | Mengganti password sendiri | `/ganti-password` |

## Hak Akses

Aplikasi punya dua hak akses bawaan. Keduanya tidak bisa dihapus atau diganti namanya.

| Kegiatan | User | HCM |
| --- | :---: | :---: |
| Melihat Beranda, Struktur Organisasi, Alat Kerja, dan STO | Ya | Ya |
| Mengajukan absen | Ya | Tidak |
| Melihat absen | Milik sendiri | Semua |
| Menyetujui atau menolak absen | Tidak | Ya |
| Menambah alat kerja | Ya | Ya |
| Mengubah atau menghapus alat kerja | Milik sendiri | Semua |
| Mengubah data STO | Tidak | Ya |
| Membuka menu Khusus HCM | Tidak | Ya |

Hak akses lain yang dibuat sendiri berlaku sama seperti User.

## Alur Utama

### Akun baru

```mermaid
flowchart LR
    A[Karyawan mendaftar] --> B{HCM memeriksa}
    B -- Setuju --> C[Akun aktif, bisa masuk]
    B -- Tolak --> D[Akun tidak bisa masuk]
```

HCM juga bisa membuat akun langsung dari menu Karyawan. Karyawan yang passwordnya diatur oleh HCM wajib menggantinya saat pertama masuk.

### Pengajuan absen

```mermaid
flowchart LR
    A[Karyawan mengajukan] --> B[Menunggu]
    B -- Diubah atau dihapus pemiliknya --> B
    B --> C{HCM memutuskan}
    C -- Setuju --> D[Disetujui, PDF bisa diunduh]
    C -- Tolak --> E[Ditolak]
```

Aturan yang berlaku:

- Nomor dokumen dibuat otomatis dengan format `ABS-TAHUNBULANTANGGAL-URUTAN`, contohnya `ABS-20261210-001`.
- Tanggal cuti dan sakit tidak boleh bentrok dengan pengajuan lain yang masih menunggu atau sudah disetujui.
- Pengajuan yang sudah diproses tidak bisa diubah atau dihapus.
- HCM wajib menulis catatan saat menyetujui atau menolak.
- Jatah cuti tahunan bawaan adalah 12 hari. Kalau pengajuan melebihi sisa cuti, aplikasi memberi peringatan, tetapi tidak menolaknya.

## Teknologi

| Bagian | Yang dipakai |
| --- | --- |
| Server | PHP 8.3 ke atas, Laravel 13 |
| Database | MySQL |
| Tampilan | Blade, Bootstrap 5, AdminLTE 4, jQuery |
| Tabel dan formulir | DataTables, Select2, Flatpickr, SweetAlert2 |
| Peta | Leaflet dengan OpenStreetMap dan citra satelit Esri |
| PDF | PhpWord untuk mengisi templat Word, lalu LibreOffice atau Microsoft Word untuk mengubahnya jadi PDF |

Pustaka tampilan dimuat dari jsDelivr, jadi browser pengguna perlu koneksi internet.

## Cara Memasang

### Yang harus ada

- PHP 8.3 ke atas dengan ekstensi `pdo_mysql`, `mbstring`, `fileinfo`, `dom`, `gd`, `xml`, dan `zip`
- Composer
- MySQL
- LibreOffice, atau Microsoft Word kalau servernya Windows

### Langkah

1. Ambil kode dan pasang pustaka.

   ```bash
   git clone https://github.com/Jennieputri/HCM---PT---TELKOM-AKSES.git
   cd HCM---PT---TELKOM-AKSES
   composer install
   ```

2. Buat file pengaturan, lalu isi bagian database dan `APP_URL`.

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. Buat tabel dan hak akses bawaan.

   ```bash
   php artisan migrate --seed
   ```

4. Jalankan aplikasi.

   ```bash
   php artisan serve
   ```

Untuk mencoba di komputer sendiri tanpa HTTPS, ubah `SESSION_SECURE_COOKIE=false`. Kalau tidak, sebagian browser menolak menyimpan sesi dan Anda terus kembali ke halaman masuk. Di server asli, biarkan `true`.

### Membuat akun HCM pertama

Database baru belum punya akun HCM. Daftar dulu lewat halaman `/register`, lalu jalankan perintah ini. Ganti `NIK_ANDA` dengan NIK yang baru didaftarkan.

```bash
php artisan tinker --execute="DB::table('tb_employee')->where('nik', NIK_ANDA)->update(['status' => 1, 'role_id' => DB::table('tb_role')->where('name', 'HCM')->value('id')]);"
```

### Memperbarui server

Cadangkan database sebelum memperbarui.

```bash
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize
```

## Pengaturan `.env`

| Nama | Bawaan | Kegunaan |
| --- | --- | --- |
| `APP_URL` | - | Alamat aplikasi |
| `DB_*` | - | Koneksi database |
| `BCRYPT_ROUNDS` | `12` | Kekuatan pengacakan password. Jangan di bawah 12 |
| `SESSION_LIFETIME` | `480` | Batas diam dalam menit sebelum keluar otomatis |
| `SESSION_SECURE_COOKIE` | `true` | Cookie hanya dikirim lewat HTTPS |
| `SECURITY_SESSION_ABSOLUTE_MINUTES` | `1440` | Batas paling lama sekali masuk, dalam menit |
| `SECURITY_SESSION_BIND_IP` | `false` | Kunci sesi ke alamat IP |
| `SECURITY_DOCUMENT_DOWNLOADS_PER_MINUTE` | `20` | Batas unduhan dokumen per akun tiap menit |
| `TRUSTED_PROXIES` | kosong | Alamat proxy yang dipercaya. Nilai `*` diabaikan |
| `PDF_CONVERTER` | `auto` | Pengubah PDF: `auto`, `libreoffice`, atau `msword` |
| `LIBREOFFICE_BINARY` | kosong | Lokasi program LibreOffice kalau tidak ditemukan otomatis |
| `ABSEN_NIK_MANAGER` | kosong | NIK Manager Branch yang tampil di PDF |
| `ABSEN_KOTA_SURAT` | `Palangkaraya` | Kota di surat |
| `ABSEN_JATAH_CUTI_TAHUNAN` | `12` | Jatah cuti tahunan dalam hari |

File `.env` berisi rahasia. Jangan pernah menyimpannya ke Git.

## Struktur Aplikasi

```text
app/
├── Database/SchemaSync.php      Membuat tabel atau menambah kolom yang kurang
├── Http/
│   ├── Controllers/
│   │   ├── AuthController           Masuk, daftar, ganti password, keluar
│   │   ├── HomeController           Halaman Beranda
│   │   ├── OperasionalController    Halaman menu Operasional
│   │   ├── AdministratorController  Halaman menu Khusus HCM
│   │   └── AjaxController           Semua data tabel, simpan, hapus, dan unduh
│   └── Middleware/                  Penjaga setiap permintaan
├── Models/                      Semua akses ke database
└── Services/AbsenPdfGenerator   Membuat PDF cuti, sakit, dan SPPD
config/
├── absen.php                    Aturan cuti dan surat
└── security.php                 Batas sesi, unduhan, dan sumber luar
lang/id/                         Pesan isian dalam bahasa Indonesia
public/assets/
├── css/hcm.css                  Warna, ukuran, dan komponen utama
├── css/hcm-alert.css            Tampilan notifikasi
├── js/hcm-ajax.js               Fungsi bersama: tabel, formulir, panel detail
├── js/hcm-alert.js              Fungsi notifikasi
└── js/pages/                    Satu file untuk tiap halaman
resources/
├── templates/                   Templat Word untuk PDF
└── views/                       Halaman Blade, satu folder untuk tiap kelompok menu
tests/Feature/                   Tes otomatis
```

### Cara data mengalir

```mermaid
flowchart LR
    A[Halaman Blade] --> B[jQuery Ajax]
    B --> C[Middleware]
    C --> D[AjaxController]
    D --> E[Model]
    E --> F[(MySQL)]
    D --> G[JSON ke halaman]
```

Halaman Blade hanya memuat kerangka. Isi tabel diambil lewat alamat `/ajax/...` sedikit demi sedikit, paling banyak 100 baris sekali ambil.

## Struktur Database

| Tabel | Isi |
| --- | --- |
| `tb_employee` | Akun karyawan. `status`: 0 nonaktif, 1 aktif, 2 menunggu, 3 ditolak |
| `tb_role` | Daftar hak akses |
| `tb_position` | Daftar nama jabatan |
| `tb_absen` | Pengajuan cuti, sakit, dan SPPD |
| `tb_alat_kerja` | Alat kerja dan pemegangnya |
| `tb_sto` | Lokasi STO |
| `tb_struktur_organisasi` | Nama, jabatan, dan sub unit untuk bagan organisasi |

```mermaid
erDiagram
    tb_role ||--o{ tb_employee : "role_id"
    tb_employee ||--o{ tb_absen : "nik_karyawan"
    tb_employee ||--o{ tb_alat_kerja : "nik_karyawan"
```

Karyawan dikenali lewat **NIK**, bukan `id`. Kalau NIK diganti dari menu Karyawan, data absen dan alat kerjanya ikut pindah ke NIK baru.

`tb_struktur_organisasi` berdiri sendiri dan belum terhubung ke `tb_employee`. Susunan bagan diatur di `StrukturOrganisasiModel`. Isinya belum punya menu pengelolaan, jadi harus diisi langsung ke database.

## Keamanan

Setiap permintaan melewati penjaga berikut:

| Middleware | Nama di rute | Tugas |
| --- | --- | --- |
| `SecurityHeaders` | semua halaman | Memasang header keamanan, termasuk Content-Security-Policy |
| `BindSessionToClient` | semua halaman | Mengakhiri sesi kalau browser berbeda, waktunya habis, atau akun nonaktif |
| `EnsurePasswordChanged` | `password.changed` | Menahan akun yang wajib ganti password |
| `DataGuard` | `data.guard` | Membatasi pengambilan data, 120 permintaan per menit tiap akun |
| `EnsureHcmRole` | `role.hcm` | Menutup menu Khusus HCM dari akun lain |

Perlindungan lain:

- Akun terkunci 5 menit setelah 5 kali salah password.
- Password disimpan dalam bentuk acak dengan bcrypt. Password baru minimal 8 karakter, berisi huruf dan angka, dan tidak boleh berisi NIK.
- Setelah password diganti, sesi di perangkat lain berakhir.
- Surat dokter disimpan di folder privat dan hanya bisa diunduh pemiliknya atau HCM.
- Kejadian keamanan dicatat di `storage/logs/security-*.log` dan disimpan 90 hari. Unduhan dokumen dicatat di `storage/logs/audit-*.log` dan disimpan 365 hari.

### Yang perlu diketahui

- Nomor KTP masih disimpan sebagai teks biasa di database. Batasi siapa yang bisa membuka database dan cadangannya.
- Foto di Struktur Organisasi hanya pratinjau dan tidak disimpan.

## Pengembangan

| Perintah | Kegunaan |
| --- | --- |
| `php artisan test` | Menjalankan semua tes |
| `vendor/bin/pint` | Merapikan kode PHP |
| `npm run format:blade` | Merapikan file Blade. Jalankan `npm install` lebih dulu |

Tes memakai SQLite di memori dan menolak berjalan di database lain, jadi data asli tetap aman. Kalau tes menolak berjalan, jalankan `php artisan config:clear`.

Aturan kode:

- Kurung kurawal pembuka selalu di baris baru (gaya Allman).
- Tidak ada komentar. Nama fungsi dan variabel harus sudah jelas.
- Data baru selalu lewat grup `/ajax` supaya ikut terjaga.
- Warna selalu memakai variabel CSS, bukan kode warna langsung.
- Pesan commit memakai format `type(scope): description`.

### Gaya bahasa

Pakai kalimat pendek dan kata sehari-hari. Beri tahu apa yang harus dilakukan, bukan hanya apa yang salah. Gunakan istilah yang sama di semua halaman:

| Pakai | Jangan pakai |
| --- | --- |
| Masuk | Login |
| Hak Akses | Role |
| Jabatan | Position |
| Isi NIK. | NIK wajib diisi! |
| Pilih status. | Status tidak valid! |

## Masalah yang Sering Terjadi

| Masalah | Penyebab dan solusi |
| --- | --- |
| Selalu kembali ke halaman masuk | Aplikasi dibuka tanpa HTTPS. Pakai HTTPS, atau ubah `SESSION_SECURE_COOKIE=false` di komputer sendiri |
| PDF gagal dibuat | LibreOffice belum ada atau tidak ditemukan. Pasang, lalu isi `LIBREOFFICE_BINARY` |
| Perubahan `.env` tidak terasa | Jalankan `php artisan config:clear` |
| Muncul "Terlalu sering mencoba" | Tunggu 1 menit, lalu coba lagi |
| Ada kesalahan tanpa keterangan | Baca catatan terbaru di `storage/logs` |
