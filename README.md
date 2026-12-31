# NuhaRoom — Daily Journal

Aplikasi jurnal harian berbasis PHP dan MySQL. Halaman utama menampilkan momen, jadwal kuliah, dan profil; halaman Article menyediakan tambah, edit, hapus, pencarian, dan upload gambar.

## Kebutuhan

- PHP 8.0 atau lebih baru (kode memakai `str_contains`; PHP 8.3+ disarankan).
- MySQL/MariaDB dengan ekstensi PHP `mysqli` dan `mbstring` aktif.
- Koneksi internet untuk aset Bootstrap, Bootstrap Icons, dan jQuery yang dimuat dari CDN.

## File utama

| File | Kegunaan |
| --- | --- |
| `index.php` | Beranda jurnal; pengguna yang belum login diarahkan ke halaman login. |
| `login.php`, `logout.php` | Login dan logout berbasis session. |
| `article.php` | Kelola artikel. |
| `article_search.php` | Pencarian artikel untuk tabel Article. |
| `upload_foto.php` | Validasi dan penyimpanan gambar artikel ke folder `img/`. |
| `koneksi.php` | Konfigurasi koneksi MySQL. |
| `webdailyjurnal_a11.sql` | Dump tabel `user` dan `article`, termasuk akun demo. |
| `database_setup.sql`, `article.sql` | SQL setup alternatif/pelengkap; lihat catatan database di bawah. |

## Menjalankan di lokal

1. Salin file project ke document root server lokal PHP, misalnya `htdocs` pada XAMPP.
2. Buat database MySQL lalu import `webdailyjurnal_a11.sql` melalui phpMyAdmin.
3. Sesuaikan host, user : `admin `, password : `123456`, dan nama database di `koneksi.php` dengan konfigurasi lokal.
4. Buka `http://localhost/webdailyjournal_A11.2025.16174/`; halaman akan mengarahkan ke login.

## Deploy ke InfinityFree

1. Buat website/hosting account di InfinityFree dan buat database dari menu **MySQL Databases**.
2. Buka phpMyAdmin dari panel hosting, pilih database yang baru dibuat, lalu import `webdailyjurnal_a11.sql`.
3. Edit `koneksi.php` dengan nilai **MySQL Host Name**, **MySQL User Name**, **MySQL DB Name**, dan password yang ditampilkan di panel akun. Host database InfinityFree bukan `localhost`; nama database biasanya memiliki prefix akun. Jangan menebak nilainya.
4. Upload file PHP dan gambar yang dipakai halaman utama langsung ke folder `htdocs` lewat FTP. Jangan taruh project di subfolder `htdocs` jika domain harus membuka aplikasi langsung.
5. Pastikan folder `img/` dapat ditulis oleh PHP. Aplikasi mencoba membuat folder ini saat upload pertama; jika gagal, buat folder tersebut di `htdocs` dan periksa izin tulisnya.
6. Pilih PHP 8.0 atau lebih baru di panel InfinityFree, lalu buka domain. Aplikasi akan menampilkan halaman login.

File SQL hanya diperlukan untuk membuat tabel di database; file tersebut tidak perlu diunggah ke `htdocs` agar situs berjalan. Jangan commit kredensial hosting yang asli ke repository publik.

## Catatan penting sebelum dipublikasikan

- **Konfigurasi database belum siap untuk InfinityFree.** `koneksi.php` saat ini berisi `localhost`, user lokal `root`, password kosong, dan database `webdailyjurnal_a11`. Nilai tersebut tidak cocok dengan kredensial database InfinityFree. Selain itu, `database_setup.sql` membuat/memilih database `webdailyjurnal`, jadi namanya berbeda. Untuk InfinityFree, import dump `webdailyjurnal_a11.sql` ke database yang dibuat di panel, lalu isi `koneksi.php` dengan nilai panel yang sebenarnya.
- **Akun demo tidak aman untuk situs publik.** Dump `webdailyjurnal_a11.sql` menyertakan user `admin` dengan password demo `123456`, disimpan sebagai MD5. Ubah/hapus akun demo sebelum situs dibuka publik. Login aplikasi juga masih memverifikasi MD5; migrasikan ke `password_hash()` dan `password_verify()` sebelum digunakan untuk akun nyata.
- **Form perubahan artikel belum memakai token CSRF.** Tambahkan proteksi CSRF pada tambah, edit, dan hapus artikel sebelum aplikasi digunakan oleh publik.
- Upload gambar dibatasi hingga 500 KB dan hanya menerima JPG, JPEG, PNG, atau GIF.

## Status pemeriksaan

Struktur project sesuai untuk hosting PHP/MySQL dan tidak membutuhkan proses build frontend. Namun, project **belum siap diunggah apa adanya**: konfigurasi database perlu diganti, akun demo harus diamankan, dan proteksi CSRF perlu ditambahkan untuk penggunaan publik. Setelah konfigurasi hosting diisi, periksa login, pencarian, tambah/edit/hapus artikel, serta upload gambar di domain.

## Lisensi

Belum ada file lisensi di repository.
