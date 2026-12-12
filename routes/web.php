<?php

use App\Http\Controllers\Admin\SubmissionController as AdminSubmissionController;
use App\Http\Controllers\Applicant\SubmissionController as ApplicantSubmissionController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\SubmissionFileController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Halaman utama: arahkan sesuai status login & role user
Route::get('/', function () {
    if (! Auth::check()) {
        return redirect()->route('login');
    }

    /** @var \App\Models\User $user */
    $user = Auth::user();

    return $user->isAdmin()
        ? redirect()->route('admin.submissions.index')
        : redirect()->route('applicant.submissions.index');
});

// Rute Autentikasi (hanya untuk tamu / belum login)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

// Logout & Download File (wajib login; otorisasi pemilik/admin dicek di controller)
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/submissions/{submission}/download-applicant', [SubmissionFileController::class, 'downloadApplicant'])
        ->name('submissions.download.applicant');
    Route::get('/submissions/{submission}/download-reply', [SubmissionFileController::class, 'downloadReply'])
        ->name('submissions.download.reply');

    Route::get('/submissions/{submission}/preview-applicant', [SubmissionFileController::class, 'previewApplicant'])
        ->name('submissions.preview.applicant');
    Route::get('/submissions/{submission}/preview-reply', [SubmissionFileController::class, 'previewReply'])
        ->name('submissions.preview.reply');
});

// Rute Sisi Pengaju (role: applicant)
Route::middleware(['auth', 'role:applicant'])
    ->prefix('submissions')
    ->name('applicant.submissions.')
    ->group(function () {
        Route::get('/', [ApplicantSubmissionController::class, 'index'])->name('index');
        Route::get('/create', [ApplicantSubmissionController::class, 'create'])->name('create');
        Route::post('/', [ApplicantSubmissionController::class, 'store'])->name('store');
        Route::get('/{submission}', [ApplicantSubmissionController::class, 'show'])->name('show');
    });

// Rute Sisi Admin (role: admin) - Full CRUD
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::resource('submissions', AdminSubmissionController::class);
    });
