# FindBack UNIMUS

**Sistem Informasi Barang Temuan Universitas Muhammadiyah Semarang (UNIMUS)**

FindBack merupakan aplikasi berbasis web untuk membantu pengelolaan informasi barang temuan di lingkungan Universitas Muhammadiyah Semarang.

## 1. Fitur Utama

- Formulir input barang temuan.
- Penyimpanan data barang temuan sebagai Draft.
- Pengelolaan status publikasi barang.
- Pengarsipan barang temuan.
- Penyimpanan foto barang secara privat.
- Validasi data barang dan foto.
- Katalog barang temuan dengan pencarian dan filter kategori.

## 2. Teknologi

- Laravel 13
- PHP 8.3
- MySQL
- Blade
- Tailwind CSS
- Vite
## Demo Accounts

Demo accounts can only be seeded in local or testing environments. Set a local `DEMO_USER_PASSWORD` value with at least eight characters in `.env`, then run:

```bash
php artisan db:seed --class="Database\Seeders\DemoUserSeeder"
```

The default `php artisan db:seed` command does not create demo accounts. Akun demo yang dibuat: `mahasiswa@unimus.ac.id`, `dosen@unimus.ac.id`, `admin@unimus.ac.id`, dan `security@unimus.ac.id` (satpam, otomatis ditugaskan ke Pos Gerbang Utama). Re-running the demo seeder will not replace passwords for accounts that already exist. Do not commit real passwords.

## Autentikasi, Otorisasi, dan Penugasan Pos

- **Login & Throttling (`AuthController`)**: Maksimal 5 percobaan gagal per menit (`MAX_LOGIN_ATTEMPTS`, `LOCKOUT_DECAY_SECONDS`), normalisasi huruf kecil/spasi email sebelum autentikasi dan rate limiting, regenerasi sesi saat login, serta pesan status saat logout.
- **Role & Policy**: Konstanta peran tersedia pada model `User` (`admin`, `security`, `mahasiswa`, `dosen`, default `user`). Akses route dilindungi middleware `auth` dan `role` (`EnsureRole`), serta policy `FoundItemPolicy`, `ReturnRecordPolicy`, dan `UserPolicy`.
- **Penugasan Pos Admin**: Route `GET /admin/post-assignments` dan `PATCH /admin/post-assignments/{user}` (khusus `admin`) mendukung filter peran, status penugasan, pos aktif, pencarian nama/email, pengurutan, paginasi, tombol cepat lepas pos, dan pelestarian filter saat redirect.
- **Pengujian terkait**:
  ```bash
  php artisan test --filter="AuthTest|DemoUserSeederTest|UserAuthorizationAndSecurityPostTest|UserPolicyAndAssignmentTest|AdminPostAssignmentTest"
  ```


## 3. Struktur Data Barang Temuan

Data barang temuan disimpan pada tabel `found_items`.

| Kolom | Keterangan |
|---|---|
| `id` | Primary key |
| `title` | Nama barang temuan |
| `description` | Deskripsi barang, opsional |
| `category_id` | Relasi ke tabel kategori |
| `found_at` | Waktu barang ditemukan |
| `status` | Status barang, default `Draft` |
| `published_at` | Waktu publikasi, boleh kosong |
| `photo_path` | Lokasi file foto, boleh kosong |
| `created_at` | Waktu data dibuat |
| `updated_at` | Waktu data diperbarui |

### Relasi

Model `FoundItem` memiliki relasi `belongsTo` dengan model `Category` melalui `category_id`.

Penghapusan kategori dibatasi apabila masih digunakan oleh barang temuan (`restrictOnDelete`).

## 4. Alur Status Barang

Barang temuan memiliki tiga status:

| Status | Keterangan |
|---|---|
| `Draft` | Barang baru disimpan dan belum dipublikasikan |
| `Published` | Barang telah dipublikasikan |
| `Archived` | Barang telah diarsipkan |

Transisi status:

- `Draft` → `Published`
- `Published` → `Archived`

Pengelolaan publikasi dan pengarsipan dibatasi untuk Admin.

Transisi yang tidak sesuai dengan aturan status ditolak oleh sistem dengan respons HTTP 409.

## 5. Validasi Barang Temuan

Aturan validasi pada proses penyimpanan:

