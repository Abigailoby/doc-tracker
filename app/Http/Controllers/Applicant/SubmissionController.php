<?php

namespace App\Http\Controllers\Applicant;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSubmissionRequest;
use App\Models\Submission;
use App\Models\SubmissionLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SubmissionController extends Controller
{
    /**
     * Daftar pengajuan milik user yang sedang login, lengkap dengan pencarian & filter status.
     */
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();
        $status = $request->string('status')->trim()->toString();

        $submissions = Submission::query()
            ->where('user_id', $request->user()->id)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('tracking_code', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%");
                });
            })
            ->when($status !== '' && array_key_exists($status, Submission::STATUS_META), function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('applicant.submissions.index', [
            'submissions' => $submissions,
            'statuses' => Submission::STATUS_META,
            'search' => $search,
            'selectedStatus' => $status,
        ]);
    }

    /**
     * Form pengajuan dokumen baru.
     */
    public function create(): View
    {
        return view('applicant.submissions.create', [
            'categories' => Submission::CATEGORIES,
        ]);
    }

    /**
     * Simpan pengajuan baru, unggah file ke disk public, dan catat log awal.
     */
    public function store(StoreSubmissionRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $file = $request->file('applicant_file');

        // Simpan file fisik ke storage/app/public/submissions/applicant
        $filePath = $file->store('submissions/applicant', 'public');
        $fileName = $file->getClientOriginalName();

        // Gunakan DB::transaction agar record submission & log awal tersimpan atomik
        $submission = DB::transaction(function () use ($request, $validated, $filePath, $fileName) {
            $submission = Submission::create([
                'user_id' => $request->user()->id,
                'title' => $validated['title'],
                'category' => $validated['category'],
                'description' => $validated['description'] ?? null,
                'applicant_file_path' => $filePath,
                'applicant_file_name' => $fileName,
                'status' => 'submitted',
            ]);

            SubmissionLog::create([
                'submission_id' => $submission->id,
                'actor_id' => $request->user()->id,
                'status' => 'submitted',
                'note' => 'Dokumen diajukan oleh pengaju.',
            ]);

            return $submission;
        });

        return redirect()
            ->route('applicant.submissions.show', $submission)
            ->with('success', "Pengajuan berhasil dikirim dengan kode tracking {$submission->tracking_code}.");
    }

    /**
     * Detail pengajuan & timeline riwayat pelacakan status.
     */
    public function show(Request $request, Submission $submission): View
    {
        // Otorisasi: pastikan pengaju hanya bisa melihat berkas miliknya sendiri
        abort_if($submission->user_id !== $request->user()->id, 403, 'Anda tidak berhak melihat pengajuan ini.');

        $submission->load(['logs.actor']);

        return view('applicant.submissions.show', [
            'submission' => $submission,
        ]);
    }
}
