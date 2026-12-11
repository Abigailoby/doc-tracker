<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Submission extends Model
{
    /**
     * Daftar kategori dokumen yang tersedia.
     */
    public const CATEGORIES = [
        'Surat Keterangan',
        'Proposal',
        'Perizinan',
        'Lainnya',
    ];

    /**
     * Metadata status (label bahasa Indonesia & kelas warna badge Tailwind)
     * agar tampilan konsisten dan tidak ada duplikasi logika di Blade.
     */
    public const STATUS_META = [
        'submitted' => [
            'label' => 'Menunggu',
            'badge' => 'bg-slate-100 text-slate-700 ring-slate-600/20',
            'dot'   => 'bg-slate-500',
        ],
        'in_review' => [
            'label' => 'Diproses',
            'badge' => 'bg-blue-50 text-blue-700 ring-blue-600/20',
            'dot'   => 'bg-blue-500',
        ],
        'revision' => [
            'label' => 'Revisi',
            'badge' => 'bg-amber-50 text-amber-700 ring-amber-600/20',
            'dot'   => 'bg-amber-500',
        ],
        'approved' => [
            'label' => 'Diterima',
            'badge' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
            'dot'   => 'bg-emerald-500',
        ],
        'rejected' => [
            'label' => 'Ditolak',
            'badge' => 'bg-rose-50 text-rose-700 ring-rose-600/20',
            'dot'   => 'bg-rose-500',
        ],
    ];

    protected $fillable = [
        'user_id',
        'tracking_code',
        'title',
        'category',
        'description',
        'applicant_file_path',
        'applicant_file_name',
        'status',
        'admin_note',
        'reply_file_path',
        'reply_file_name',
    ];

    /**
     * Generate tracking_code otomatis saat record baru dibuat
     * jika belum diisi secara manual.
     */
    protected static function booted(): void
    {
        static::creating(function (Submission $submission) {
            if (empty($submission->tracking_code)) {
                $submission->tracking_code = self::generateTrackingCode();
            }
        });
    }

    /**
     * Format kode tracking: DOC-YYYYMMDD-XXXX (4 karakter acak alfanumerik).
     */
    public static function generateTrackingCode(): string
    {
        $date = now()->format('Ymd');

        do {
            $code = 'DOC-' . $date . '-' . strtoupper(Str::random(4));
        } while (self::where('tracking_code', $code)->exists());

        return $code;
    }

    /**
     * Relasi belongsTo: Satu Submission dimiliki oleh satu User (pengaju).
     * Cara membacanya: "Pengajuan ini milik seorang User (via kolom user_id)."
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relasi hasMany: Satu Submission memiliki banyak riwayat perubahan status (SubmissionLog).
     * Cara membacanya: "Pengajuan ini punya banyak log riwayat, diurutkan dari yang paling baru."
     */
    public function logs(): HasMany
    {
        return $this->hasMany(SubmissionLog::class)->latest('id');
    }

    /**
     * Helper mengambil label & kelas badge status saat ini.
     *
     * @return array{label: string, badge: string, dot: string}
     */
    public function statusMeta(): array
    {
        return self::STATUS_META[$this->status] ?? self::STATUS_META['submitted'];
    }
}