| Field | Aturan |
|---|---|
| `title` | Wajib diisi, maksimal 255 karakter |
| `description` | Opsional, maksimal 2.000 karakter |
| `category_id` | Wajib berupa integer dan harus tersedia di tabel kategori |
| `found_at` | Wajib berupa tanggal yang valid dan berada dalam rentang MySQL TIMESTAMP |
| `photo` | Opsional, harus berupa gambar dengan format yang diizinkan dan maksimal 2 MB |

Barang baru disimpan dengan status awal `Draft`.

## 6. Penyimpanan Foto Privat

Foto barang temuan disimpan pada disk `local`, bukan pada disk `public`.

Lokasi penyimpanan:

`storage/app/private/found-items/`

Informasi file disimpan pada kolom `photo_path` di tabel `found_items`.

Ketentuan foto:

- JPG
- JPEG
- PNG
- WebP
- Ukuran maksimal 2 MB
- Foto bersifat opsional

Jika proses penyimpanan data barang gagal setelah foto tersimpan, sistem menjalankan mekanisme penghapusan foto untuk mencegah file tertinggal tanpa data barang terkait.

## 7. Pengujian

Pengujian fitur barang temuan berada pada:

`tests/Feature/FoundItemPublicationTest.php`

Jalankan pengujian dengan:

```bash
php artisan test --filter=FoundItemPublicationTest
```

Pengujian mencakup:

- Akses halaman input barang temuan.
- Validasi data barang.
- Penyimpanan barang sebagai Draft.
- Penyimpanan foto JPG dan PNG secara privat.
- Penolakan file bukan gambar.
- Penolakan foto berukuran lebih dari 2 MB.
- Validasi kategori dan deskripsi.
- Validasi tanggal penemuan.
- Pembatasan publikasi dan pengarsipan berdasarkan role.
- Penolakan transisi status yang tidak valid.
- Pembersihan foto privat ketika penyimpanan data barang gagal.

Hasil pengujian terakhir yang telah dijalankan:

24 tests passed, 83 assertions.

## 8. Struktur Folder Penting

| Folder atau file | Fungsi |
|---|---|
| `app/Models/` | Model aplikasi |
| `app/Http/Controllers/` | Controller aplikasi |
| `database/migrations/` | Struktur dan perubahan database |
| `database/seeders/` | Data awal aplikasi |
| `resources/views/` | Tampilan Blade |
| `routes/web.php` | Definisi route aplikasi |
| `tests/Feature/` | Pengujian fitur |
| `storage/app/private/` | Penyimpanan file privat |

## 9. Kontribusi

Proyek FindBack dikembangkan oleh Kelompok 5 Universitas Muhammadiyah Semarang (UNIMUS).

Setiap anggota bertanggung jawab atas modul, backend, halaman, pengujian, dokumentasi, Pull Request, dan demonstrasi sesuai pembagian tugas kelompok.

## 10. Katalog Barang Temuan

Katalog barang temuan dapat diakses oleh pengguna yang sudah login.

Fitur katalog meliputi:

- Menampilkan barang dengan status `Published` atau `Returned`.
- Hanya menampilkan barang yang waktu publikasinya sudah tercapai (`published_at` tidak kosong dan tidak lebih dari waktu saat ini).
- Pencarian berdasarkan judul atau deskripsi barang.
- Filter berdasarkan kategori.
- Pagination dengan 9 barang pada setiap halaman.
- Mempertahankan parameter pencarian dan filter ketika berpindah halaman.

Barang dengan status `Draft` atau `Archived` tidak ditampilkan pada katalog.

## 11. Halaman Detail Barang

Setiap barang pada katalog memiliki tautan menuju halaman detail.

Informasi yang ditampilkan pada halaman detail meliputi:

- Nama barang.
- Kategori.
- Deskripsi.
- Waktu barang ditemukan.
- Status barang.

Waktu barang ditampilkan menggunakan zona waktu `Asia/Jakarta`.

Halaman detail hanya dapat diakses oleh pengguna yang sudah login. Barang yang berstatus `Draft`, `Archived`, belum memiliki waktu publikasi, atau memiliki waktu publikasi di masa mendatang akan menghasilkan respons HTTP 404.

Informasi privat seperti data penerima dan catatan verifikasi tidak ditampilkan pada halaman detail.

## 12. Pengujian Katalog dan Detail Barang

Pengujian katalog dan halaman detail berada pada:

