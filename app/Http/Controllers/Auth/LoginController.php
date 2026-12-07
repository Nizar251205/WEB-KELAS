<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function showForm()
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request)
    {
        try {
            $authenticated = Auth::attempt($request->only('email', 'password'));
        } catch (\RuntimeException) {
            throw ValidationException::withMessages([
                'email' => 'Akun ini memiliki format password yang tidak valid. Hubungi admin untuk reset.',
            ]);
        }

        if (!$authenticated) {
            throw ValidationException::withMessages([
                'email' => 'Email atau password salah.',
            ]);
        }

        $request->session()->regenerate();
        $user = Auth::user();

        if (!$user->is_active) {
            Auth::logout();
            throw ValidationException::withMessages([
                'email' => 'Akun Anda dinonaktifkan.',
            ]);
        }

        // Jika email belum diverifikasi, arahkan ke halaman notice
        if (!$user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice');
        }

        if ($user->role === 'admin') {
            return redirect()->intended(route('admin.dashboard'))
                ->with('success', 'Selamat datang, ' . $user->name . '!');
        }

        if ($user->role === 'petugas') {
            return redirect()->intended(route('petugas.dashboard'))
                ->with('success', 'Selamat datang, ' . $user->name . '!');
        }

        return redirect()->intended(route($user->dashboardRoute()))
            ->with('success', 'Selamat datang, ' . $user->name . '!');
    }
}