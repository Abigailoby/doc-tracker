# DocTrack — Sistem Pengajuan & Pelacakan Dokumen (Laravel 12)

Aplikasi web **Document Submission & Tracking System** berbasis **Laravel 12**, **Blade**, **Tailwind CSS (CDN)**, dan **MySQL / SQLite**. Proyek ini dirancang sebagai **kode referensi belajar** dan persiapan ujian *live coding* (open-book tanpa AI), sehingga kodenya dibuat lugas, modular, dan dilengkapi komentar bahasa Indonesia di bagian penting.

---

## 1. Cara Menjalankan Aplikasi dari Nol

1. **Install dependensi PHP (Composer):**
   ```bash
   composer install
   ```
2. **Siapkan file environment (`.env`) & generate `APP_KEY`:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   - Jika memakai **SQLite** (paling cepat): biarkan `DB_CONNECTION=sqlite` dan pastikan file `database/database.sqlite` ada.
   - Jika memakai **MySQL**: ubah `DB_CONNECTION=mysql`, `DB_DATABASE=tracker_app`, `DB_USERNAME=root`, `DB_PASSWORD=` sesuai database lokal Anda.
3. **Buat symbolic link storage** (agar file di `storage/app/public` bisa diakses/dikelola):
   ```bash
   php artisan storage:link
   ```
4. **Jalankan migrasi dan seeder:**
   ```bash
   php artisan migrate:fresh --seed
   ```
   > Seeder dibuat **idempoten** (menggunakan `firstOrCreate` dan pengecekan `Submission::count()`), sehingga aman dijalankan ulang dengan `php artisan db:seed` tanpa error duplikat.
5. **Jalankan server lokal:**
   ```bash
   php artisan serve
   ```
   Buka `http://127.0.0.1:8000` di browser.

### Akun Demo (Seeder)
| Role | Email | Password | Halaman Tujuan |
| :--- | :--- | :--- | :--- |
| **Admin** | `admin@example.com` | `password` | `/admin/submissions` |
| **Pengaju (`applicant`)** | `user@example.com` | `password` | `/submissions` |

---

## 2. Peta Alur Kode (`Route -> Middleware -> FormRequest -> Controller -> Model -> Blade`)

Setiap request di Laravel mengalir berurutan seperti berikut:
1. **Route** (`routes/web.php`) menerima URL & HTTP method.
2. **Middleware** (`auth`, `guest`, atau `role:admin` / `role:applicant`) menyaring hak akses.
3. **FormRequest** (`StoreSubmissionRequest`, `UpdateSubmissionRequest`) memvalidasi input & file sebelum masuk Controller.
4. **Controller** menjalankan logika bisnis (simpan file, transaksi database, otorisasi, redirect + flash message).
5. **Model Eloquent** (`User`, `Submission`, `SubmissionLog`) berinteraksi dengan database dan relasi antar tabel.
6. **Blade View** (`resources/views/...`) menampilkan data HTML + Tailwind CSS.

| Fitur | Route (`routes/web.php`) | Middleware | FormRequest / Validasi | Controller & Method | Model | Blade View |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| **Login, Register, Logout** | `GET/POST /login`, `GET/POST /register`, `POST /logout` | `guest` / `auth` | `$request->validate(...)` di Controller | `AuthController` (`showLogin`, `login`, `showRegister`, `register`, `logout`) | `User` | `auth/login.blade.php`, `auth/register.blade.php` |
| **Daftar Pengajuan Saya** | `GET /submissions` | `auth`, `role:applicant` | — | `Applicant\SubmissionController@index` | `Submission` | `applicant/submissions/index.blade.php` |
| **Ajukan Dokumen Baru** | `GET /submissions/create`, `POST /submissions` | `auth`, `role:applicant` | `StoreSubmissionRequest` | `Applicant\SubmissionController@create`, `store` | `Submission`, `SubmissionLog` | `applicant/submissions/create.blade.php` |
| **Detail & Timeline Pelacakan** | `GET /submissions/{submission}` | `auth`, `role:applicant` | — (cek `user_id === auth()->id()`) | `Applicant\SubmissionController@show` | `Submission` (`logs.actor`) | `applicant/submissions/show.blade.php` |
| **Dashboard & List Admin** | `GET /admin/submissions` | `auth`, `role:admin` | — | `Admin\SubmissionController@index` | `Submission`, `User` | `admin/submissions/index.blade.php` |
| **Buat Pengajuan (Admin)** | `GET /admin/submissions/create`, `POST /admin/submissions` | `auth`, `role:admin` | `StoreSubmissionRequest` | `Admin\SubmissionController@create`, `store` | `Submission`, `SubmissionLog`, `User` | `admin/submissions/create.blade.php` |
| **Edit, Update Status & Upload Balasan** | `GET /admin/submissions/{submission}/edit`, `PUT /admin/submissions/{submission}` | `auth`, `role:admin` | `UpdateSubmissionRequest` | `Admin\SubmissionController@edit`, `update` | `Submission`, `SubmissionLog` | `admin/submissions/edit.blade.php` |
| **Hapus Pengajuan + File** | `DELETE /admin/submissions/{submission}` | `auth`, `role:admin` | — | `Admin\SubmissionController@destroy` | `Submission` | Tombol Hapus di `admin/submissions/index` & `edit` |
| **Download File Aman** | `GET /submissions/{submission}/download-applicant`, `download-reply` | `auth` | — (cek admin atau pemilik) | `SubmissionFileController@downloadApplicant`, `downloadReply` | `Submission` | Link di `applicant/show` & `admin/edit` |
| **Preview File Aman (Branch `feature/document-preview`)** | `GET /submissions/{submission}/preview-applicant`, `preview-reply` | `auth` | — (cek admin atau pemilik) | `SubmissionFileController@previewApplicant`, `previewReply` | `Submission` | Komponen `components/file-preview.blade.php` |

