@extends('layouts.app')

@section('title', 'Dashboard Admin - DocTrack')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Manajemen Pengajuan Dokumen</h1>
        <p class="text-sm text-slate-500 mt-1">Kelola seluruh berkas masuk, perbarui status, dan unggah berkas balasan.</p>
    </div>
    <a href="{{ route('admin.submissions.create') }}"
       class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-xl shadow-sm transition">
        <span>+ Buat Pengajuan Baru</span>
    </a>
</div>

{{-- Kartu Ringkasan Jumlah per Status --}}
<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 mb-6">
    <a href="{{ route('admin.submissions.index') }}"
       class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm hover:border-indigo-300 transition">
        <p class="text-xs font-medium text-slate-500">Total Berkas</p>
        <p class="text-2xl font-bold text-slate-900 mt-1">{{ $summary['total'] }}</p>
    </a>
    @foreach($statuses as $key => $meta)
        <a href="{{ route('admin.submissions.index', ['status' => $key]) }}"
           class="bg-white p-4 rounded-xl border {{ $selectedStatus === $key ? 'border-indigo-500 ring-2 ring-indigo-100' : 'border-slate-200' }} shadow-sm hover:border-indigo-300 transition">
            <p class="text-xs font-medium text-slate-500">{{ $meta['label'] }}</p>
            <p class="text-2xl font-bold text-slate-900 mt-1">{{ $summary[$key] ?? 0 }}</p>
        </a>
    @endforeach
</div>

{{-- Form Pencarian & Filter Status --}}
<form method="GET" action="{{ route('admin.submissions.index') }}"
      class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm mb-6 flex flex-col sm:flex-row gap-3">
    <div class="flex-1">
        <input type="text" name="search" value="{{ $search }}"
               placeholder="Cari kode tracking, judul dokumen, atau nama pengaju..."
               class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 outline-none">
    </div>
    <div class="sm:w-52">
        <select name="status"
                class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 outline-none">
            <option value="">Semua Status</option>
            @foreach($statuses as $key => $meta)
                <option value="{{ $key }}" @selected($selectedStatus === $key)>{{ $meta['label'] }}</option>
            @endforeach
        </select>
    </div>
    <div class="flex gap-2">
        <button type="submit"
                class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white text-sm font-medium rounded-lg transition">
            Filter
        </button>
        @if($search !== '' || $selectedStatus !== '')
            <a href="{{ route('admin.submissions.index') }}"
               class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-medium rounded-lg transition">
                Reset
            </a>
        @endif
    </div>
</form>

{{-- Tabel Seluruh Pengajuan --}}
<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                <tr>
                    <th class="px-5 py-3.5">Kode Tracking</th>
                    <th class="px-5 py-3.5">Pengaju</th>
                    <th class="px-5 py-3.5">Judul &amp; Kategori</th>
                    <th class="px-5 py-3.5">Tanggal</th>
                    <th class="px-5 py-3.5">Status</th>
                    <th class="px-5 py-3.5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse($submissions as $submission)
                    <tr class="hover:bg-slate-50/70 transition">
                        <td class="px-5 py-4 font-mono text-xs font-semibold text-indigo-700 whitespace-nowrap">
                            {{ $submission->tracking_code }}
                        </td>
                        <td class="px-5 py-4 whitespace-nowrap">
                            <div class="font-medium text-slate-900">{{ $submission->user?->name ?? '-' }}</div>
                            <div class="text-xs text-slate-500">{{ $submission->user?->email ?? '' }}</div>
                        </td>
                        <td class="px-5 py-4">
                            <div class="font-medium text-slate-900">{{ $submission->title }}</div>
                            <div class="text-xs text-slate-500 mt-0.5">{{ $submission->category }}</div>
                        </td>
                        <td class="px-5 py-4 text-slate-600 whitespace-nowrap">
                            {{ $submission->created_at->format('d M Y') }}
                        </td>
                        <td class="px-5 py-4 whitespace-nowrap">
                            <x-status-badge :status="$submission->status" />
                        </td>
                        <td class="px-5 py-4 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-2">
                                <a href="{{ route('admin.submissions.edit', $submission) }}"
                                   class="px-3 py-1.5 text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 rounded-lg transition">
                                    Proses / Edit
                                </a>
                                <form action="{{ route('admin.submissions.destroy', $submission) }}" method="POST"
                                      onsubmit="return confirm('Hapus pengajuan {{ $submission->tracking_code }} beserta file fisiknya?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="px-3 py-1.5 text-xs font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 rounded-lg transition">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-12 text-center text-slate-500">
                            Tidak ada data pengajuan yang ditemukan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-4">
    {{ $submissions->links() }}
</div>
@endsection
