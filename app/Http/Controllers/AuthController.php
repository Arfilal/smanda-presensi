<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    // Menampilkan halaman login (sesuai referensi UI Login)
    public function showLogin()
    {
        return view('auth.login');
    }

    // Proses autentikasi login
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();
            $user = Auth::user();

            if ($user->status_akun === 'pensiun_mutasi') {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->withErrors([
                    'email' => 'Akun Anda berstatus pensiun/mutasi dan tidak dapat digunakan untuk login.',
                ])->onlyInput('email');
            }

            $prioritasRedirect = [
                'operator' => 'operator.dashboard',
                'kesiswaan' => 'kesiswaan.dashboard',
                'wali_kelas' => 'walikelas.dashboard',
                'guru_mapel' => 'gurumapel.dashboard',
                'siswa' => 'siswa.dashboard',
            ];

            foreach ($prioritasRedirect as $role => $routeName) {
                if ($user->hasRole($role)) {
                    return redirect()->route($routeName);
                }
            }

            Auth::logout();

            return redirect()->route('login')->withErrors(['email' => 'Role akun tidak dikenali.']);
        }

        return back()->withErrors([
            'email' => 'Email atau kata sandi yang Anda masukkan salah.',
        ])->onlyInput('email');
    }

    // Proses logout akun
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
