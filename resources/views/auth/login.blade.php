@extends('layouts.app')

@section('title', 'Masuk - DocTrack')

@section('content')
<div class="max-w-md mx-auto mt-6">
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-8">
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-slate-900">Masuk ke Akun</h1>
            <p class="text-sm text-slate-500 mt-1">Silakan masuk untuk mengajukan atau memantau dokumen Anda.</p>
        </div>

        <form action="{{ route('login') }}" method="POST" class="space-y-4">
            @csrf

            <div>
                <label for="email" class="block text-sm font-medium text-slate-700 mb-1">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus
                       class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 outline-none transition"
                       placeholder="nama@example.com">
                @error('email')
                    <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-slate-700 mb-1">Password</label>
                <input type="password" id="password" name="password" required
                       class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 outline-none transition"
                       placeholder="••••••••">
                @error('password')
                    <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center justify-between text-sm">
                <label class="inline-flex items-center gap-2 text-slate-600">
                    <input type="checkbox" name="remember" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    <span>Ingat saya</span>
                </label>
            </div>

            <button type="submit"
                    class="w-full py-2.5 px-4 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold rounded-lg text-sm shadow-sm transition">
                Masuk
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-600">
            Belum punya akun pengaju?
            <a href="{{ route('register') }}" class="font-semibold text-indigo-600 hover:text-indigo-700">Daftar di sini</a>
        </p>
    </div>

    {{-- Info Akun Demo dari Seeder --}}
    <div class="mt-4 rounded-xl bg-slate-100 border border-slate-200 p-4 text-xs text-slate-600 space-y-1">
        <p class="font-semibold text-slate-700">Akun Demo (Seeder):</p>
        <p><span class="font-medium">Admin:</span> <code>admin@example.com</code> / <code>password</code></p>
        <p><span class="font-medium">Pengaju:</span> <code>user@example.com</code> / <code>password</code></p>
    </div>
</div>
@endsection
