<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubmissionLog extends Model
{
    protected $fillable = [
        'submission_id',
        'actor_id',
        'status',
        'note',
    ];

    /**
     * Relasi belongsTo: Satu log merujuk ke satu Submission.
     * Cara membacanya: "Catatan log ini adalah bagian dari satu pengajuan dokumen (submission_id)."
     */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    /**
     * Relasi belongsTo: Satu log dicatat oleh satu User sebagai aktor.
     * Cara membacanya: "Catatan log ini dibuat oleh User tertentu menggunakan foreign key actor_id."
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * Helper mengambil metadata status untuk log ini.
     *
     * @return array{label: string, badge: string, dot: string}
     */
    public function statusMeta(): array
    {
        return Submission::STATUS_META[$this->status] ?? Submission::STATUS_META['submitted'];
    }
}
