<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Atribut yang boleh diisi secara mass-assignment.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
    ];

    /**
     * Atribut yang disembunyikan saat serialisasi.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Casting tipe atribut otomatis.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Relasi hasMany: Satu User (pengaju) dapat memiliki banyak Submission.
     * Cara membacanya: "User ini punya banyak pengajuan dokumen (kolom user_id di tabel submissions)."
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class);
    }

    /**
     * Relasi hasMany: Satu User dapat tercatat sebagai aktor pada banyak SubmissionLog.
     * Cara membacanya: "User ini menjadi pelaku (actor_id) di banyak riwayat log status."
     */
    public function submissionLogs(): HasMany
    {
        return $this->hasMany(SubmissionLog::class, 'actor_id');
    }

    /**
     * Helper cek apakah user adalah admin.
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Helper cek apakah user adalah pengaju.
     */
    public function isApplicant(): bool
    {
        return $this->role === 'applicant';
    }
}
