<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Login khusus Super Admin di /superadmin/login.
 * Hanya menerima akun berperan super_admin; akun lain mendapat pesan gagal yang sama
 * seperti salah kata sandi. Role, middleware 'role:admin', dan hak akses tidak berubah.
 */
class SuperAdminAuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.superadmin-login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email belum benar.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        // role & is_active ikut jadi syarat: akun non-super-admin atau yang dinonaktifkan tidak bisa masuk.
        $attempt = $credentials + ['role' => User::ROLE_SUPER_ADMIN, 'is_active' => 1];

        if (! Auth::attempt($attempt, $request->boolean('remember'))) {
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => 'Email atau kata sandi salah, atau akun tidak aktif.']);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }
}
