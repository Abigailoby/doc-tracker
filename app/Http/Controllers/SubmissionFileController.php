<?php

namespace App\Http\Controllers;

use App\Models\Submission;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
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
     * Preview berkas pengaju secara inline di browser (khusus PDF dan gambar).
     */
    public function previewApplicant(Request $request, Submission $submission): BinaryFileResponse
    {
        return $this->authorizeAndPreview($request, $submission, $submission->applicant_file_path);
    }

    /**
     * Preview berkas balasan admin secara inline di browser (khusus PDF dan gambar).
     */
    public function previewReply(Request $request, Submission $submission): BinaryFileResponse
    {
        return $this->authorizeAndPreview($request, $submission, $submission->reply_file_path);
    }

    /**
     * Helper download file: cek otorisasi + keberadaan file, lalu kirim sebagai attachment.
     */
    private function authorizeAndDownload(
        Request $request,
        Submission $submission,
        ?string $path,
        ?string $originalName
    ): StreamedResponse {
        $disk = $this->authorizeAndGetDisk($request, $submission, $path);

        return $disk->download($path, $originalName ?? basename($path));
    }

    /**
     * Helper preview file: cek otorisasi + keberadaan file, lalu kirim inline agar tampil di browser.
     */
    private function authorizeAndPreview(
        Request $request,
        Submission $submission,
        ?string $path
    ): BinaryFileResponse {
        $disk = $this->authorizeAndGetDisk($request, $submission, $path);

        return response()->file($disk->path($path));
    }

    /**
     * Helper terpusat untuk memeriksa otorisasi (hanya pemilik atau admin)
     * dan memastikan file fisik tersedia di disk public.
     */
    private function authorizeAndGetDisk(
        Request $request,
        Submission $submission,
        ?string $path
    ): FilesystemAdapter {
        $user = $request->user();

        // Otorisasi: hanya admin atau pemilik berkas yang boleh mengakses file
        abort_unless(
            $user->isAdmin() || $submission->user_id === $user->id,
            403,
            'Anda tidak memiliki izin untuk mengakses berkas ini.'
        );

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('public');

        abort_if(
            empty($path) || ! $disk->exists($path),
            404,
            'Berkas tidak ditemukan di penyimpanan.'
        );

        return $disk;
    }
}
