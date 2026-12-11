<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Memastikan user yang mengakses route sudah login dan memiliki role yang diizinkan.
     *
     * Cara kerja:
     * 1. Parameter `$roles` menangkap argumen dari route, misal `role:admin` -> `['admin']`.
     * 2. `Auth::check()` memeriksa apakah ada session user yang sedang login.
     * 3. `$user->role` dicocokkan dengan daftar `$roles`. Jika tidak cocok, kembalikan HTTP 403.
     * 4. Jika lolos, `$next($request)` meneruskan request ke Controller tujuan.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        // Langkah 1: Pastikan user sudah login terlebih dahulu
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();

        // Langkah 2: Cek apakah role user termasuk dalam daftar role yang diizinkan
        if (! in_array($user->role, $roles, true)) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }

        return $next($request);
    }
}
