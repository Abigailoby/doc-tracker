@props(['fileName', 'previewUrl', 'downloadUrl', 'label' => 'Preview Berkas'])

@php
    $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    $isImage = in_array($ext, ['jpg', 'jpeg', 'png'], true);
    $isPdf = $ext === 'pdf';
@endphp

<div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
        <div>
            <h2 class="text-base font-bold text-slate-900">{{ $label }}</h2>
            <p class="text-xs text-slate-500 mt-0.5">{{ $fileName }}</p>
        </div>
        <div class="flex items-center gap-2">
            @if($isImage || $isPdf)
                <a href="{{ $previewUrl }}" target="_blank" rel="noopener"
                   class="px-3 py-1.5 text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 rounded-lg transition">
                    Buka di Tab Baru &nearr;
                </a>
            @endif
            <a href="{{ $downloadUrl }}"
               class="px-3 py-1.5 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-lg transition">
                &darr; Unduh
            </a>
        </div>
    </div>

    @if($isImage)
        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 flex justify-center">
            <img src="{{ $previewUrl }}" alt="{{ $fileName }}" class="max-h-96 rounded-lg object-contain">
        </div>
    @elseif($isPdf)
        <iframe src="{{ $previewUrl }}" title="{{ $fileName }}"
                class="w-full h-96 rounded-xl border border-slate-200 bg-slate-50"></iframe>
    @else
        <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-6 text-center text-sm text-slate-500">
            Preview hanya tersedia untuk format <strong>PDF</strong> dan gambar (<strong>JPG/PNG</strong>).
            Silakan klik tombol <strong>Unduh</strong> untuk membuka berkas <code>.{{ $ext }}</code>.
        </div>
    @endif
</div>
