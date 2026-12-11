<?php

namespace Database\Seeders;

use App\Models\Submission;
use App\Models\SubmissionLog;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed akun default (admin & pengaju) serta data dummy pengajuan.
     * Dibuat idempoten (aman dijalankan ulang dengan `php artisan db:seed` tanpa error duplikat).
     */
    public function run(): void
    {
        // 1. Buat atau ambil akun Admin & Pengaju default berdasarkan email unik
        $admin = User::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Admin Dokumen',
                'password' => Hash::make('password'),
                'role' => 'admin',
            ]
        );

        $applicant = User::firstOrCreate(
            ['email' => 'user@example.com'],
            [
                'name' => 'Budi Santoso',
                'password' => Hash::make('password'),
                'role' => 'applicant',
            ]
        );

        $secondApplicant = User::firstOrCreate(
            ['email' => 'siti@example.com'],
            [
                'name' => 'Siti Rahma',
                'password' => Hash::make('password'),
                'role' => 'applicant',
            ]
        );

        /*
        // 2. Data dummy pengajuan dinonaktifkan sementara (dikomentari)
        //    karena pengujian dokumen akan dilakukan secara manual.
        //    Hapus komentar blok ini jika ingin mengisi data dummy otomatis.
        if (Submission::count() > 0) {
            return;
        }

        $samples = [
            [
                'user' => $applicant,
                'title' => 'Permohonan Surat Keterangan Aktif Kuliah',
                'category' => 'Surat Keterangan',
                'description' => 'Diperlukan untuk persyaratan beasiswa semester genap.',
                'status' => 'approved',
                'admin_note' => 'Berkas lengkap. Surat keterangan sudah ditandatangani dan dilampirkan.',
                'has_reply' => true,
                'logs' => [
                    ['actor' => $applicant, 'status' => 'submitted', 'note' => 'Dokumen diajukan oleh pengaju.'],
                    ['actor' => $admin, 'status' => 'in_review', 'note' => 'Berkas sedang diperiksa oleh bagian administrasi.'],
                    ['actor' => $admin, 'status' => 'approved', 'note' => 'Berkas lengkap. Surat keterangan sudah ditandatangani dan dilampirkan.'],
                ],
            ],
            [
                'user' => $applicant,
                'title' => 'Proposal Kegiatan Seminar Teknologi 2026',
                'category' => 'Proposal',
                'description' => 'Pengajuan dana dan izin penggunaan aula utama.',
                'status' => 'revision',
                'admin_note' => 'Mohon perbaiki rincian anggaran pada halaman 4 dan unggah ulang.',
                'has_reply' => false,
                'logs' => [
                    ['actor' => $applicant, 'status' => 'submitted', 'note' => 'Dokumen diajukan oleh pengaju.'],
                    ['actor' => $admin, 'status' => 'in_review', 'note' => 'Proposal diterima untuk ditinjau.'],
                    ['actor' => $admin, 'status' => 'revision', 'note' => 'Mohon perbaiki rincian anggaran pada halaman 4 dan unggah ulang.'],
                ],
            ],
            [
                'user' => $applicant,
                'title' => 'Izin Penelitian Tugas Akhir',
                'category' => 'Perizinan',
                'description' => 'Permohonan izin observasi lapangan selama 2 minggu.',
                'status' => 'in_review',
                'admin_note' => 'Sedang menunggu verifikasi kepala divisi.',
                'has_reply' => false,
                'logs' => [
                    ['actor' => $applicant, 'status' => 'submitted', 'note' => 'Dokumen diajukan oleh pengaju.'],
                    ['actor' => $admin, 'status' => 'in_review', 'note' => 'Sedang menunggu verifikasi kepala divisi.'],
                ],
            ],
            [
                'user' => $secondApplicant,
                'title' => 'Permohonan Peminjaman Ruang Rapat',
                'category' => 'Perizinan',
                'description' => 'Rapat koordinasi panitia wisuda.',
                'status' => 'submitted',
                'admin_note' => null,
                'has_reply' => false,
                'logs' => [
                    ['actor' => $secondApplicant, 'status' => 'submitted', 'note' => 'Dokumen diajukan oleh pengaju.'],
                ],
            ],
            [
                'user' => $secondApplicant,
                'title' => 'Pengajuan Rekomendasi Magang Mandiri',
                'category' => 'Lainnya',
                'description' => 'Surat pengantar ke instansi tujuan.',
                'status' => 'rejected',
                'admin_note' => 'Format lampiran tidak sesuai ketentuan dan batas waktu telah lewat.',
                'has_reply' => false,
                'logs' => [
                    ['actor' => $secondApplicant, 'status' => 'submitted', 'note' => 'Dokumen diajukan oleh pengaju.'],
                    ['actor' => $admin, 'status' => 'rejected', 'note' => 'Format lampiran tidak sesuai ketentuan dan batas waktu telah lewat.'],
                ],
            ],
        ];

        foreach ($samples as $index => $item) {
            $num = $index + 1;
            $applicantPath = "submissions/applicant/contoh-pengajuan-{$num}.pdf";
            Storage::disk('public')->put(
                $applicantPath,
                "%PDF-1.4\n% Contoh dokumen pengaju #{$num}: {$item['title']}\n"
            );

            $replyPath = null;
            $replyName = null;
            if ($item['has_reply']) {
                $replyPath = "submissions/reply/contoh-balasan-{$num}.pdf";
                $replyName = "surat-balasan-{$num}.pdf";
                Storage::disk('public')->put(
                    $replyPath,
                    "%PDF-1.4\n% Contoh dokumen balasan resmi untuk pengajuan #{$num}.\n"
                );
            }

            $submission = Submission::create([
                'user_id' => $item['user']->id,
                'title' => $item['title'],
                'category' => $item['category'],
                'description' => $item['description'],
                'applicant_file_path' => $applicantPath,
                'applicant_file_name' => "dokumen-pengajuan-{$num}.pdf",
                'status' => $item['status'],
                'admin_note' => $item['admin_note'],
                'reply_file_path' => $replyPath,
                'reply_file_name' => $replyName,
            ]);

            foreach ($item['logs'] as $log) {
                SubmissionLog::create([
                    'submission_id' => $submission->id,
                    'actor_id' => $log['actor']->id,
                    'status' => $log['status'],
                    'note' => $log['note'],
                ]);
            }
        }
        */
    }
}
