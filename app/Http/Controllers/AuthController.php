<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Tampilkan halaman login.
     */
    public function showLogin(): View
    {
        return view('auth.login');
    }

    /**
     * Proses login menggunakan session authentication bawaan Laravel.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // Auth::attempt mencocokkan email dan hash password di database
        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => 'Email atau password tidak sesuai.'])
                ->onlyInput('email');
        }

        // Regenerasi session ID untuk mencegah session fixation attack
        $request->session()->regenerate();

        return $this->redirectByRole($request->user());
    }

    /**
     * Tampilkan halaman registrasi pengaju.
     */
    public function showRegister(): View
    {
        return view('auth.register');
    }

    /**
     * Proses registrasi akun baru (role default: applicant).
     */
    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        // Role dipaksa 'applicant' di server agar user tidak bisa memanipulasi role via form
        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'applicant',
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('applicant.submissions.index')
            ->with('success', 'Registrasi berhasil! Selamat datang di Sistem Pengajuan Dokumen.');
    }

    /**
     * Proses logout dan bersihkan session.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('success', 'Anda telah keluar dari sistem.');
    }

    /**
     * Helper pengalihan halaman setelah login berdasarkan role user.
     */
    private function redirectByRole(User $user): RedirectResponse
    {
        if ($user->isAdmin()) {
            return redirect()->intended(route('admin.submissions.index'));
        }

        return redirect()->intended(route('applicant.submissions.index'));
    }
}
