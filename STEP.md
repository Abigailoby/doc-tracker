# Panduan Step-by-Step Membangun DocTrack dari Nol (Tanpa AI)

Dokumen ini adalah panduan urutan kerja (*step-by-step*) untuk membangun ulang aplikasi **DocTrack** dari folder kosong hingga siap jalan saat ujian *live coding*. Ikuti langkah 1 sampai 9 secara berurutan.

---

## Step 1: Buat Proyek Laravel 12 & Siapkan Lingkungan
Buka terminal di folder kerja Anda (misal `E:\WebDev\Contoh`), lalu jalankan:

```bash
composer create-project laravel/laravel . "^12.0"
php artisan storage:link
```

Atur koneksi database di file `.env`:
- **Opsi cepat (SQLite):** biarkan `DB_CONNECTION=sqlite` (pastikan file `database/database.sqlite` ada).
- **Opsi MySQL:**
  ```env
  DB_CONNECTION=mysql
  DB_HOST=127.0.0.1
  DB_PORT=3306
  DB_DATABASE=tracker_app
  DB_USERNAME=root
  DB_PASSWORD=
  ```

---

## Step 2: Generate Model, Migrasi, Middleware, Request, & Controller
Jalankan perintah `php artisan make:...` sekaligus agar struktur folder otomatis terbentuk:

```bash
php artisan make:model Submission -m
php artisan make:model SubmissionLog -m
php artisan make:middleware RoleMiddleware
php artisan make:request StoreSubmissionRequest
php artisan make:request UpdateSubmissionRequest
php artisan make:controller AuthController
php artisan make:controller Applicant/SubmissionController
php artisan make:controller Admin/SubmissionController
php artisan make:controller SubmissionFileController
```

Struktur folder yang terbentuk di `app/`:
```text
app/
├── Http/
│   ├── Controllers/
│   │   ├── Admin/SubmissionController.php
│   │   ├── Applicant/SubmissionController.php
│   │   ├── AuthController.php
│   │   └── SubmissionFileController.php
│   ├── Middleware/
│   │   └── RoleMiddleware.php
│   └── Requests/
│       ├── StoreSubmissionRequest.php
│       └── UpdateSubmissionRequest.php
└── Models/
    ├── Submission.php
    ├── SubmissionLog.php
    └── User.php
```

---

## Step 3: Atur Migrasi Database
Edit 3 file di folder `database/migrations/`:

1. **`0001_01_01_000000_create_users_table.php`**
   Tambahkan kolom `role` setelah `password`:
   ```php
   $table->enum('role', ['applicant', 'admin'])->default('applicant');
   ```

2. **`..._create_submissions_table.php`**
   Isi kolom tabel `submissions`:
   - `user_id` (`foreignId('user_id')->constrained()->cascadeOnDelete()`)
   - `tracking_code` (`string('tracking_code')->unique()`)
   - `title`, `category`, `description` (nullable)
   - `applicant_file_path`, `applicant_file_name`
   - `status` (`enum('status', ['submitted', 'in_review', 'revision', 'approved', 'rejected'])->default('submitted')`)
   - `admin_note` (nullable), `reply_file_path` (nullable), `reply_file_name` (nullable)

3. **`..._create_submission_logs_table.php`**
   Isi kolom tabel `submission_logs`:
   - `submission_id` (`foreignId('submission_id')->constrained()->cascadeOnDelete()`)
   - `actor_id` (`foreignId('actor_id')->constrained('users')->cascadeOnDelete()`)
   - `status`, `note` (nullable)

---

## Step 4: Lengkapi Model & Relasi Eloquent
Edit 3 file di `app/Models/`:

1. **`User.php`**
   - Tambahkan `'role'` ke `$fillable`.
   - Buat relasi `submissions()` (`hasMany(Submission::class)`) dan `submissionLogs()` (`hasMany(SubmissionLog::class, 'actor_id')`).
   - Buat helper `isAdmin()` dan `isApplicant()`.

2. **`Submission.php`**
   - Definisikan konstanta `CATEGORIES` dan `STATUS_META` (label & warna badge Tailwind).
   - Isi `$fillable` untuk semua kolom pengajuan.
   - Di `booted()`, panggil `static::creating(...)` untuk auto-generate `tracking_code` berformat `DOC-YYYYMMDD-XXXX`.
   - Buat relasi `user()` (`belongsTo(User::class)`) dan `logs()` (`hasMany(SubmissionLog::class)->latest('id')`).

3. **`SubmissionLog.php`**
   - Isi `$fillable`: `submission_id`, `actor_id`, `status`, `note`.
   - Buat relasi `submission()` (`belongsTo(Submission::class)`) dan `actor()` (`belongsTo(User::class, 'actor_id')`).

---

## Step 5: Buat Seeder & Jalankan Migrasi
1. Edit **`database/seeders/DatabaseSeeder.php`**:
   - Gunakan `User::firstOrCreate()` untuk membuat akun Admin (`admin@example.com` / `password`) dan Pengaju (`user@example.com` / `password`, `siti@example.com` / `password`).
   - Bagian data dummy `Submission`, `SubmissionLog`, dan file PDF contoh dikomentari (`/* ... */`) agar hanya akun user yang di-seed (dokumen diuji secara manual lewat aplikasi).
2. Jalankan migrasi & seeder:
   ```bash
   php artisan migrate:fresh --seed
   ```

---

## Step 6: Middleware Role & Autentikasi
1. Edit **`app/Http/Middleware/RoleMiddleware.php`**:
   - Cek `Auth::check()` (jika belum login -> redirect ke `login`).
   - Cek `in_array(Auth::user()->role, $roles, true)` (jika tidak cocok -> `abort(403)`).
