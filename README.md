# FlipPlay

FlipPlay adalah aplikasi Laravel dengan frontend statis HTML, JavaScript, dan CSS untuk menjelajahi katalog Anime, Drama, Manga, dan Light Novel. REST API versi 1 menangani akun, rak media, dan Creator Studio.

## Persyaratan

- PHP 8.4.1 atau lebih baru
- Composer
- SQLite (database bawaan) atau database lain yang didukung Laravel

Frontend berada dalam satu folder di `public/frontend` dan tidak menggunakan Blade atau memerlukan proses build.

## Instalasi

Dari folder proyek, instal dependency dan salin konfigurasi:

```powershell
composer install
Copy-Item .env.example .env
```

Pada macOS atau Linux, ganti `Copy-Item` dengan `cp .env.example .env`.

Buat kunci aplikasi dan file database SQLite:

```powershell
php artisan key:generate
New-Item -ItemType File database\database.sqlite
```

Pada macOS atau Linux, buat file database dengan `touch database/database.sqlite`.

Konfigurasi contoh sudah menggunakan SQLite. Untuk database lain, atur `DB_CONNECTION` serta nilai `DB_*` yang sesuai di `.env`. Jangan commit file `.env`.

Jalankan migrasi, isi katalog contoh, dan hubungkan penyimpanan cover:

```powershell
php artisan migrate --seed
php artisan storage:link
```

## Menjalankan aplikasi

```powershell
php artisan serve
```

Buka `http://localhost:8000`; halaman utama mengarahkan ke frontend statis. Frontend menggunakan REST API dengan JWT bearer token.

### Menjalankan frontend dengan Live Server

1. Nyalakan MySQL di Laragon.
2. Jalankan `php artisan serve` di terminal dan biarkan berjalan pada port `8000`.
3. Di VS Code, buka `public/frontend/index.html`, klik kanan, lalu pilih **Open with Live Server**.
4. Buka alamat yang diberikan Live Server. Frontend akan mengambil data dari Laravel di port `8000`.

Live Server melayani file HTML, CSS, dan JavaScript; Laravel dan MySQL tetap harus berjalan untuk API, login, rak, dan Creator Studio.

Jalankan test dengan:

```powershell
php artisan test
```

## Fitur dan cara penggunaan

### Katalog

- Buka `/` atau `/frontend/` untuk menjelajahi media.
- Cari judul dan filter berdasarkan kategori, tahun, genre, rating minimum, atau urutan.
- Pilih kartu untuk melihat detail judul.
- Seeder menambahkan katalog yang sama dengan FlipPlay API. Thumbnail ditampilkan hanya jika file pasangan judulnya tersedia di `storage/app/public/thumbnails`.
- File upload lokal tidak disertakan di Git; tanpa file thumbnail, halaman memakai placeholder.

### Akun dan Rak Saya

- Daftar melalui menu **Daftar**; setiap akun otomatis memiliki profil member.
- Masuk melalui menu **Masuk**, lalu buka **Rak Saya** untuk melihat judul tersimpan.
- Pilih **+ Rak** pada kartu katalog atau **Simpan ke Rak Saya** pada halaman detail. Hapus judul dari halaman Rak Saya.

### Creator Studio

Creator diberikan kepada akun yang sudah terdaftar oleh administrator lokal:

```powershell
php artisan flipplay:creator user@example.test
```

Setelah masuk dengan akun itu, buka **Studio** untuk menambah, mengubah, atau menghapus judul. Cover menerima JPG, JPEG, PNG, atau WEBP sampai 5 MB. Perintah pemberian role ini hanya untuk administrator lokal dan bukan endpoint publik.

### REST API

Base URL API: `/api/v1`.

Endpoint katalog publik:

| Method | Endpoint | Kegunaan |
|---|---|---|
| GET | `/media` | Mencari dan memfilter katalog |
| GET | `/media/{id}` | Melihat detail media |

`GET /media` menerima parameter `search`, `category`, `year`, `genre`, `min_rating`, `sort`, dan `page`. Nilai `sort` yang didukung: `latest`, `rating`, `year`, dan `title`. Hasil dibagi dalam beberapa halaman.

Endpoint autentikasi:

| Method | Endpoint | Kegunaan |
|---|---|---|
| POST | `/auth/register` | Membuat akun dan profil member |
| POST | `/auth/login` | Memverifikasi akun dan memberikan JWT |
| GET | `/auth/me` | Melihat akun yang sedang login |
| POST | `/auth/logout` | Mencabut JWT yang sedang digunakan |

Contoh body registrasi:

```json
{
  "name": "Rana Putri",
  "email": "rana@example.test",
  "password": "kata-sandi-yang-kuat",
  "password_confirmation": "kata-sandi-yang-kuat"
}
```

Kirim token hasil login pada endpoint yang dilindungi:

```http
Authorization: Bearer <token>
Accept: application/json
```

Endpoint berikut hanya dapat digunakan creator:

| Method | Endpoint | Kegunaan |
|---|---|---|
| GET/POST | `/creator/media` | Melihat daftar atau membuat media |
| GET/PUT/PATCH/DELETE | `/creator/media/{id}` | Melihat, mengubah, atau menghapus media |
| GET/POST | `/members` | Melihat daftar atau membuat member |
| GET | `/members/{id}` | Melihat member dan raknya |

Media dapat dikirim sebagai JSON atau `multipart/form-data`. Field yang tersedia: `title`, `category`, `release_year`, `genres`, `description`, `rating`, `episode_count`, `chapter_count`, `volume_count`, `origin_country`, `creator_name`, dan `cover` (opsional).

Endpoint rak member memerlukan JWT dan hanya mengizinkan pemilik profil member:

| Method | Endpoint | Kegunaan |
|---|---|---|
| GET | `/members/{member}/shelf` | Melihat rak media |
| POST | `/members/{member}/shelf` | Menambah judul dengan body `{"media_id": 1}` |
| DELETE | `/members/{member}/shelf/{media}` | Menghapus judul dari rak |

## Catatan konfigurasi

- `JWT_LIFETIME_MINUTES` mengatur masa berlaku token API; nilai bawaan 60 menit.
- Penandatanganan JWT memakai `JWT_SECRET` bila tersedia, atau `APP_KEY` yang dibuat saat instalasi.
- Di luar lingkungan lokal, atur `APP_DEBUG=false` dan gunakan kredensial khusus lingkungan tersebut.
- `php artisan storage:link` membuat cover yang diunggah dapat diakses browser.