- `tests/Feature/CatalogCategoryFilterTest.php`
- `tests/Feature/FoundItemDetailTest.php`

Jalankan pengujian detail barang dengan:

```bash
php artisan test --filter=FoundItemDetailTest
```

Jalankan seluruh pengujian aplikasi dengan:

```bash
php artisan test
```

Pengujian halaman detail mencakup:

- Pengguna yang sudah login dapat melihat detail barang yang dipublikasikan.
- Pengguna yang belum login diarahkan ke halaman login.
- Barang berstatus Draft menghasilkan respons 404.
- Barang berstatus Archived menghasilkan respons 404.
- Barang dengan waktu publikasi di masa mendatang menghasilkan respons 404.
- Barang berstatus Returned dapat dilihat jika sudah dipublikasikan.
- Barang tanpa waktu publikasi menghasilkan respons 404.

Hasil pengujian yang tercatat saat dokumentasi katalog dibuat: **85 tests passed, 282 assertions**.

## 13. Pengelolaan Kategori dan Pos Keamanan

Pengelolaan data referensi hanya dapat diakses oleh Admin melalui navigasi
**Kelola Kategori** (`/admin/categories`) dan **Kelola Pos Keamanan** (`/admin/posts`).

| Entitas | Data utama | Aturan pengelolaan |
|---|---|---|
| Kategori | Nama (maks. 100 karakter) dan slug unik | Admin dapat menambah, mengedit, dan menghapus kategori yang tidak digunakan barang temuan. Slug dibuat otomatis. |
| Pos keamanan | Nama (maks. 100 karakter) dan status aktif/nonaktif | Admin dapat menambah, mengedit, mengaktifkan, menonaktifkan, dan menghapus pos yang tidak memiliki penugasan pengguna atau riwayat pengembalian. |

Pos baru selalu berstatus aktif. Menonaktifkan pos tidak menghapus penugasan
pengguna atau riwayat pengembalian. Hanya pos aktif yang tersedia untuk
penugasan baru dan pengembalian. Pos dengan pengguna yang masih ditugaskan
atau riwayat pengembalian tidak dapat dihapus melalui halaman admin,
meskipun sudah nonaktif.

### Data referensi awal

`DatabaseSeeder` menjalankan `ReferenceDataSeeder`, yang menyediakan lima
kategori awal (Elektronik, Dokumen, Kunci, Aksesori, Lainnya) dan dua pos
awal (Pos Gerbang Utama, Pos Gedung A). Seeder ini tidak membuat akun
pengguna dan mempertahankan status pos yang sudah ada. Seeder mencari
kategori berdasarkan slug dan pos berdasarkan nama; menjalankan ulang
seeder dapat membuat kembali data awal yang sudah dihapus atau diubah
kunci pencariannya.

### Pengujian modul

Jalankan pengujian schema, seeder, relasi, pengelolaan data, dan navigasi:

```bash
php artisan test --filter="CategorySchemaTest|CategoryAdminIndexTest|CategoryAdminCreateTest|CategoryAdminManageTest|SecurityPostSchemaTest|SecurityPostAdminIndexTest|SecurityPostAdminCreateTest|SecurityPostAdminEditTest|SecurityPostAdminDeleteTest|ReferenceDataSeederTest|AdminReferenceNavigationTest"
```

Jalankan seluruh pengujian regresi:

```bash
php artisan test
```

Pengujian database default menggunakan SQLite in-memory. Untuk pengujian
MySQL, gunakan database terpisah khusus pengujian, bukan database aplikasi
atau produksi. Feature test menggunakan `RefreshDatabase`.

Checklist pengujian manual melalui browser pada lingkungan lokal khusus demo:

- Login sebagai admin dan buka kedua menu pengelolaan data.
- Tambah, edit, dan hapus kategori yang tidak digunakan; pastikan kategori
  yang digunakan oleh barang temuan tidak dapat dihapus.
- Tambah pos, perbarui nama, nonaktifkan, lalu aktifkan kembali.
- Pastikan penugasan pengguna dan riwayat pengembalian tetap tersimpan.
- Hapus pos yang bebas dari relasi; pastikan konfirmasi dan pesan berhasil tampil.
- Pastikan pos yang masih memiliki relasi tidak dapat dihapus.
- Login sebagai mahasiswa, dosen, atau security; pastikan kedua menu admin
  tidak terlihat dan URL pengelolaan tidak dapat diakses.
