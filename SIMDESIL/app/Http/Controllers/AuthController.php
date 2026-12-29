<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin(Request $request)
    {
        if ($request->session()->has('auth_user')) {
            return redirect('/');
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ], [
            'username.required' => 'Username wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $user = DB::table('users')
            ->where('username', trim($credentials['username']))
            ->first();

        if (! $user) {
            return back()
                ->withInput($request->only('username'))
                ->with('error', 'Username atau password salah.');
        }

        if (! (int) $user->is_active) {
            return back()
                ->withInput($request->only('username'))
                ->with('error', 'Akun Anda sedang nonaktif.');
        }

        $storedHash = (string) $user->password_hash;
        $isModernHash = str_starts_with($storedHash, '$2y$')
            || str_starts_with($storedHash, '$2a$')
            || str_starts_with($storedHash, '$2b$')
            || str_starts_with($storedHash, '$argon2');

        if ($isModernHash) {
            $valid = Hash::check($credentials['password'], $storedHash);
        } else {
            // Kompatibilitas sementara untuk data password_hash placeholder di DB lama
            $valid = hash_equals($storedHash, $credentials['password']);
            if ($valid) {
                DB::table('users')
                    ->where('id_user', $user->id_user)
                    ->update(['password_hash' => Hash::make($credentials['password'])]);
            }
        }

        if (! $valid) {
            return back()
                ->withInput($request->only('username'))
                ->with('error', 'Username atau password salah.');
        }

        $request->session()->regenerate();
        $request->session()->put('auth_user', [
            'id_user' => $user->id_user,
            'nama_lengkap' => $user->nama_lengkap,
            'username' => $user->username,
            'role' => $user->role,
        ]);

        return redirect('/')->with('sukses', "Selamat datang, {$user->nama_lengkap}!");
    }

    public function logout(Request $request)
    {
        $request->session()->forget('auth_user');
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login')->with('sukses', 'Anda berhasil keluar dari SIMDESIL.');
    }
}
