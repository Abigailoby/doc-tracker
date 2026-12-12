@extends('layouts.app')

@section('title', 'Detail & Pelacakan - ' . $submission->tracking_code)

@section('content')
<div class="mb-6">
    <a href="{{ route('applicant.submissions.index') }}" class="text-sm text-indigo-600 hover:text-indigo-700 font-medium">
        &larr; Kembali ke Daftar Pengajuan
    </a>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    {{-- Kolom Kiri: Detail Berkas & Unduhan --}}
    <div class="lg:col-span-2 space-y-6">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
            <div class="flex flex-wrap items-start justify-between gap-4 pb-5 border-b border-slate-100">
                <div>
                    <span class="font-mono text-xs font-semibold text-indigo-700 bg-indigo-50 px-2.5 py-1 rounded-md">
                        {{ $submission->tracking_code }}
                    </span>
                    <h1 class="text-xl font-bold text-slate-900 mt-2">{{ $submission->title }}</h1>
                    <p class="text-sm text-slate-500 mt-1">
                        Kategori: <span class="font-medium text-slate-700">{{ $submission->category }}</span>
                        &bull; Diajukan pada {{ $submission->created_at->format('d M Y, H:i') }}
                    </p>
                </div>
                <x-status-badge :status="$submission->status" />
            </div>

            <div class="py-5 space-y-4">
                <div>
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-1">Deskripsi</h2>
                    <p class="text-sm text-slate-700 whitespace-pre-line">
                        {{ $submission->description ?: 'Tidak ada deskripsi tambahan.' }}
                    </p>
                </div>

                @if($submission->admin_note)
                    <div class="rounded-xl bg-amber-50 border border-amber-200 p-4">
                        <h2 class="text-xs font-semibold uppercase tracking-wider text-amber-800 mb-1">Catatan Terbaru dari Admin</h2>
                        <p class="text-sm text-amber-900 whitespace-pre-line">{{ $submission->admin_note }}</p>
                    </div>
                @endif
            </div>

            {{-- Bagian Unduh Berkas --}}
            <div class="pt-5 border-t border-slate-100 flex flex-wrap gap-3">
                <a href="{{ route('submissions.download.applicant', $submission) }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-800 text-sm font-semibold rounded-xl transition">
                    <span>&darr; Download Berkas Pengajuan</span>
                    <span class="text-xs text-slate-500 font-normal">({{ $submission->applicant_file_name }})</span>
                </a>

                @if($submission->reply_file_path)
                    <a href="{{ route('submissions.download.reply', $submission) }}"
                       class="inline-flex items-center gap-2 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-xl shadow-sm transition">
                        <span>&darr; Download Berkas Balasan</span>
                        <span class="text-xs text-emerald-100 font-normal">({{ $submission->reply_file_name }})</span>
                    </a>
                @endif
            </div>
        </div>

        {{-- Preview Berkas Pengajuan --}}
        <x-file-preview
            :fileName="$submission->applicant_file_name"
            :previewUrl="route('submissions.preview.applicant', $submission)"
            :downloadUrl="route('submissions.download.applicant', $submission)"
            label="Preview Berkas Pengajuan"
        />

        {{-- Preview Berkas Balasan Admin (jika sudah ada) --}}
        @if($submission->reply_file_path)
            <x-file-preview
                :fileName="$submission->reply_file_name"
                :previewUrl="route('submissions.preview.reply', $submission)"
                :downloadUrl="route('submissions.download.reply', $submission)"
                label="Preview Berkas Balasan Admin"
            />
        @endif
    </div>

    {{-- Kolom Kanan: Timeline Riwayat Status --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 h-fit">
        <h2 class="text-base font-bold text-slate-900 mb-5">Riwayat Pelacakan Proses</h2>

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
                        ({{ $log->actor?->isAdmin() ? 'Admin' : 'Pengaju' }})
                    </p>
                </li>
            @empty
                <li class="ml-6 text-sm text-slate-500">Belum ada riwayat log.</li>
            @endforelse
        </ol>
    </div>
</div>
@endsection
