@extends('layouts.app')

@section('title', 'Ajukan Dokumen Baru - DocTrack')

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="mb-6">
        <a href="{{ route('applicant.submissions.index') }}" class="text-sm text-indigo-600 hover:text-indigo-700 font-medium">
            &larr; Kembali ke Daftar Pengajuan
        </a>
        <h1 class="text-2xl font-bold text-slate-900 mt-2">Ajukan Dokumen Baru</h1>
        <p class="text-sm text-slate-500 mt-1">Lengkapi data di bawah ini. Kode tracking akan dibuat otomatis setelah berkas dikirim.</p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8">
        <form action="{{ route('applicant.submissions.store') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
            @csrf

            <div>
                <label for="title" class="block text-sm font-medium text-slate-700 mb-1">Judul / Perihal Berkas <span class="text-rose-500">*</span></label>
                <input type="text" id="title" name="title" value="{{ old('title') }}" required
                       placeholder="Contoh: Permohonan Surat Keterangan Aktif Kuliah"
                       class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 outline-none">
                @error('title')
                    <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="category" class="block text-sm font-medium text-slate-700 mb-1">Kategori Dokumen <span class="text-rose-500">*</span></label>
                <select id="category" name="category" required
                        class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 outline-none">
                    <option value="">-- Pilih Kategori --</option>
                    @foreach($categories as $category)
                        <option value="{{ $category }}" @selected(old('category') === $category)>{{ $category }}</option>
                    @endforeach
                </select>
                @error('category')
                    <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="description" class="block text-sm font-medium text-slate-700 mb-1">Keterangan / Deskripsi</label>
                <textarea id="description" name="description" rows="4"
                          placeholder="Tuliskan keperluan atau catatan tambahan untuk admin..."
                          class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 outline-none">{{ old('description') }}</textarea>
                @error('description')
                    <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="applicant_file" class="block text-sm font-medium text-slate-700 mb-1">Upload Berkas <span class="text-rose-500">*</span></label>
                <input type="file" id="applicant_file" name="applicant_file" required accept=".pdf,.doc,.docx,.jpg,.png"
                       class="block w-full text-sm text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 border border-slate-300 rounded-lg p-1.5">
                <p class="text-xs text-slate-500 mt-1">Format yang didukung: PDF, DOC, DOCX, JPG, PNG. Maksimal 30 MB.</p>
                @error('applicant_file')
                    <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="pt-2 flex items-center justify-end gap-3">
                <a href="{{ route('applicant.submissions.index') }}"
                   class="px-4 py-2.5 text-sm font-medium text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-lg transition">
                    Batal
                </a>
                <button type="submit"
                        class="px-5 py-2.5 text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg shadow-sm transition">
                    Kirim Pengajuan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
