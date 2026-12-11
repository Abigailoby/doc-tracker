<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Sistem Pelacakan Dokumen')</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 antialiased flex flex-col">

    {{-- Navbar (disembunyikan di halaman login & register agar tampilan lebih bersih) --}}
    @unless(request()->routeIs('login', 'register'))
    <header class="bg-white border-b border-slate-200 sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <a href="{{ url('/') }}" class="flex items-center gap-2.5 font-bold text-slate-900 text-lg tracking-tight">
                    <span class="inline-flex items-center justify-center w-9 h-9 rounded-lg bg-indigo-600 text-white text-sm font-bold shadow-sm">
                        DS
                    </span>
                    <span>DocTrack</span>
                </a>
                @auth
                    <span class="hidden sm:inline-block text-slate-300">|</span>
                    <nav class="hidden sm:flex items-center gap-1 text-sm font-medium">
                        @if(auth()->user()->isAdmin())
                            <a href="{{ route('admin.submissions.index') }}"
                               class="px-3 py-1.5 rounded-md {{ request()->routeIs('admin.submissions.index') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100' }}">
                                Dashboard Admin
                            </a>
                            <a href="{{ route('admin.submissions.create') }}"
                               class="px-3 py-1.5 rounded-md {{ request()->routeIs('admin.submissions.create') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100' }}">
                                Buat Pengajuan
                            </a>
                        @else
                            <a href="{{ route('applicant.submissions.index') }}"
                               class="px-3 py-1.5 rounded-md {{ request()->routeIs('applicant.submissions.index') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100' }}">
                                Pengajuan Saya
                            </a>
                            <a href="{{ route('applicant.submissions.create') }}"
                               class="px-3 py-1.5 rounded-md {{ request()->routeIs('applicant.submissions.create') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100' }}">
                                Ajukan Dokumen
                            </a>
                        @endif
                    </nav>
                @endauth
            </div>

            <div class="flex items-center gap-3">
                @auth
                    <div class="hidden sm:flex items-center gap-2 text-sm">
                        <span class="font-medium text-slate-700">{{ auth()->user()->name }}</span>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ auth()->user()->isAdmin() ? 'bg-purple-100 text-purple-700' : 'bg-sky-100 text-sky-700' }}">
                            {{ auth()->user()->isAdmin() ? 'Admin' : 'Pengaju' }}
                        </span>
                    </div>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit"
                                class="px-3 py-1.5 text-sm font-medium text-slate-600 hover:text-rose-600 hover:bg-rose-50 rounded-lg border border-slate-200 transition">
                            Keluar
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="px-3 py-1.5 text-sm font-medium text-slate-600 hover:text-slate-900">Masuk</a>
                    <a href="{{ route('register') }}" class="px-3.5 py-1.5 text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg shadow-sm transition">Daftar</a>
                @endauth
            </div>
        </div>
    </header>
    @endunless

    {{-- Konten Utama --}}
    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8">
        {{-- Flash Message Sukses --}}
        @if(session('success'))
            <div class="mb-6 rounded-xl bg-emerald-50 border border-emerald-200 p-4 flex items-start gap-3 text-emerald-800 shadow-sm">
                <svg class="w-5 h-5 text-emerald-600 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <p class="text-sm font-medium">{{ session('success') }}</p>
            </div>
        @endif

        {{-- Flash Message Error --}}
        @if(session('error'))
            <div class="mb-6 rounded-xl bg-rose-50 border border-rose-200 p-4 flex items-start gap-3 text-rose-800 shadow-sm">
                <svg class="w-5 h-5 text-rose-600 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <p class="text-sm font-medium">{{ session('error') }}</p>
            </div>
        @endif

        {{-- Ringkasan Error Validasi --}}
        @if($errors->any())
            <div class="mb-6 rounded-xl bg-rose-50 border border-rose-200 p-4 text-rose-800 shadow-sm">
                <p class="text-sm font-semibold mb-1">Terdapat kesalahan pada input Anda:</p>
                <ul class="list-disc list-inside text-sm space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="border-t border-slate-200 bg-white py-4 text-center text-xs text-slate-400">
        DocTrack &mdash; Sistem Pengajuan &amp; Pelacakan Dokumen (Laravel 12)
    </footer>

</body>
</html>
