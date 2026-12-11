<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSubmissionRequest;
use App\Http\Requests\UpdateSubmissionRequest;
use App\Models\Submission;
use App\Models\SubmissionLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SubmissionController extends Controller
{
    /**
     * Dashboard admin: ringkasan jumlah per status + daftar seluruh pengajuan.
     */
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();
        $status = $request->string('status')->trim()->toString();

        // Hitung ringkasan jumlah berkas per status dalam 1 query agregasi
        $countsByStatus = Submission::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $summary = [
            'total' => $countsByStatus->sum(),
            'submitted' => (int) ($countsByStatus['submitted'] ?? 0),
            'in_review' => (int) ($countsByStatus['in_review'] ?? 0),
            'revision' => (int) ($countsByStatus['revision'] ?? 0),
            'approved' => (int) ($countsByStatus['approved'] ?? 0),
            'rejected' => (int) ($countsByStatus['rejected'] ?? 0),
        ];

        $submissions = Submission::query()
            ->with('user')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('tracking_code', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($status !== '' && array_key_exists($status, Submission::STATUS_META), function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.submissions.index', [
            'summary' => $summary,
            'submissions' => $submissions,
            'statuses' => Submission::STATUS_META,
            'search' => $search,
            'selectedStatus' => $status,
        ]);
    }

    /**
     * Form buat pengajuan baru atas nama user (pengaju).
     */
    public function create(): View
    {
        $applicants = User::where('role', 'applicant')->orderBy('name')->get();

        return view('admin.submissions.create', [
            'applicants' => $applicants,
            'categories' => Submission::CATEGORIES,
        ]);
    }

    /**
     * Simpan pengajuan baru yang dibuat oleh admin atas nama pengaju.
     */
    public function store(StoreSubmissionRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $file = $request->file('applicant_file');

        $filePath = $file->store('submissions/applicant', 'public');
        $fileName = $file->getClientOriginalName();

        $submission = DB::transaction(function () use ($request, $validated, $filePath, $fileName) {
            $submission = Submission::create([
                'user_id' => $validated['user_id'],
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
                'note' => 'Dokumen diinput oleh admin atas nama pengaju.',
            ]);

            return $submission;
        });

        return redirect()
            ->route('admin.submissions.edit', $submission)
            ->with('success', "Pengajuan {$submission->tracking_code} berhasil dibuat.");
    }

    /**
     * Arahkan detail admin ke halaman proses/edit agar alur kerja terpusat.
     */
    public function show(Submission $submission): RedirectResponse
    {
        return redirect()->route('admin.submissions.edit', $submission);
    }

    /**
     * Halaman proses, edit data, update status, & upload berkas balasan.
     */
    public function edit(Submission $submission): View
    {
        $submission->load(['user', 'logs.actor']);
        $applicants = User::where('role', 'applicant')->orderBy('name')->get();

        return view('admin.submissions.edit', [
            'submission' => $submission,
            'applicants' => $applicants,
            'categories' => Submission::CATEGORIES,
            'statuses' => Submission::STATUS_META,
        ]);
    }

    /**
     * Perbarui data pengajuan, status, catatan admin, dan berkas balasan.
     * Setiap perubahan status otomatis mencatat log baru di submission_logs.
     */
    public function update(UpdateSubmissionRequest $request, Submission $submission): RedirectResponse
    {
        $validated = $request->validated();
        $previousStatus = $submission->status;
        $previousNote = $submission->admin_note;
        $hasNewReplyFile = $request->hasFile('reply_file');

        // Jika admin mengganti berkas pengaju, hapus file lama lalu simpan yang baru
        if ($request->hasFile('applicant_file')) {
            if ($submission->applicant_file_path) {
                Storage::disk('public')->delete($submission->applicant_file_path);
            }
            $file = $request->file('applicant_file');
            $submission->applicant_file_path = $file->store('submissions/applicant', 'public');
            $submission->applicant_file_name = $file->getClientOriginalName();
        }

        // Jika admin mengunggah/mengganti berkas balasan, hapus file lama lalu simpan yang baru
        if ($request->hasFile('reply_file')) {
            if ($submission->reply_file_path) {
                Storage::disk('public')->delete($submission->reply_file_path);
            }
            $reply = $request->file('reply_file');
            $submission->reply_file_path = $reply->store('submissions/reply', 'public');
            $submission->reply_file_name = $reply->getClientOriginalName();
        }

        DB::transaction(function () use ($request, $submission, $validated, $previousStatus, $previousNote, $hasNewReplyFile) {
            $submission->fill([
                'user_id' => $validated['user_id'],
                'title' => $validated['title'],
                'category' => $validated['category'],
                'description' => $validated['description'] ?? null,
                'status' => $validated['status'],
                'admin_note' => $validated['admin_note'] ?? null,
            ]);
            $submission->save();

            // Catat ke riwayat log setiap kali status berubah ATAU admin memproses catatan/berkas balasan
            $statusChanged = $previousStatus !== $validated['status'];
            $noteChanged = $previousNote !== ($validated['admin_note'] ?? null);

            if ($statusChanged || $noteChanged || $hasNewReplyFile) {
                $statusLabel = Submission::STATUS_META[$validated['status']]['label'] ?? $validated['status'];
                $defaultNote = $hasNewReplyFile
                    ? "Berkas balasan diunggah oleh admin (Status: {$statusLabel})."
                    : "Status diperbarui menjadi {$statusLabel}.";

                SubmissionLog::create([
                    'submission_id' => $submission->id,
                    'actor_id' => $request->user()->id,
                    'status' => $validated['status'],
                    'note' => $validated['admin_note'] ?: $defaultNote,
                ]);
            }
        });

        return redirect()
            ->route('admin.submissions.edit', $submission)
            ->with('success', 'Data pengajuan dan status berhasil diperbarui.');
    }

    /**
     * Hapus pengajuan beserta file fisiknya agar tidak menyisakan file yatim di storage.
     */
    public function destroy(Submission $submission): RedirectResponse
    {
        if ($submission->applicant_file_path) {
            Storage::disk('public')->delete($submission->applicant_file_path);
        }

        if ($submission->reply_file_path) {
            Storage::disk('public')->delete($submission->reply_file_path);
        }

        $trackingCode = $submission->tracking_code;
        $submission->delete();

        return redirect()
            ->route('admin.submissions.index')
            ->with('success', "Pengajuan {$trackingCode} dan seluruh berkasnya berhasil dihapus.");
    }
}
