@extends('layouts.app')

@section('title', 'Proses Pengajuan - ' . $submission->tracking_code)

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
    <div>
        <a href="{{ route('admin.submissions.index') }}" class="text-sm text-indigo-600 hover:text-indigo-700 font-medium">
            &larr; Kembali ke Dashboard Admin
        </a>
        <div class="flex items-center gap-3 mt-2">
            <h1 class="text-2xl font-bold text-slate-900">Proses &amp; Edit Pengajuan</h1>
            <span class="font-mono text-xs font-semibold text-indigo-700 bg-indigo-50 px-2.5 py-1 rounded-md">
                {{ $submission->tracking_code }}
            </span>
            <x-status-badge :status="$submission->status" />
        </div>
    </div>

    <form action="{{ route('admin.submissions.destroy', $submission) }}" method="POST"
          onsubmit="return confirm('Yakin ingin menghapus pengajuan ini beserta file fisiknya?');">
        @csrf
        @method('DELETE')
        <button type="submit"
                class="px-4 py-2 text-sm font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-xl transition">
            Hapus Pengajuan
        </button>
    </form>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    {{-- Kolom Kiri: Form Edit & Update Status --}}
    <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8">
        <form action="{{ route('admin.submissions.update', $submission) }}" method="POST" enctype="multipart/form-data" class="space-y-5">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="user_id" class="block text-sm font-medium text-slate-700 mb-1">Pengaju <span class="text-rose-500">*</span></label>
                    <select id="user_id" name="user_id" required
                            class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 outline-none">
                        @foreach($applicants as $applicant)
                            <option value="{{ $applicant->id }}" @selected(old('user_id', $submission->user_id) == $applicant->id)>
                                {{ $applicant->name }} ({{ $applicant->email }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="category" class="block text-sm font-medium text-slate-700 mb-1">Kategori <span class="text-rose-500">*</span></label>
                    <select id="category" name="category" required
                            class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 outline-none">
                        @foreach($categories as $category)
                            <option value="{{ $category }}" @selected(old('category', $submission->category) === $category)>{{ $category }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label for="title" class="block text-sm font-medium text-slate-700 mb-1">Judul / Perihal <span class="text-rose-500">*</span></label>
                <input type="text" id="title" name="title" value="{{ old('title', $submission->title) }}" required
                       class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 outline-none">
            </div>

            <div>
                <label for="description" class="block text-sm font-medium text-slate-700 mb-1">Deskripsi Pengaju</label>
                <textarea id="description" name="description" rows="3"
                          class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 outline-none">{{ old('description', $submission->description) }}</textarea>
            </div>

            <hr class="border-slate-200">

            {{-- Bagian Pembaruan Status & Berkas Balasan --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="status" class="block text-sm font-medium text-slate-700 mb-1">Status Pengajuan <span class="text-rose-500">*</span></label>
                    <select id="status" name="status" required
                            class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 outline-none">
                        @foreach($statuses as $key => $meta)
                            <option value="{{ $key }}" @selected(old('status', $submission->status) === $key)>
                                {{ $meta['label'] }} ({{ $key }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="reply_file" class="block text-sm font-medium text-slate-700 mb-1">Upload / Ganti Berkas Balasan</label>
                    <input type="file" id="reply_file" name="reply_file" accept=".pdf,.doc,.docx,.jpg,.png"
                           class="block w-full text-sm text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 border border-slate-300 rounded-lg p-1.5">
                    <p class="text-xs text-slate-400 mt-1">Opsional. PDF/DOC/DOCX/JPG/PNG (Maks 30 MB).</p>
                </div>
            </div>

            <div>
                <label for="admin_note" class="block text-sm font-medium text-slate-700 mb-1">Catatan Admin (Alasan / Arahan)</label>
                <textarea id="admin_note" name="admin_note" rows="3"
                          placeholder="Catatan ini akan tampil ke pengaju dan tercatat di log jika status berubah..."
                          class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 outline-none">{{ old('admin_note', $submission->admin_note) }}</textarea>
            </div>

            <div>
                <label for="applicant_file" class="block text-sm font-medium text-slate-700 mb-1">Ganti Berkas Pengaju (Opsional)</label>
                <input type="file" id="applicant_file" name="applicant_file" accept=".pdf,.doc,.docx,.jpg,.png"
                       class="block w-full text-sm text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 border border-slate-300 rounded-lg p-1.5">
            </div>

            <div class="pt-2 flex justify-end gap-3">
                <a href="{{ route('admin.submissions.index') }}"
                   class="px-4 py-2.5 text-sm font-medium text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-lg transition">
                    Kembali
                </a>
                <button type="submit"
                        class="px-5 py-2.5 text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg shadow-sm transition">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>

    {{-- Kolom Kanan: Berkas Tersimpan & Timeline Log --}}
    <div class="space-y-6">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-3">
            <h2 class="text-base font-bold text-slate-900">Berkas Terlampir</h2>

            <a href="{{ route('submissions.download.applicant', $submission) }}"
               class="flex items-center justify-between p-3 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200 text-sm transition">
                <div class="truncate pr-2">
                    <p class="font-semibold text-slate-800">Berkas Pengaju</p>
                    <p class="text-xs text-slate-500 truncate">{{ $submission->applicant_file_name }}</p>
                </div>
                <span class="text-indigo-600 font-semibold text-xs shrink-0">&darr; Unduh</span>
            </a>

            @if($submission->reply_file_path)
                <a href="{{ route('submissions.download.reply', $submission) }}"
                   class="flex items-center justify-between p-3 rounded-xl bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-sm transition">
                    <div class="truncate pr-2">
                        <p class="font-semibold text-emerald-900">Berkas Balasan Admin</p>
                        <p class="text-xs text-emerald-700 truncate">{{ $submission->reply_file_name }}</p>
                    </div>
                    <span class="text-emerald-700 font-semibold text-xs shrink-0">&darr; Unduh</span>
                </a>
            @else
                <div class="p-3 rounded-xl bg-slate-50 border border-dashed border-slate-300 text-xs text-slate-500">
                    Belum ada berkas balasan yang diunggah.
                </div>
            @endif
        </div>

        <x-file-preview
            :fileName="$submission->applicant_file_name"
            :previewUrl="route('submissions.preview.applicant', $submission)"
            :downloadUrl="route('submissions.download.applicant', $submission)"
            label="Preview Berkas Pengaju"
        />

        @if($submission->reply_file_path)
            <x-file-preview
                :fileName="$submission->reply_file_name"
                :previewUrl="route('submissions.preview.reply', $submission)"
                :downloadUrl="route('submissions.download.reply', $submission)"
                label="Preview Berkas Balasan"
            />
        @endif

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
            <h2 class="text-base font-bold text-slate-900 mb-5">Riwayat Status</h2>
            <ol class="relative border-l-2 border-slate-200 ml-3 space-y-6">
                @forelse($submission->logs as $log)
                    @php($meta = $log->statusMeta())
                    <li class="ml-6">
                        <span class="absolute -left-[9px] flex items-center justify-center w-4 h-4 rounded-full ring-4 ring-white {{ $meta['dot'] }}"></span>
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <x-status-badge :status="$log->status" />
                            <time class="text-xs text-slate-400">{{ $log->created_at->format('d M Y, H:i') }}</time>
                        </div>
                        <p class="text-sm text-slate-700 mt-1.5">{{ $log->note ?: '-' }}</p>
                        <p class="text-xs text-slate-400 mt-1">
                            Oleh: {{ $log->actor?->name ?? 'Sistem' }}
                        </p>
                    </li>
                @empty
                    <li class="ml-6 text-sm text-slate-500">Belum ada riwayat log.</li>
                @endforelse
            </ol>
        </div>
    </div>
</div>
@endsection
