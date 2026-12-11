<?php

namespace App\Http\Controllers;

use App\Models\Submission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubmissionFileController extends Controller
{
    /**
     * Unduh berkas yang diunggah pengaju.
     */
    public function downloadApplicant(Request $request, Submission $submission): StreamedResponse
    {
        return $this->authorizeAndDownload(
            $request,
            $submission,
            $submission->applicant_file_path,
            $submission->applicant_file_name
        );
    }

    /**
     * Unduh berkas balasan dari admin.
     */
    public function downloadReply(Request $request, Submission $submission): StreamedResponse
    {
        return $this->authorizeAndDownload(
            $request,
            $submission,
            $submission->reply_file_path,
            $submission->reply_file_name
        );
    }

    /**
     * Helper terpusat untuk memeriksa otorisasi (hanya pemilik atau admin)
     * dan memastikan file fisik ada sebelum dikirim ke browser.
     */
    private function authorizeAndDownload(
        Request $request,
        Submission $submission,
        ?string $path,
        ?string $originalName
    ): StreamedResponse {
        $user = $request->user();

        // Otorisasi: hanya admin atau pemilik berkas yang boleh mengunduh
        abort_unless(
            $user->isAdmin() || $submission->user_id === $user->id,
            403,
            'Anda tidak memiliki izin untuk mengunduh berkas ini.'
        );

        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk('public');

        abort_if(
            empty($path) || ! $disk->exists($path),
            404,
            'Berkas tidak ditemukan di penyimpanan.'
        );

        return $disk->download($path, $originalName ?? basename($path));
    }
}