---

## 3. Glosarium Singkat Istilah Laravel & Web

- **`$request` (`Illuminate\Http\Request`)**: Objek yang membungkus seluruh data kiriman browser (input form, query URL `?search=...`, file upload, dan user yang sedang login via `$request->user()`).
- **Eloquent ORM**: Sistem bawaan Laravel untuk berinteraksi dengan tabel database menggunakan class PHP (Model), misalnya `Submission::where('status', 'submitted')->get()`.
- **Relasi Eloquent (`hasMany` & `belongsTo`)**:
  - `hasMany`: "Satu punya banyak" (contoh: 1 `User` punya banyak `Submission`; 1 `Submission` punya banyak `SubmissionLog`).
  - `belongsTo`: "Milik satu" (contoh: 1 `Submission` milik 1 `User`; 1 `SubmissionLog` dicatat oleh 1 `User` via `actor()`).
- **Mass Assignment (`$fillable`)**: Daftar kolom pada Model yang diizinkan diisi sekaligus lewat `Model::create([...])` atau `$model->fill([...])` untuk mencegah user menyisipkan kolom berbahaya.
- **`Storage::disk('public')`**: Fasilitas Laravel untuk menyimpan, mengecek, mengunduh, dan menghapus file di folder `storage/app/public`.
- **Middleware**: Lapisan penyaring sebelum request masuk ke Controller (contoh: `auth` memastikan sudah login, `RoleMiddleware` memastikan `role` sesuai).
- **CSRF (`@csrf`)**: Token keamanan tersembunyi di setiap `<form method="POST">` agar server yakin form dikirim dari halaman aplikasi sendiri, bukan situs luar.
- **HTTP Status Code Penting**:
  - `200 OK`: Halaman/file berhasil dimuat.
  - `302 Found`: Redirect (pengalihan halaman setelah login atau simpan data).
  - `403 Forbidden`: Ditolak karena tidak punya izin/role (misal pengaju membuka halaman admin atau file milik orang lain).
  - `404 Not Found`: Data atau file fisik tidak ditemukan.
  - `419 Page Expired`: Token `@csrf` tidak cocok atau session kedaluwarsa (solusi: refresh halaman form).
  - `422 Unprocessable Content`: Validasi FormRequest gagal (otomatis kembali ke form dengan `$errors`).

---

## 4. Panduan Latihan Membuat Ulang dari Nol (Persiapan Ujian)

Urutan paling aman dan tidak membingungkan saat membangun ulang dari awal tanpa AI:
1. **Setup Proyek & Database (5 menit):**
   `composer create-project laravel/laravel` -> atur `.env` -> `php artisan storage:link`.
2. **Migrasi & Model (10 menit):**
   Buat `role` di migrasi `users`, lalu `make:model Submission -m` dan `make:model SubmissionLog -m`. Tulis `$fillable`, relasi `hasMany`/`belongsTo`, dan `generateTrackingCode()`.
3. **Seeder (5 menit):**
   Buat akun `admin` & `applicant` di `DatabaseSeeder`, lalu jalankan `php artisan migrate:fresh --seed`.
4. **Auth & RoleMiddleware (10 menit):**
   Buat `RoleMiddleware`, daftarkan alias `'role'` di `bootstrap/app.php`, buat `AuthController` (login, register, logout), dan buat view `auth/login` + `auth/register`.
5. **FormRequest & Controller Pengaju (15 menit):**
   Buat `StoreSubmissionRequest`, lalu `Applicant\SubmissionController` (`index`, `create`, `store`, `show`) + `SubmissionFileController` untuk download aman.
6. **Controller Admin Full CRUD (15 menit):**
   Buat `UpdateSubmissionRequest`, lalu `Admin\SubmissionController` (`index` dengan kartu ringkasan status, `create`, `store`, `edit`, `update` + catat `SubmissionLog`, `destroy` + hapus file fisik).
7. **Verifikasi Manual / Test (5 menit):**
   Uji alur: Register -> Submit -> Login Admin -> Update Status + Upload Balasan -> Download di sisi Pengaju -> Hapus Data.

---

## 5. Perubahan pada Branch `feature/document-preview`

Branch `feature/document-preview` menambahkan fitur **preview dokumen inline** (untuk PDF dan gambar JPG/PNG) di atas branch `main` tanpa mengubah alur inti ujian:

1. **`routes/web.php`:** Menambah route `submissions.preview.applicant` dan `submissions.preview.reply` di dalam grup `middleware('auth')`.
2. **`app/Http/Controllers/SubmissionFileController.php`:**
   - Menambah `previewApplicant()` dan `previewReply()` menggunakan `response()->file($disk->path($path))` (header `inline`).
   - Memusatkan pengecekan otorisasi (admin atau pemilik berkas) dan keberadaan file di helper `authorizeAndGetDisk()`.
3. **`resources/views/components/file-preview.blade.php`:** Komponen Blade baru yang otomatis menampilkan `<img>` (untuk JPG/PNG), `<iframe>` (untuk PDF), tombol **Buka di Tab Baru**, serta pesan fallback untuk `.doc`/`.docx`.
4. **`resources/views/applicant/submissions/show.blade.php` & `resources/views/admin/submissions/edit.blade.php`:** Memasang `<x-file-preview />` untuk berkas pengaju dan berkas balasan admin (jika sudah diunggah).
5. **`tests/Feature/DocumentTrackingFlowTest.php`:** Menambah pengujian akses (`200 OK` untuk pemilik/admin dan `403` untuk user lain) pada endpoint preview.