2. Daftarkan alias `'role'` di **`bootstrap/app.php`**:
   ```php
   ->withMiddleware(function (Middleware $middleware) {
       $middleware->alias([
           'role' => \App\Http\Middleware\RoleMiddleware::class,
       ]);
   })
   ```
3. Isi **`app/Http/Controllers/AuthController.php`**:
   - `showLogin()`, `login()` (`Auth::attempt()` + `session()->regenerate()` + redirect sesuai role).
   - `showRegister()`, `register()` (paksa `'role' => 'applicant'`, `Auth::login($user)`).
   - `logout()` (`Auth::logout()` + `invalidate()` + `regenerateToken()`).

---

## Step 7: Form Request & Controller Fitur Utama
1. **`app/Http/Requests/StoreSubmissionRequest.php`**:
   - Validasi `title`, `category`, `description`, dan `applicant_file` (`mimes:pdf,doc,docx,jpg,png`, `max:30720` = 30 MB).
   - Jika `$this->user()?->isAdmin()`, wajibkan juga `user_id`.
2. **`app/Http/Requests/UpdateSubmissionRequest.php`**:
   - `authorize()` hanya mengizinkan admin (`isAdmin()`).
   - Validasi perubahan data, `status`, `admin_note`, serta file opsional `applicant_file` dan `reply_file` (`max:30720`).
3. **`app/Http/Controllers/Applicant/SubmissionController.php`**:
   - `index`: tampilkan milik `auth()->id()` + filter search & status + `paginate(10)`.
   - `create` & `store`: simpan file ke `Storage` disk `public` (`submissions/applicant`), simpan `Submission` + `SubmissionLog` pertama (`submitted`) dalam `DB::transaction()`.
   - `show`: cek `abort_if($submission->user_id !== $request->user()->id, 403)`, lalu tampilkan detail & timeline `logs.actor`.
4. **`app/Http/Controllers/Admin/SubmissionController.php`**:
   - `index`: hitung ringkasan per status + tampilkan tabel semua pengajuan (`with('user')`).
   - `create` & `store`: pilih pengaju dari dropdown `User::where('role', 'applicant')`.
   - `edit` & `update`: ubah data, `status`, `admin_note`, upload/ganti `reply_file` (hapus file lama jika diganti), dan catat log baru ke `submission_logs`.
   - `destroy`: hapus file fisik `applicant_file_path` dan `reply_file_path` dari `Storage::disk('public')`, lalu hapus record.
5. **`app/Http/Controllers/SubmissionFileController.php`**:
   - `downloadApplicant` & `downloadReply`: cek otorisasi (`$user->isAdmin() || $submission->user_id === $user->id`), lalu kirim file dengan `$disk->download(...)`.
   - `previewApplicant` & `previewReply`: cek otorisasi yang sama via helper `authorizeAndGetDisk()`, lalu tampilkan inline di browser dengan `response()->file($disk->path($path))`.

---

## Step 8: Daftarkan Route & Buat Folder + File Blade
1. Atur **`routes/web.php`**:
   - `/` redirect sesuai login & role.
   - Grup `guest`: `/login`, `/register`.
   - Grup `auth`: `/logout` + 2 route download file + 2 route preview file (`preview-applicant` & `preview-reply`).
   - Grup `['auth', 'role:applicant']` prefix `submissions`: `index`, `create`, `store`, `show`.
   - Grup `['auth', 'role:admin']` prefix `admin`: `Route::resource('submissions', AdminSubmissionController::class)`.

2. Buat folder & file tampilan di `resources/views/`:
   ```text
   resources/views/
   ├── layouts/
   │   └── app.blade.php              (Layout utama + Tailwind CDN + Navbar + Flash Alert)
   ├── components/
   │   ├── status-badge.blade.php     (Komponen badge warna status)
   │   └── file-preview.blade.php     (Komponen preview PDF/gambar + tombol unduh)
   ├── auth/
   │   ├── login.blade.php
   │   └── register.blade.php
   ├── applicant/submissions/
   │   ├── index.blade.php            (Daftar pengajuan saya + cari & filter)
   │   ├── create.blade.php           (Form ajukan dokumen)
   │   └── show.blade.php             (Detail, timeline log, tombol download balasan)
   └── admin/submissions/
       ├── index.blade.php            (Kartu ringkasan status + tabel semua pengajuan)
       ├── create.blade.php           (Form buat pengajuan atas nama user)
       └── edit.blade.php             (Form proses, update status, upload balasan, log)
   ```

---

## Step 9: Uji Coba Alur Lengkap
1. Jalankan server:
   ```bash
   php artisan serve
   ```
2. Uji semua alur di browser (`http://127.0.0.1:8000`):
   - **Register** akun baru -> otomatis masuk `/submissions`.
   - **Submit dokumen** -> dapat kode `DOC-YYYYMMDD-XXXX`, status `Menunggu`.
   - **Login Admin** (`admin@example.com` / `password`) -> buka **Proses / Edit** -> ubah status ke `Diterima`, isi catatan, upload berkas balasan -> simpan.
   - **Login Pengaju** -> buka detail pengajuan -> cek timeline log bertambah, lihat **Preview Berkas**, & klik **Download Berkas Balasan**.
   - **Hapus data** dari sisi Admin -> pastikan data dan file di `storage/app/public` ikut terhapus.
3. Jalankan test otomatis (opsional):
   ```bash
   php artisan test
   ```
